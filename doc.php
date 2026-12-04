<?php
declare(strict_types=1);

$filename = basename((string)($_GET['f'] ?? ''));
$forceDownload = !empty($_GET['dl']);
$lower = strtolower($filename);

$mimeMap = [
    '.pdf'  => ['type' => 'application/pdf', 'disposition' => $forceDownload ? 'attachment' : 'inline'],
    '.doc'  => ['type' => 'application/msword', 'disposition' => 'attachment'],
    '.docx' => ['type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'disposition' => 'attachment'],
];

$matched = null;
foreach ($mimeMap as $ext => $meta) {
    if ($filename !== '' && str_ends_with($lower, $ext)) {
        $matched = $meta;
        break;
    }
}

if ($matched === null) {
    http_response_code(400);
    exit('Dokumen tidak valid.');
}

$filePath = __DIR__ . '/storage/docs/' . $filename;
if (!is_file($filePath)) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

header('Content-Type: ' . $matched['type']);
header('Content-Disposition: ' . $matched['disposition'] . '; filename="' . $filename . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: public, max-age=300');
readfile($filePath);
exit;
