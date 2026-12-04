<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $expectedUser = envVal('ADMIN_USERNAME', 'admin');
    $expectedPass = envVal('ADMIN_PASSWORD', 'bpsbarru2026');

    if (hash_equals($expectedUser, $user) && hash_equals($expectedPass, $pass)) {
        session_regenerate_id(true);
        $_SESSION['maganghub_admin'] = $user;
        header('Location: index.php');
        exit;
    }
    $error = 'Username atau password panitia salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — MagangHub BPS Barru</title>
  <link rel="icon" type="image/png" href="../public/Logo_BPS.png" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
</head>
<body class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-white via-slate-50 to-sky-50/50 px-4 py-10 text-slate-900">
  <div class="w-full max-w-sm rounded-3xl border border-slate-200 bg-white p-7 shadow-xl">
    <div class="mb-6 flex flex-col items-center text-center">
      <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full border border-slate-200 bg-white p-2.5 shadow-sm">
        <img src="../public/Logo_BPS.png" alt="Logo BPS" class="h-full w-full object-contain" />
      </div>
      <h1 class="text-xl font-bold text-slate-900">Login</h1>
      <p class="mt-1 text-xs text-slate-500">Pengaturan Portal MagangHub BPS Kabupaten Barru</p>
    </div>

    <?php if ($error): ?>
      <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="mb-1 block text-xs font-semibold text-slate-700">Username</label>
        <input type="text" name="username" required autofocus placeholder="admin" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-semibold text-slate-700">Password</label>
        <input type="password" name="password" required placeholder="••••••••" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-[#1D63B8]" />
      </div>
      <button type="submit" class="w-full rounded-full bg-[#1D63B8] py-3 text-sm font-bold text-white shadow-md hover:bg-[#17529b]">
        Masuk Dashboard
      </button>
    </form>

    <div class="mt-6 text-center">
      <a href="../index.php" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 transition hover:text-[#1D63B8]">
        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        <span>Kembali ke Halaman Publik</span>
      </a>
    </div>
  </div>
</body>
</html>
