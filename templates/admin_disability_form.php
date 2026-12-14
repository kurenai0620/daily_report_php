<!DOCTYPE html>
<html lang="ja">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $disability ? '障害情報編集' : '障害情報追加' ?></title><link rel="stylesheet" href="/static/auth.css">
<style>body{font-family:sans-serif;margin:20px;background:#f6f7f9}.container{max-width:720px;margin:auto}.card{background:#fff;border:1px solid #d8dee4;border-radius:10px;padding:18px}.field{margin-bottom:14px}label{display:block;font-weight:bold;margin-bottom:5px}input[type=number],select{box-sizing:border-box;width:100%;padding:9px;border:1px solid #cbd5e1;border-radius:6px}.checkbox{display:flex;gap:8px;align-items:center}.checkbox input,.checkbox label{width:auto}.button{display:inline-block;padding:9px 14px;border:0;border-radius:6px;background:#0b57d0;color:#fff;text-decoration:none}.secondary{background:#fff;color:#334155;border:1px solid #cbd5e1}.error-box{background:#fef3f2;border:1px solid #fecdca;border-radius:6px;color:#b42318;padding:10px 14px}.actions{display:flex;gap:12px}</style>
</head><body>
<?php require __DIR__ . '/_session_nav.php' ?>
<main class="container"><p><a href="/admin/users/<?= e($user['user_id']) ?>/edit">← <?= e($user['user_name']) ?>さんの編集へ戻る</a></p><h1><?= $disability ? '障害情報の編集' : '障害情報の追加' ?></h1>
<?php if ($errors): ?><div class="error-box"><strong>入力内容を確認してください。</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
<form class="card" method="post">
<?php if (!$disability) { ?><div class="field"><label for="user_disability_id">障害情報ID</label><input id="user_disability_id" name="user_disability_id" type="number" min="1" value="<?= e($form['user_disability_id']) ?>" required></div><?php } else { ?><p><strong>障害情報ID：</strong><?= e($disability['user_disability_id']) ?></p><?php } ?>
<div class="field"><label for="option">障害種別・等級</label><select id="option" name="option" required><option value="">選択してください</option>
<?php foreach ($options as $option) { $value = $option['disability_type_id'] . ':' . $option['grade_id']; ?>
<option value="<?= e($value) ?>" <?= $form['option'] === $value ? 'selected' : '' ?>><?= e($option['type_name']) ?>（<?= e($option['certificate_type']) ?>）- <?= e($option['grade_name']) ?></option>
<?php } ?>
</select></div>
<div class="field checkbox"><input id="is_primary" name="is_primary" type="checkbox" <?= $form['is_primary'] ? 'checked' : '' ?>><label for="is_primary">主たる障害として登録</label></div>
<div class="actions"><button class="button" type="submit">保存</button><a class="button secondary" href="/admin/users/<?= e($user['user_id']) ?>/edit">キャンセル</a></div>
</form></main></body></html>
