<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

$pdo = getDb();
$flashOk = null;
$flashErr = null;

function handlePdfUpload(PDO $pdo, string $inputName, string $target, ?string &$err): bool {
    if (empty($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return false;
    }
    $file = $_FILES[$inputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $code = (int)$file['error'];
        $err = match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file PDF melebihi batas upload server (maks. 12 MB).',
            default => 'Gagal menerima file upload (kode error PHP: ' . $code . ').',
        };
        return false;
    }
    if ((int)$file['size'] > 10 * 1024 * 1024) {
        $err = 'Ukuran file PDF maksimal 10 MB.';
        return false;
    }
    $origName = basename((string)$file['name']);
    $fh = fopen($file['tmp_name'], 'rb');
    $magic = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if (!str_ends_with(strtolower($origName), '.pdf') || $magic !== '%PDF-') {
        $err = 'File yang diunggah harus berupa PDF yang valid.';
        return false;
    }
    $docsDir = dirname(__DIR__) . '/storage/docs';
    if (!is_dir($docsDir)) {
        mkdir($docsDir, 0755, true);
    }
    $prefix = ($target === 'stage1') ? 'ketentuan-seleksi' : 'info-wawancara';
    $savedName = $prefix . '-' . time() . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $docsDir . '/' . $savedName)) {
        $err = 'Gagal menyimpan file PDF ke server.';
        return false;
    }
    $col = ($target === 'stage1') ? 'stage1_rules_pdf' : 'stage2_info_pdf';
    $stmt = $pdo->prepare("UPDATE page_settings SET {$col} = ? WHERE id = 1");
    $stmt->execute([$savedName]);
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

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
        $btnStage1Rules = trim((string)($_POST['btn_stage1_rules'] ?? '')) ?: 'Ketentuan Seleksi Portofolio & Berkas';
        $btnFormSubmit = trim((string)($_POST['btn_form_submit'] ?? '')) ?: 'Formulir Submit Portofolio & Berkas';
        $btnStage2Info = trim((string)($_POST['btn_stage2_info'] ?? '')) ?: 'Informasi Seleksi Wawancara';
        $btnZoom = trim((string)($_POST['btn_zoom'] ?? '')) ?: 'Zoom Wawancara';
        $showStage1Rules = !empty($_POST['show_stage1_rules']) ? 1 : 0;
        $showFormSubmit = !empty($_POST['show_form_submit']) ? 1 : 0;
        $showStage2Info = !empty($_POST['show_stage2_info']) ? 1 : 0;
        $showZoom = !empty($_POST['show_zoom']) ? 1 : 0;

        if ($headerTitle === '') {
            $flashErr = 'Judul utama wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE page_settings
                 SET header_title = ?, header_subtitle = ?, stage1_label = ?, form_url = ?, is_form_open = ?,
                     stage2_label = ?, zoom_url = ?, is_zoom_active = ?, contact_info = ?,
                     btn_stage1_rules = ?, btn_form_submit = ?, btn_stage2_info = ?, btn_zoom = ?,
                     show_stage1_rules = ?, show_form_submit = ?, show_stage2_info = ?, show_zoom = ?
                 WHERE id = 1'
            );
            $stmt->execute([
                $headerTitle, $headerSubtitle, $stage1Label, $formUrl, $isFormOpen,
                $stage2Label, $zoomUrl, $isZoomActive, $contactInfo,
                $btnStage1Rules, $btnFormSubmit, $btnStage2Info, $btnZoom,
                $showStage1Rules, $showFormSubmit, $showStage2Info, $showZoom,
            ]);

            $uploadErr = null;
            handlePdfUpload($pdo, 'pdf_stage1', 'stage1', $uploadErr);
            if ($uploadErr === null) {
                handlePdfUpload($pdo, 'pdf_stage2', 'stage2', $uploadErr);
            }

            if ($uploadErr !== null) {
                $flashErr = $uploadErr;
            } else {
                $flashOk = 'Semua pengaturan berhasil disimpan!';
            }
        }
    } elseif ($action === 'delete_doc') {
        $target = (string)($_POST['target'] ?? '');
        if ($target === 'stage1' || $target === 'stage2') {
            $col = ($target === 'stage1') ? 'stage1_rules_pdf' : 'stage2_info_pdf';
            $cur = getPageSettings($pdo);
            if (!empty($cur[$col])) {
                $oldPath = dirname(__DIR__) . '/storage/docs/' . basename((string)$cur[$col]);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $pdo->exec("UPDATE page_settings SET {$col} = NULL WHERE id = 1");
            $flashOk = ($target === 'stage1')
                ? 'Draf PDF Portofolio berhasil dihapus.'
                : 'Draf PDF Wawancara berhasil dihapus.';
        }
    }
}

$settings = getPageSettings($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pengaturan Portal — MagangHub BPS Barru</title>
  <link rel="icon" type="image/png" href="../public/Logo_BPS.png" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
  <header class="border-b border-slate-200 bg-white shadow-xs">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-4 py-4">
      <div class="flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white p-1.5">
          <img src="../public/Logo_BPS.png" alt="Logo BPS" class="h-full w-full object-contain" />
        </div>
        <div>
          <h1 class="text-base font-bold text-slate-900">Pengaturan Portal — MagangHub BPS Barru</h1>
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

  <main class="mx-auto max-w-5xl px-4 py-6">
    <?php if ($flashOk): ?>
      <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"><?= e($flashOk) ?></div>
    <?php endif; ?>
    <?php if ($flashErr): ?>
      <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700"><?= e($flashErr) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="space-y-6">
      <input type="hidden" name="action" value="save_settings" />

      <!-- KARTU 1: HEADER & FOOTER -->
      <section class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Header &amp; Footer</h2>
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
        <div>
          <label class="mb-1 block text-xs font-semibold text-slate-700">Informasi Kontak Narahubung (Footer)</label>
          <input type="text" name="contact_info" value="<?= e($settings['contact_info']) ?>" placeholder="Opsional" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
        </div>
      </section>

      <!-- KARTU 2: BAGIAN 1 — PORTOFOLIO -->
      <section class="space-y-4 rounded-2xl border border-sky-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-sm font-bold text-[#1D63B8]">Bagian 1 — Seleksi Portofolio</h2>
          <input type="text" name="stage1_label" value="<?= e($settings['stage1_label']) ?>" placeholder="Label bagian (mis. Seleksi Portofolio)" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs sm:w-64" />
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <!-- Button 1 Portofolio (PDF) -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-700">Button 1 — PDF Portofolio</span>
              <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#1D63B8]">
                <input type="checkbox" name="show_stage1_rules" value="1" <?= !isset($settings['show_stage1_rules']) || !empty($settings['show_stage1_rules']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                Tampilkan
              </label>
            </div>
            <input type="text" name="btn_stage1_rules" value="<?= e($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio & Berkas') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            <input type="file" name="pdf_stage1" accept="application/pdf,.pdf" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
            <div class="flex items-center justify-between text-xs">
              <?php if (!empty($settings['stage1_rules_pdf']) && is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage1_rules_pdf']))): ?>
                <a href="../doc.php?f=<?= rawurlencode((string)$settings['stage1_rules_pdf']) ?>" target="_blank" class="font-semibold text-emerald-700 hover:underline">Lihat PDF Aktif</a>
                <button type="submit" form="delStage1" onclick="return confirm('Hapus draf PDF Portofolio?')" class="font-semibold text-rose-600 hover:underline">Hapus PDF</button>
              <?php else: ?>
                <span class="text-slate-400">Belum ada PDF (tampil Coming Soon)</span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Button 2 Portofolio (Link) -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-bold text-slate-700">Button 2 — Link Portofolio</span>
              <div class="flex items-center gap-3">
                <label class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#1D63B8]">
                  <input type="checkbox" name="show_form_submit" value="1" <?= !isset($settings['show_form_submit']) || !empty($settings['show_form_submit']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                  Tampilkan
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-emerald-700">
                  <input type="checkbox" name="is_form_open" value="1" <?= !empty($settings['is_form_open']) ? 'checked' : '' ?> class="h-4 w-4 accent-emerald-600" />
                  Aktif
                </label>
              </div>
            </div>
            <input type="text" name="btn_form_submit" value="<?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio & Berkas') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            <input type="url" name="form_url" value="<?= e($settings['form_url'] ?? '') ?>" placeholder="https://drive.google.com/..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            <p class="text-[11px] text-slate-400">Jika <b>Aktif</b> dimatikan, tombol tampil abu-abu <b>Coming Soon</b>.</p>
          </div>
        </div>
      </section>

      <!-- KARTU 3: BAGIAN 2 — WAWANCARA -->
      <section class="space-y-4 rounded-2xl border border-amber-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-sm font-bold text-amber-600">Bagian 2 — Seleksi Wawancara</h2>
          <input type="text" name="stage2_label" value="<?= e($settings['stage2_label']) ?>" placeholder="Label bagian (mis. Seleksi Wawancara)" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs sm:w-64" />
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <!-- Button 1 Wawancara (PDF) -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold text-slate-700">Button 1 — PDF Wawancara</span>
              <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#1D63B8]">
                <input type="checkbox" name="show_stage2_info" value="1" <?= !isset($settings['show_stage2_info']) || !empty($settings['show_stage2_info']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                Tampilkan
              </label>
            </div>
            <input type="text" name="btn_stage2_info" value="<?= e($settings['btn_stage2_info'] ?? 'Informasi Seleksi Wawancara') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            <input type="file" name="pdf_stage2" accept="application/pdf,.pdf" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
            <div class="flex items-center justify-between text-xs">
              <?php if (!empty($settings['stage2_info_pdf']) && is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage2_info_pdf']))): ?>
                <a href="../doc.php?f=<?= rawurlencode((string)$settings['stage2_info_pdf']) ?>" target="_blank" class="font-semibold text-emerald-700 hover:underline">Lihat PDF Aktif</a>
                <button type="submit" form="delStage2" onclick="return confirm('Hapus draf PDF Wawancara?')" class="font-semibold text-rose-600 hover:underline">Hapus PDF</button>
              <?php else: ?>
                <span class="text-slate-400">Belum ada PDF (tampil Coming Soon)</span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Button 2 Wawancara (Link Zoom) -->
          <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-bold text-slate-700">Button 2 — Link Wawancara</span>
              <div class="flex items-center gap-3">
                <label class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#1D63B8]">
                  <input type="checkbox" name="show_zoom" value="1" <?= !isset($settings['show_zoom']) || !empty($settings['show_zoom']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                  Tampilkan
                </label>
                <label class="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-emerald-700">
                  <input type="checkbox" name="is_zoom_active" value="1" <?= !empty($settings['is_zoom_active']) ? 'checked' : '' ?> class="h-4 w-4 accent-emerald-600" />
                  Aktif
                </label>
              </div>
            </div>
            <input type="text" name="btn_zoom" value="<?= e($settings['btn_zoom'] ?? 'Zoom Wawancara') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            <input type="url" name="zoom_url" value="<?= e($settings['zoom_url']) ?>" placeholder="https://zoom.us/j/..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            <p class="text-[11px] text-slate-400">Jika <b>Aktif</b> dimatikan, tombol tampil abu-abu <b>Coming Soon</b>.</p>
          </div>
        </div>
      </section>

      <div class="flex justify-end">
        <button type="submit" class="rounded-full bg-[#1D63B8] px-7 py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b]">
          Simpan Pengaturan
        </button>
      </div>
    </form>

    <form id="delStage1" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="stage1" /></form>
    <form id="delStage2" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="stage2" /></form>
  </main>
</body>
</html>
