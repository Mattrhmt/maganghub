<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan.']);
    exit;
}

try {
    $pdo = getDb();
    $settings = getPageSettings($pdo);
    if (empty($settings['is_form_open'])) {
        http_response_code(403);
        echo json_encode(['error' => 'Maaf, formulir pendaftaran saat ini sedang ditutup.']);
        exit;
    }

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $whatsapp = trim((string)($_POST['whatsapp'] ?? ''));

    if ($fullName === '' || $whatsapp === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Nama Lengkap dan Nomor HP / WhatsApp wajib diisi.']);
        exit;
    }

    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['error' => 'Mohon unggah file PDF (maks. 5 MB).']);
        exit;
    }

    $file = $_FILES['file'];
    $maxBytes = 5 * 1024 * 1024;
    if ((int)$file['size'] > $maxBytes) {
        http_response_code(400);
        echo json_encode(['error' => 'Ukuran file PDF melebihi batas maksimal 5 MB.']);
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
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $savedFileName)) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal menyimpan file PDF ke server.']);
        exit;
    }

    $position = getPrimaryPosition($pdo);
    $receiptCode = generateReceiptCode();

    $stmt = $pdo->prepare(
        'INSERT INTO submissions (id, receipt_code, position_id, full_name, nik_or_reg_no, whatsapp, university_major, file_path, original_filename, portfolio_link)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $submissionId,
        $receiptCode,
        (int)$position['id'],
        $fullName,
        '',
        $whatsapp,
        '',
        $savedFileName,
        substr($origName, 0, 200),
        null,
    ]);

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'receipt_code' => $receiptCode,
        'position_name' => $position['name'],
        'full_name' => $fullName,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Terjadi kesalahan server. Pastikan koneksi database sudah benar.']);
}
