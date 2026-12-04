<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

$dbError = null;
try {
    $pdo = getDb();
    $settings = getPageSettings($pdo);
    $position = getPrimaryPosition($pdo);
} catch (Throwable $e) {
    $dbError = 'Gagal terhubung ke database MySQL. Periksa konfigurasi .env Anda.';
    $settings = [
        'header_title' => 'MagangHub BPS Kabupaten Barru',
        'header_subtitle' => 'Seleksi Formasi Asistensi Publisitas dan Kehumasan — BPS Kabupaten Barru',
        'stage1_label' => 'Seleksi Portofolio & Berkas: Coming Soon',
        'stage1_rules_pdf' => null,
        'form_url' => '',
        'is_form_open' => 1,
        'stage2_label' => 'Seleksi Wawancara: Coming Soon',
        'stage2_info_pdf' => null,
        'zoom_url' => '',
        'is_zoom_active' => 0,
        'contact_info' => 'Narahubung Panitia: WA 0812-3456-7890 | bps7311@bps.go.id',
    ];
    $position = ['id' => 1, 'name' => 'Asistensi Publisitas dan Kehumasan', 'quota' => 1];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($settings['header_title']) ?></title>
  <link rel="icon" type="image/png" href="public/Logo_BPS.png" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
  </style>
</head>
<body class="min-h-screen bg-gradient-to-b from-white via-slate-50 to-sky-50/50 text-slate-900 antialiased">
  <main class="flex min-h-screen flex-col items-center justify-between px-4 py-10">
    <div class="w-full max-w-[520px]">
      <?php if ($dbError): ?>
        <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-center text-xs font-medium text-rose-700">
          <?= e($dbError) ?>
        </div>
      <?php endif; ?>

      <!-- Header Profil -->
      <header class="flex flex-col items-center text-center">
        <div class="mb-3.5 flex h-20 w-20 items-center justify-center rounded-full border border-slate-200 bg-white p-2.5 shadow-md sm:h-24 sm:w-24 sm:p-3">
          <img src="public/Logo_BPS.png" alt="Logo BPS Kabupaten Barru" class="h-full w-full object-contain" />
        </div>
        <h1 class="text-xl font-extrabold leading-snug tracking-tight text-slate-900 sm:text-[26px]">
          <?= e($settings['header_title']) ?>
        </h1>
        <p class="mt-1.5 max-w-md text-xs leading-relaxed text-slate-600 sm:text-sm">
          <?= e($settings['header_subtitle']) ?>
        </p>
        <div class="mt-3.5 flex flex-wrap justify-center gap-1.5">
          <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3.5 py-1 text-xs font-semibold text-[#1D63B8]">
            <?= e($position['name']) ?>
          </span>
        </div>
      </header>

      <!-- Bagian 1 — Seleksi Portofolio & Berkas -->
      <section class="mt-7">
        <p class="mb-3 text-center text-[11px] font-bold uppercase leading-relaxed tracking-wider text-slate-500 sm:text-xs">
          <?= e($settings['stage1_label']) ?>
        </p>

        <div class="space-y-3">
          <?php if (!empty($settings['stage1_rules_pdf'])): ?>
            <button
              type="button"
              onclick="openPdfModal('Ketentuan Seleksi Portofolio & Berkas', 'doc.php?f=<?= rawurlencode((string)$settings['stage1_rules_pdf']) ?>')"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span>Ketentuan Seleksi Portofolio &amp; Berkas</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">PDF</span>
            </button>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span>Ketentuan Seleksi Portofolio &amp; Berkas</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Belum Tersedia</span>
            </div>
          <?php endif; ?>

          <?php if (!empty($settings['is_form_open'])): ?>
            <?php if (!empty($settings['form_url'])): ?>
              <a
                href="<?= e($settings['form_url']) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
              >
                <span>Formulir Submit Portofolio &amp; Berkas</span>
                <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">Buka</span>
              </a>
            <?php else: ?>
              <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
                <span>Formulir Submit Portofolio &amp; Berkas</span>
                <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Belum Tersedia</span>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </section>

      <!-- Bagian 2 — Seleksi Wawancara -->
      <section class="mt-7">
        <p class="mb-3 text-center text-[11px] font-bold uppercase leading-relaxed tracking-wider text-slate-500 sm:text-xs">
          <?= e($settings['stage2_label']) ?>
        </p>

        <div class="space-y-3">
          <?php if (!empty($settings['stage2_info_pdf'])): ?>
            <button
              type="button"
              onclick="openPdfModal('Informasi Seleksi Wawancara', 'doc.php?f=<?= rawurlencode((string)$settings['stage2_info_pdf']) ?>')"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span>Informasi Seleksi Wawancara</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">PDF</span>
            </button>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span>Informasi Seleksi Wawancara</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Belum Tersedia</span>
            </div>
          <?php endif; ?>

          <?php if (!empty($settings['is_zoom_active']) && !empty($settings['zoom_url'])): ?>
            <a
              href="<?= e($settings['zoom_url']) ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span>Zoom Wawancara</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">Masuk</span>
            </a>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span>Zoom Wawancara</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Belum Aktif</span>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </div>

    <!-- Footer -->
    <footer class="mt-12 w-full max-w-[520px] border-t border-slate-200 pt-5 text-center text-xs text-slate-500">
      <p><?= e($settings['contact_info']) ?></p>
      <div class="mt-3 flex items-center justify-center gap-3">
        <span>&copy; <?= date('Y') ?> BPS Kabupaten Barru</span>
        <span>&bull;</span>
        <a href="admin/index.php" class="font-medium text-slate-600 underline-offset-4 hover:text-[#1D63B8] hover:underline">
          Login
        </a>
      </div>
    </footer>
  </main>

  <!-- Modal PDF Viewer -->
  <div id="pdfModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl">
      <button type="button" onclick="closePdfModal()" class="absolute right-4 top-4 rounded-full px-3 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
      <h3 id="pdfModalTitle" class="pr-8 text-lg font-bold text-slate-900"></h3>
      <div class="mt-4 flex flex-1 flex-col gap-3 overflow-hidden">
        <div class="h-[60vh] w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
          <iframe id="pdfModalFrame" src="" class="h-full w-full"></iframe>
        </div>
        <div class="flex flex-wrap gap-2">
          <a id="pdfModalDownload" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex flex-1 items-center justify-center rounded-full bg-[#1D63B8] py-2.5 text-sm font-bold text-white hover:bg-[#17529b]">
            Buka / Unduh PDF
          </a>
          <button type="button" onclick="closePdfModal()" class="inline-flex flex-1 items-center justify-center rounded-full border border-slate-200 bg-slate-100 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-200">
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    function openPdfModal(title, url) {
      document.getElementById('pdfModalTitle').textContent = title;
      document.getElementById('pdfModalFrame').src = url;
      document.getElementById('pdfModalDownload').href = url;
      const m = document.getElementById('pdfModal');
      m.classList.remove('hidden');
      m.classList.add('flex');
    }
    function closePdfModal() {
      const m = document.getElementById('pdfModal');
      document.getElementById('pdfModalFrame').src = '';
      m.classList.add('hidden');
      m.classList.remove('flex');
    }
  </script>
</body>
</html>
