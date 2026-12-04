<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Makassar');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Simple .env loader (supports .env and .env.local without external libraries)
 */
function loadEnvFile(string $path): void {
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

$rootDir = dirname(__DIR__);
loadEnvFile($rootDir . '/.env');
loadEnvFile($rootDir . '/.env.local');

function envVal(string $key, string $default = ''): string {
    $val = getenv($key);
    return ($val === false) ? $default : (string)$val;
}

function getDb(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $host = envVal('DB_HOST', 'localhost');
    $port = envVal('DB_PORT', '3306');
    $name = envVal('DB_NAME', envVal('DB_DATABASE', 'maganghub_bps_barru'));
    $user = envVal('DB_USER', envVal('DB_USERNAME', 'root'));
    $pass = envVal('DB_PASSWORD', '');

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ensureFormUrlColumn(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $extraCols = [
            'form_url'           => 'TEXT DEFAULT NULL',
            'gdrive_webhook_url' => 'TEXT DEFAULT NULL',
            'form_start_at'      => 'DATETIME DEFAULT NULL',
            'form_end_at'        => 'DATETIME DEFAULT NULL',
            'template_doc'       => 'VARCHAR(255) DEFAULT NULL',
            'btn_stage1_rules'   => "VARCHAR(160) DEFAULT 'Ketentuan Seleksi Portofolio & Berkas'",
            'btn_template_doc'   => "VARCHAR(160) DEFAULT 'Unduh Format / Template'",
            'btn_form_submit'    => "VARCHAR(160) DEFAULT 'Formulir Submit Portofolio'",
            'btn_stage2_info'    => "VARCHAR(160) DEFAULT 'Informasi Seleksi Wawancara'",
            'btn_zoom'           => "VARCHAR(160) DEFAULT 'Zoom Wawancara'",
            'show_stage1_rules'  => 'TINYINT(1) NOT NULL DEFAULT 1',
            'show_form_submit'   => 'TINYINT(1) NOT NULL DEFAULT 1',
            'show_stage2_info'   => 'TINYINT(1) NOT NULL DEFAULT 1',
            'show_zoom'          => 'TINYINT(1) NOT NULL DEFAULT 1',
        ];
        foreach ($extraCols as $colName => $colDef) {
            $exists = $pdo->query("SHOW COLUMNS FROM page_settings LIKE '{$colName}'")->fetch();
            if (!$exists) {
                $pdo->exec("ALTER TABLE page_settings ADD COLUMN `{$colName}` {$colDef}");
            }
        }
        $driveCol = $pdo->query("SHOW COLUMNS FROM submissions LIKE 'gdrive_url'")->fetch();
        if (!$driveCol) {
            $pdo->exec('ALTER TABLE submissions ADD COLUMN `gdrive_url` TEXT DEFAULT NULL');
        }
    } catch (Throwable $e) {
        // Ignore if table doesn't exist yet
    }
}

function getPageSettings(PDO $pdo): array {
    ensureFormUrlColumn($pdo);
    $stmt = $pdo->query('SELECT * FROM page_settings WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();
    if (!$row) {
        return [
            'id' => 1,
            'header_title' => 'MagangHub BPS Kabupaten Barru',
            'header_subtitle' => 'Seleksi Formasi Asistensi Publisitas dan Kehumasan - BPS Kabupaten Barru',
            'stage1_label' => 'Seleksi Portofolio & Berkas: Coming Soon',
            'stage1_rules_pdf' => null,
            'form_url' => '',
            'is_form_open' => 1,
            'stage2_label' => 'Seleksi Wawancara: Coming Soon',
            'stage2_info_pdf' => null,
            'zoom_url' => 'https://zoom.us',
            'is_zoom_active' => 0,
            'contact_info' => 'Narahubung Panitia: WA 0812-3456-7890 | bps7311@bps.go.id',
        ];
    }
    return $row;
}

function getPrimaryPosition(PDO $pdo): array {
    $stmt = $pdo->query('SELECT id, name, quota FROM positions ORDER BY sort_order ASC, id ASC LIMIT 1');
    $row = $stmt->fetch();
    return $row ?: [
        'id' => 1,
        'name' => 'Asistensi Publisitas dan Kehumasan',
        'quota' => 1,
    ];
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['maganghub_admin']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function generateUuidV4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function getFormScheduleState(array $settings): array {
    if (empty($settings['is_form_open'])) {
        return [
            'open'   => false,
            'badge'  => 'Coming Soon',
            'reason' => 'Formulir pendaftaran saat ini sedang ditutup oleh panitia.',
            'note'   => '',
        ];
    }

    $now = time();
    $startStr = trim((string)($settings['form_start_at'] ?? ''));
    $endStr = trim((string)($settings['form_end_at'] ?? ''));
    $startTs = $startStr !== '' ? strtotime($startStr) : false;
    $endTs = $endStr !== '' ? strtotime($endStr) : false;

    if ($startTs !== false && $now < $startTs) {
        $fmt = date('d M Y, H:i', $startTs) . ' WITA';
        return [
            'open'   => false,
            'badge'  => 'Belum Dibuka',
            'reason' => 'Formulir baru dibuka mulai ' . $fmt . '.',
            'note'   => 'Dibuka mulai: ' . $fmt,
        ];
    }

    if ($endTs !== false && $now > $endTs) {
        $fmt = date('d M Y, H:i', $endTs) . ' WITA';
        return [
            'open'   => false,
            'badge'  => 'Waktu Habis',
            'reason' => 'Batas waktu pengumpulan berakhir pada ' . $fmt . '.',
            'note'   => 'Batas pengumpulan berakhir: ' . $fmt,
        ];
    }

    $note = '';
    if ($endTs !== false) {
        $note = 'Batas pengumpulan: ' . date('d M Y, H:i', $endTs) . ' WITA';
    }

    return [
        'open'   => true,
        'badge'  => 'Submit',
        'reason' => '',
        'note'   => $note,
    ];
}

function generateReceiptCode(): string {
    $year = date('Y');
    $rand = strtoupper(bin2hex(random_bytes(3)));
    return "MGH-{$year}-{$rand}";
}
