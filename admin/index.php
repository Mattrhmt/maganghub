<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

$pdo = getDb();
$tab = ($_GET['tab'] ?? 'submissions') === 'cms' ? 'cms' : 'submissions';
$flashOk = null;
$flashErr = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $tab = 'cms';

    if ($action === 'save_settings') {
        ensureFormUrlColumn($pdo);
        $headerTitle = trim((string)($_POST['header_title'] ?? ''));
        $headerSubtitle = trim((string)($_POST['header_subtitle'] ?? ''));
        $stage1Label = trim((string)($_POST['stage1_label'] ?? ''));
        $formUrl = trim((string)($_POST['form_url'] ?? ''));
        $isFormOpen = !empty($_POST['is_form_open']) ? 1 : 0;
        $stage2Label = trim((string)($_POST['stage2_label'] ?? ''));
        $zoomUrl = trim((string)($_POST['zoom_url'] ?? ''));
        $isZoomActive = !empty($_POST['is_zoom_active']) ? 1 : 0;
        $contactInfo = trim((string)($_POST['contact_info'] ?? ''));

        if ($headerTitle === '' || $stage1Label === '' || $stage2Label === '') {
            $flashErr = 'Judul utama serta label Tahap 1 & Tahap 2 wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE page_settings
                 SET header_title = ?, header_subtitle = ?, stage1_label = ?, form_url = ?, is_form_open = ?,
                     stage2_label = ?, zoom_url = ?, is_zoom_active = ?, contact_info = ?
                 WHERE id = 1'
            );
            $stmt->execute([
                $headerTitle, $headerSubtitle, $stage1Label, $formUrl, $isFormOpen,
                $stage2Label, $zoomUrl, $isZoomActive, $contactInfo,
            ]);
            $flashOk = 'Pengaturan halaman publik berhasil diperbarui!';
        }
    } elseif ($action === 'upload_doc') {
        $target = (string)($_POST['target'] ?? '');
        if ($target !== 'stage1' && $target !== 'stage2') {
            $flashErr = 'Target dokumen tidak valid.';
        } elseif (empty($_FILES['pdf_file'])) {
            $flashErr = 'File tidak terkirim (kemungkinan ukuran melebihi batas post_max_size server).';
        } elseif ($_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
            $code = (int)$_FILES['pdf_file']['error'];
            $flashErr = match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file PDF melebihi batas upload server PHP (maks. 12 MB).',
                UPLOAD_ERR_NO_FILE => 'Mohon pilih file PDF terlebih dahulu.',
                default => 'Gagal menerima file upload (kode error PHP: ' . $code . ').',
            };
        } else {
            $file = $_FILES['pdf_file'];
            $maxBytes = 10 * 1024 * 1024;
            $origName = basename((string)$file['name']);
            $fh = fopen($file['tmp_name'], 'rb');
            $magic = $fh ? fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }

            if ((int)$file['size'] > $maxBytes) {
                $flashErr = 'Ukuran file PDF maksimal 10 MB.';
            } elseif (!str_ends_with(strtolower($origName), '.pdf') || $magic !== '%PDF-') {
                $flashErr = 'File yang diunggah harus berupa PDF yang valid.';
            } else {
                $docsDir = dirname(__DIR__) . '/storage/docs';
                if (!is_dir($docsDir)) {
                    mkdir($docsDir, 0755, true);
                }
                $prefix = ($target === 'stage1') ? 'ketentuan-seleksi' : 'info-wawancara';
                $savedName = $prefix . '-' . time() . '.pdf';
                if (move_uploaded_file($file['tmp_name'], $docsDir . '/' . $savedName)) {
                    $col = ($target === 'stage1') ? 'stage1_rules_pdf' : 'stage2_info_pdf';
                    $stmt = $pdo->prepare("UPDATE page_settings SET {$col} = ? WHERE id = 1");
                    $stmt->execute([$savedName]);
                    $flashOk = ($target === 'stage1')
                        ? 'Draf PDF Ketentuan Seleksi berhasil diunggah!'
                        : 'Draf PDF Informasi Wawancara berhasil diunggah!';
                } else {
                    $flashErr = 'Gagal menyimpan file PDF ke server.';
                }
            }
        }
    }
}

$settings = getPageSettings($pdo);
$position = getPrimaryPosition($pdo);

$search = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT id, receipt_code, full_name, whatsapp, file_path, created_at FROM submissions';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE full_name LIKE ? OR receipt_code LIKE ? OR whatsapp LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

$totalCount = (int)$pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Panitia — MagangHub BPS Barru</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
  <header class="border-b border-slate-200 bg-white shadow-xs">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4">
      <div class="flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white p-1.5">
          <img src="../public/Logo_BPS.png" alt="Logo BPS" class="h-full w-full object-contain" />
        </div>
        <div>
          <h1 class="text-base font-bold text-slate-900">Dashboard Panitia — MagangHub BPS Barru</h1>
          <p class="text-xs text-slate-500">Login sebagai: <?= e((string)$_SESSION['maganghub_admin']) ?></p>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <a href="../index.php" target="_blank" class="rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
          Lihat Portal Publik
        </a>
        <a href="logout.php" class="rounded-full border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
          Keluar
        </a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-6xl px-4 py-6">
    <!-- Tabs -->
    <div class="mb-6 flex gap-2 border-b border-slate-200 pb-3">
      <a href="index.php?tab=submissions" class="rounded-full px-5 py-2.5 text-sm font-semibold <?= $tab === 'submissions' ? 'bg-[#1D63B8] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
        Rekap Pelamar (<?= count($submissions) ?>)
      </a>
      <a href="index.php?tab=cms" class="rounded-full px-5 py-2.5 text-sm font-semibold <?= $tab === 'cms' ? 'bg-[#1D63B8] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
        Pengaturan Halaman (CMS)
      </a>
    </div>

    <?php if ($tab === 'submissions'): ?>
      <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase tracking-wider text-[#1D63B8]">Formasi Aktif</p>
              <h2 class="mt-1 text-lg font-bold text-slate-900"><?= e($position['name']) ?></h2>
            </div>
            <div class="flex items-baseline gap-6">
              <div>
                <p class="text-xs text-slate-500">Total Pelamar</p>
                <p class="text-3xl font-extrabold text-slate-900"><?= $totalCount ?></p>
              </div>
              <div>
                <p class="text-xs text-slate-500">Kuota</p>
                <p class="text-3xl font-extrabold text-[#1D63B8]"><?= (int)$position['quota'] ?></p>
              </div>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
          <form method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="submissions" />
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama, nomor, atau kode..." class="w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
            <button type="submit" class="rounded-xl bg-[#1D63B8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#17529b]">Cari</button>
          </form>
          <a href="export.php<?= $search !== '' ? '?q=' . rawurlencode($search) : '' ?>" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
            Export CSV / Excel
          </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
          <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3.5">No. Bukti &amp; Waktu</th>
                <th class="px-4 py-3.5">Nama Lengkap</th>
                <th class="px-4 py-3.5">Nomor HP / WA</th>
                <th class="px-4 py-3.5">File PDF</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <?php if (empty($submissions)): ?>
                <tr>
                  <td colspan="4" class="px-4 py-10 text-center text-slate-400">Belum ada data pelamar yang masuk.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($submissions as $sub): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 align-top">
                      <span class="font-mono text-xs font-bold text-[#1D63B8]"><?= e($sub['receipt_code']) ?></span>
                      <p class="mt-1 text-xs text-slate-500"><?= e($sub['created_at']) ?></p>
                    </td>
                    <td class="px-4 py-3.5 align-top font-semibold text-slate-900"><?= e($sub['full_name']) ?></td>
                    <td class="px-4 py-3.5 align-top text-slate-700"><?= e($sub['whatsapp']) ?></td>
                    <td class="px-4 py-3.5 align-top">
                      <?php if (!empty($sub['file_path'])): ?>
                        <a href="file.php?f=<?= rawurlencode((string)$sub['file_path']) ?>" target="_blank" class="inline-flex rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-semibold text-[#1D63B8] hover:bg-sky-100">
                          Lihat / Unduh PDF
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php else: ?>
      <div class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6">
        <?php if ($flashOk): ?>
          <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"><?= e($flashOk) ?></div>
        <?php endif; ?>
        <?php if ($flashErr): ?>
          <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700"><?= e($flashErr) ?></div>
        <?php endif; ?>

        <!-- Upload Draf PDF -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <form method="POST" enctype="multipart/form-data" class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <input type="hidden" name="action" value="upload_doc" />
            <input type="hidden" name="target" value="stage1" />
            <h2 class="text-sm font-bold text-[#1D63B8]">Draf PDF Ketentuan Seleksi (Maks. 10 MB)</h2>
            <input type="file" name="pdf_file" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
            <div class="flex flex-wrap items-center justify-between gap-2">
              <button type="submit" class="rounded-full bg-[#1D63B8] px-4 py-2 text-xs font-bold text-white hover:bg-[#17529b]">
                Upload PDF Ketentuan
              </button>
              <?php if (!empty($settings['stage1_rules_pdf'])): ?>
                <?php if (is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage1_rules_pdf']))): ?>
                  <a href="../doc.php?f=<?= rawurlencode((string)$settings['stage1_rules_pdf']) ?>" target="_blank" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Lihat PDF Aktif (Tersimpan)
                  </a>
                <?php else: ?>
                  <span class="text-xs font-semibold text-rose-600">File belum ada di server — silakan upload ulang</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-xs text-slate-400">Belum ada PDF</span>
              <?php endif; ?>
            </div>
          </form>

          <form method="POST" enctype="multipart/form-data" class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <input type="hidden" name="action" value="upload_doc" />
            <input type="hidden" name="target" value="stage2" />
            <h2 class="text-sm font-bold text-amber-600">Draf PDF Informasi Wawancara (Maks. 10 MB)</h2>
            <input type="file" name="pdf_file" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
            <div class="flex flex-wrap items-center justify-between gap-2">
              <button type="submit" class="rounded-full bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
                Upload PDF Wawancara
              </button>
              <?php if (!empty($settings['stage2_info_pdf'])): ?>
                <?php if (is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage2_info_pdf']))): ?>
                  <a href="../doc.php?f=<?= rawurlencode((string)$settings['stage2_info_pdf']) ?>" target="_blank" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Lihat PDF Aktif (Tersimpan)
                  </a>
                <?php else: ?>
                  <span class="text-xs font-semibold text-rose-600">File belum ada di server — silakan upload ulang</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-xs text-slate-400">Belum ada PDF</span>
              <?php endif; ?>
            </div>
          </form>
        </div>

        <!-- Pengaturan Teks & Toggle -->
        <form method="POST" class="space-y-4">
          <input type="hidden" name="action" value="save_settings" />

          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Judul Utama Header</label>
              <input type="text" name="header_title" required value="<?= e($settings['header_title']) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Subjudul / Keterangan Periode</label>
              <input type="text" name="header_subtitle" value="<?= e($settings['header_subtitle']) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Label Jadwal Tahap 1</label>
              <input type="text" name="stage1_label" required value="<?= e($settings['stage1_label']) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">Label Jadwal Wawancara</label>
              <input type="text" name="stage2_label" required value="<?= e($settings['stage2_label']) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">URL Formulir Submit (Google Drive / Google Form)</label>
              <input type="url" name="form_url" value="<?= e($settings['form_url'] ?? '') ?>" placeholder="https://drive.google.com/... atau https://forms.gle/..." class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-slate-700">URL Zoom / Google Meet Wawancara</label>
              <input type="url" name="zoom_url" value="<?= e($settings['zoom_url']) ?>" placeholder="https://zoom.us/j/..." class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
            </div>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Informasi Kontak Narahubung (Footer)</label>
            <input type="text" name="contact_info" value="<?= e($settings['contact_info']) ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
          </div>

          <div class="flex flex-wrap gap-6 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700">
              <input type="checkbox" name="is_form_open" value="1" <?= !empty($settings['is_form_open']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
              Aktifkan Tombol Formulir Submit
            </label>
            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700">
              <input type="checkbox" name="is_zoom_active" value="1" <?= !empty($settings['is_zoom_active']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
              Aktifkan Tombol Zoom Wawancara
            </label>
          </div>

          <div class="flex justify-end">
            <button type="submit" class="rounded-full bg-[#1D63B8] px-6 py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b]">
              Simpan Pengaturan
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
