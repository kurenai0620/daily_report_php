<!DOCTYPE html>
<html lang="ja">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>利用者管理</title><link rel="stylesheet" href="/static/auth.css">
<style>body{font-family:sans-serif;margin:20px;background:#f6f7f9}.container{max-width:1000px;margin:auto}.card{background:#fff;border:1px solid #d8dee4;border-radius:10px;padding:18px}table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #e5e7eb;padding:10px;text-align:left}.actions{display:flex;gap:12px}.button{padding:8px 12px;border:0;border-radius:6px;background:#0b57d0;color:#fff;text-decoration:none}.delete{background:#b42318}.inline{display:inline}.message{padding:10px;border-radius:6px;background:#ecfdf3;color:#067647}.message.error{background:#fef3f2;color:#b42318}</style>
</head><body>
<?php require __DIR__ . '/_session_nav.php' ?>
<main class="container"><p><a href="/">← 日報一覧</a></p><h1>利用者・障害情報管理</h1>
<?php if ($status_message): ?><div class="message <?= $status_type === 'error' ? 'error' : '' ?>"><?= e($status_message) ?></div><?php endif ?>
<section class="card"><p><a class="button" href="/admin/users/new">＋ 利用者を追加</a></p><table><thead><tr><th>ID</th><th>氏名</th><th>障害支援区分</th><th>障害情報</th><th>操作</th></tr></thead><tbody>
<?php if (!$users): ?><tr><td colspan="5">利用者データがありません。</td></tr><?php endif ?>
<?php foreach ($users as $user): ?><tr><td><?= e($user['user_id']) ?></td><td><?= e($user['user_name']) ?></td><td><?= e($user['support_category_name']) ?></td><td><?= e($user['disability_count']) ?>件</td><td class="actions"><a href="/admin/users/<?= e($user['user_id']) ?>/edit">編集・障害情報</a><form class="inline" method="post" action="/admin/users/<?= e($user['user_id']) ?>/delete" onsubmit="return confirm('この利用者を削除しますか？');"><button class="button delete" type="submit">削除</button></form></td></tr><?php endforeach ?>
</tbody></table></section></main></body></html>
