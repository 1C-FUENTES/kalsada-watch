<?php
// Step 6: Report Status timeline (Received -> Verified -> Repair in Progress -> Completed).
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/schema.php';
kw_ensure_schema($pdo);
date_default_timezone_set('Asia/Manila');

// Reports currently being repaired, oldest repair first
$queue = $pdo->query("SELECT * FROM reports WHERE status = 'In Progress' ORDER BY repair_started_at IS NULL, repair_started_at ASC, id ASC")->fetchAll();

// Any report can be opened with ?id=, otherwise show the first one in the queue
$current = null;
if (isset($_GET['id'])) {
    $one = $pdo->prepare('SELECT * FROM reports WHERE id = ?');
    $one->execute([(int) $_GET['id']]);
    $current = $one->fetch() ?: null;
}
$current = $current ?? ($queue[0] ?? null);

function kw_when(?string $value): string
{
    return $value ? date('M j, Y - g:i A', strtotime($value)) : '';
}

$steps = [];
if ($current) {
    $s = $current['status'];
    $order = ['Pending' => 0, 'Verified' => 1, 'In Progress' => 2, 'Completed' => 3, 'Rejected' => -1];
    $level = $order[$s] ?? 0;
    $rejected = $s === 'Rejected';

    $steps = [
        ['Report Received', kw_when($current['created_at']) ?: 'Natanggap', 'fa-inbox', true],
        $rejected
            ? ['Report Rejected', 'Invalid o duplicate na report', 'fa-ban', 'rejected']
            : ['Road Verified', $level >= 1 ? (kw_when($current['verified_at']) ?: 'Damaged road confirmed') : 'Naghihintay ng verification', 'fa-clipboard-check', $level >= 1],
        ['Repair in Progress', $level >= 2 ? ('Assigned: ' . ($current['assigned_agency'] ?: 'Agency') . ($current['repair_started_at'] ? ' - ' . kw_when($current['repair_started_at']) : '')) : 'Wala pang agency na naka-assign', 'fa-person-digging', $level >= 2],
        ['Completion', $level >= 3 ? (kw_when($current['completed_at']) ?: 'Tapos na ang repair') : 'Waiting for final update', 'fa-flag-checkered', $level >= 3],
    ];
    if ($rejected) { array_splice($steps, 2); }
}

// Which step is "active" (the current one, not yet done)
$activeIndex = null;
if ($current && $current['status'] !== 'Completed' && $current['status'] !== 'Rejected') {
    foreach ($steps as $i => $st) { if ($st[3] !== true) { $activeIndex = $i - 1; break; } }
}

$repairPage = is_file(__DIR__ . '/road_repair.php') ? 'road_repair.php' : 'edit_report.php';
$flash = ($_GET['msg'] ?? '') === 'assigned' ? 'Na-assign na sa agency. "Repair in Progress" na ang report na ito.' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kalsada Watch Mamburao - Report Status</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --bg-gradient: linear-gradient(135deg, #071927 0%, #0d2942 50%, #0a1f33 100%);
      --card-bg: rgba(15, 23, 42, 0.85); --card-border: rgba(56, 189, 248, 0.2);
      --primary-blue: #2563eb; --accent-cyan: #38bdf8; --text-main: #f8fafc; --text-muted: #94a3b8;
      --radius-lg: 20px; --radius-md: 12px;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
    body { min-height: 100vh; background: var(--bg-gradient); display: flex; justify-content: center; align-items: center; padding: 18px; color: var(--text-main); position: relative; overflow-x: hidden; }
    body::before { content: ''; position: absolute; width: 450px; height: 450px; background: radial-gradient(circle, rgba(37,99,235,.25) 0%, rgba(0,0,0,0) 70%); top: -100px; left: 50%; transform: translateX(-50%); pointer-events: none; }
    .card-container { width: 100%; max-width: 1100px; min-height: 560px; background: var(--card-bg); backdrop-filter: blur(16px); border: 1px solid var(--card-border); border-radius: var(--radius-lg); box-shadow: 0 20px 50px rgba(0,0,0,.5), 0 0 30px rgba(56,189,248,.1); padding: 28px 24px; position: relative; z-index: 1; overflow: hidden; }
    .card-container::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #2563eb, #38bdf8, #2563eb); }
    .screen-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid rgba(255,255,255,.08); }
    .btn-back { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); color: var(--text-main); width: 38px; height: 38px; border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; text-decoration: none; transition: all .2s; }
    .btn-back:hover { background: rgba(56,189,248,.15); border-color: var(--accent-cyan); color: var(--accent-cyan); }
    .header-title { font-size: 1.15rem; font-weight: 700; }
    .btn-dash { height: 38px; display: inline-flex; align-items: center; gap: 8px; padding: 0 14px; border-radius: 12px; background: #2563eb; color: white; text-decoration: none; font-weight: 800; font-size: .82rem; }
    .btn-dash:hover { background: #1d4ed8; }
    @media (max-width: 520px) { .btn-dash span { display: none; } }
    .step-badge { font-size: .72rem; font-weight: 700; background: rgba(56,189,248,.12); color: var(--accent-cyan); border: 1px solid rgba(56,189,248,.3); padding: 4px 10px; border-radius: 20px; }
    .flash { margin-bottom: 16px; padding: 10px 14px; border-radius: 10px; background: rgba(16,185,129,.12); border: 1px solid rgba(52,211,153,.35); color: #6ee7b7; font-size: .85rem; }
    .layout { display: grid; grid-template-columns: minmax(0, 1fr) 280px; gap: 22px; }
    .report-head { display: flex; gap: 14px; align-items: center; margin-bottom: 18px; }
    .report-head img, .report-head .nophoto { width: 92px; height: 70px; border-radius: 10px; object-fit: cover; border: 1px solid rgba(255,255,255,.12); flex: 0 0 auto; }
    .report-head .nophoto { display: grid; place-items: center; background: #1e293b; color: var(--text-muted); }
    .report-head h2 { font-size: 1.05rem; } .report-head p { color: var(--text-muted); font-size: .82rem; margin-top: 3px; }
    .code { font-family: Consolas, monospace; color: var(--accent-cyan); }
    .timeline-container { position: relative; padding-left: 28px; margin-bottom: 24px; }
    .timeline-container::before { content: ''; position: absolute; left: 13px; top: 12px; bottom: 20px; width: 3px; background: rgba(255,255,255,.12); }
    .timeline-item { display: flex; align-items: center; gap: 14px; min-height: 84px; position: relative; z-index: 1; }
    .timeline-dot { width: 42px; height: 42px; flex: 0 0 42px; border-radius: 50%; display: grid; place-items: center; background: #1e293b; border: 2px solid rgba(148,163,184,.35); color: #94a3b8; margin-left: -28px; }
    .timeline-item.completed .timeline-dot { background: #10b981; border-color: #34d399; color: #052e2b; }
    .timeline-item.active .timeline-dot { background: #2563eb; border-color: #38bdf8; color: white; box-shadow: 0 0 18px rgba(56,189,248,.35); }
    .timeline-item.rejected .timeline-dot { background: #dc2626; border-color: #f87171; color: white; }
    .timeline-content { display: flex; flex-direction: column; gap: 5px; }
    .timeline-content strong { font-size: 1rem; } .timeline-content span { color: var(--text-muted); font-size: .82rem; }
    .btn-primary { width: 100%; height: 48px; border: 0; border-radius: 10px; background: #2563eb; color: white; font-weight: 800; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }
    .btn-primary:hover { background: #1d4ed8; }
    .note { text-align: center; color: var(--text-muted); font-size: .85rem; padding: 12px; border: 1px dashed rgba(255,255,255,.15); border-radius: 10px; }
    .queue { background: rgba(30,41,59,.55); border: 1px solid rgba(148,163,184,.2); border-radius: 14px; overflow: hidden; align-self: start; }
    .queue h3 { font-size: .88rem; padding: 14px 16px; border-bottom: 1px solid rgba(255,255,255,.08); }
    .queue a { display: block; padding: 10px 16px; border-bottom: 1px solid rgba(255,255,255,.05); color: var(--text-main); text-decoration: none; font-size: .82rem; }
    .queue a:hover { background: rgba(56,189,248,.08); } .queue a.active { background: rgba(37,99,235,.25); border-left: 3px solid var(--accent-cyan); }
    .queue a span { display: block; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .queue .none { padding: 14px 16px; color: var(--text-muted); font-size: .82rem; }
    .empty { text-align: center; padding: 60px 20px; color: var(--text-muted); }
    .empty i { font-size: 36px; color: #34d399; margin-bottom: 12px; }
    @media (max-width: 860px) { .layout { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="card-container">
    <div class="screen-header">
      <a class="btn-back" href="verify_road.php" title="Go Back"><i class="fa-solid fa-arrow-left"></i></a>
      <div class="header-title"><span>Report Status</span></div>
      <div style="display:flex;align-items:center;gap:10px">
        <span class="step-badge"><?= count($queue) ?> in progress</span>
        <a class="btn-dash" href="dashboard.php" title="Bumalik sa Dashboard"><i class="fa-solid fa-chart-line"></i> <span>Dashboard</span></a>
      </div>
    </div>

    <?php if ($flash): ?><div class="flash"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($flash) ?></div><?php endif; ?>

    <div class="layout">
      <div>
      <?php if (!$current): ?>
        <div class="empty">
          <i class="fa-solid fa-road-circle-check"></i>
          <p><strong style="color:#f8fafc">Walang report na kasalukuyang inaayos.</strong><br>Lalabas dito ang mga report na na-verify at na-assign sa agency.</p>
        </div>
      <?php else:
          $photo = $current['photo_path'] ?? '';
          $photoOk = $photo !== '' && is_file(__DIR__ . '/' . $photo);
      ?>
        <div class="report-head">
          <?php if ($photoOk): ?><a href="<?= htmlspecialchars($photo) ?>" target="_blank"><img src="<?= htmlspecialchars($photo) ?>" alt="Litrato"></a><?php else: ?><div class="nophoto"><i class="fa-regular fa-image"></i></div><?php endif; ?>
          <div>
            <h2><?= htmlspecialchars($current['location']) ?></h2>
            <p><span class="code"><?= htmlspecialchars($current['report_code']) ?></span> &middot; Status: <strong style="color:#f8fafc"><?= htmlspecialchars($current['status']) ?></strong></p>
          </div>
        </div>

        <div class="timeline-container">
          <?php foreach ($steps as $i => [$title, $sub, $icon, $state]):
              $class = $state === 'rejected' ? 'rejected' : ($state === true ? 'completed' : '');
              if ($i === $activeIndex) { $class = 'active'; }
              $dotIcon = $class === 'completed' ? 'fa-check' : $icon;
          ?>
            <div class="timeline-item <?= $class ?>">
              <div class="timeline-dot"><i class="fa-solid <?= $dotIcon ?>"></i></div>
              <div class="timeline-content"><strong><?= htmlspecialchars($title) ?></strong><span><?= htmlspecialchars($sub) ?></span></div>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($current['status'] === 'In Progress'): ?>
          <a class="btn-primary" href="<?= $repairPage ?>?id=<?= (int) $current['id'] ?>">Continue to Road Repair <i class="fa-solid fa-arrow-right"></i></a>
        <?php elseif ($current['status'] === 'Pending'): ?>
          <a class="btn-primary" href="receive_report.php?id=<?= (int) $current['id'] ?>">Buksan sa New Reports <i class="fa-solid fa-arrow-right"></i></a>
        <?php elseif ($current['status'] === 'Verified'): ?>
          <a class="btn-primary" href="verify_road.php?id=<?= (int) $current['id'] ?>">I-verify at i-assign sa agency <i class="fa-solid fa-arrow-right"></i></a>
        <?php elseif ($current['status'] === 'Completed'): ?>
          <div class="note"><i class="fa-solid fa-circle-check" style="color:#34d399"></i> Tapos na ang repair ng kalsadang ito.</div>
        <?php else: ?>
          <div class="note">Na-reject ang report na ito.</div>
        <?php endif; ?>
      <?php endif; ?>
      </div>

      <aside class="queue">
        <h3><i class="fa-solid fa-person-digging"></i> Repair in Progress (<?= count($queue) ?>)</h3>
        <?php if (!$queue): ?><div class="none">Walang inaayos ngayon.</div><?php endif; ?>
        <?php foreach ($queue as $q): ?>
          <a href="report_status.php?id=<?= (int) $q['id'] ?>" class="<?= $current && (int) $q['id'] === (int) $current['id'] ? 'active' : '' ?>">
            <strong class="code"><?= htmlspecialchars($q['report_code']) ?></strong>
            <span><?= htmlspecialchars($q['location']) ?></span>
            <span><?= htmlspecialchars($q['assigned_agency'] ?: 'No agency') ?></span>
          </a>
        <?php endforeach; ?>
        <a href="dashboard.php" style="color:#38bdf8;font-weight:700"><i class="fa-solid fa-chart-line"></i> Bumalik sa Dashboard</a>
      </aside>
    </div>
  </div>
</body>
</html>
