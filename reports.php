<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';

$statuses = ['Pending', 'Verified', 'In Progress', 'Completed', 'Rejected'];
$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM reports WHERE 1';
$params = [];
if (in_array($status, $statuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $status;
} else {
    $status = '';
}
if ($q !== '') {
    $sql .= ' AND (report_code LIKE ? OR location LIKE ? OR assigned_agency LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kalsada Watch - Reports</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; } body { margin: 0; min-height: 100vh; overflow: hidden; background:#eef3f8; font-family:Segoe UI,sans-serif; color:#172b4d; }
    .shell { height:100vh; display:grid; grid-template-columns:230px minmax(0,1fr); }
    aside { background:#102a43; color:white; padding:24px 14px; display:flex; flex-direction:column; }
    .brand { display:flex; align-items:center; gap:10px; padding:0 8px 20px; border-bottom:1px solid #244763; }
    .brand-icon { width:38px; height:38px; border-radius:6px; display:grid; place-items:center; background:#2563eb; }
    nav { display:flex; flex-direction:column; gap:6px; margin-top:18px; }
    nav a { height:46px; display:flex; align-items:center; gap:10px; padding:0 12px; border-radius:6px; color:#cbd5e1; text-decoration:none; font-weight:700; }
    nav a.active, nav a:hover { background:#2563eb; color:white; }
    .logout { margin-top:auto; }
    main { min-width:0; padding:26px; overflow:auto; }
    .top { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
    h1 { margin:0; font-size:1.35rem; } .muted { color:#64748b; }
    .panel { background:white; border:1px solid #dbe3ec; border-radius:8px; overflow:hidden; }
    .panel-head { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid #dbe3ec; }
    .btn { display:inline-flex; align-items:center; gap:8px; min-height:40px; padding:0 12px; border:0; border-radius:6px; background:#2563eb; color:white; text-decoration:none; font-weight:700; cursor:pointer; }
    .btn.light { background:white; color:#334155; border:1px solid #dbe3ec; }
    .filters { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
    .filters input, .filters select { min-height:40px; padding:0 10px; border:1px solid #dbe3ec; border-radius:6px; font:inherit; }
    .filters input { width:240px; }
    table { width:100%; border-collapse:collapse; } th,td { text-align:left; padding:12px 16px; border-bottom:1px solid #eef2f6; } th { color:#64748b; font-size:.78rem; }
    .status { display:inline-block; border-radius:6px; padding:5px 8px; background:#eff6ff; color:#1d4ed8; font-size:.72rem; font-weight:800; }
    .actions { display:flex; gap:6px; } .actions a,.actions button { border:1px solid #dbe3ec; background:white; color:#334155; border-radius:5px; min-height:34px; padding:0 9px; text-decoration:none; cursor:pointer; }
    .danger { color:#dc2626 !important; }
    .thumb { width:56px; height:40px; object-fit:cover; border-radius:5px; border:1px solid #dbe3ec; display:block; }
    .empty { padding:28px 16px; text-align:center; color:#64748b; }
    @media(max-width:800px) { body{overflow:auto}.shell{grid-template-columns:180px minmax(0,1fr)} main{padding:14px}.filters input{width:100%} }
  </style>
</head>
<body>
<div class="shell">
  <aside>
    <div class="brand"><div class="brand-icon"><i class="fa-solid fa-road"></i></div><div><strong>Kalsada Watch</strong><br><small>Mamburao</small></div></div>
    <nav>
      <a href="dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
      <a class="active" href="reports.php"><i class="fa-solid fa-inbox"></i> Reports</a>
      <a href="receive_report.php"><i class="fa-solid fa-bell"></i> New Reports<?php $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Pending'")->fetchColumn(); if ($pendingCount): ?> <span style="margin-left:auto;background:#f59e0b;color:white;border-radius:999px;padding:1px 8px;font-size:.72rem"><?= $pendingCount ?></span><?php endif; ?></a>
      <a href="verify_road.php"><i class="fa-solid fa-clipboard-check"></i> Verify Road<?php $verifyCount = (int) $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Verified'")->fetchColumn(); if ($verifyCount): ?> <span style="margin-left:auto;background:#2563eb;color:white;border:1px solid #93c5fd;border-radius:999px;padding:1px 8px;font-size:.72rem"><?= $verifyCount ?></span><?php endif; ?></a>
      <a href="report_status.php"><i class="fa-solid fa-timeline"></i> Report Status</a>
    </nav>
    <a class="btn logout" href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
  </aside>
  <main>
    <div class="top"><div><h1>Reports</h1><span class="muted">Lahat ng road damage reports</span></div><span><?= htmlspecialchars($_SESSION['admin_name']) ?></span></div>
    <section class="panel">
      <div class="panel-head">
        <form class="filters" method="get" action="reports.php">
          <input type="search" name="q" placeholder="Search code, location o agency" value="<?= htmlspecialchars($q) ?>">
          <select name="status">
            <option value="">Lahat ng status</option>
            <?php foreach ($statuses as $s): ?>
              <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
          <?php if ($q !== '' || $status !== ''): ?>
            <a class="btn light" href="reports.php">Clear</a>
          <?php endif; ?>
        </form>
        <a class="btn" href="add_report.php"><i class="fa-solid fa-plus"></i> Add Report</a>
      </div>
      <table>
        <thead><tr><th>Code</th><th>Location</th><th>Status</th><th>Agency</th><th>Photo</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($reports as $report): ?>
          <tr>
            <td><?= htmlspecialchars($report['report_code']) ?></td>
            <td><?= htmlspecialchars($report['location']) ?></td>
            <td><a href="report_status.php?id=<?= (int) $report['id'] ?>" title="Tingnan ang status timeline" style="text-decoration:none"><span class="status"><?= htmlspecialchars($report['status']) ?></span></a></td>
            <td><?= htmlspecialchars($report['assigned_agency'] ?: 'Not assigned') ?></td>
            <td><?php if (!empty($report['photo_path'])): ?><a href="<?= htmlspecialchars($report['photo_path']) ?>" target="_blank"><img class="thumb" src="<?= htmlspecialchars($report['photo_path']) ?>" alt="Photo"></a><?php else: ?><span class="muted">Wala</span><?php endif; ?></td>
            <td><?= htmlspecialchars(date('M j, Y', strtotime($report['created_at']))) ?></td>
            <td><div class="actions">
              <a href="edit_report.php?id=<?= $report['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
              <form method="post" action="delete_report.php" onsubmit="return confirm('Delete this report?')"><input type="hidden" name="id" value="<?= $report['id'] ?>"><button class="danger" type="submit"><i class="fa-solid fa-trash"></i> Delete</button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$reports): ?>
          <tr><td colspan="7" class="empty">Walang report na tugma sa filter.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
</div>
</body>
</html>
