<?php
// Barangay Admin: receive new (Pending) reports from residents, then verify or reject them.
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/schema.php';
kw_ensure_schema($pdo);
date_default_timezone_set('Asia/Manila');

$hasPhoto = (bool) $pdo->query("SHOW COLUMNS FROM reports LIKE 'photo_path'")->fetch();

// Handle Verify / Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $newStatus = ['verify' => 'Verified', 'reject' => 'Rejected'][$action] ?? null;
    $msg = 'error';
    if ($id > 0 && $newStatus) {
        $update = $pdo->prepare("UPDATE reports SET status = ?, verified_at = IF(? = 'Verified', NOW(), verified_at) WHERE id = ? AND status = 'Pending'");
        $update->execute([$newStatus, $newStatus, $id]);
        $msg = $update->rowCount() ? $action : 'already';
    }
    if ($msg === 'verify') {
        header('Location: verify_road.php?id=' . $id . '&msg=received'); // continue to Step 5
        exit;
    }
    header('Location: receive_report.php?msg=' . $msg);
    exit;
}

// All pending reports, oldest first (first in, first served)
$pending = $pdo->query("SELECT * FROM reports WHERE status = 'Pending' ORDER BY created_at ASC, id ASC")->fetchAll();

// Which report to show: ?id=... or the oldest pending one
$current = null;
if (isset($_GET['id'])) {
    foreach ($pending as $p) {
        if ((int) $p['id'] === (int) $_GET['id']) { $current = $p; break; }
    }
}
$current = $current ?? ($pending[0] ?? null);

$messages = [
    'verify'  => ['Report Verified', 'Na-verify na ang report. Lumipat na ito sa status na "Verified".', 'emerald', 'fa-circle-check'],
    'reject'  => ['Report Rejected', 'Na-reject ang report. Lumipat na ito sa status na "Rejected".', 'red', 'fa-circle-xmark'],
    'already' => ['Na-proseso na', 'Hindi na Pending ang report na ito, kaya walang binago.', 'amber', 'fa-circle-info'],
    'error'   => ['May mali', 'Hindi na-update ang report. Subukan ulit.', 'red', 'fa-circle-exclamation'],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalsada Watch Mamburao - Barangay Admin Receives Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { 50:'#eff6ff', 100:'#dbeafe', 200:'#bfdbfe', 500:'#3b82f6', 600:'#2563eb', 700:'#1d4ed8', 800:'#1e40af', 900:'#1e3a8a', 950:'#0b192c' }
                    },
                    fontFamily: { sans: ['Poppins', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Poppins', sans-serif; background: radial-gradient(circle at center, #1e3a8a 0%, #0b192c 100%); }
        .bg-grid { background-image: radial-gradient(rgba(255,255,255,0.08) 1px, transparent 1px); background-size: 24px 24px; }
    </style>
</head>
<body class="min-h-screen bg-grid flex items-start sm:items-center justify-center p-4 sm:p-6">

<div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden">
    <div class="h-2.5 w-full bg-gradient-to-r from-brand-800 via-brand-600 to-amber-500"></div>

    <div class="p-5 sm:p-7">
        <!-- Header -->
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <a href="dashboard.php" title="Bumalik sa Dashboard" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 flex items-center justify-center transition-all">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div class="text-center">
                <span class="text-[10px] font-extrabold tracking-widest text-brand-600 uppercase block">Barangay Admin Panel</span>
                <h1 class="text-base font-black text-slate-900 tracking-tight">Admin Receives Report</h1>
            </div>
            <div class="flex items-center gap-2">
            <a href="dashboard.php" class="h-10 px-3 rounded-xl bg-brand-700 hover:bg-brand-800 text-white text-xs font-bold flex items-center gap-2 transition-colors" title="Bumalik sa Dashboard">
                <i class="fa-solid fa-chart-line"></i><span class="hidden sm:inline">Dashboard</span>
            </a>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center relative" title="<?= count($pending) ?> pending">
                <i class="fa-solid fa-bell text-sm"></i>
                <?php if ($pending): ?>
                    <span class="absolute -top-1 -right-1 min-w-[20px] h-5 px-1 bg-amber-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center ring-2 ring-white"><?= count($pending) ?></span>
                <?php endif; ?>
            </div>
            </div>
        </div>

        <?php if ($flash): [$fTitle, $fDesc, $fColor, $fIcon] = $flash; ?>
            <div class="mb-4 rounded-xl border border-<?= $fColor ?>-200 bg-<?= $fColor ?>-50 text-<?= $fColor ?>-800 text-xs p-3 flex items-start gap-2">
                <i class="fa-solid <?= $fIcon ?> mt-0.5"></i>
                <div><strong class="block"><?= $fTitle ?></strong><?= $fDesc ?></div>
            </div>
        <?php endif; ?>

        <!-- Banner -->
        <div class="bg-gradient-to-r from-brand-900 to-brand-700 rounded-2xl p-3.5 mb-4 text-white shadow-md flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center text-amber-300"><i class="fa-solid fa-inbox"></i></div>
                <div>
                    <span class="text-[10px] uppercase font-bold text-brand-200 tracking-wider block">Incoming Reports</span>
                    <h2 class="text-sm font-extrabold leading-tight">
                        <?= $pending ? count($pending) . ' New Report' . (count($pending) > 1 ? 's' : '') . ' na naghihintay' : 'Walang bagong report' ?>
                    </h2>
                </div>
            </div>
            <a href="reports.php" class="text-[11px] font-bold bg-white/10 hover:bg-white/20 px-3 py-1.5 rounded-lg transition-colors">Lahat ng Reports</a>
        </div>

        <?php if (!$current): ?>
            <div class="text-center py-12 text-slate-500">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl"><i class="fa-solid fa-check-double"></i></div>
                <p class="font-bold text-slate-800">Tapos na lahat!</p>
                <p class="text-xs mt-1">Wala nang Pending na report. Lalabas dito ang mga bagong report ng residente.</p>
            </div>
        <?php else:
            $photo = $hasPhoto ? ($current['photo_path'] ?? '') : '';
            $photoOk = $photo !== '' && is_file(__DIR__ . '/' . $photo);
        ?>
        <div class="grid gap-4 md:grid-cols-[minmax(0,1.3fr)_minmax(240px,0.7fr)]">
            <!-- Current report -->
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">
                <div class="relative rounded-xl overflow-hidden border border-slate-200 bg-slate-800">
                    <?php if ($photoOk): ?>
                        <a href="<?= htmlspecialchars($photo) ?>" target="_blank" title="Buksan ang buong litrato">
                            <img src="<?= htmlspecialchars($photo) ?>" alt="Litrato ng sirang kalsada" class="w-full h-64 object-cover">
                        </a>
                    <?php else: ?>
                        <div class="w-full h-64 flex flex-col items-center justify-center text-slate-400 text-xs gap-2">
                            <i class="fa-regular fa-image text-3xl"></i> Walang litrato
                        </div>
                    <?php endif; ?>
                    <div class="absolute bottom-2 left-2 right-2 px-2.5 py-1 bg-slate-900/80 rounded-lg flex items-center justify-between text-white text-[10px] gap-2">
                        <span class="truncate font-medium"><i class="fa-solid fa-location-dot text-amber-400 mr-1"></i><?= htmlspecialchars($current['location']) ?></span>
                        <span class="font-mono text-slate-300 shrink-0"><?= htmlspecialchars($current['report_code']) ?></span>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">Damaged Road</h3>
                    <p class="text-xs text-slate-600 font-medium"><?= htmlspecialchars($current['location']) ?></p>
                </div>

                <div class="bg-white rounded-xl p-3 border border-slate-200/80 text-xs space-y-1.5">
                    <div class="flex justify-between gap-3"><span class="text-slate-500">Report Code:</span><span class="font-bold font-mono text-slate-900"><?= htmlspecialchars($current['report_code']) ?></span></div>
                    <div class="flex justify-between gap-3"><span class="text-slate-500">Reported by:</span><span class="font-bold text-slate-900"><i class="fa-solid fa-circle-user text-brand-600"></i> <?= htmlspecialchars($current['reported_by'] ?: 'Resident') ?></span></div>
                    <div class="flex justify-between gap-3"><span class="text-slate-500">Date & Time:</span><span class="font-bold text-slate-800 font-mono text-[11px]"><?= htmlspecialchars(date('M j, Y • g:i A', strtotime($current['created_at']))) ?></span></div>
                </div>

                <div class="bg-white rounded-xl p-3 border border-slate-200/80 text-xs">
                    <span class="text-slate-500 block mb-1">Description:</span>
                    <p class="text-slate-800 whitespace-pre-line"><?= $current['description'] ? htmlspecialchars($current['description']) : '<span class="text-slate-400">Walang description</span>' ?></p>
                </div>

                <div class="w-full py-2 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl font-bold text-xs flex items-center justify-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-ping"></span> Pending Review
                </div>
            </div>

            <!-- Actions + queue -->
            <div class="space-y-4">
                <div class="space-y-2">
                    <form method="post">
                        <input type="hidden" name="id" value="<?= (int) $current['id'] ?>">
                        <input type="hidden" name="action" value="verify">
                        <button type="submit" class="w-full bg-gradient-to-r from-brand-700 via-brand-800 to-brand-900 hover:from-brand-800 hover:to-slate-900 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-brand-700/30 text-xs tracking-wide flex items-center justify-center gap-2">
                            <span>PROCEED TO VERIFICATION</span><i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                    <form method="post" onsubmit="return confirm('I-reject ang report na ito?')">
                        <input type="hidden" name="id" value="<?= (int) $current['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" class="w-full bg-white border border-red-200 text-red-600 hover:bg-red-50 font-bold py-3 px-4 rounded-xl text-xs tracking-wide flex items-center justify-center gap-2">
                            <i class="fa-solid fa-ban text-xs"></i><span>REJECT</span>
                        </button>
                    </form>
                    <a href="edit_report.php?id=<?= (int) $current['id'] ?>" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-4 rounded-xl text-xs tracking-wide flex items-center justify-center gap-2">
                        <i class="fa-solid fa-pen text-xs"></i><span>EDIT / ASSIGN AGENCY</span>
                    </a>
                </div>

                <div>
                    <span class="text-[10px] uppercase font-bold text-slate-500 tracking-wider block mb-2">Pending Queue (<?= count($pending) ?>)</span>
                    <div class="space-y-1.5 max-h-72 overflow-auto pr-1">
                        <?php foreach ($pending as $p): $active = (int) $p['id'] === (int) $current['id']; ?>
                            <a href="receive_report.php?id=<?= (int) $p['id'] ?>" class="block rounded-xl border px-3 py-2 text-xs transition-colors <?= $active ? 'border-brand-500 bg-brand-50' : 'border-slate-200 hover:bg-slate-50' ?>">
                                <span class="flex justify-between gap-2"><strong class="font-mono text-slate-900"><?= htmlspecialchars($p['report_code']) ?></strong><span class="text-slate-400 text-[10px]"><?= htmlspecialchars(date('M j, g:i A', strtotime($p['created_at']))) ?></span></span>
                                <span class="block truncate text-slate-600"><?= htmlspecialchars($p['location']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
