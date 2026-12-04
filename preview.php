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
        <a href="index.php" aria-label="Kembali" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50">
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        </a>
        <h1 class="truncate text-sm font-bold text-slate-900 sm:text-base"><?= e($title) ?></h1>
      </div>
      <div class="flex shrink-0 items-center gap-2">
        <button type="button" onclick="openGuideModal()" aria-label="Panduan Alur" class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-xs font-bold text-slate-600 transition hover:bg-slate-50" title="Panduan Alur">
          ?
        </button>
        <?php if ($pdfExists): ?>
          <a href="doc.php?f=<?= rawurlencode($pdfFile) ?>&dl=1" class="text-xs font-semibold text-[#1D63B8] hover:underline">
            Unduh PDF
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- PDF Content (Scrollable Canvas via PDF.js) -->
  <main class="mx-auto max-w-3xl px-3 py-5 sm:px-4">
    <?php if (!$pdfExists): ?>
      <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-xs">
        Dokumen ketentuan belum tersedia.
      </div>
    <?php else: ?>
      <div id="pdfLoader" class="flex flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white py-20 shadow-xs">
        <svg class="h-9 w-9 animate-spin text-[#1D63B8]" viewBox="0 0 24 24" fill="none">
          <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
          <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4z"></path>
        </svg>
        <p class="mt-3 text-xs font-semibold text-slate-500">Memuat dokumen...</p>
      </div>
      <div id="pdfContainer" class="space-y-4"></div>
    <?php endif; ?>
  </main>

  <!-- Sticky Bottom Bar (Tidak Hilang Saat Di-Scroll) -->
  <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-[0_-4px_20px_rgba(15,23,42,0.08)] backdrop-blur">
    <div class="mx-auto flex max-w-3xl items-center justify-between gap-3">
      <?php if ($templateExists): ?>
        <p class="hidden text-xs font-bold text-slate-700 sm:block">Unduh Format Portofolio</p>
        <a
          href="doc.php?f=<?= rawurlencode($templateFile) ?>&dl=1"
          class="flex w-full items-center justify-center gap-2 rounded-full bg-[#1D63B8] px-6 py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#17529b] sm:w-auto"
        >
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
          <span>Unduh Format Portofolio</span>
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

  <!-- Modal Panduan Alur (Muncul Otomatis Saat Dibuka) -->
  <div id="guideModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl">
      <button type="button" onclick="closeGuideModal()" aria-label="Tutup" class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>

      <p class="text-[11px] font-bold uppercase tracking-wider text-[#1D63B8]">Panduan Peserta</p>
      <h2 class="mt-1 pr-6 text-lg font-extrabold text-slate-900">Alur Pengumpulan Portofolio</h2>

      <ol class="relative ml-3 mt-5 space-y-4 border-l-2 border-sky-100 pl-5">
        <li class="relative">
          <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">1</span>
          <p class="text-xs font-bold text-slate-800">Baca Draf Ketentuan</p>
          <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Pelajari seluruh syarat &amp; ketentuan portofolio pada halaman ini.</p>
        </li>
        <li class="relative">
          <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">2</span>
          <p class="text-xs font-bold text-slate-800">Unduh Format Portofolio</p>
          <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Klik tombol <b>Unduh Format Portofolio</b> yang selalu tersedia di bagian bawah layar.</p>
        </li>
        <li class="relative">
          <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">3</span>
          <p class="text-xs font-bold text-slate-800">Lengkapi &amp; Simpan sebagai PDF</p>
          <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Susun portofolio sesuai format lalu simpan dalam 1 file <b>PDF (maks. 20 MB)</b>.</p>
        </li>
        <li class="relative">
          <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">4</span>
          <p class="text-xs font-bold text-slate-800">Kembali &amp; Upload Portofolio</p>
          <p class="mt-0.5 text-xs leading-relaxed text-slate-500">Kembali ke halaman depan lalu klik <b><?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio') ?></b> untuk mengunggah berkas Anda.</p>
        </li>
      </ol>

      <button type="button" onclick="closeGuideModal()" class="mt-6 w-full rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white shadow-md transition hover:bg-[#17529b]">
        Saya Paham, Lihat Ketentuan
      </button>
    </div>
  </div>

  <script>
    function openGuideModal() {
      const m = document.getElementById('guideModal');
      m.classList.remove('hidden');
      m.classList.add('flex');
    }
    function closeGuideModal() {
      const m = document.getElementById('guideModal');
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  </script>

  <?php if ($pdfExists): ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
      (async function () {
        const url = 'doc.php?f=<?= rawurlencode($pdfFile) ?>';
        const loader = document.getElementById('pdfLoader');
        const container = document.getElementById('pdfContainer');

        try {
          pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

          const pdf = await pdfjsLib.getDocument(url).promise;
          if (loader) loader.remove();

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
          if (loader) loader.remove();
          container.innerHTML =
            '<div class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-600">Gagal memuat pratinjau. <a href="' + url + '" class="font-bold text-[#1D63B8] underline">Buka / Unduh PDF</a></div>';
        }
      })();
    </script>
  <?php endif; ?>
</body>
</html>
