<!DOCTYPE html>
<html lang="ja">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $user ? '利用者編集' : '利用者追加' ?></title><link rel="stylesheet" href="/static/auth.css">
<style>body{font-family:sans-serif;margin:20px;background:#f6f7f9}.container{max-width:900px;margin:auto}.card{background:#fff;border:1px solid #d8dee4;border-radius:10px;padding:18px;margin-bottom:16px}.field{margin-bottom:14px}label{display:block;font-weight:bold;margin-bottom:5px}input,select{box-sizing:border-box;width:100%;max-width:480px;padding:9px;border:1px solid #cbd5e1;border-radius:6px}.button{display:inline-block;padding:9px 14px;border:0;border-radius:6px;background:#0b57d0;color:#fff;text-decoration:none}.secondary{background:#fff;color:#334155;border:1px solid #cbd5e1}.delete{background:#b42318}.error-box{background:#fef3f2;border:1px solid #fecdca;border-radius:6px;color:#b42318;padding:10px 14px}.actions{display:flex;gap:12px;align-items:center}.inline{display:inline}table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #e5e7eb;padding:9px;text-align:left}</style>
</head><body>
<?php require __DIR__ . '/_session_nav.php' ?>
<main class="container"><nav class="actions"><a href="/admin/users">← 利用者管理</a><?php if ($user): ?><a href="/user/<?= e($user['user_id']) ?>">日報カードを表示</a><?php endif ?></nav>
<h1><?= $user ? '利用者情報の編集' : '利用者の追加' ?></h1>
<?php if ($status_message): ?><p class="error-box" style="background:#ecfdf3;border-color:#abefc6;color:#067647"><?= e($status_message) ?></p><?php endif ?>
<?php if ($errors): ?><div class="error-box"><strong>入力内容を確認してください。</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
<form class="card" method="post">
<?php if (!$user) { ?><div class="field"><label for="user_id">利用者ID</label><input id="user_id" name="user_id" type="number" min="1" value="<?= e($form['user_id']) ?>" required></div><?php } else { ?><p><strong>利用者ID：</strong><?= e($user['user_id']) ?></p><?php } ?>
<div class="field"><label for="user_name">氏名</label><input id="user_name" name="user_name" type="text" maxlength="100" value="<?= e($form['user_name']) ?>" required></div>
<div class="field"><label for="support_category_id">障害支援区分</label><select id="support_category_id" name="support_category_id" required><option value="">選択してください</option><?php foreach ($categories as $category): ?><option value="<?= e($category['support_category_id']) ?>" <?= (string)$category['support_category_id'] === $form['support_category_id'] ? 'selected' : '' ?>><?= e($category['category_name']) ?></option><?php endforeach ?></select></div>
<div class="actions"><button class="button" type="submit">保存</button><a class="button secondary" href="/admin/users">キャンセル</a></div>
</form>
<?php if ($user): ?><section class="card"><div class="actions"><h2>障害情報</h2><a class="button" href="/admin/users/<?= e($user['user_id']) ?>/disabilities/new">＋ 障害情報を追加</a></div><table><thead><tr><th>ID</th><th>障害種別</th><th>等級</th><th>主/副</th><th>操作</th></tr></thead><tbody>
<?php if (!$disabilities): ?><tr><td colspan="5">障害情報は登録されていません。</td></tr><?php endif ?>
<?php foreach ($disabilities as $item): ?><tr><td><?= e($item['user_disability_id']) ?></td><td><?= e($item['type_name']) ?>（<?= e($item['certificate_type']) ?>）</td><td><?= e($item['grade_name']) ?></td><td><?= $item['is_primary'] ? '主' : '副' ?></td><td class="actions"><a href="/admin/users/<?= e($user['user_id']) ?>/disabilities/<?= e($item['user_disability_id']) ?>/edit">編集</a><form class="inline" method="post" action="/admin/users/<?= e($user['user_id']) ?>/disabilities/<?= e($item['user_disability_id']) ?>/delete" onsubmit="return confirm('この障害情報を削除しますか？');"><button class="button delete" type="submit">削除</button></form></td></tr><?php endforeach ?>
</tbody></table></section><?php endif ?>
</main></body></html>
