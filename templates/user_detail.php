<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8"><title><?= e($user['user_name']) ?> さんの日報カード</title>
  <link rel="stylesheet" href="/static/auth.css">
  <style>
    body{font-family:sans-serif;margin:20px;background:#f6f7f9;color:#222}.profile-card,.report-card{background:#fff;border:1px solid #d8dee4;border-radius:10px;padding:16px 20px;margin-bottom:16px}.profile-top{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.badge{padding:3px 9px;border-radius:999px;background:#e8eef8;color:#174ea6;font-size:12px}.disability-list,.card-grid{display:flex;flex-wrap:wrap;gap:10px}.card-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr))}.disability-chip{border:1px solid #cbd5e1;border-radius:6px;padding:5px 10px}.disability-chip.primary{border-color:#2563eb;background:#eff6ff}.report-header{display:flex;justify-content:space-between;border-bottom:1px solid #eef2f6;padding-bottom:8px}.metrics{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin:10px 0}.metric-box{background:#f8fafc;border-radius:6px;padding:7px 9px}.metric-label{color:#555;font-size:11px;display:block}.memo-box{background:#fffdf5;border-left:3px solid #eab308;padding:8px 10px;white-space:pre-wrap}.back-link{display:inline-block;margin:0 14px 14px 0;color:#0b57d0}
  </style>
</head>
<body>
<?php require __DIR__ . '/_session_nav.php' ?>
<?php if ($_SESSION['login_id'] === 'Admin'): ?>
  <a class="back-link" href="/admin/users">利用者・障害情報管理</a><a class="back-link" href="/">← 日報一覧に戻る</a>
<?php endif ?>
<section class="profile-card">
  <div class="profile-top">
    <h1><?= e($user['user_name']) ?></h1><span class="badge">障害支援区分：<?= e($user['support_category_name']) ?></span>
    <a href="/user/<?= e($user['user_id']) ?>/new" style="margin-left:auto;background:#0b57d0;color:#fff;padding:8px 14px;border-radius:8px;text-decoration:none">＋ 新規日報を登録</a>
  </div>
  <div class="disability-list">
  <?php if (!$user['disabilities']): ?><div class="disability-chip">障害情報未登録</div><?php endif ?>
  <?php foreach ($user['disabilities'] as $d): ?>
    <div class="disability-chip <?= $d['is_primary'] ? 'primary' : '' ?>"><strong><?= $d['is_primary'] ? '【主】' : '【副】' ?></strong> <?= e($d['disability_type_name']) ?>（<?= e($d['certificate_type']) ?>：<?= e($d['grade_name']) ?>）</div>
  <?php endforeach ?>
  </div>
</section>
<section class="card-grid">
<?php if (!$reports): ?><p>この利用者の日報データはまだありません。</p><?php endif ?>
<?php foreach ($reports as $r): ?>
  <article class="report-card">
    <div class="report-header"><span>報告日：<?= e($r['report_date']) ?></span><span><?= e($r['recorded_at']) ?></span></div>
    <div class="metrics">
      <div class="metric-box"><span class="metric-label">体温</span><?= $r['body_temp_c'] !== null ? e($r['body_temp_c']) : '-' ?> ℃<br><span class="metric-label">SpO2</span><?= $r['spo2_pct'] !== null ? e($r['spo2_pct']) : '-' ?> %</div>
      <div class="metric-box"><span class="metric-label">血圧（収縮期 / 拡張期）/ 脈拍</span><?= $r['bp_systolic'] !== null ? e($r['bp_systolic']) : '-' ?> / <?= $r['bp_diastolic'] !== null ? e($r['bp_diastolic']) : '-' ?> （<?= $r['pulse_bpm'] !== null ? e($r['pulse_bpm']) : '-' ?>）</div>
      <div class="metric-box"><span class="metric-label">体調 / 気分（5段階）</span>体調 <?= e($r['condition_score']) ?> / 気分 <?= e($r['mood_score']) ?></div>
      <div class="metric-box"><span class="metric-label">食事摂取量（主食 / 主菜）</span>主食 <?= e($r['meal_intake_staple']) ?> / 主菜 <?= e($r['meal_intake_main']) ?></div>
    </div>
    <div class="metric-box"><span class="metric-label">就寝 / 起床</span><?= e($r['bedtime_hm'] ?: '-') ?> / <?= e($r['wake_up_hm'] ?: '-') ?></div>
    <?php if (!empty($r['memo'])): ?><div class="memo-box"><?= e($r['memo']) ?></div><?php endif ?>
  </article>
<?php endforeach ?>
</section>
</body></html>
