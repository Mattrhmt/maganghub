<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('Ekstensi PHP ZipArchive tidak aktif di server.');
}

$pdo = getDb();
$search = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT receipt_code, full_name, university_major, file_path FROM submissions';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE full_name LIKE ? OR university_major LIKE ? OR receipt_code LIKE ? OR whatsapp LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$uploadDir = dirname(__DIR__) . '/storage/uploads';
$tmpZip = tempnam(sys_get_temp_dir(), 'mgh_zip_');
if ($tmpZip === false) {
    http_response_code(500);
    exit('Gagal membuat file ZIP sementara.');
}

$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
    @unlink($tmpZip);
    http_response_code(500);
    exit('Gagal membuka arsip ZIP.');
}

$added = 0;
foreach ($rows as $r) {
    $fileName = basename((string)($r['file_path'] ?? ''));
    if ($fileName === '') {
        continue;
    }
    $fullPath = $uploadDir . '/' . $fileName;
    if (!is_file($fullPath)) {
        continue;
    }
    $safeName = trim((string)preg_replace('/[^A-Za-z0-9]+/', '_', (string)$r['full_name']), '_');
    $safeUniv = trim((string)preg_replace('/[^A-Za-z0-9]+/', '_', (string)$r['university_major']), '_');
    $entryName = ($safeName ?: 'Pelamar') . '_' . ($safeUniv ?: 'Kampus') . '_' . $r['receipt_code'] . '.pdf';
    $zip->addFile($fullPath, $entryName);
    $added++;
}
$zip->close();

if ($added === 0) {
    @unlink($tmpZip);
    http_response_code(404);
    exit('Belum ada file PDF portofolio yang tersedia untuk diunduh.');
}

$dateStamp = date('Y-m-d');
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="portofolio-maganghub-bps-barru-' . $dateStamp . '.zip"');
header('Content-Length: ' . filesize($tmpZip));
readfile($tmpZip);
@unlink($tmpZip);
exit;
