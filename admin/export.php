<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/inc/config.php';
requireAdmin();

$pdo = getDb();
$search = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT receipt_code, created_at, full_name, whatsapp, original_filename, file_path
        FROM submissions';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE full_name LIKE ? OR receipt_code LIKE ? OR whatsapp LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$dateStamp = date('Y-m-d');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="rekap-pelamar-maganghub-bps-barru-' . $dateStamp . '.csv"');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
fputcsv($out, ['No. Bukti', 'Tanggal Kirim', 'Nama Lengkap', 'Nomor HP / WhatsApp', 'File PDF']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['receipt_code'],
        $r['created_at'],
        $r['full_name'],
        $r['whatsapp'],
        $r['original_filename'] ?: ($r['file_path'] ?: '-'),
    ]);
}
fclose($out);
exit;
