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
        'header_title'       => 'MagangHub BPS Kabupaten Barru',
        'header_subtitle'    => 'Seleksi Formasi Asistensi Publisitas dan Kehumasan - BPS Kabupaten Barru',
        'stage1_label'       => 'Seleksi Portofolio',
        'stage1_rules_pdf'   => null,
        'template_doc'       => null,
        'is_form_open'       => 1,
        'stage2_label'       => 'Seleksi Wawancara',
        'stage2_info_pdf'    => null,
        'zoom_url'           => '',
        'contact_info'       => 'Narahubung Panitia: WA 0812-3456-7890 | bps7311@bps.go.id',
        'btn_stage1_rules'   => 'Ketentuan Seleksi Portofolio',
        'btn_form_submit'    => 'Formulir Submit Portofolio',
        'btn_stage2_info'    => 'Informasi Seleksi Wawancara',
        'btn_zoom'           => 'Zoom Wawancara',
    ];
    $position = ['id' => 1, 'name' => 'Asistensi Publisitas dan Kehumasan', 'quota' => 1];
}

$hasStage1Pdf = !empty($settings['stage1_rules_pdf']) && is_file(__DIR__ . '/storage/docs/' . basename((string)$settings['stage1_rules_pdf']));
$hasStage2Pdf = !empty($settings['stage2_info_pdf']) && is_file(__DIR__ . '/storage/docs/' . basename((string)$settings['stage2_info_pdf']));
$formState = getFormScheduleState($settings);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($settings['header_title']) ?></title>
  <link rel="icon" type="image/png" href="public/Logo_BPS.png" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

      <!-- Bagian 1 — Portofolio -->
      <section class="mt-7">
        <?php if (trim((string)$settings['stage1_label']) !== ''): ?>
          <p class="mb-3 text-center text-[11px] font-bold uppercase leading-relaxed tracking-wider text-slate-500 sm:text-xs">
            <?= e($settings['stage1_label']) ?>
          </p>
        <?php endif; ?>

        <div class="space-y-3">
          <?php if ($hasStage1Pdf): ?>
            <a
              href="preview.php"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span><?= e($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">Buka</span>
            </a>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span><?= e($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Coming Soon</span>
            </div>
          <?php endif; ?>

          <?php if ($formState['open']): ?>
            <button
              type="button"
              onclick="openSubmitModal()"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span><?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white"><?= e($formState['badge']) ?></span>
            </button>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span><?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500"><?= e($formState['badge']) ?></span>
            </div>
          <?php endif; ?>

          <?php if ($formState['note'] !== ''): ?>
            <p class="pt-0.5 text-center text-[11px] font-medium text-slate-500">
              <?= e($formState['note']) ?>
            </p>
          <?php endif; ?>
        </div>
      </section>

      <!-- Panduan Alur Peserta (Timeline Ringkas) -->
      <section class="mt-7 rounded-2xl border border-slate-200 bg-white/90 p-5 shadow-xs">
        <p class="mb-4 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500">
          Panduan Alur Pengumpulan Portofolio
        </p>
        <ol class="relative ml-3 space-y-4 border-l-2 border-sky-100 pl-5">
          <li class="relative">
            <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">1</span>
            <p class="text-xs font-bold text-slate-800">Baca Draf Ketentuan</p>
            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Klik tombol <b><?= e($settings['btn_stage1_rules'] ?? 'Ketentuan Seleksi Portofolio') ?></b> untuk membaca aturan seleksi.</p>
          </li>
          <li class="relative">
            <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">2</span>
            <p class="text-xs font-bold text-slate-800">Unduh Format Portofolio</p>
            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Klik tombol <b>Unduh Format Portofolio</b> yang ada di bagian bawah halaman ketentuan.</p>
          </li>
          <li class="relative">
            <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">3</span>
            <p class="text-xs font-bold text-slate-800">Lengkapi &amp; Simpan sebagai PDF</p>
            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Isi portofolio sesuai format lalu simpan dalam 1 file <b>PDF (maks. 20 MB)</b>.</p>
          </li>
          <li class="relative">
            <span class="absolute -left-[29px] top-0 flex h-5 w-5 items-center justify-center rounded-full bg-[#1D63B8] text-[10px] font-bold text-white">4</span>
            <p class="text-xs font-bold text-slate-800">Kembali &amp; Upload Portofolio</p>
            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Kembali ke halaman ini, klik <b><?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio') ?></b>, lalu unggah file PDF Anda sebelum batas waktu.</p>
          </li>
        </ol>
      </section>

      <!-- Bagian 2 — Wawancara -->
      <section class="mt-7">
        <?php if (trim((string)$settings['stage2_label']) !== ''): ?>
          <p class="mb-3 text-center text-[11px] font-bold uppercase leading-relaxed tracking-wider text-slate-500 sm:text-xs">
            <?= e($settings['stage2_label']) ?>
          </p>
        <?php endif; ?>

        <div class="space-y-3">
          <?php if ($hasStage2Pdf): ?>
            <a
              href="dokumen/<?= rawurlencode((string)$settings['stage2_info_pdf']) ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span><?= e($settings['btn_stage2_info'] ?? 'Informasi Seleksi Wawancara') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">PDF</span>
            </a>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span><?= e($settings['btn_stage2_info'] ?? 'Informasi Seleksi Wawancara') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Coming Soon</span>
            </div>
          <?php endif; ?>

          <?php if (trim((string)($settings['zoom_url'] ?? '')) !== ''): ?>
            <a
              href="<?= e($settings['zoom_url']) ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="flex w-full items-center justify-between gap-3 rounded-full bg-[#1D63B8] px-5 py-3.5 text-left text-[13px] font-bold leading-snug text-white shadow-md transition hover:-translate-y-0.5 hover:bg-[#17529b] sm:px-6 sm:py-4 sm:text-sm"
            >
              <span><?= e($settings['btn_zoom'] ?? 'Zoom Wawancara') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold text-white">Masuk</span>
            </a>
          <?php else: ?>
            <div class="flex w-full cursor-not-allowed items-center justify-between gap-3 rounded-full border border-slate-200 bg-slate-100 px-5 py-3.5 text-left text-[13px] font-semibold leading-snug text-slate-400 sm:px-6 sm:py-4 sm:text-sm">
              <span><?= e($settings['btn_zoom'] ?? 'Zoom Wawancara') ?></span>
              <span class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] text-slate-500">Coming Soon</span>
            </div>
          <?php endif; ?>
        </div>
      </section>
    </div>

    <!-- Footer -->
    <footer class="mt-12 w-full max-w-[520px] border-t border-slate-200 pt-5 text-center text-xs text-slate-500">
      <?php if (trim((string)$settings['contact_info']) !== ''): ?>
        <p><?= e($settings['contact_info']) ?></p>
      <?php endif; ?>
      <div class="mt-3 flex items-center justify-center gap-3">
        <span>&copy; <?= date('Y') ?> BPS Kabupaten Barru</span>
        <span>&bull;</span>
        <a href="admin/index.php" class="font-medium text-slate-600 underline-offset-4 hover:text-[#1D63B8] hover:underline">
          Login
        </a>
      </div>
    </footer>
  </main>

  <!-- Modal Formulir Submit Portofolio -->
  <div id="submitModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-3xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl">
      <button type="button" onclick="closeSubmitModal()" aria-label="Tutup" class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>

      <div id="submitFormWrap">
        <h3 class="pr-8 text-lg font-bold text-slate-900"><?= e($settings['btn_form_submit'] ?? 'Formulir Submit Portofolio') ?></h3>
        <p class="mt-1 text-xs text-slate-500">Lengkapi data diri dan unggah file portofolio (hanya PDF, maks. 20 MB).</p>

        <div id="submitError" class="mt-4 hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700"></div>

        <form id="submitForm" class="mt-4 space-y-4">
          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap <span class="text-rose-500">*</span></label>
            <input type="text" name="full_name" required placeholder="Masukkan nama lengkap Anda" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Asal Universitas / Kampus <span class="text-rose-500">*</span></label>
            <input type="text" name="university_major" required placeholder="Contoh: Universitas Hasanuddin" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor Telepon / WhatsApp <span class="text-rose-500">*</span></label>
            <input type="tel" name="whatsapp" required placeholder="08xxxxxxxxxx" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
          </div>

          <div>
            <label class="mb-1 block text-xs font-semibold text-slate-700">Unggah File Portofolio (Hanya PDF, maks. 20 MB) <span class="text-rose-500">*</span></label>
            <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-700" />
          </div>

          <button id="submitBtn" type="submit" class="w-full rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b] disabled:opacity-60">
            Kirim Portofolio
          </button>
        </form>
      </div>

      <div id="submitSuccessWrap" class="hidden py-4 text-center">
        <div class="mx-auto mb-3.5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 ring-8 ring-emerald-50">
          <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        </div>
        <h3 class="text-xl font-bold text-slate-900">Portofolio Berhasil Dikirim!</h3>
        <p class="mt-2 text-sm text-slate-600">
          Terima kasih, <span id="receiptName" class="font-semibold text-slate-900"></span> (<span id="receiptUniv" class="text-slate-700"></span>). Berkas Anda telah diterima.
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
    let isUploading = false;

    window.addEventListener('beforeunload', function (e) {
      if (isUploading) {
        e.preventDefault();
        e.returnValue = '';
      }
    });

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
      if (isUploading) return;
      const m = document.getElementById('submitModal');
      m.classList.add('hidden');
      m.classList.remove('flex');
    }

    document.getElementById('submitForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      if (isUploading) return;
      const errBox = document.getElementById('submitError');
      const btn = document.getElementById('submitBtn');
      errBox.classList.add('hidden');

      const fileInput = this.querySelector('input[name="file"]');
      if (!fileInput.files || !fileInput.files[0]) {
        Swal.fire({ icon: 'warning', title: 'File Belum Dipilih', text: 'Mohon pilih file PDF terlebih dahulu.', confirmButtonColor: '#1D63B8' });
        return;
      }
      if (!fileInput.files[0].name.toLowerCase().endsWith('.pdf')) {
        Swal.fire({ icon: 'error', title: 'Format Tidak Valid', text: 'Hanya file berformat PDF (.pdf) yang diperbolehkan.', confirmButtonColor: '#1D63B8' });
        return;
      }
      if (fileInput.files[0].size > 20 * 1024 * 1024) {
        Swal.fire({ icon: 'error', title: 'Ukuran Terlalu Besar', text: 'Ukuran file PDF maksimal 20 MB.', confirmButtonColor: '#1D63B8' });
        return;
      }

      isUploading = true;
      btn.disabled = true;
      btn.textContent = 'Mengunggah Portofolio...';

      Swal.fire({
        title: 'Mengunggah Portofolio...',
        html: 'Mohon tunggu, <b>jangan tutup halaman ini</b> sampai upload selesai sepenuhnya.',
        allowOutsideClick: false,
        allowEscapeKey: false,
        allowEnterKey: false,
        showConfirmButton: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      try {
        const res = await fetch('submit.php', { method: 'POST', body: new FormData(this) });
        const data = await res.json();
        isUploading = false;
        Swal.close();

        if (!res.ok) {
          Swal.fire({
            icon: 'error',
            title: 'Upload Gagal',
            text: data.error || 'Gagal mengirim berkas.',
            confirmButtonColor: '#1D63B8'
          });
          return;
        }
        document.getElementById('receiptName').textContent = data.full_name;
        document.getElementById('receiptUniv').textContent = data.university;
        document.getElementById('receiptCode').textContent = data.receipt_code;
        document.getElementById('submitFormWrap').classList.add('hidden');
        document.getElementById('submitSuccessWrap').classList.remove('hidden');
      } catch (err) {
        isUploading = false;
        Swal.close();
        Swal.fire({
          icon: 'error',
          title: 'Koneksi Terputus',
          text: 'Gagal terhubung ke server. Silakan coba lagi.',
          confirmButtonColor: '#1D63B8'
        });
      } finally {
        isUploading = false;
        btn.disabled = false;
        btn.textContent = 'Kirim Portofolio';
      }
    });
  </script>
</body>
</html>
