<?php
declare(strict_types=1);

$filename = basename((string)($_GET['f'] ?? ''));
if ($filename === '' || !str_ends_with(strtolower($filename), '.pdf')) {
    http_response_code(400);
    exit('Dokumen tidak valid.');
}

$filePath = __DIR__ . '/storage/docs/' . $filename;
if (!is_file($filePath)) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: public, max-age=300');
readfile($filePath);
exit;
