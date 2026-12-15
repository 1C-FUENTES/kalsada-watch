<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';
$reports = $pdo->query('SELECT * FROM reports ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kalsada Watch - Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root { --navy:#102a43; --blue:#2563eb; --border:#dbe3ec; --muted:#64748b; --surface:#ffffff; }
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; overflow:hidden; background:#f3f6fa; font-family:"Segoe UI",sans-serif; color:#172b4d; }
    .shell { height:100vh; display:grid; grid-template-columns:232px minmax(0,1fr); }
    aside { background:var(--navy); color:white; padding:22px 14px; display:flex; flex-direction:column; }
    .brand { display:flex; align-items:center; gap:10px; padding:0 8px 18px; border-bottom:1px solid #244763; }
    .brand-icon { width:38px; height:38px; border-radius:6px; display:grid; place-items:center; background:var(--blue); }
    nav { display:flex; flex-direction:column; gap:6px; margin-top:18px; }
    nav a { height:44px; display:flex; align-items:center; gap:10px; padding:0 12px; border-radius:6px; color:#cbd5e1; text-decoration:none; font-weight:700; font-size:.86rem; }
    nav a.active, nav a:hover { background:var(--blue); color:white; }
    .logout { margin-top:auto; }
    main { min-width:0; padding:24px; overflow:auto; }
    .top { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
    .top h1 { margin:0; font-size:1.35rem; } .muted { color:var(--muted); font-size:.82rem; }
    .stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:16px; }
    .stat { background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:16px; }
    .stat strong { display:block; margin-top:6px; font-size:1.55rem; }
    .panel { background:var(--surface); border:1px solid var(--border); border-radius:8px; overflow:hidden; }
    .panel-head { display:flex; justify-content:space-between; align-items:center; padding:14px 16px; border-bottom:1px solid var(--border); }
    .btn { display:inline-flex; align-items:center; gap:8px; min-height:40px; padding:0 12px; border:0; border-radius:6px; background:var(--blue); color:white; text-decoration:none; font-weight:700; cursor:pointer; }
    .panel table { width:100%; table-layout:fixed; border-collapse:collapse; }
    th,td { text-align:left; padding:12px 16px; border-bottom:1px solid #eef2f6; vertical-align:middle; }
    th { color:var(--muted); font-size:.76rem; }
    th:nth-child(1), td:nth-child(1) { width:16%; }
    th:nth-child(2), td:nth-child(2) { width:26%; }
    th:nth-child(3), td:nth-child(3) { width:14%; }
    th:nth-child(4), td:nth-child(4) { width:24%; }
    th:nth-child(5), td:nth-child(5) { width:20%; }
    td { overflow-wrap:anywhere; }
    .status { display:inline-block; min-width:78px; text-align:center; border-radius:6px; padding:5px 8px; background:#eff6ff; color:#1d4ed8; font-size:.72rem; font-weight:800; }
    .status.in-progress { background:#fff7ed; color:#c2410c; }
    .status.completed { background:#ecfdf5; color:#15803d; }
    .status.rejected, .status.verified { background:#f1f5f9; color:#475569; }
    .actions { display:flex; justify-content:flex-start; gap:6px; }
    .actions a,.actions button { width:36px; height:36px; border:1px solid var(--border); background:white; color:#334155; border-radius:5px; display:inline-grid; place-items:center; padding:0; text-decoration:none; cursor:pointer; }
    .actions .danger { color:#dc2626; }
    .actions a:hover { border-color:#93c5fd; color:#2563eb; background:#eff6ff; }
    .actions button:hover { border-color:#fecaca; color:#b91c1c; background:#fef2f2; }
    .danger { color:#dc2626 !important; }
    @media(max-width:900px) { body{overflow:auto}.shell{grid-template-columns:180px minmax(0,1fr)} main{padding:14px}.stats{grid-template-columns:repeat(2,minmax(0,1fr))} }
    @media(max-width:620px) { .shell{grid-template-columns:1fr}.shell aside{height:auto}.logout{margin-top:12px}.stats{grid-template-columns:1fr}.top{align-items:flex-start}.panel{overflow:auto}table{min-width:720px} }
  </style>
</head>
<body>
<div class="shell">
  <aside>
    <div class="brand"><div class="brand-icon"><i class="fa-solid fa-road"></i></div><div><strong>Kalsada Watch</strong><br><small>Mamburao</small></div></div>
    <nav>
      <a class="active" href="dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
      <a href="reports.php"><i class="fa-solid fa-inbox"></i> Reports</a>
      <a href="receive_report.php"><i class="fa-solid fa-bell"></i> New Reports<?php $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Pending'")->fetchColumn(); if ($pendingCount): ?> <span style="margin-left:auto;background:#f59e0b;color:white;border-radius:999px;padding:1px 8px;font-size:.72rem"><?= $pendingCount ?></span><?php endif; ?></a>
      <a href="verify_road.php"><i class="fa-solid fa-clipboard-check"></i> Verify Road<?php $verifyCount = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Verified'")->fetchColumn(); if ($verifyCount): ?> <span style="margin-left:auto;background:#2563eb;color:white;border:1px solid #93c5fd;border-radius:999px;padding:1px 8px;font-size:.72rem"><?= $verifyCount ?></span><?php endif; ?></a>
      <a href="report_status.php"><i class="fa-solid fa-timeline"></i> Report Status</a>
    </nav>
    <a class="btn logout" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
  </aside>
  <main>
    <div class="top"><div><h1>Admin Dashboard</h1><span class="muted">Road damage reports in Mamburao</span></div><span><?= htmlspecialchars($_SESSION['admin_name']) ?></span></div>
    <div class="stats">
      <div class="stat"><span class="muted">All Reports</span><strong><?= count($reports) ?></strong></div>
      <div class="stat"><span class="muted">Pending</span><strong><?= count(array_filter($reports, fn($r) => $r['status'] === 'Pending')) ?></strong></div>
      <div class="stat"><span class="muted">In Progress</span><strong><?= count(array_filter($reports, fn($r) => $r['status'] === 'In Progress')) ?></strong></div>
      <div class="stat"><span class="muted">Completed</span><strong><?= count(array_filter($reports, fn($r) => $r['status'] === 'Completed')) ?></strong></div>
    </div>
    <section class="panel" id="reports">
      <div class="panel-head"><strong>Road Damage Reports</strong><a class="btn" href="add_report.php"><i class="fa-solid fa-plus"></i> Add Report</a></div>
      <table>
        <thead><tr><th>Code</th><th>Location</th><th>Status</th><th>Agency</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($reports as $report): ?>
          <?php $statusClass = strtolower(str_replace(' ', '-', $report['status'])); ?>
          <tr><td><?= htmlspecialchars($report['report_code']) ?></td><td><?= htmlspecialchars($report['location']) ?></td><td><span class="status <?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($report['status']) ?></span></td><td><?= htmlspecialchars($report['assigned_agency'] ?: 'Not assigned') ?></td><td><div class="actions"><a href="edit_report.php?id=<?= $report['id'] ?>" title="Edit report" aria-label="Edit report <?= htmlspecialchars($report['report_code']) ?>"><i class="fa-solid fa-pen"></i></a><form method="post" action="delete_report.php" onsubmit="return confirm('Delete this report?')"><input type="hidden" name="id" value="<?= $report['id'] ?>"><button class="danger" type="submit" title="Delete report" aria-label="Delete report <?= htmlspecialchars($report['report_code']) ?>"><i class="fa-solid fa-trash"></i></button></form></div></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>
</body>
</html>
