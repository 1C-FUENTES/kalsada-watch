<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= isset($report) ? 'Edit' : 'Add' ?> Road Report - Kalsada Watch</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root { --navy:#102a43; --blue:#2563eb; --border:#dbe3ec; --muted:#64748b; }
    * { box-sizing:border-box; }
    body { margin:0; min-height:100vh; background:#f3f6fa; color:#172b4d; font-family:"Segoe UI",sans-serif; }
    .shell { min-height:100vh; display:grid; grid-template-columns:232px minmax(0,1fr); }
    aside { background:var(--navy); color:white; padding:22px 14px; }
    .brand { display:flex; align-items:center; gap:10px; padding:0 8px 18px; border-bottom:1px solid #244763; }
    .brand-icon { width:38px; height:38px; border-radius:6px; display:grid; place-items:center; background:var(--blue); }
    nav { display:grid; gap:6px; margin-top:18px; }
    nav a { height:44px; display:flex; align-items:center; gap:10px; padding:0 12px; border-radius:6px; color:#cbd5e1; text-decoration:none; font-weight:700; font-size:.86rem; }
    nav a.active, nav a:hover { background:var(--blue); color:white; }
    main { min-width:0; padding:24px; }
    .topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
    .topbar h1 { margin:0; font-size:1.35rem; }
    .subtitle { display:block; margin-top:4px; color:var(--muted); font-size:.82rem; }
    .card { width:min(820px,100%); background:white; border:1px solid var(--border); border-radius:8px; overflow:hidden; }
    .card-head { display:flex; align-items:center; justify-content:space-between; gap:12px; min-height:64px; padding:0 20px; border-bottom:1px solid #e8edf3; }
    .card-head strong { font-size:.95rem; }
    .badge { border-radius:999px; background:#eff6ff; color:#1d4ed8; padding:6px 10px; font-size:.72rem; font-weight:800; }
    form { padding:20px; }
    .grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .field { min-width:0; }
    label { display:flex; align-items:center; gap:6px; margin:0 0 7px; font-size:.82rem; font-weight:800; }
    label i { color:#94a3b8; }
    input, textarea, select { width:100%; min-height:44px; border:1px solid var(--border); border-radius:6px; background:white; color:#172b4d; padding:10px 12px; font:inherit; transition:border-color .15s, box-shadow .15s; }
    textarea { min-height:112px; resize:vertical; }
    input:focus, textarea:focus, select:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px #dbeafe; }
    .error { margin:0 20px 16px; border:1px solid #fecaca; border-radius:6px; background:#fef2f2; color:#b91c1c; padding:10px 12px; font-size:.82rem; }
    .actions { display:flex; justify-content:flex-end; gap:8px; margin-top:20px; padding-top:16px; border-top:1px solid #edf1f5; }
    .btn { min-height:42px; display:inline-flex; align-items:center; justify-content:center; gap:8px; border:1px solid var(--border); border-radius:6px; background:white; color:#334155; padding:0 14px; text-decoration:none; font-weight:800; cursor:pointer; }
    .btn.primary { border-color:var(--blue); background:var(--blue); color:white; }
    .btn.primary:hover { background:#1d4ed8; }
    @media(max-width:760px) { .shell{grid-template-columns:1fr}.shell aside{display:none}main{padding:14px}.grid{grid-template-columns:1fr}.topbar{align-items:flex-start}.card-head{padding:0 14px}form{padding:14px}.actions{display:grid;grid-template-columns:1fr 1fr}.btn{width:100%} }
  </style>
</head>
<body>
  <div class="shell">
    <aside>
      <div class="brand"><div class="brand-icon"><i class="fa-solid fa-road"></i></div><div><strong>Kalsada Watch</strong><br><small>Mamburao</small></div></div>
      <nav>
        <a href="dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
        <a class="active" href="dashboard.php#reports"><i class="fa-solid fa-inbox"></i> Reports</a>
      </nav>
    </aside>
    <main>
      <div class="topbar"><div><h1><?= isset($report) ? 'Edit Report' : 'Add Report' ?></h1><span class="subtitle">Road damage report details</span></div></div>
      <section class="card">
        <header class="card-head"><strong><?= isset($report) ? 'Update Report Information' : 'New Road Damage Report' ?></strong><span class="badge"><?= isset($report) ? 'Editing' : 'New Entry' ?></span></header>
        <?php if ($error): ?><div class="error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post">
          <div class="grid">
            <div class="field"><label for="report_code"><i class="fa-solid fa-barcode"></i> Report Code</label><input id="report_code" name="report_code" value="<?= htmlspecialchars($report['report_code'] ?? '') ?>" placeholder="Example: RW-2026-004" required></div>
            <div class="field"><label for="status"><i class="fa-solid fa-circle-check"></i> Status</label><select id="status" name="status"><?php foreach ($statuses as $status): ?><option <?= (($report['status'] ?? 'Pending') === $status) ? 'selected' : '' ?>><?= htmlspecialchars($status) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="field" style="margin-top:16px"><label for="location"><i class="fa-solid fa-location-dot"></i> Location</label><input id="location" name="location" value="<?= htmlspecialchars($report['location'] ?? '') ?>" placeholder="Street or barangay location" required></div>
          <div class="field" style="margin-top:16px"><label for="description"><i class="fa-solid fa-align-left"></i> Description</label><textarea id="description" name="description" placeholder="Describe the road damage and nearby landmarks"><?= htmlspecialchars($report['description'] ?? '') ?></textarea></div>
          <div class="field" style="margin-top:16px"><label for="assigned_agency"><i class="fa-solid fa-building"></i> Assigned Agency</label><input id="assigned_agency" name="assigned_agency" value="<?= htmlspecialchars($report['assigned_agency'] ?? '') ?>" placeholder="Example: Municipal Engineering"></div>
          <div class="actions"><a class="btn" href="dashboard.php"><i class="fa-solid fa-xmark"></i> Cancel</a><button class="btn primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Report</button></div>
        </form>
      </section>
    </main>
  </div>
</body>
</html>
