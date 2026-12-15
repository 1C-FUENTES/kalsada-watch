<?php
// Public page: residents submit a road damage report (no login needed).
require_once __DIR__ . '/config/database.php';

// Make sure the reports table has a photo_path column (added for photo uploads).
$hasPhotoColumn = $pdo->query("SHOW COLUMNS FROM reports LIKE 'photo_path'")->fetch();
if (!$hasPhotoColumn) {
    $pdo->exec('ALTER TABLE reports ADD COLUMN photo_path VARCHAR(255) NULL AFTER description');
}

$errors = [];
$location = '';
$description = '';
$reporter = '';
$successCode = $_GET['success'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $reporter = trim($_POST['reported_by'] ?? '');

    if ($location === '') {
        $errors[] = 'Ilagay ang lokasyon ng sirang kalsada.';
    } elseif (mb_strlen($location) > 255) {
        $errors[] = 'Masyadong mahaba ang lokasyon (max 255 characters).';
    }
    if (mb_strlen($reporter) > 100) {
        $errors[] = 'Masyadong mahaba ang pangalan (max 100 characters).';
    }

    // Validate the photo
    $photo = $_FILES['photo'] ?? null;
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $extension = null;
    if (!$photo || $photo['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Mag-upload ng litrato ng sirang kalsada.';
    } elseif ($photo['error'] === UPLOAD_ERR_INI_SIZE || $photo['error'] === UPLOAD_ERR_FORM_SIZE || $photo['size'] > 10 * 1024 * 1024) {
        $errors[] = 'Masyadong malaki ang litrato (max 10MB).';
    } elseif ($photo['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Hindi na-upload ang litrato. Subukan ulit.';
    } else {
        $info = @getimagesize($photo['tmp_name']);
        if (!$info || !isset($allowed[$info[2]])) {
            $errors[] = 'JPG, PNG o WEBP na litrato lang ang tinatanggap.';
        } else {
            $extension = $allowed[$info[2]];
        }
    }

    if (!$errors) {
        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $fileName = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . $extension;

        if (!move_uploaded_file($photo['tmp_name'], $uploadDir . '/' . $fileName)) {
            $errors[] = 'Hindi ma-save ang litrato. Baka puno na ang disk.';
        } else {
            $year = date('Y');
            $insert = $pdo->prepare('INSERT INTO reports (report_code, location, description, photo_path, status, reported_by) VALUES (?, ?, ?, ?, ?, ?)');
            $saved = false;
            for ($attempt = 0; $attempt < 5 && !$saved; $attempt++) {
                $count = $pdo->prepare('SELECT COUNT(*) FROM reports WHERE report_code LIKE ?');
                $count->execute(["RW-$year-%"]);
                $code = sprintf('RW-%s-%03d', $year, (int) $count->fetchColumn() + 1 + $attempt);
                try {
                    $insert->execute([$code, $location, $description ?: null, 'uploads/' . $fileName, 'Pending', $reporter ?: 'Resident']);
                    $saved = true;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') { throw $e; } // 23000 = duplicate code, try the next number
                }
            }
            if ($saved) {
                header('Location: report_damage.php?success=' . urlencode($code));
                exit;
            }
            @unlink($uploadDir . '/' . $fileName);
            $errors[] = 'Hindi ma-save ang report. Subukan ulit.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalsada Watch Mamburao - Report Damaged Road</title>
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
        textarea::-webkit-scrollbar { width: 6px; }
        textarea::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 9999px; }
    </style>
</head>
<body class="min-h-screen bg-grid flex items-center justify-center p-4 sm:p-6">

    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-100 overflow-hidden relative">
        <div class="h-2.5 w-full bg-gradient-to-r from-brand-800 via-brand-600 to-sky-500"></div>

        <div class="p-6 sm:p-8">
            <div class="flex items-center justify-between pb-4 mb-5 border-b border-slate-100">
                <button type="button" onclick="history.back()" title="Bumalik" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 flex items-center justify-center transition-all duration-200 active:scale-95">
                    <i class="fa-solid fa-arrow-left text-sm"></i>
                </button>
                <div class="text-center">
                    <span class="text-[10px] font-extrabold tracking-widest text-brand-600 uppercase block">Kalsada Watch Mamburao</span>
                    <h1 class="text-base font-black text-slate-900 tracking-tight">Report Damaged Road</h1>
                </div>
                <button type="button" onclick="showInfo()" title="Tulong / Gabay" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 flex items-center justify-center transition-all duration-200">
                    <i class="fa-solid fa-circle-info text-sm"></i>
                </button>
            </div>

        <?php if ($successCode !== ''): ?>
            <!-- Success state -->
            <div class="text-center py-4">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 text-3xl">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <h2 class="font-bold text-slate-900 text-lg mb-1">Report Submitted!</h2>
                <p class="text-xs text-slate-600 mb-4 leading-relaxed">Salamat! Natanggap na ang iyong report at susuriin ito ng barangay.</p>
                <div class="bg-brand-50 border border-brand-100 rounded-xl py-3 mb-6">
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-brand-600">Report Code</span>
                    <span class="font-mono font-bold text-lg text-brand-900"><?= htmlspecialchars($successCode) ?></span>
                </div>
                <a href="report_damage.php" class="block w-full py-3 bg-brand-700 text-white rounded-xl text-xs font-bold hover:bg-brand-800 transition-colors shadow-md">
                    Mag-report ulit
                </a>
            </div>
        <?php else: ?>

            <?php if ($errors): ?>
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs p-3 space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <p><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="report-form" method="post" enctype="multipart/form-data" class="space-y-4">
                <!-- Location -->
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <label for="location-input" class="block text-xs font-bold text-slate-800">Location <span class="text-red-500">*</span></label>
                        <button type="button" onclick="detectLocation()" class="text-[11px] font-semibold text-brand-600 hover:text-brand-800 flex items-center gap-1 transition-colors">
                            <i class="fa-solid fa-crosshairs"></i> Auto-detect
                        </button>
                    </div>
                    <div class="relative">
                        <span class="absolute top-3 left-3.5 text-brand-600"><i class="fa-solid fa-location-dot text-sm"></i></span>
                        <input id="location-input" name="location" type="text" required maxlength="255"
                            value="<?= htmlspecialchars($location) ?>"
                            placeholder="Hal. Maasim Street, Brgy. Payompon, Mamburao"
                            class="w-full pl-10 pr-4 py-3 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-600 focus:bg-white transition-all text-slate-900 font-medium shadow-sm">
                    </div>
                </div>

                <!-- Photo -->
                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Add Photo <span class="text-red-500">*</span></label>
                    <input type="file" id="photo-input" name="photo" accept="image/png,image/jpeg,image/webp" class="hidden" onchange="previewImage(event)">
                    <div id="drop-zone" onclick="document.getElementById('photo-input').click()"
                        class="border-2 border-dashed border-brand-200 hover:border-brand-500 bg-brand-50/50 hover:bg-brand-50 rounded-2xl p-5 text-center cursor-pointer transition-all duration-200 flex flex-col items-center justify-center relative overflow-hidden group">
                        <div id="upload-placeholder" class="flex flex-col items-center">
                            <div class="w-12 h-12 rounded-2xl bg-white border border-brand-100 shadow-sm flex items-center justify-center text-brand-600 text-xl mb-2 group-hover:scale-110 transition-transform">
                                <i class="fa-regular fa-image"></i>
                            </div>
                            <span class="text-xs font-bold text-slate-800">Tap to upload</span>
                            <span class="text-[10px] text-slate-500 mt-0.5">PNG, JPG o WEBP (max. 10MB)</span>
                        </div>
                        <div id="preview-container" class="hidden w-full relative">
                            <img id="image-preview" src="" alt="Preview of damaged road" class="w-full h-40 object-cover rounded-xl shadow-md border border-slate-200">
                            <button type="button" onclick="removeImage(event)" class="absolute top-2 right-2 w-8 h-8 rounded-full bg-slate-900/80 hover:bg-red-600 text-white flex items-center justify-center text-xs backdrop-blur-sm transition-all shadow-md">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                            <span class="text-[10px] bg-slate-900/70 text-white px-2 py-1 rounded-md absolute bottom-2 left-2 backdrop-blur-sm font-medium">Click to change image</span>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label for="description-input" class="block text-xs font-bold text-slate-800 mb-1.5">Description <span class="text-xs font-normal text-slate-400">(optional)</span></label>
                    <textarea id="description-input" name="description" rows="3"
                        placeholder="Halimbawa: butas, mabato, putik, atbp."
                        class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-600 focus:bg-white transition-all text-slate-900 font-medium shadow-sm resize-none"><?= htmlspecialchars($description) ?></textarea>
                </div>

                <!-- Reporter name -->
                <div>
                    <label for="reporter-input" class="block text-xs font-bold text-slate-800 mb-1.5">Pangalan <span class="text-xs font-normal text-slate-400">(optional)</span></label>
                    <input id="reporter-input" name="reported_by" type="text" maxlength="100"
                        value="<?= htmlspecialchars($reporter) ?>" placeholder="Iwanang blangko kung ayaw ilagay"
                        class="w-full px-3.5 py-3 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-600 focus:bg-white transition-all text-slate-900 font-medium shadow-sm">
                </div>

                <button type="submit" id="submit-btn" class="w-full mt-2 bg-gradient-to-r from-brand-700 via-brand-800 to-brand-900 hover:from-brand-800 hover:to-slate-900 text-white font-bold py-3.5 px-4 rounded-xl shadow-lg shadow-brand-700/30 transition-all duration-200 text-xs tracking-wide flex items-center justify-center gap-2 active:scale-[0.99]">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                    <span>SUBMIT REPORT</span>
                </button>
            </form>
        <?php endif; ?>

            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <span class="flex items-center gap-1.5 font-medium"><span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> System Active</span>
                <span class="text-slate-400">Mamburao, Occ. Mindoro</span>
            </div>
        </div>
    </div>

    <!-- Info modal -->
    <div id="modal-box" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4 hidden z-50">
        <div class="bg-white rounded-3xl p-6 max-w-sm w-full text-center shadow-2xl border border-slate-100">
            <div class="w-14 h-14 bg-brand-100 text-brand-700 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl"><i class="fa-solid fa-circle-info"></i></div>
            <h3 id="modal-title" class="font-bold text-slate-900 text-base mb-1"></h3>
            <p id="modal-desc" class="text-xs text-slate-600 mb-6 leading-relaxed whitespace-pre-line"></p>
            <button type="button" onclick="closeModal()" class="w-full py-3 bg-brand-700 text-white rounded-xl text-xs font-bold hover:bg-brand-800 transition-colors shadow-md">OK</button>
        </div>
    </div>

    <script>
        const MAX_SIZE = 10 * 1024 * 1024;

        function previewImage(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > MAX_SIZE) {
                showModalInfo('Masyadong malaki', 'Max 10MB lang ang litrato. Pumili ng mas maliit.');
                event.target.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = e => {
                document.getElementById('image-preview').src = e.target.result;
                document.getElementById('upload-placeholder').classList.add('hidden');
                document.getElementById('preview-container').classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }

        function removeImage(event) {
            event.stopPropagation();
            document.getElementById('photo-input').value = '';
            document.getElementById('image-preview').src = '';
            document.getElementById('preview-container').classList.add('hidden');
            document.getElementById('upload-placeholder').classList.remove('hidden');
        }

        // Uses the browser's real location (GPS / Wi-Fi). Needs permission from the user.
        function detectLocation() {
            if (!navigator.geolocation) {
                showModalInfo('Hindi available', 'Hindi sinusuportahan ng browser mo ang location. I-type na lang ang lokasyon.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                pos => {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    const input = document.getElementById('location-input');
                    const coords = `(${lat}, ${lng})`;
                    input.value = input.value.trim() ? `${input.value.trim()} ${coords}` : `GPS ${coords}, Mamburao`;
                    showModalInfo('Location Updated', 'Naidagdag ang coordinates mo. Pwede mo pang dagdagan ng pangalan ng kalye o barangay.');
                },
                () => showModalInfo('Hindi makuha ang lokasyon', 'Payagan ang location access sa browser, o i-type na lang ang lokasyon.'),
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        document.getElementById('report-form')?.addEventListener('submit', event => {
            const photo = document.getElementById('photo-input');
            if (!photo.files || photo.files.length === 0) {
                event.preventDefault();
                showModalInfo('Litrato Kailangan', 'Mangyaring mag-upload ng litrato ng sirang kalsada bago mag-submit.');
                return;
            }
            const btn = document.getElementById('submit-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>SUBMITTING...</span>';
        });

        function showInfo() {
            showModalInfo('Gabay sa Pag-report', '1. Siguraduhing tama ang lokasyon.\n2. Mag-upload ng malinaw na larawan ng butas o sira.\n3. Maglagay ng maikling paglalarawan.');
        }

        function showModalInfo(title, desc) {
            document.getElementById('modal-title').innerText = title;
            document.getElementById('modal-desc').innerText = desc;
            document.getElementById('modal-box').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('modal-box').classList.add('hidden');
        }
    </script>
</body>
</html>
