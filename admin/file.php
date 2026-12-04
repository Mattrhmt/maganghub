<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

$filename = basename((string)($_GET['f'] ?? ''));
if ($filename === '' || !str_ends_with(strtolower($filename), '.pdf')) {
    http_response_code(400);
    exit('File tidak valid.');
}

$filePath = dirname(__DIR__) . '/storage/uploads/' . $filename;
if (!is_file($filePath)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=3600');
readfile($filePath);
exit;
