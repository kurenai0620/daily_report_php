<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>日報一覧</title>
  <link rel="stylesheet" href="/static/index.css">
  <link rel="stylesheet" href="/static/auth.css">
</head>
<body>
  <?php require __DIR__ . '/_session_nav.php' ?>
  <p><a class="user-link" href="/admin/users">利用者・障害情報管理</a></p>
  <h1>日報一覧</h1>
  <h2>日報未登録の利用者</h2>
  <table><thead><tr><th>氏名</th><th>操作</th></tr></thead><tbody>
  <?php if (!$users_without_reports): ?><tr><td colspan="2">日報未登録の利用者はいません</td></tr><?php endif ?>
  <?php foreach ($users_without_reports as $user): ?>
    <tr><td><?= e($user['user_name']) ?></td><td><a class="add-report-link" href="/user/<?= e($user['user_id']) ?>/new">日報を追加</a></td></tr>
  <?php endforeach ?>
  </tbody></table>
  <h2>登録済み日報</h2>
  <table><thead><tr><th>氏名</th><th>報告日</th><th>記録日時</th><th>体温(℃)</th><th>収縮期血圧</th><th>拡張期血圧</th><th>脈拍</th><th>SpO2(%)</th><th>体調</th><th>気分</th><th>主食</th><th>主菜</th><th>就寝</th><th>起床</th><th>メモ</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="15">データがありません</td></tr><?php endif ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a class="user-link" href="/user/<?= e($r['user_id']) ?>"><?= e($r['user_name']) ?></a></td>
      <td><?= e($r['report_date']) ?></td><td><?= e($r['recorded_at']) ?></td>
      <td><?= $r['body_temp_c'] !== null ? e($r['body_temp_c']) : '-' ?></td>
      <td><?= $r['bp_systolic'] !== null ? e($r['bp_systolic']) : '-' ?></td>
      <td><?= $r['bp_diastolic'] !== null ? e($r['bp_diastolic']) : '-' ?></td>
      <td><?= $r['pulse_bpm'] !== null ? e($r['pulse_bpm']) : '-' ?></td>
      <td><?= $r['spo2_pct'] !== null ? e($r['spo2_pct']) : '-' ?></td>
      <td><?= e($r['condition_score']) ?></td><td><?= e($r['mood_score']) ?></td>
      <td><?= e($r['meal_intake_staple']) ?></td><td><?= e($r['meal_intake_main']) ?></td>
      <td><?= e($r['bedtime_hm'] ?: '-') ?></td><td><?= e($r['wake_up_hm'] ?: '-') ?></td>
      <td><?= e($r['memo'] ?? '') ?></td>
    </tr>
  <?php endforeach ?>
  </tbody></table>
</body>
</html>
