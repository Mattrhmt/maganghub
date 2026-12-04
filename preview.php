<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

$pdo = getDb();
$settings = getPageSettings($pdo);

$pdfFile = !empty($settings['stage1_rules_pdf']) ? basename((string)$settings['stage1_rules_pdf']) : '';
$pdfExists = $pdfFile !== '' && is_file(__DIR__ . '/storage/docs/' . $pdfFile);

$templateFile = !empty($settings['template_doc']) ? basename((string)$settings['template_doc']) : '';
$templateExists = $templateFile !== '' && is_file(__DIR__ . '/storage/docs/' . $templateFile);

$title = (string)($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio');
$templateBtnLabel = (string)($settings['btn_template_doc'] ?? 'Unduh Format / Template');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — <?= e($settings['header_title']) ?></title>
  <link rel="icon" type="image/png" href="public/Logo_BPS.png" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
    #pdfContainer canvas {
      width: 100% !important;
      height: auto !important;
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
      background: #fff;
    }
  </style>
</head>
<body class="min-h-screen bg-slate-100 pb-28 text-slate-900 antialiased">
  <!-- Top Header -->
  <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
      <div class="flex items-center gap-2.5 min-w-0">
        <a href="index.php" class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100">
          &larr; Kembali
        </a>
        <h1 class="truncate text-sm font-bold text-slate-900 sm:text-base"><?= e($title) ?></h1>
      </div>
      <?php if ($pdfExists): ?>
        <a href="doc.php?f=<?= rawurlencode($pdfFile) ?>&dl=1" class="shrink-0 text-xs font-semibold text-[#1D63B8] hover:underline">
          Unduh PDF
        </a>
      <?php endif; ?>
    </div>
  </header>

  <!-- PDF Content (Scrollable Canvas via PDF.js) -->
  <main class="mx-auto max-w-3xl px-3 py-5 sm:px-4">
    <?php if (!$pdfExists): ?>
      <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
        Dokumen ketentuan belum tersedia.
      </div>
    <?php else: ?>
      <div id="pdfLoading" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
        Memuat pratinjau dokumen...
      </div>
      <div id="pdfContainer" class="space-y-4"></div>
    <?php endif; ?>
  </main>

  <!-- Sticky Bottom Bar (Tidak Hilang Saat Di-Scroll) -->
  <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-4px_20px_rgba(15,23,42,0.08)] backdrop-blur">
    <div class="mx-auto flex max-w-3xl items-center justify-between gap-3">
      <?php if ($templateExists): ?>
        <div class="hidden sm:block">
          <p class="text-xs font-bold text-slate-800">Siap menyusun berkas?</p>
          <p class="text-[11px] text-slate-500">Unduh format template resmi sebelum mengunggah portofolio.</p>
        </div>
        <a
          href="doc.php?f=<?= rawurlencode($templateFile) ?>&dl=1"
          class="flex w-full items-center justify-center gap-2 rounded-full bg-[#1D63B8] px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#17529b] sm:w-auto"
        >
          <span>&#11015;</span>
          <span><?= e($templateBtnLabel) ?></span>
        </a>
      <?php else: ?>
        <div class="flex w-full items-center justify-between gap-3">
          <span class="text-xs font-medium text-slate-500">Format template belum diunggah panitia.</span>
          <a href="index.php" class="shrink-0 rounded-full bg-[#1D63B8] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#17529b]">
            Kembali ke Portal
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($pdfExists): ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
      (async function () {
        const url = 'doc.php?f=<?= rawurlencode($pdfFile) ?>';
        const loadingEl = document.getElementById('pdfLoading');
        const container = document.getElementById('pdfContainer');

        try {
          pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

          const pdf = await pdfjsLib.getDocument(url).promise;
          loadingEl.remove();

          for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
            const page = await pdf.getPage(pageNum);
            const scale = Math.min(window.devicePixelRatio || 1.5, 2) * 1.5;
            const viewport = page.getViewport({ scale });

            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            container.appendChild(canvas);

            await page.render({ canvasContext: ctx, viewport }).promise;
          }
        } catch (err) {
          loadingEl.innerHTML =
            'Gagal memuat pratinjau di browser ini. <a href="' + url + '" class="font-bold text-[#1D63B8] underline">Klik di sini untuk membuka/mengunduh PDF</a>.';
        }
      })();
    </script>
  <?php endif; ?>
</body>
</html>
