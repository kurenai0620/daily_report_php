<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8"><title><?= e($user['user_name']) ?> さんの新規日報登録</title>
  <link rel="stylesheet" href="/static/auth.css">
  <style>
    body{font-family:sans-serif;margin:20px;background:#f6f7f9;color:#222}.container{max-width:780px}.top-nav{display:flex;gap:16px;margin-bottom:14px}.top-nav a,.back-link{color:#0b57d0;text-decoration:none}.card{background:#fff;border:1px solid #d8dee4;border-radius:10px;padding:18px 20px;margin-bottom:16px}.grid-2,.grid-3{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}.grid-3{grid-template-columns:repeat(auto-fit,minmax(130px,1fr))}.field{margin-bottom:12px}.field label.lbl{display:block;font-size:13px;font-weight:bold;margin-bottom:4px}.field input,.field textarea{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px}.badge,.chip{display:inline-block;padding:3px 9px;border-radius:999px;background:#e8eef8;font-size:12px}.chip.primary{border:1px solid #2563eb;background:#eff6ff}.error-box{background:#fef2f2;border:1px solid #fca5a5;color:#991b1b;border-radius:8px;padding:12px}.scale-group{display:flex;flex-wrap:wrap;gap:6px}.scale-option input{display:none}.scale-option span{display:inline-block;min-width:34px;text-align:center;padding:6px 9px;border:1px solid #cbd5e1;border-radius:6px}.scale-option input:checked+span{background:#0b57d0;color:#fff}.actions{display:flex;gap:12px;justify-content:flex-end}.btn-submit{background:#0b57d0;color:#fff;border:none;border-radius:8px;padding:10px 20px}.btn-cancel{border:1px solid #cbd5e1;border-radius:8px;padding:10px 16px;color:#334155;text-decoration:none}
  </style>
</head>
<body>
<div class="container">
<?php require __DIR__ . '/_session_nav.php' ?>
<div class="top-nav"><a href="/">← 日報一覧</a><a href="/user/<?= e($user['user_id']) ?>">← <?= e($user['user_name']) ?> さんのカード画面へ戻る</a></div>
<div class="card"><h1><?= e($user['user_name']) ?> さんの新規日報</h1><span class="badge">障害支援区分：<?= e($user['support_category_name']) ?></span>
<div><?php foreach ($user['disabilities'] as $d): ?><span class="chip <?= $d['is_primary'] ? 'primary' : '' ?>"><?= $d['is_primary'] ? '【主】' : '【副】' ?><?= e($d['disability_type_name']) ?>（<?= e($d['certificate_type']) ?>：<?= e($d['grade_name']) ?>）</span><?php endforeach ?></div></div>
<?php if ($errors): ?><div class="error-box"><strong>入力内容を確認してください：</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul></div><?php endif ?>
<form class="card" method="post" action="/user/<?= e($user['user_id']) ?>/new">
  <h3>記録日時</h3><div class="grid-2">
    <div class="field"><label class="lbl" for="report_date">報告日</label><input type="date" id="report_date" name="report_date" value="<?= e($form['report_date']) ?>" required></div>
    <div class="field"><label class="lbl" for="recorded_time">記録時刻</label><input type="time" id="recorded_time" name="recorded_time" value="<?= e($form['recorded_time']) ?>" required></div>
  </div>
  <h3>バイタル</h3><div class="grid-3">
    <div class="field"><label class="lbl" for="body_temp_c">体温（℃）</label><input id="body_temp_c" name="body_temp_c" type="number" step="0.1" value="<?= e($form['body_temp_c']) ?>"></div>
    <div class="field"><label class="lbl" for="bp_systolic">収縮期血圧</label><input id="bp_systolic" name="bp_systolic" type="number" value="<?= e($form['bp_systolic']) ?>"></div>
    <div class="field"><label class="lbl" for="bp_diastolic">拡張期血圧</label><input id="bp_diastolic" name="bp_diastolic" type="number" value="<?= e($form['bp_diastolic']) ?>"></div>
    <div class="field"><label class="lbl" for="pulse_bpm">脈拍</label><input id="pulse_bpm" name="pulse_bpm" type="number" value="<?= e($form['pulse_bpm']) ?>"></div>
    <div class="field"><label class="lbl" for="spo2_pct">SpO2（%）</label><input id="spo2_pct" name="spo2_pct" type="number" value="<?= e($form['spo2_pct']) ?>"></div>
  </div>
  <?php foreach ([['condition_score','体調（5段階）'],['mood_score','気分（5段階）'],['meal_intake_staple','主食摂取量（0〜10）'],['meal_intake_main','主菜摂取量（0〜10）']] as [$key,$label]): ?>
    <div class="field"><label class="lbl"><?= e($label) ?></label><div class="scale-group">
    <?php $start = str_contains($key,'meal') ? 0 : 1; $end = str_contains($key,'meal') ? 10 : 5; for ($i=$start;$i<=$end;$i++): ?>
      <label class="scale-option"><input type="radio" name="<?= e($key) ?>" value="<?= $i ?>" <?= (string)$i === $form[$key] ? 'checked' : '' ?>><span><?= $i ?></span></label>
    <?php endfor ?>
    </div></div>
  <?php endforeach ?>
  <div class="grid-2">
    <div class="field"><label class="lbl" for="bedtime">就寝時刻</label><input id="bedtime" name="bedtime" type="time" value="<?= e($form['bedtime']) ?>"></div>
    <div class="field"><label class="lbl" for="wake_up">起床時刻</label><input id="wake_up" name="wake_up" type="time" value="<?= e($form['wake_up']) ?>"></div>
  </div>
  <div class="field"><label class="lbl" for="memo">メモ</label><textarea id="memo" name="memo"><?= e($form['memo']) ?></textarea></div>
  <div class="actions"><button class="btn-submit" type="submit">登録</button><a class="btn-cancel" href="/user/<?= e($user['user_id']) ?>">キャンセル</a></div>
</form>
</div>
</body></html>
