<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

$pdo = getDb();
$flashOk = null;
$flashErr = null;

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
        $showStage2Info = !empty($_POST['show_stage2_info']) ? 1 : 0;

        if ($headerTitle === '') {
            $flashErr = 'Judul utama wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE page_settings
                 SET header_title = ?, header_subtitle = ?, stage1_label = ?, form_url = ?, is_form_open = ?,
                     stage2_label = ?, zoom_url = ?, is_zoom_active = ?, contact_info = ?,
                     btn_stage1_rules = ?, btn_form_submit = ?, btn_stage2_info = ?, btn_zoom = ?,
                     show_stage1_rules = ?, show_stage2_info = ?
                 WHERE id = 1'
            );
            $stmt->execute([
                $headerTitle, $headerSubtitle, $stage1Label, $formUrl, $isFormOpen,
                $stage2Label, $zoomUrl, $isZoomActive, $contactInfo,
                $btnStage1Rules, $btnFormSubmit, $btnStage2Info, $btnZoom,
                $showStage1Rules, $showStage2Info,
            ]);
            $flashOk = 'Pengaturan halaman publik berhasil diperbarui!';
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
                ? 'Draf PDF Ketentuan Seleksi berhasil dihapus.'
                : 'Draf PDF Informasi Wawancara berhasil dihapus.';
        }
    } elseif ($action === 'upload_doc') {
        ensureFormUrlColumn($pdo);
        $target = (string)($_POST['target'] ?? '');
        if ($target !== 'stage1' && $target !== 'stage2' && $target !== 'template') {
            $flashErr = 'Target dokumen tidak valid.';
        } elseif (empty($_FILES['pdf_file'])) {
            $flashErr = 'File tidak terkirim (kemungkinan ukuran melebihi batas post_max_size server).';
        } elseif ($_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
            $code = (int)$_FILES['pdf_file']['error'];
            $flashErr = match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server PHP (maks. 12 MB).',
                UPLOAD_ERR_NO_FILE => 'Mohon pilih file terlebih dahulu.',
                default => 'Gagal menerima file upload (kode error PHP: ' . $code . ').',
            };
        } else {
            $file = $_FILES['pdf_file'];
            $maxBytes = 10 * 1024 * 1024;
            $origName = basename((string)$file['name']);
            $lowerName = strtolower($origName);

            if ((int)$file['size'] > $maxBytes) {
                $flashErr = 'Ukuran file maksimal 10 MB.';
            } elseif ($target === 'template') {
                $ext = str_ends_with($lowerName, '.docx') ? '.docx' : (str_ends_with($lowerName, '.doc') ? '.doc' : '');
                if ($ext === '') {
                    $flashErr = 'File template harus berformat .doc atau .docx.';
                } else {
                    $docsDir = dirname(__DIR__) . '/storage/docs';
                    if (!is_dir($docsDir)) {
                        mkdir($docsDir, 0755, true);
                    }
                    $savedName = 'template-dokumen-' . time() . $ext;
                    if (move_uploaded_file($file['tmp_name'], $docsDir . '/' . $savedName)) {
                        $stmt = $pdo->prepare('UPDATE page_settings SET template_doc = ? WHERE id = 1');
                        $stmt->execute([$savedName]);
                        $flashOk = 'Template Dokumen (' . strtoupper(ltrim($ext, '.')) . ') berhasil diunggah!';
                    } else {
                        $flashErr = 'Gagal menyimpan file template ke server.';
                    }
                }
            } else {
                $fh = fopen($file['tmp_name'], 'rb');
                $magic = $fh ? fread($fh, 5) : '';
                if ($fh) {
                    fclose($fh);
                }
                if (!str_ends_with($lowerName, '.pdf') || $magic !== '%PDF-') {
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
          <h2 class="text-sm font-bold text-[#1D63B8]">Draf PDF Ketentuan Seleksi</h2>
          <input type="file" name="pdf_file" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
          <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="submit" class="rounded-full bg-[#1D63B8] px-4 py-2 text-xs font-bold text-white hover:bg-[#17529b]">
              Upload PDF
            </button>
            <?php if (!empty($settings['stage1_rules_pdf'])): ?>
              <div class="flex items-center gap-3">
                <?php if (is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage1_rules_pdf']))): ?>
                  <a href="../doc.php?f=<?= rawurlencode((string)$settings['stage1_rules_pdf']) ?>" target="_blank" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Lihat PDF Aktif
                  </a>
                <?php else: ?>
                  <span class="text-xs font-semibold text-rose-600">Upload ulang</span>
                <?php endif; ?>
                <button type="submit" form="delStage1" onclick="return confirm('Hapus draf PDF Ketentuan Seleksi?')" class="text-xs font-semibold text-rose-600 hover:underline">
                  Hapus
                </button>
              </div>
            <?php else: ?>
              <span class="text-xs text-slate-400">Belum ada</span>
            <?php endif; ?>
          </div>
        </form>

        <form method="POST" enctype="multipart/form-data" class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
          <input type="hidden" name="action" value="upload_doc" />
          <input type="hidden" name="target" value="stage2" />
          <h2 class="text-sm font-bold text-amber-600">Draf PDF Informasi Wawancara</h2>
          <input type="file" name="pdf_file" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
          <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="submit" class="rounded-full bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700">
              Upload PDF
            </button>
            <?php if (!empty($settings['stage2_info_pdf'])): ?>
              <div class="flex items-center gap-3">
                <?php if (is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage2_info_pdf']))): ?>
                  <a href="../doc.php?f=<?= rawurlencode((string)$settings['stage2_info_pdf']) ?>" target="_blank" class="text-xs font-semibold text-emerald-700 hover:underline">
                    Lihat PDF Aktif
                  </a>
                <?php else: ?>
                  <span class="text-xs font-semibold text-rose-600">Upload ulang</span>
                <?php endif; ?>
                <button type="submit" form="delStage2" onclick="return confirm('Hapus draf PDF Informasi Wawancara?')" class="text-xs font-semibold text-rose-600 hover:underline">
                  Hapus
                </button>
              </div>
            <?php else: ?>
              <span class="text-xs text-slate-400">Belum ada</span>
            <?php endif; ?>
          </div>
        </form>
      </div>
      <form id="delStage1" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="stage1" /></form>
      <form id="delStage2" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="stage2" /></form>

      <!-- Pengaturan Teks, Link & Toggle -->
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
            <label class="mb-1 block text-xs font-semibold text-slate-700">Label Jadwal Tahap 1 (Opsional)</label>
            <input type="text" name="stage1_label" value="<?= e($settings['stage1_label']) ?>" placeholder="Kosongkan jika tidak ingin ditampilkan" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Label Jadwal Wawancara (Opsional)</label>
            <input type="text" name="stage2_label" value="<?= e($settings['stage2_label']) ?>" placeholder="Kosongkan jika tidak ingin ditampilkan" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm" />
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

        <div class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Custom Nama &amp; Tampilkan Tombol</h3>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <div class="mb-1 flex items-center justify-between">
                <label class="text-xs font-semibold text-slate-700">Tombol PDF Ketentuan</label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#1D63B8]">
                  <input type="checkbox" name="show_stage1_rules" value="1" <?= !isset($settings['show_stage1_rules']) || !empty($settings['show_stage1_rules']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                  Tampilkan
                </label>
              </div>
              <input type="text" name="btn_stage1_rules" value="<?= e($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio & Berkas') ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            </div>
            <div>
              <div class="mb-1 flex items-center justify-between">
                <label class="text-xs font-semibold text-slate-700">Tombol Formulir Submit</label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#1D63B8]">
                  <input type="checkbox" name="is_form_open" value="1" <?= !empty($settings['is_form_open']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                  Tampilkan
                </label>
              </div>
              <input type="text" name="btn_form_submit" value="<?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio & Berkas') ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            </div>
            <div>
              <div class="mb-1 flex items-center justify-between">
                <label class="text-xs font-semibold text-slate-700">Tombol PDF Wawancara</label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#1D63B8]">
                  <input type="checkbox" name="show_stage2_info" value="1" <?= !isset($settings['show_stage2_info']) || !empty($settings['show_stage2_info']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                  Tampilkan
                </label>
              </div>
              <input type="text" name="btn_stage2_info" value="<?= e($settings['btn_stage2_info'] ?? 'Informasi Seleksi Wawancara') ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            </div>
            <div>
              <div class="mb-1 flex items-center justify-between">
                <label class="text-xs font-semibold text-slate-700">Tombol Zoom Wawancara</label>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-[#1D63B8]">
                  <input type="checkbox" name="is_zoom_active" value="1" <?= !empty($settings['is_zoom_active']) ? 'checked' : '' ?> class="h-4 w-4 accent-[#1D63B8]" />
                  Tampilkan
                </label>
              </div>
              <input type="text" name="btn_zoom" value="<?= e($settings['btn_zoom'] ?? 'Zoom Wawancara') ?>" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
            </div>
          </div>
        </div>

        <div class="flex justify-end">
          <button type="submit" class="rounded-full bg-[#1D63B8] px-6 py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b]">
            Simpan Pengaturan
          </button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
