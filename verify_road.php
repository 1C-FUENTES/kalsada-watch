<?php
// Step 5: Barangay Admin verifies a received report, then assigns it to an agency (or rejects it).
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/schema.php';
kw_ensure_schema($pdo);
date_default_timezone_set('Asia/Manila');

$agencies = ['DPWH Mamburao', 'Municipal Engineering', 'MDRRMO', 'Barangay Road Maintenance'];
$hasPhoto = (bool) $pdo->query("SHOW COLUMNS FROM reports LIKE 'photo_path'")->fetch();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $result = $_POST['result'] ?? '';
    $agency = trim($_POST['agency'] ?? '');
    if ($agency === '__other') {
        $agency = trim($_POST['agency_other'] ?? '');
    }

    if ($result === 'confirm' && $agency === '') {
        $error = 'Pumili o mag-type ng agency na mag-aayos ng kalsada.';
    } elseif ($result === 'confirm' && mb_strlen($agency) > 100) {
        $error = 'Masyadong mahaba ang pangalan ng agency (max 100 characters).';
    } elseif ($result === 'confirm') {
        $update = $pdo->prepare("UPDATE reports SET status = 'In Progress', assigned_agency = ?, repair_started_at = NOW() WHERE id = ? AND status = 'Verified'");
        $update->execute([$agency, $id]);
        if ($update->rowCount()) {
            header('Location: report_status.php?id=' . $id . '&msg=assigned'); // continue to Step 6
            exit;
        }
        header('Location: verify_road.php?msg=already');
        exit;
    } elseif ($result === 'reject') {
        $update = $pdo->prepare("UPDATE reports SET status = 'Rejected' WHERE id = ? AND status = 'Verified'");
        $update->execute([$id]);
        header('Location: verify_road.php?msg=' . ($update->rowCount() ? 'rejected' : 'already'));
        exit;
    } else {
        $error = 'Pumili ng verification result.';
    }
    $_GET['id'] = $id; // stay on the same report when there is an error
}

// Reports waiting for verification (status Verified, no repair started yet), oldest first
$queue = $pdo->query("SELECT * FROM reports WHERE status = 'Verified' ORDER BY created_at ASC, id ASC")->fetchAll();
$current = null;
if (isset($_GET['id'])) {
    foreach ($queue as $q) {
        if ((int) $q['id'] === (int) $_GET['id']) { $current = $q; break; }
    }
}
$current = $current ?? ($queue[0] ?? null);

$messages = [
    'received'  => ['ok', 'Natanggap ang report. I-verify na ito at i-assign sa agency.'],
    'confirmed' => ['ok', 'Na-confirm ang sira at na-assign na sa agency. "In Progress" na ang status.'],
    'rejected'  => ['warn', 'Minarkahan bilang invalid o duplicate. "Rejected" na ang status.'],
    'already'   => ['warn', 'Na-proseso na ang report na ito, kaya walang binago.'],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$postedResult = $_POST['result'] ?? 'confirm';
$postedAgency = $_POST['agency'] ?? ($current['assigned_agency'] ?? '');
$isOther = $postedAgency !== '' && !in_array($postedAgency, $agencies, true);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Verify Road Report - Kalsada Watch</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 18px; background: #eef3f8; color: #172b4d; font-family: "Segoe UI", sans-serif; }
    .layout { width: min(1040px, 100%); display: grid; grid-template-columns: minmax(0, 1fr) 270px; gap: 16px; align-items: start; }
    .card, .queue { background: white; border: 1px solid #dbe3ec; border-radius: 8px; overflow: hidden; box-shadow: 0 12px 30px rgba(15, 23, 42, .12); }
    .card { min-height: 540px; display: flex; flex-direction: column; }
    .header { display: flex; align-items: center; gap: 12px; height: 72px; padding: 0 22px; border-bottom: 1px solid #e7edf4; }
    .back { width: 40px; height: 40px; border: 1px solid #dbe3ec; border-radius: 6px; background: white; color: #334155; display: grid; place-items: center; text-decoration: none; }
    .title { flex: 1; } .title strong { display: block; } .title span { color: #64748b; font-size: .78rem; }
    .dash { min-height: 40px; display: inline-flex; align-items: center; gap: 8px; padding: 0 12px; border-radius: 6px; background: #2563eb; color: white; text-decoration: none; font-weight: 800; font-size: .82rem; }
    .dash:hover { background: #1d4ed8; }
    @media (max-width: 520px) { .dash span { display: none; } }
    .step { border-radius: 999px; background: #eff6ff; color: #2563eb; padding: 7px 10px; font-size: .72rem; font-weight: 800; }
    .flash { margin: 16px 24px 0; padding: 10px 12px; border-radius: 6px; font-size: .84rem; display: flex; gap: 8px; align-items: flex-start; }
    .flash.ok { background: #ecfdf5; border: 1px solid #bbf7d0; color: #166534; }
    .flash.warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .flash.err { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
    .content { flex: 1; padding: 24px; }
    .evidence { display: grid; grid-template-columns: 260px 1fr; gap: 18px; }
    .photo { min-height: 220px; border-radius: 8px; background: #1e293b; overflow: hidden; display: grid; place-items: center; color: #94a3b8; font-size: .82rem; }
    .photo img { width: 100%; height: 100%; min-height: 220px; object-fit: cover; display: block; }
    .details h2 { margin: 4px 0 6px; font-size: 1.15rem; } .details p { margin: 0 0 12px; color: #64748b; font-size: .88rem; }
    .meta { display: grid; gap: 4px; font-size: .84rem; margin-bottom: 14px; } .meta span { color: #64748b; }
    .desc { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; font-size: .86rem; margin-bottom: 16px; white-space: pre-line; }
    .options { display: grid; gap: 10px; margin-top: 10px; }
    .option { display: flex; align-items: center; gap: 10px; min-height: 52px; padding: 10px 12px; border: 1px solid #dbe3ec; border-radius: 7px; background: white; cursor: pointer; }
    .option input { display: none; }
    .option:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
    .option.reject:has(input:checked) { border-color: #dc2626; background: #fef2f2; }
    .option i { width: 20px; color: #2563eb; } .option.reject i { color: #dc2626; }
    .agency { margin-top: 14px; display: grid; gap: 8px; }
    .agency label { font-weight: 700; font-size: .86rem; }
    select, input[type=text] { width: 100%; min-height: 44px; border: 1px solid #dbe3ec; border-radius: 6px; padding: 0 12px; font: inherit; background: white; }
    select:focus, input[type=text]:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px #dbeafe; }
    .actions { display: flex; justify-content: space-between; gap: 12px; padding: 18px 24px; border-top: 1px solid #e7edf4; }
    .button { min-height: 44px; border-radius: 6px; padding: 0 16px; border: 1px solid #dbe3ec; background: white; color: #334155; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; font-size: .9rem; }
    .button.primary { border-color: #2563eb; background: #2563eb; color: white; }
    .empty { flex: 1; display: grid; place-items: center; text-align: center; color: #64748b; padding: 40px; }
    .empty i { font-size: 34px; color: #16a34a; margin-bottom: 10px; }
    .queue h3 { margin: 0; padding: 16px; font-size: .9rem; border-bottom: 1px solid #e7edf4; }
    .queue a { display: block; padding: 10px 16px; border-bottom: 1px solid #f1f5f9; text-decoration: none; color: #172b4d; font-size: .82rem; }
    .queue a:hover { background: #f8fafc; } .queue a.active { background: #eff6ff; border-left: 3px solid #2563eb; }
    .queue a strong { font-family: Consolas, monospace; } .queue a span { display: block; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .queue .none { padding: 16px; color: #64748b; font-size: .82rem; }
    @media (max-width: 860px) { .layout { grid-template-columns: 1fr; } }
    @media (max-width: 620px) { .evidence { grid-template-columns: 1fr; } .actions { flex-direction: column-reverse; } .button { justify-content: center; } }
  </style>
</head>
<body>
<div class="layout">
  <main class="card">
    <header class="header">
      <a class="back" href="receive_report.php" title="Back"><i class="fa-solid fa-arrow-left"></i></a>
      <div class="title"><strong>Verify Road Damage</strong><span>Confirm or reject the incoming report</span></div>
      <span class="step"><?= count($queue) ?> to verify</span>
      <a class="dash" href="dashboard.php" title="Bumalik sa Dashboard"><i class="fa-solid fa-chart-line"></i> <span>Dashboard</span></a>
    </header>

    <?php if ($error): ?>
      <div class="flash err"><i class="fa-solid fa-circle-exclamation"></i><span><?= htmlspecialchars($error) ?></span></div>
    <?php elseif ($flash): ?>
      <div class="flash <?= $flash[0] ?>"><i class="fa-solid <?= $flash[0] === 'ok' ? 'fa-circle-check' : 'fa-circle-info' ?>"></i><span><?= htmlspecialchars($flash[1]) ?></span></div>
    <?php endif; ?>

    <?php if (!$current): ?>
      <div class="empty"><div>
        <i class="fa-solid fa-check-double"></i>
        <p><strong>Walang report na kailangang i-verify.</strong><br>Pumunta sa New Reports para tumanggap ng bagong report.</p>
        <p><a class="button primary" href="receive_report.php"><i class="fa-solid fa-bell"></i> New Reports</a> <a class="button" href="dashboard.php">Dashboard</a></p>
      </div></div>
    <?php else:
      $photo = $hasPhoto ? ($current['photo_path'] ?? '') : '';
      $photoOk = $photo !== '' && is_file(__DIR__ . '/' . $photo);
    ?>
    <form method="post" style="display:contents" id="verify-form">
      <input type="hidden" name="id" value="<?= (int) $current['id'] ?>">
      <section class="content">
        <div class="evidence">
          <div class="photo">
            <?php if ($photoOk): ?>
              <a href="<?= htmlspecialchars($photo) ?>" target="_blank" title="Buksan ang buong litrato" style="width:100%;height:100%"><img src="<?= htmlspecialchars($photo) ?>" alt="Litrato ng sirang kalsada"></a>
            <?php else: ?>
              <span><i class="fa-regular fa-image"></i> Walang litrato</span>
            <?php endif; ?>
          </div>
          <div class="details">
            <h2><?= htmlspecialchars($current['location']) ?></h2>
            <p>Mamburao, Occidental Mindoro | Reported <?= htmlspecialchars(date('M j, Y g:i A', strtotime($current['created_at']))) ?></p>
            <div class="meta">
              <div><span>Report Code:</span> <strong><?= htmlspecialchars($current['report_code']) ?></strong></div>
              <div><span>Reported by:</span> <?= htmlspecialchars($current['reported_by'] ?: 'Resident') ?></div>
            </div>
            <?php if ($current['description']): ?><div class="desc"><?= htmlspecialchars($current['description']) ?></div><?php endif; ?>

            <strong>Verification result</strong>
            <div class="options">
              <label class="option"><input type="radio" name="result" value="confirm" <?= $postedResult !== 'reject' ? 'checked' : '' ?>><i class="fa-solid fa-circle-check"></i><span>Confirmed road damage</span></label>
              <label class="option reject"><input type="radio" name="result" value="reject" <?= $postedResult === 'reject' ? 'checked' : '' ?>><i class="fa-solid fa-circle-xmark"></i><span>Invalid or duplicate report</span></label>
            </div>

            <div class="agency" id="agency-box">
              <label for="agency">Assign to agency</label>
              <select id="agency" name="agency">
                <option value="">-- Pumili ng agency --</option>
                <?php foreach ($agencies as $a): ?>
                  <option value="<?= htmlspecialchars($a) ?>" <?= $postedAgency === $a ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option>
                <?php endforeach; ?>
                <option value="__other" <?= $isOther || $postedAgency === '__other' ? 'selected' : '' ?>>Iba pa...</option>
              </select>
              <input type="text" id="agency_other" name="agency_other" maxlength="100" placeholder="I-type ang pangalan ng agency"
                     value="<?= htmlspecialchars($isOther && $postedAgency !== '__other' ? $postedAgency : ($_POST['agency_other'] ?? '')) ?>">
            </div>
          </div>
        </div>
      </section>
      <footer class="actions">
        <a class="button" href="receive_report.php"><i class="fa-solid fa-chevron-left"></i> Back</a>
        <button type="submit" class="button primary">Save &amp; Continue <i class="fa-solid fa-chevron-right"></i></button>
      </footer>
    </form>
    <?php endif; ?>
  </main>

  <aside class="queue">
    <h3><i class="fa-solid fa-list-check"></i> Verification Queue (<?= count($queue) ?>)</h3>
    <?php if (!$queue): ?>
      <div class="none">Walang naghihintay.</div>
    <?php endif; ?>
    <?php foreach ($queue as $q): ?>
      <a href="verify_road.php?id=<?= (int) $q['id'] ?>" class="<?= $current && (int) $q['id'] === (int) $current['id'] ? 'active' : '' ?>">
        <strong><?= htmlspecialchars($q['report_code']) ?></strong>
        <span><?= htmlspecialchars($q['location']) ?></span>
      </a>
    <?php endforeach; ?>
    <a href="dashboard.php" style="color:#2563eb;font-weight:700"><i class="fa-solid fa-chart-line"></i> Bumalik sa Dashboard</a>
  </aside>
</div>

<script>
  const form = document.getElementById('verify-form');
  if (form) {
    const box = document.getElementById('agency-box');
    const select = document.getElementById('agency');
    const other = document.getElementById('agency_other');
    function refresh() {
      const confirm = form.querySelector('input[name=result]:checked').value === 'confirm';
      box.style.display = confirm ? 'grid' : 'none';
      other.style.display = confirm && select.value === '__other' ? 'block' : 'none';
    }
    form.querySelectorAll('input[name=result]').forEach(r => r.addEventListener('change', refresh));
    select.addEventListener('change', refresh);
    form.addEventListener('submit', e => {
      if (form.querySelector('input[name=result]:checked').value === 'reject' && !window.confirm('I-reject ang report na ito bilang invalid o duplicate?')) {
        e.preventDefault();
      }
    });
    refresh();
  }
</script>
</body>
</html>
