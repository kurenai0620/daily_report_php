<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

const ADMIN_LOGIN_ID = 'Admin';

function env_value(string $name): ?string
{
    $value = getenv($name);
    return $value === false || $value === '' ? null : $value;
}

foreach (['PGHOST', 'PGDATABASE', 'PGUSER', 'PGPASSWORD'] as $name) {
    if (!isset($_ENV[$name]) && (($value = env_value($name)) !== null)) {
        $_ENV[$name] = $value;
    }
}

$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $required = ['PGHOST', 'PGDATABASE', 'PGUSER', 'PGPASSWORD'];
    $missing = array_filter($required, fn(string $key) => !env_value($key));
    if ($missing) {
        throw new RuntimeException('Missing required database environment variables: ' . implode(', ', $missing));
    }
    $sslmode = env_value('PGSSLMODE') ?? 'require';
    $dsn = sprintf(
        'pgsql:host=%s;dbname=%s;sslmode=%s',
        env_value('PGHOST'),
        env_value('PGDATABASE'),
        $sslmode
    );
    $pdo = new PDO($dsn, env_value('PGUSER'), env_value('PGPASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function sql(string $filename): string
{
    $query = file_get_contents(__DIR__ . '/sql/queries/' . $filename);
    if ($query === false) {
        throw new RuntimeException("Unable to load SQL file: $filename");
    }
    return preg_replace('/%s/', '?', trim($query)) ?? trim($query);
}

function query(string $filename, array $params = []): array
{
    $stmt = db()->prepare(sql($filename));
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function queryOne(string $filename, array $params = []): ?array
{
    $stmt = db()->prepare(sql($filename));
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/templates/' . $template . '.php';
}

function requireLogin(): void
{
    if (!isset($_SESSION['login_id'])) {
        redirect('/login');
    }
}

function requireAdmin(): void
{
    requireLogin();
    if ($_SESSION['login_id'] !== ADMIN_LOGIN_ID) {
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}

function requireUserAccess(int $userId): void
{
    requireLogin();
    if ($_SESSION['login_id'] !== ADMIN_LOGIN_ID && (int)($_SESSION['user_id'] ?? 0) !== $userId) {
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}

function normalizeLoginId(string $raw): ?string
{
    $loginId = trim($raw);
    if ($loginId === ADMIN_LOGIN_ID) {
        return $loginId;
    }
    if (!preg_match('/^[1-9][0-9]*$/', $loginId)) {
        return null;
    }
    $number = filter_var($loginId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $number === false ? null : (string)$number;
}

function verifyPassword(string $password, string $hash): bool
{
    if (str_starts_with($hash, '$')) {
        return password_verify($password, $hash);
    }
    // Werkzeug formats: pbkdf2:sha256:iterations$salt$digest
    // and scrypt:N:r:p$salt$digest
    $parts = explode('$', $hash);
    if (count($parts) !== 3) {
        return false;
    }
    $meta = explode(':', $parts[0]);
    if ($meta[0] === 'pbkdf2' && isset($meta[1], $meta[2])) {
        $algorithm = $meta[1];
        $iterations = (int)$meta[2];
        $digest = hash_pbkdf2($algorithm, $password, $parts[1], $iterations, 0, true);
        return ctype_xdigit($parts[2]) && hash_equals(strtolower($parts[2]), bin2hex($digest));
    }
    if ($meta[0] === 'scrypt' && count($meta) === 4) {
        $n = (int)$meta[1];
        $r = (int)$meta[2];
        $p = (int)$meta[3];
        if ($n < 2 || $r < 1 || $p < 1 || !preg_match('/^[a-f0-9]{128}$/i', $parts[2])) {
            return false;
        }
        $script = <<<'PY'
import hashlib
import json
import sys

payload = json.loads(sys.stdin.read())
actual = hashlib.scrypt(
    payload["password"].encode("utf-8"),
    salt=payload["salt"].encode("utf-8"),
    n=payload["n"],
    r=payload["r"],
    p=payload["p"],
    dklen=64,
    maxmem=128 * 1024 * 1024,
)
sys.stdout.write(actual.hex())
PY;
        $process = proc_open(
            ['python3', '-c', $script],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start password hash verification process.');
        }
        $payload = json_encode([
            'password' => $password,
            'salt' => $parts[1],
            'n' => $n,
            'r' => $r,
            'p' => $p,
        ], JSON_UNESCAPED_SLASHES);
        if ($payload === false || fwrite($pipes[0], $payload) !== strlen($payload)) {
            fclose($pipes[0]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
            throw new RuntimeException('Unable to pass password data to hash verification process.');
        }
        fclose($pipes[0]);
        $actual = trim((string)stream_get_contents($pipes[1]));
        $processError = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0 || !preg_match('/^[a-f0-9]{128}$/i', $actual)) {
            throw new RuntimeException('Password hash verification failed: ' . trim($processError));
        }
        return hash_equals(strtolower($parts[2]), strtolower($actual));
    }
    return false;
}

function formatTime(mixed $value): ?string
{
    if ($value === null) {
        return null;
    }
    $text = trim((string)$value);
    return $text === '' ? null : substr($text, 0, 5);
}

function normalizeReportRow(array $row): array
{
    $row['bedtime_hm'] = formatTime($row['bedtime'] ?? null);
    $row['wake_up_hm'] = formatTime($row['wake_up'] ?? null);
    return $row;
}

function getUserProfile(int $userId): ?array
{
    $rows = query('user_info.sql', [$userId]);
    if (!$rows) {
        return null;
    }
    $profile = [
        'user_id' => (int)$rows[0]['user_id'],
        'user_name' => $rows[0]['user_name'],
        'support_category_name' => $rows[0]['support_category_name'],
        'support_category_short' => $rows[0]['support_category_short'],
        'disabilities' => [],
    ];
    foreach ($rows as $row) {
        if ($row['disability_type_name'] !== null) {
            $profile['disabilities'][] = [
                'is_primary' => (bool)$row['is_primary'],
                'disability_type_name' => $row['disability_type_name'],
                'certificate_type' => $row['certificate_type'],
                'grade_name' => $row['grade_name'],
            ];
        }
    }
    return $profile;
}

function parseOptionalFloat(string $raw, string $label, float $min, float $max, array &$errors): ?float
{
    $raw = trim($raw);
    if ($raw === '') return null;
    if (!is_numeric($raw)) {
        $errors[] = "{$label}は数値で入力してください。";
        return null;
    }
    $value = (float)$raw;
    if ($value < $min || $value > $max) {
        $errors[] = "{$label}は {$min}〜{$max} の範囲で入力してください。";
        return null;
    }
    return round($value, 1);
}

function parseOptionalInt(string $raw, string $label, int $min, int $max, array &$errors): ?int
{
    $raw = trim($raw);
    if ($raw === '') return null;
    if (!preg_match('/^-?[0-9]+$/', $raw)) {
        $errors[] = "{$label}は整数で入力してください。";
        return null;
    }
    $value = (int)$raw;
    if ($value < $min || $value > $max) {
        $errors[] = "{$label}は {$min}〜{$max} の範囲で入力してください。";
        return null;
    }
    return $value;
}

function parseRequiredInt(string $raw, string $label, int $min, int $max, array &$errors): ?int
{
    $raw = trim($raw);
    if (!preg_match('/^-?[0-9]+$/', $raw)) {
        $errors[] = "{$label}を選択してください。";
        return null;
    }
    $value = (int)$raw;
    if ($value < $min || $value > $max) {
        $errors[] = "{$label}は {$min}〜{$max} の範囲で選択してください。";
        return null;
    }
    return $value;
}

function parseOptionalTime(string $raw, string $label, array &$errors): ?string
{
    $raw = trim($raw);
    if ($raw === '') return null;
    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $raw)) {
        $errors[] = "{$label}は HH:MM 形式で入力してください。";
        return null;
    }
    return substr($raw, 0, 5);
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

if ($path === '/login' && $method === 'POST') {
    $loginIdValue = trim($_POST['login_id'] ?? '');
    $loginId = normalizeLoginId($loginIdValue);
    $password = (string)($_POST['password'] ?? '');
    $account = $loginId === null ? null : queryOne('auth_lookup.sql', [$loginId]);
    $passwordValid = $account && verifyPassword($password, $account['password_hash']);
    if ($passwordValid) {
        session_unset();
        session_regenerate_id(true);
        $_SESSION['login_id'] = $account['login_id'];
        if ($account['user_id'] !== null) {
            $_SESSION['user_id'] = (int)$account['user_id'];
        }
        redirect('/');
    }
    render('login', ['error' => 'IDまたはパスワードが違います。', 'login_id' => $loginIdValue]);
    exit;
}
if ($path === '/login') {
    render('login', ['error' => null, 'login_id' => '']);
    exit;
}
if ($path === '/logout' && $method === 'POST') {
    session_unset();
    session_destroy();
    redirect('/login');
}

if (str_starts_with($path, '/static/')) {
    $file = __DIR__ . $path;
    $real = realpath($file);
    if ($real === false || !str_starts_with($real, __DIR__ . '/static/')) {
        http_response_code(404);
        echo '404 Not Found';
        exit;
    }
    $extension = pathinfo($real, PATHINFO_EXTENSION);
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'svg' => 'image/svg+xml'];
    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    readfile($real);
    exit;
}

requireLogin();

if ($path === '/') {
    if ($_SESSION['login_id'] !== ADMIN_LOGIN_ID) {
        redirect('/user/' . (int)$_SESSION['user_id']);
    }
    $rows = array_map('normalizeReportRow', query('list_reports.sql'));
    $usersWithoutReports = query('users_without_reports.sql');
    render('index', ['rows' => $rows, 'users_without_reports' => $usersWithoutReports]);
    exit;
}

if (preg_match('#^/user/([0-9]+)$#', $path, $m)) {
    $userId = (int)$m[1];
    requireUserAccess($userId);
    $user = getUserProfile($userId);
    if (!$user) { http_response_code(404); echo '404 Not Found'; exit; }
    $reports = array_map('normalizeReportRow', query('user_reports.sql', [$userId]));
    render('user_detail', ['user' => $user, 'reports' => $reports]);
    exit;
}

if (preg_match('#^/user/([0-9]+)/new$#', $path, $m)) {
    $userId = (int)$m[1];
    requireUserAccess($userId);
    $user = getUserProfile($userId);
    if (!$user) { http_response_code(404); echo '404 Not Found'; exit; }
    $today = date('Y-m-d');
    $form = [
        'report_date' => $today,
        'recorded_time' => date('H:i'),
        'body_temp_c' => '', 'bp_systolic' => '', 'bp_diastolic' => '',
        'pulse_bpm' => '', 'spo2_pct' => '', 'condition_score' => '3',
        'mood_score' => '3', 'meal_intake_staple' => '10',
        'meal_intake_main' => '10', 'bedtime' => '', 'wake_up' => '', 'memo' => '',
    ];
    $errors = [];
    if ($method === 'POST') {
        foreach (array_keys($form) as $key) {
            $form[$key] = trim((string)($_POST[$key] ?? ''));
        }
        $parsedDate = null;
        $dateParts = DateTime::createFromFormat('!Y-m-d', $form['report_date']);
        if (!$dateParts || $dateParts->format('Y-m-d') !== $form['report_date']) {
            $errors[] = '報告日の日付形式が正しくありません。';
        } else {
            $parsedDate = $dateParts->format('Y-m-d');
        }
        $recordedAt = null;
        if ($parsedDate !== null) {
            $timeText = $form['recorded_time'] ?: date('H:i');
            if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $timeText)) {
                $errors[] = '記録時刻は HH:MM 形式で入力してください。';
            } else {
                $recordedAt = $parsedDate . ' ' . $timeText . ':00';
            }
        }
        $bodyTemp = parseOptionalFloat($form['body_temp_c'], '体温', 30, 45, $errors);
        $bpSys = parseOptionalInt($form['bp_systolic'], '収縮期血圧', 50, 300, $errors);
        $bpDia = parseOptionalInt($form['bp_diastolic'], '拡張期血圧', 30, 200, $errors);
        $pulse = parseOptionalInt($form['pulse_bpm'], '脈拍', 20, 250, $errors);
        $spo2 = parseOptionalInt($form['spo2_pct'], 'SpO2', 50, 100, $errors);
        $condition = parseRequiredInt($form['condition_score'], '体調（5段階）', 1, 5, $errors);
        $mood = parseRequiredInt($form['mood_score'], '気分（5段階）', 1, 5, $errors);
        $staple = parseRequiredInt($form['meal_intake_staple'], '主食摂取量（0〜10）', 0, 10, $errors);
        $main = parseRequiredInt($form['meal_intake_main'], '主菜摂取量（0〜10）', 0, 10, $errors);
        $bedtime = parseOptionalTime($form['bedtime'], '就寝時刻', $errors);
        $wakeup = parseOptionalTime($form['wake_up'], '起床時刻', $errors);
        if (!$errors) {
            $stmt = db()->prepare(sql('insert_report.sql'));
            $stmt->execute([
                $userId, $parsedDate, $recordedAt, $bodyTemp, $bpSys, $bpDia, $pulse,
                $spo2, $condition, $mood, $staple, $main, $bedtime, $wakeup,
                $form['memo'] === '' ? null : $form['memo'],
            ]);
            redirect('/user/' . $userId);
        }
    }
    render('report_form', ['user' => $user, 'form' => $form, 'errors' => $errors]);
    exit;
}

if ($path === '/admin/users') {
    requireAdmin();
    $users = query('admin_users.sql');
    $messages = [
        'user-created' => ['利用者を登録しました。', 'success'],
        'user-updated' => ['利用者情報を更新しました。', 'success'],
        'user-deleted' => ['利用者を削除しました。', 'success'],
        'user-delete-blocked' => ['障害情報または日報が紐付いているため削除できません。', 'error'],
        'disability-saved' => ['障害情報を保存しました。', 'success'],
        'disability-deleted' => ['障害情報を削除しました。', 'success'],
    ];
    [$statusMessage, $statusType] = $messages[$_GET['status'] ?? ''] ?? [null, null];
    render('admin_users', ['users' => $users, 'status_message' => $statusMessage, 'status_type' => $statusType]);
    exit;
}

if ($path === '/admin/users/new') {
    requireAdmin();
    $categories = query('admin_support_categories.sql');
    $form = ['user_id' => '', 'user_name' => '', 'support_category_id' => ''];
    $errors = [];
    if ($method === 'POST') {
        $form = [
            'user_id' => trim((string)($_POST['user_id'] ?? '')),
            'user_name' => trim((string)($_POST['user_name'] ?? '')),
            'support_category_id' => trim((string)($_POST['support_category_id'] ?? '')),
        ];
        $userId = filter_var($form['user_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($userId === false) $errors[] = '利用者IDは1以上の整数で入力してください。';
        if ($form['user_name'] === '') $errors[] = '氏名を入力してください。';
        elseif (mb_strlen($form['user_name']) > 100) $errors[] = '氏名は100文字以内で入力してください。';
        $categoryId = filter_var($form['support_category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $categoryIds = array_map(fn($row) => (int)$row['support_category_id'], $categories);
        if ($categoryId === false) $errors[] = '支援区分を選択してください。';
        elseif (!in_array((int)$categoryId, $categoryIds, true)) $errors[] = '選択した支援区分が見つかりません。';
        if (!$errors) {
            try {
                $stmt = db()->prepare(sql('admin_insert_user.sql'));
                $stmt->execute([(int)$userId, $form['user_name'], (int)$categoryId]);
                redirect('/admin/users?status=user-created');
            } catch (PDOException $e) {
                if ($e->getCode() === '23505') $errors[] = 'この利用者IDは既に登録されています。';
                else throw $e;
            }
        }
    }
    render('admin_user_form', ['user' => null, 'categories' => $categories, 'form' => $form, 'errors' => $errors, 'status_message' => null, 'status_type' => null, 'disabilities' => []]);
    exit;
}

if (preg_match('#^/admin/users/([0-9]+)/edit$#', $path, $m)) {
    requireAdmin();
    $userId = (int)$m[1];
    $user = queryOne('admin_user.sql', [$userId]);
    if (!$user) { http_response_code(404); echo '404 Not Found'; exit; }
    $categories = query('admin_support_categories.sql');
    $disabilities = query('admin_user_disabilities.sql', [$userId]);
    $form = [
        'user_id' => (string)$user['user_id'],
        'user_name' => $user['user_name'],
        'support_category_id' => (string)$user['support_category_id'],
    ];
    $errors = [];
    if ($method === 'POST') {
        $form['user_name'] = trim((string)($_POST['user_name'] ?? ''));
        $form['support_category_id'] = trim((string)($_POST['support_category_id'] ?? ''));
        if ($form['user_name'] === '') $errors[] = '氏名を入力してください。';
        elseif (mb_strlen($form['user_name']) > 100) $errors[] = '氏名は100文字以内で入力してください。';
        $categoryId = filter_var($form['support_category_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $categoryIds = array_map(fn($row) => (int)$row['support_category_id'], $categories);
        if ($categoryId === false || !in_array((int)$categoryId, $categoryIds, true)) {
            $errors[] = '選択した支援区分が見つかりません。';
        }
        if (!$errors) {
            $stmt = db()->prepare(sql('admin_update_user.sql'));
            $stmt->execute([$form['user_name'], (int)$categoryId, $userId]);
            redirect("/admin/users/$userId/edit?status=user-updated");
        }
    }
    $messages = ['user-updated' => ['利用者情報を更新しました。', 'success'], 'disability-saved' => ['障害情報を保存しました。', 'success'], 'disability-deleted' => ['障害情報を削除しました。', 'success']];
    [$statusMessage, $statusType] = $messages[$_GET['status'] ?? ''] ?? [null, null];
    render('admin_user_form', ['user' => $user, 'categories' => $categories, 'form' => $form, 'errors' => $errors, 'disabilities' => $disabilities, 'status_message' => $statusMessage, 'status_type' => $statusType]);
    exit;
}

if (preg_match('#^/admin/users/([0-9]+)/delete$#', $path, $m) && $method === 'POST') {
    requireAdmin();
    $userId = (int)$m[1];
    try {
        $stmt = db()->prepare(sql('admin_delete_user.sql'));
        $stmt->execute([$userId]);
        $status = $stmt->rowCount() === 0 ? null : 'user-deleted';
        if ($status === null) { http_response_code(404); echo '404 Not Found'; exit; }
    } catch (PDOException $e) {
        if ($e->getCode() === '23503') $status = 'user-delete-blocked';
        else throw $e;
    }
    redirect('/admin/users?status=' . $status);
}

$isDisabilityNew = preg_match('#^/admin/users/([0-9]+)/disabilities/new$#', $path, $newMatch) === 1;
$isDisabilityEdit = preg_match('#^/admin/users/([0-9]+)/disabilities/([0-9]+)/edit$#', $path, $editMatch) === 1;
if ($isDisabilityNew || $isDisabilityEdit) {
    requireAdmin();
    $match = $isDisabilityNew ? $newMatch : $editMatch;
    $userId = (int)$match[1];
    $disabilityId = $isDisabilityNew ? null : (int)$match[2];
    $user = queryOne('admin_user.sql', [$userId]);
    if (!$user) { http_response_code(404); echo '404 Not Found'; exit; }
    $options = query('admin_disability_options.sql');
    $disability = null;
    if ($disabilityId !== null) {
        $disability = queryOne('admin_disability.sql', [$disabilityId, $userId]);
        if (!$disability) { http_response_code(404); echo '404 Not Found'; exit; }
    }
    $form = $disability
        ? ['user_disability_id' => (string)$disability['user_disability_id'], 'option' => $disability['disability_type_id'] . ':' . $disability['grade_id'], 'is_primary' => (bool)$disability['is_primary']]
        : ['user_disability_id' => '', 'option' => '', 'is_primary' => false];
    $errors = [];
    if ($method === 'POST') {
        $form = [
            'user_disability_id' => $disabilityId === null ? trim((string)($_POST['user_disability_id'] ?? '')) : (string)$disabilityId,
            'option' => trim((string)($_POST['option'] ?? '')),
            'is_primary' => isset($_POST['is_primary']),
        ];
        $recordId = $disabilityId ?? filter_var($form['user_disability_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($disabilityId === null && $recordId === false) $errors[] = '障害情報IDは1以上の整数で入力してください。';
        $selected = null;
        foreach ($options as $option) {
            if ($form['option'] === $option['disability_type_id'] . ':' . $option['grade_id']) {
                $selected = $option;
                break;
            }
        }
        if (!$selected) $errors[] = '障害種別と等級を選択してください。';
        if (!$errors) {
            try {
                if ($disabilityId === null) {
                    $stmt = db()->prepare(sql('admin_insert_disability.sql'));
                    $stmt->execute([(int)$recordId, $userId, (int)$selected['disability_type_id'], (int)$selected['grade_id'], $form['is_primary']]);
                } else {
                    $stmt = db()->prepare(sql('admin_update_disability.sql'));
                    $stmt->execute([(int)$selected['disability_type_id'], (int)$selected['grade_id'], $form['is_primary'], $disabilityId, $userId]);
                }
                redirect("/admin/users/$userId/edit?status=disability-saved");
            } catch (PDOException $e) {
                if ($e->getCode() === '23505') $errors[] = '障害情報ID、または同じ利用者の障害種別が既に登録されています。';
                elseif ($e->getCode() === '23503') $errors[] = '選択した障害種別と等級を保存できませんでした。';
                else throw $e;
            }
        }
    }
    render('admin_disability_form', ['user' => $user, 'disability' => $disability, 'options' => $options, 'form' => $form, 'errors' => $errors, 'status_message' => null, 'status_type' => null]);
    exit;
}

if (preg_match('#^/admin/users/([0-9]+)/disabilities/([0-9]+)/delete$#', $path, $m) && $method === 'POST') {
    requireAdmin();
    $userId = (int)$m[1];
    $disabilityId = (int)$m[2];
    $stmt = db()->prepare(sql('admin_delete_disability.sql'));
    $stmt->execute([$disabilityId, $userId]);
    if ($stmt->rowCount() === 0) { http_response_code(404); echo '404 Not Found'; exit; }
    redirect("/admin/users/$userId/edit?status=disability-deleted");
}

http_response_code(404);
echo '404 Not Found';
