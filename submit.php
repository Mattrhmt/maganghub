<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan.']);
    exit;
}

function uploadToGoogleDrive(string $webhookUrl, string $filePath, string $driveFilename, string $mimeType): ?string {
    if ($webhookUrl === '' || !function_exists('curl_init')) {
        return null;
    }
    $bytes = @file_get_contents($filePath);
    if ($bytes === false) {
        return null;
    }

    $payload = json_encode([
        'filename'   => $driveFilename,
        'mimeType'   => $mimeType,
        'fileBase64' => base64_encode($bytes),
    ]);

    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_POSTREDIR      => 7,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    if (!is_string($response)) {
        return null;
    }
    $decoded = json_decode($response, true);
    if (is_array($decoded) && !empty($decoded['success']) && !empty($decoded['fileUrl'])) {
        return (string)$decoded['fileUrl'];
    }
    return null;
}

try {
    $pdo = getDb();
    $settings = getPageSettings($pdo);
    $formState = getFormScheduleState($settings);
    if (!$formState['open']) {
        http_response_code(403);
        echo json_encode(['error' => $formState['reason'] ?: 'Maaf, formulir pendaftaran saat ini sedang ditutup.']);
        exit;
    }

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $university = trim((string)($_POST['university_major'] ?? ''));
    $whatsapp = trim((string)($_POST['whatsapp'] ?? ''));

    if ($fullName === '' || $university === '' || $whatsapp === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Nama Lengkap, Asal Universitas, dan Nomor Telepon wajib diisi.']);
        exit;
    }

    if (empty($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(['error' => 'File tidak terkirim (kemungkinan ukuran melebihi batas server).']);
        exit;
    }

    if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $code = (int)$_FILES['file']['error'];
        $msg = match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server (maks. 30 MB).',
            UPLOAD_ERR_NO_FILE => 'Mohon pilih file PDF portofolio terlebih dahulu.',
            default => 'Gagal menerima file upload (kode error: ' . $code . ').',
        };
        http_response_code(400);
        echo json_encode(['error' => $msg]);
        exit;
    }

    $file = $_FILES['file'];
    $maxBytes = 30 * 1024 * 1024;
    if ((int)$file['size'] > $maxBytes) {
        http_response_code(400);
        echo json_encode(['error' => 'Ukuran file PDF melebihi batas maksimal 30 MB.']);
        exit;
    }

    $origName = basename((string)$file['name']);
    if (!str_ends_with(strtolower($origName), '.pdf')) {
        http_response_code(400);
        echo json_encode(['error' => 'File yang diunggah harus berformat PDF (.pdf).']);
        exit;
    }

    $fh = fopen($file['tmp_name'], 'rb');
    $header = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if ($header !== '%PDF-') {
        http_response_code(400);
        echo json_encode(['error' => 'File yang diunggah bukan file PDF yang valid.']);
        exit;
    }

    $uploadDir = __DIR__ . '/storage/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $submissionId = generateUuidV4();
    $savedFileName = $submissionId . '.pdf';
    $savedFullPath = $uploadDir . '/' . $savedFileName;
    if (!move_uploaded_file($file['tmp_name'], $savedFullPath)) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal menyimpan file PDF ke server.']);
        exit;
    }

    $position = getPrimaryPosition($pdo);
    $receiptCode = generateReceiptCode();

    // Auto-upload ke Google Drive jika Webhook URL diisi di /admin/
    $gdriveUrl = null;
    $webhookUrl = trim((string)($settings['gdrive_webhook_url'] ?? ''));
    if ($webhookUrl !== '') {
        $safeName = preg_replace('/[^A-Za-z0-9]+/', '_', $fullName);
        $safeUniv = preg_replace('/[^A-Za-z0-9]+/', '_', $university);
        $driveFilename = trim($safeName, '_') . '_' . trim($safeUniv, '_') . '_' . $receiptCode . '.pdf';
        $gdriveUrl = uploadToGoogleDrive($webhookUrl, $savedFullPath, $driveFilename, 'application/pdf');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO submissions (id, receipt_code, position_id, full_name, nik_or_reg_no, whatsapp, university_major, file_path, original_filename, portfolio_link, gdrive_url)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $submissionId,
        $receiptCode,
        (int)$position['id'],
        $fullName,
        '',
        $whatsapp,
        $university,
        $savedFileName,
        substr($origName, 0, 200),
        null,
        $gdriveUrl,
    ]);

    http_response_code(201);
    echo json_encode([
        'success'       => true,
        'receipt_code'  => $receiptCode,
        'full_name'     => $fullName,
        'university'    => $university,
        'synced_drive'  => $gdriveUrl !== null,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Terjadi kesalahan server saat menyimpan berkas.']);
}
