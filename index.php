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
        'stage1_label' => 'Seleksi Portofolio & Berkas: 31 Juli - 3 Agustus 2026',
        'stage1_rules_pdf' => null,
        'is_form_open' => 1,
        'stage2_label' => 'Seleksi Wawancara: 4 Agustus 2026',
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
          <span class="mr-1">&#128197;</span><?= e($settings['stage1_label']) ?>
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
            <button
              type="button"
              onclick="openSubmitModal()"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span>Formulir Submit Portofolio &amp; Berkas</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">Dibuka</span>
            </button>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span>Formulir Submit Portofolio &amp; Berkas</span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Ditutup</span>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- Bagian 2 — Seleksi Wawancara -->
      <section class="mt-7">
        <p class="mb-3 text-center text-[11px] font-bold uppercase leading-relaxed tracking-wider text-slate-500 sm:text-xs">
          <span class="mr-1">&#128197;</span><?= e($settings['stage2_label']) ?>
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

  <!-- Modal Formulir Submit -->
  <div id="submitModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl">
      <button type="button" onclick="closeSubmitModal()" class="absolute right-4 top-4 rounded-full px-3 py-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>

      <div id="submitFormWrap">
        <h3 class="pr-8 text-lg font-bold text-slate-900">Formulir Submit Portofolio &amp; Berkas</h3>
        <p class="mt-1 text-xs text-slate-500">Isi nama, nomor HP/WhatsApp, dan unggah file PDF (maks. 5 MB).</p>

        <div id="submitError" class="mt-4 hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700"></div>

        <form id="submitForm" class="mt-4 space-y-4">
          <div class="rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#1D63B8]">Formasi</p>
            <p class="mt-0.5 text-sm font-bold text-slate-900"><?= e($position['name']) ?></p>
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input type="text" name="full_name" required placeholder="Masukkan nama lengkap Anda" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
            <input type="tel" name="whatsapp" required placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Unggah File PDF (maks. 5 MB) <span class="text-rose-500">*</span></label>
            <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-700" />
          </div>

          <button id="submitBtn" type="submit" class="w-full rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b] disabled:opacity-60">
            Kirim Berkas
          </button>
        </form>
      </div>

      <div id="submitSuccessWrap" class="hidden py-4 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-600">&#10003;</div>
        <h3 class="text-xl font-bold text-slate-900">Berkas Berhasil Dikirim!</h3>
        <p class="mt-2 text-sm text-slate-600">
          Terima kasih, <span id="receiptName" class="font-semibold text-slate-900"></span>. Berkas Anda telah tercatat di database panitia.
        </p>
        <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
          <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Nomor Bukti Pengiriman</p>
          <p id="receiptCode" class="mt-2 font-mono text-2xl font-bold tracking-wider text-slate-900"></p>
          <p class="mt-2 text-xs text-slate-500">Simpan atau screenshot nomor bukti ini sebagai tanda terima.</p>
        </div>
        <button type="button" onclick="closeSubmitModal()" class="mt-6 w-full rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white hover:bg-[#17529b]">
          Selesai &amp; Kembali ke Portal
        </button>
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
    function openSubmitModal() {
      document.getElementById('submitError').classList.add('hidden');
      document.getElementById('submitFormWrap').classList.remove('hidden');
      document.getElementById('submitSuccessWrap').classList.add('hidden');
      document.getElementById('submitForm').reset();
      const m = document.getElementById('submitModal');
      m.classList.remove('hidden');
      m.classList.add('flex');
    }
    function closeSubmitModal() {
      const m = document.getElementById('submitModal');
      m.classList.add('hidden');
      m.classList.remove('flex');
    }

    document.getElementById('submitForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      const errBox = document.getElementById('submitError');
      const btn = document.getElementById('submitBtn');
      errBox.classList.add('hidden');

      const fileInput = this.querySelector('input[name="file"]');
      if (!fileInput.files || !fileInput.files[0]) {
        errBox.textContent = 'Mohon pilih file PDF terlebih dahulu.';
        errBox.classList.remove('hidden');
        return;
      }
      if (fileInput.files[0].size > 5 * 1024 * 1024) {
        errBox.textContent = 'Ukuran file PDF maksimal 5 MB.';
        errBox.classList.remove('hidden');
        return;
      }

      btn.disabled = true;
      btn.textContent = 'Mengirim Berkas...';
      try {
        const res = await fetch('submit.php', { method: 'POST', body: new FormData(this) });
        const data = await res.json();
        if (!res.ok) {
          errBox.textContent = data.error || 'Gagal mengirim berkas.';
          errBox.classList.remove('hidden');
          return;
        }
        document.getElementById('receiptName').textContent = data.full_name;
        document.getElementById('receiptCode').textContent = data.receipt_code;
        document.getElementById('submitFormWrap').classList.add('hidden');
        document.getElementById('submitSuccessWrap').classList.remove('hidden');
      } catch (err) {
        errBox.textContent = 'Gagal terhubung ke server.';
        errBox.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Kirim Berkas';
      }
    });
  </script>
</body>
</html>
