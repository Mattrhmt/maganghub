<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

$pdo = getDb();
ensureFormUrlColumn($pdo);
$tab = ($_GET['tab'] ?? 'cms') === 'submissions' ? 'submissions' : 'cms';
$flashOk = null;
$flashErr = null;

function handleDocUpload(PDO $pdo, string $inputName, string $target, ?string &$err): bool {
    if (empty($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return false;
    }
    $file = $_FILES[$inputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $code = (int)$file['error'];
        $err = match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server (maks. 12 MB).',
            default => 'Gagal menerima file upload (kode error PHP: ' . $code . ').',
        };
        return false;
    }
    if ((int)$file['size'] > 10 * 1024 * 1024) {
        $err = 'Ukuran file maksimal 10 MB.';
        return false;
    }

    $origName = basename((string)$file['name']);
    $lowerName = strtolower($origName);
    $docsDir = dirname(__DIR__) . '/storage/docs';
    if (!is_dir($docsDir)) {
        mkdir($docsDir, 0755, true);
    }

    if ($target === 'template') {
        $ext = '';
        foreach (['.docx', '.doc', '.pdf'] as $allowed) {
            if (str_ends_with($lowerName, $allowed)) {
                $ext = $allowed;
                break;
            }
        }
        if ($ext === '') {
            $err = 'File format/template harus berformat .doc, .docx, atau .pdf.';
            return false;
        }
        $savedName = 'format-template-' . time() . $ext;
        if (!move_uploaded_file($file['tmp_name'], $docsDir . '/' . $savedName)) {
            $err = 'Gagal menyimpan file template ke server.';
            return false;
        }
        $stmt = $pdo->prepare('UPDATE page_settings SET template_doc = ? WHERE id = 1');
        $stmt->execute([$savedName]);
        return true;
    }

    $fh = fopen($file['tmp_name'], 'rb');
    $magic = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if (!str_ends_with($lowerName, '.pdf') || $magic !== '%PDF-') {
        $err = 'File draf harus berupa PDF yang valid.';
        return false;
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

function deleteFromGoogleDrive(string $webhookUrl, string $gdriveUrl): bool {
    if ($webhookUrl === '' || $gdriveUrl === '' || !function_exists('curl_init')) {
        return false;
    }
    $fileId = '';
    if (preg_match('#/d/([a-zA-Z0-9_-]+)#', $gdriveUrl, $m)) {
        $fileId = $m[1];
    } elseif (preg_match('#[?&]id=([a-zA-Z0-9_-]+)#', $gdriveUrl, $m)) {
        $fileId = $m[1];
    }
    if ($fileId === '') {
        return false;
    }

    $payload = json_encode(['action' => 'delete', 'fileId' => $fileId]);
    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 25,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    if (!is_string($response)) {
        return false;
    }
    $decoded = json_decode($response, true);
    return is_array($decoded) && !empty($decoded['success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $tab = ($action === 'delete_submission') ? 'submissions' : 'cms';

    if ($action === 'save_settings') {
        $headerTitle = trim((string)($_POST['header_title'] ?? ''));
        $headerSubtitle = trim((string)($_POST['header_subtitle'] ?? ''));
        $stage1Label = trim((string)($_POST['stage1_label'] ?? ''));
        $isFormOpen = !empty($_POST['is_form_open']) ? 1 : 0;
        $gdriveWebhook = trim((string)($_POST['gdrive_webhook_url'] ?? ''));
        $rawStart = trim((string)($_POST['form_start_at'] ?? ''));
        $rawEnd = trim((string)($_POST['form_end_at'] ?? ''));
        $formStartAt = $rawStart !== '' ? str_replace('T', ' ', $rawStart) . (strlen($rawStart) === 16 ? ':00' : '') : null;
        $formEndAt = $rawEnd !== '' ? str_replace('T', ' ', $rawEnd) . (strlen($rawEnd) === 16 ? ':00' : '') : null;
        $stage2Label = trim((string)($_POST['stage2_label'] ?? ''));
        $zoomUrl = trim((string)($_POST['zoom_url'] ?? ''));
        $isZoomActive = $zoomUrl !== '' ? 1 : 0;
        $contactInfo = trim((string)($_POST['contact_info'] ?? ''));
        $btnStage1Rules = trim((string)($_POST['btn_stage1_rules'] ?? '')) ?: 'Ketentuan Seleksi Portofolio';
        $btnTemplateDoc = trim((string)($_POST['btn_template_doc'] ?? '')) ?: 'Unduh Format / Template';
        $btnFormSubmit = trim((string)($_POST['btn_form_submit'] ?? '')) ?: 'Formulir Submit Portofolio';
        $btnStage2Info = trim((string)($_POST['btn_stage2_info'] ?? '')) ?: 'Informasi Seleksi Wawancara';
        $btnZoom = trim((string)($_POST['btn_zoom'] ?? '')) ?: 'Zoom Wawancara';

        if ($headerTitle === '') {
            $flashErr = 'Judul utama wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'UPDATE page_settings
                 SET header_title = ?, header_subtitle = ?, stage1_label = ?, is_form_open = ?, gdrive_webhook_url = ?,
                     form_start_at = ?, form_end_at = ?,
                     stage2_label = ?, zoom_url = ?, is_zoom_active = ?, contact_info = ?,
                     btn_stage1_rules = ?, btn_template_doc = ?, btn_form_submit = ?, btn_stage2_info = ?, btn_zoom = ?
                 WHERE id = 1'
            );
            $stmt->execute([
                $headerTitle, $headerSubtitle, $stage1Label, $isFormOpen, $gdriveWebhook,
                $formStartAt, $formEndAt,
                $stage2Label, $zoomUrl, $isZoomActive, $contactInfo,
                $btnStage1Rules, $btnTemplateDoc, $btnFormSubmit, $btnStage2Info, $btnZoom,
            ]);

            $uploadErr = null;
            handleDocUpload($pdo, 'pdf_stage1', 'stage1', $uploadErr);
            if ($uploadErr === null) {
                handleDocUpload($pdo, 'file_template', 'template', $uploadErr);
            }
            if ($uploadErr === null) {
                handleDocUpload($pdo, 'pdf_stage2', 'stage2', $uploadErr);
            }

            if ($uploadErr !== null) {
                $flashErr = $uploadErr;
            } else {
                $flashOk = 'Semua pengaturan berhasil disimpan!';
            }
        }
    } elseif ($action === 'delete_doc') {
        $target = (string)($_POST['target'] ?? '');
        $colMap = [
            'stage1'   => 'stage1_rules_pdf',
            'template' => 'template_doc',
            'stage2'   => 'stage2_info_pdf',
        ];
        if (isset($colMap[$target])) {
            $col = $colMap[$target];
            $cur = getPageSettings($pdo);
            if (!empty($cur[$col])) {
                $oldPath = dirname(__DIR__) . '/storage/docs/' . basename((string)$cur[$col]);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $pdo->exec("UPDATE page_settings SET {$col} = NULL WHERE id = 1");
            $flashOk = 'File dokumen berhasil dihapus.';
        }
    } elseif ($action === 'delete_submission') {
        $subId = trim((string)($_POST['submission_id'] ?? ''));
        if ($subId !== '') {
            $stmt = $pdo->prepare('SELECT file_path, gdrive_url FROM submissions WHERE id = ? LIMIT 1');
            $stmt->execute([$subId]);
            $row = $stmt->fetch();
            if ($row) {
                if (!empty($row['file_path'])) {
                    $localPath = dirname(__DIR__) . '/storage/uploads/' . basename((string)$row['file_path']);
                    if (is_file($localPath)) {
                        @unlink($localPath);
                    }
                }
                $driveDeleted = false;
                if (!empty($row['gdrive_url'])) {
                    $curSettings = getPageSettings($pdo);
                    $webhook = trim((string)($curSettings['gdrive_webhook_url'] ?? ''));
                    if ($webhook !== '') {
                        $driveDeleted = deleteFromGoogleDrive($webhook, (string)$row['gdrive_url']);
                    }
                }
                $del = $pdo->prepare('DELETE FROM submissions WHERE id = ?');
                $del->execute([$subId]);
                $flashOk = $driveDeleted
                    ? 'Data pelamar berhasil dihapus dari server & Google Drive!'
                    : 'Data pelamar berhasil dihapus dari server.';
            }
        }
    }
}

$settings = getPageSettings($pdo);

$search = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT id, receipt_code, full_name, university_major, whatsapp, file_path, gdrive_url, created_at FROM submissions';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE full_name LIKE ? OR university_major LIKE ? OR receipt_code LIKE ? OR whatsapp LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();
$totalSubmissions = (int)$pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Pengaturan Portal — MagangHub BPS Barru</title>
  <link rel="icon" type="image/png" href="../public/Logo_BPS.png" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
  <header class="border-b border-slate-200 bg-white shadow-xs">
    <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex min-w-0 items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white p-1.5">
          <img src="../public/Logo_BPS.png" alt="Logo BPS" class="h-full w-full object-contain" />
        </div>
        <div class="min-w-0">
          <h1 class="truncate text-sm font-bold text-slate-900 sm:text-base">Pengaturan Portal — MagangHub BPS Barru</h1>
          <p class="truncate text-xs text-slate-500">Login sebagai: <?= e((string)$_SESSION['maganghub_admin']) ?></p>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0 sm:items-center">
        <a href="../index.php" target="_blank" class="rounded-full border border-slate-200 bg-white px-4 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-100">
          Lihat Portal Publik
        </a>
        <a href="logout.php" class="rounded-full border border-rose-200 bg-rose-50 px-4 py-2 text-center text-xs font-semibold text-rose-700 hover:bg-rose-100">
          Keluar
        </a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-5xl px-4 py-5 sm:py-6">
    <!-- Tabs -->
    <div class="mb-5 grid grid-cols-2 gap-2 border-b border-slate-200 pb-3 sm:mb-6 sm:flex">
      <a href="index.php?tab=cms" class="rounded-full px-4 py-2.5 text-center text-xs font-semibold sm:px-5 sm:text-sm <?= $tab === 'cms' ? 'bg-[#1D63B8] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
        Pengaturan Halaman
      </a>
      <a href="index.php?tab=submissions" class="rounded-full px-4 py-2.5 text-center text-xs font-semibold sm:px-5 sm:text-sm <?= $tab === 'submissions' ? 'bg-[#1D63B8] text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100' ?>">
        Data Pelamar (<?= $totalSubmissions ?>)
      </a>
    </div>

    <?php if ($tab === 'submissions'): ?>
      <div class="space-y-4">
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
          <form method="GET" class="flex w-full items-center gap-2 sm:w-auto">
            <input type="hidden" name="tab" value="submissions" />
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama, universitas, nomor..." class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-[#1D63B8] sm:w-64 sm:flex-none" />
            <button type="submit" class="shrink-0 rounded-xl bg-[#1D63B8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#17529b]">Cari</button>
          </form>
          <a href="export.php<?= $search !== '' ? '?q=' . rawurlencode($search) : '' ?>" class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-emerald-700 sm:w-auto sm:py-2">
            Export ZIP Portofolio
          </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
          <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3.5">No. Bukti &amp; Waktu</th>
                <th class="px-4 py-3.5">Nama &amp; Universitas</th>
                <th class="px-4 py-3.5">No. Telepon / WA</th>
                <th class="px-4 py-3.5">Berkas</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <?php if (empty($submissions)): ?>
                <tr>
                  <td colspan="4" class="px-4 py-10 text-center text-slate-400">Belum ada pelamar yang mengirim portofolio.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($submissions as $sub): ?>
                  <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 align-top">
                      <span class="font-mono text-xs font-bold text-[#1D63B8]"><?= e($sub['receipt_code']) ?></span>
                      <p class="mt-1 text-xs text-slate-500"><?= e($sub['created_at']) ?></p>
                    </td>
                    <td class="px-4 py-3.5 align-top">
                      <p class="font-semibold text-slate-900"><?= e($sub['full_name']) ?></p>
                      <p class="text-xs text-slate-500"><?= e($sub['university_major']) ?></p>
                    </td>
                    <td class="px-4 py-3.5 align-top text-slate-700"><?= e($sub['whatsapp']) ?></td>
                    <td class="px-4 py-3.5 align-top">
                      <div class="flex flex-wrap gap-2">
                        <?php if (!empty($sub['gdrive_url'])): ?>
                          <a href="<?= e($sub['gdrive_url']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                            Buka di Google Drive
                          </a>
                        <?php else: ?>
                          <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-400">
                            Belum di Drive
                          </span>
                        <?php endif; ?>
                        <button
                          type="button"
                          onclick="confirmDeleteSubmission('<?= e($sub['id']) ?>', '<?= e($sub['full_name']) ?>', <?= !empty($sub['gdrive_url']) ? 'true' : 'false' ?>)"
                          class="rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                        >
                          Hapus
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <form id="delSubmissionForm" method="POST" class="hidden">
        <input type="hidden" name="action" value="delete_submission" />
        <input type="hidden" name="submission_id" id="delSubmissionId" value="" />
      </form>

    <?php else: ?>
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
            <!-- Button 1: Preview PDF Ketentuan + Sticky Unduh Format -->
            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
              <span class="block text-xs font-bold text-slate-700">Button 1 — Preview Ketentuan &amp; Unduh Format</span>
              <input type="text" name="btn_stage1_rules" value="<?= e($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />

              <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">File Draf Ketentuan (PDF)</label>
                <input type="file" name="pdf_stage1" accept="application/pdf,.pdf" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
                <div class="mt-1.5 flex items-center justify-between text-xs">
                  <?php if (!empty($settings['stage1_rules_pdf']) && is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage1_rules_pdf']))): ?>
                    <a href="../preview.php" target="_blank" class="font-semibold text-emerald-700 hover:underline">Lihat Preview Aktif</a>
                    <button type="button" onclick="confirmDeleteDoc('delStage1', 'Draf PDF Ketentuan')" class="font-semibold text-rose-600 hover:underline">Hapus PDF</button>
                  <?php else: ?>
                    <span class="text-slate-400">Kosong &rarr; otomatis Coming Soon</span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="border-t border-slate-200 pt-3">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">File Format / Template Unduhan (DOC / DOCX / PDF)</label>
                <input type="text" name="btn_template_doc" value="<?= e($settings['btn_template_doc'] ?? 'Unduh Format / Template') ?>" placeholder="Teks tombol sticky di bawah preview" class="mb-2 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs" />
                <input type="file" name="file_template" accept=".doc,.docx,.pdf" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
                <div class="mt-1.5 flex items-center justify-between text-xs">
                  <?php if (!empty($settings['template_doc']) && is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['template_doc']))): ?>
                    <a href="../doc.php?f=<?= rawurlencode((string)$settings['template_doc']) ?>&dl=1" class="font-semibold text-emerald-700 hover:underline">Unduh Format Aktif</a>
                    <button type="button" onclick="confirmDeleteDoc('delTemplate', 'File Format / Template')" class="font-semibold text-rose-600 hover:underline">Hapus Format</button>
                  <?php else: ?>
                    <span class="text-slate-400">Belum ada file format/template</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Button 2: Form Submit + Auto-Upload Google Drive -->
            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-700">Button 2 — Formulir Submit Portofolio</span>
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-emerald-700">
                  <input type="checkbox" name="is_form_open" value="1" <?= !empty($settings['is_form_open']) ? 'checked' : '' ?> class="h-4 w-4 accent-emerald-600" />
                  Buka Form
                </label>
              </div>
              <input type="text" name="btn_form_submit" value="<?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />

              <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                  <label class="mb-1 block text-[11px] font-semibold text-slate-600">Waktu Mulai (WITA)</label>
                  <input type="datetime-local" name="form_start_at" value="<?= !empty($settings['form_start_at']) ? e(date('Y-m-d\TH:i', strtotime((string)$settings['form_start_at']))) : '' ?>" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs" />
                </div>
                <div>
                  <label class="mb-1 block text-[11px] font-semibold text-slate-600">Batas Akhir (WITA)</label>
                  <input type="datetime-local" name="form_end_at" value="<?= !empty($settings['form_end_at']) ? e(date('Y-m-d\TH:i', strtotime((string)$settings['form_end_at']))) : '' ?>" class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-xs" />
                </div>
              </div>

              <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">URL Auto-Upload Google Drive (Google Apps Script Web App)</label>
                <input type="url" name="gdrive_webhook_url" value="<?= e($settings['gdrive_webhook_url'] ?? '') ?>" placeholder="https://script.google.com/macros/s/.../exec" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">
                  Setiap berkas pelamar tersimpan di server &amp; otomatis ter-upload ke folder Google Drive Anda jika URL Apps Script ini diisi. Skrip siap pakai ada di <code class="rounded bg-slate-200 px-1">database/google-drive-bridge.gs</code>.
                </p>
              </div>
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
              <span class="block text-xs font-bold text-slate-700">Button 1 — PDF Wawancara</span>
              <input type="text" name="btn_stage2_info" value="<?= e($settings['btn_stage2_info'] ?? 'Informasi Seleksi Wawancara') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
              <input type="file" name="pdf_stage2" accept="application/pdf,.pdf" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs" />
              <div class="flex items-center justify-between text-xs">
                <?php if (!empty($settings['stage2_info_pdf']) && is_file(dirname(__DIR__) . '/storage/docs/' . basename((string)$settings['stage2_info_pdf']))): ?>
                  <a href="../dokumen/<?= rawurlencode((string)$settings['stage2_info_pdf']) ?>" target="_blank" class="font-semibold text-emerald-700 hover:underline">Lihat PDF Aktif</a>
                  <button type="button" onclick="confirmDeleteDoc('delStage2', 'Draf PDF Wawancara')" class="font-semibold text-rose-600 hover:underline">Hapus PDF</button>
                <?php else: ?>
                  <span class="text-slate-400">Kosong &rarr; otomatis Coming Soon</span>
                <?php endif; ?>
              </div>
            </div>

            <!-- Button 2 Wawancara (Link Zoom) -->
            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
              <span class="block text-xs font-bold text-slate-700">Button 2 — Link Wawancara</span>
              <input type="text" name="btn_zoom" value="<?= e($settings['btn_zoom'] ?? 'Zoom Wawancara') ?>" placeholder="Nama tombol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
              <input type="url" name="zoom_url" value="<?= e($settings['zoom_url']) ?>" placeholder="https://zoom.us/j/..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm" />
              <p class="text-[11px] text-slate-400">Kosongkan URL untuk otomatis <b>Coming Soon</b>.</p>
            </div>
          </div>
        </section>

        <div class="flex justify-end">
          <button type="submit" class="w-full rounded-full bg-[#1D63B8] px-7 py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b] sm:w-auto">
            Simpan Pengaturan
          </button>
        </div>
      </form>

      <form id="delStage1" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="stage1" /></form>
      <form id="delTemplate" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="template" /></form>
      <form id="delStage2" method="POST" class="hidden"><input type="hidden" name="action" value="delete_doc" /><input type="hidden" name="target" value="stage2" /></form>
    <?php endif; ?>
  </main>

  <script>
    function confirmDeleteDoc(formId, label) {
      Swal.fire({
        title: 'Hapus ' + label + '?',
        text: 'File ini akan dihapus permanen dari server.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById(formId).submit();
        }
      });
    }

    function confirmDeleteSubmission(id, name, hasDrive) {
      Swal.fire({
        title: 'Hapus Berkas Pelamar?',
        html: 'Data &amp; file milik <b>' + name + '</b> akan dihapus dari server' + (hasDrive ? ' <b>serta dipindahkan ke Trash Google Drive</b>.' : '.'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('delSubmissionId').value = id;
          document.getElementById('delSubmissionForm').submit();
        }
      });
    }

    <?php if ($flashOk): ?>
      Swal.fire({
        icon: 'success',
        title: 'Berhasil',
        text: <?= json_encode($flashOk) ?>,
        confirmButtonColor: '#1D63B8',
        timer: 2500,
        showConfirmButton: false
      });
    <?php elseif ($flashErr): ?>
      Swal.fire({
        icon: 'error',
        title: 'Gagal',
        text: <?= json_encode($flashErr) ?>,
        confirmButtonColor: '#1D63B8'
      });
    <?php endif; ?>
  </script>
</body>
</html>
