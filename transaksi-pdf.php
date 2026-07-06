<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();

$id = (int)($_GET['id'] ?? 0);

$db = Database::connect();
$stmt = $db->prepare("
    SELECT t.*, i.name as item_name, i.code as item_code, i.unit, u.name as user_name 
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN users u ON t.user_id = u.id
    WHERE t.id = ? LIMIT 1
");
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    die("Transaksi tidak ditemukan.");
}

// Muat autoloader Dompdf
require_once __DIR__ . '/vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);

// Tentuin label jenis transaksi
$typeLabel = '';
$typeColor = '';
if ($trx['type'] === 'in') {
    $typeLabel = 'PENERIMAAN BARANG (MASUK)';
    $typeColor = '#16a34a'; // Hijau
} elseif ($trx['type'] === 'out_usage') {
    $typeLabel = 'PEMAKAIAN BARANG (KELUAR)';
    $typeColor = '#2563eb'; // Biru
} else {
    $typeLabel = 'BARANG RUSAK / AFVAL (KELUAR)';
    $typeColor = '#d97706'; // Kuning Tua
}

$formattedDate = date('d F Y', strtotime($trx['transaction_date']));
$formattedTime = date('d/m/Y H:i', strtotime($trx['created_at']));

// Susun markup HTML buat PDF
$html = '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Transaksi - ' . htmlspecialchars($trx['transaction_code']) . '</title>
    <style>
        body {
            font-family: "Helvetica Neue", "Helvetica", Helvetica, Arial, sans-serif;
            color: #333;
            font-size: 14px;
            line-height: 1.6;
        }
        .header {
            border-bottom: 2px solid #ddd;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header table {
            width: 100%;
        }
        .brand {
            font-size: 24px;
            font-weight: bold;
            color: #0f172a;
        }
        .subtitle {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .title {
            text-align: right;
            font-size: 16px;
            font-weight: bold;
            color: ' . $typeColor . ';
        }
        .details {
            width: 100%;
            margin-bottom: 40px;
        }
        .details td {
            padding: 5px 0;
            vertical-align: top;
        }
        .details-label {
            font-weight: bold;
            color: #475569;
            width: 150px;
        }
        .details-value {
            color: #0f172a;
        }
        .table-items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 50px;
        }
        .table-items th {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 10px;
            font-weight: bold;
            color: #334155;
            text-align: left;
        }
        .table-items td {
            border: 1px solid #cbd5e1;
            padding: 12px 10px;
            color: #0f172a;
        }
        .description-box {
            background-color: #f8fafc;
            border-left: 3px solid #cbd5e1;
            padding: 10px;
            margin-top: 5px;
            font-style: italic;
            color: #475569;
        }
        .signatures {
            width: 100%;
            margin-top: 60px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
        }
        .signature-line {
            margin-top: 70px;
            font-weight: bold;
            text-decoration: underline;
        }
        .footer-note {
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            margin-top: 100px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="brand">SIP BAHAN PENOLONG</div>
                    <div class="subtitle">Sistem Informasi Persediaan Produksi</div>
                </td>
                <td style="text-align: right;">
                    <div class="title">' . $typeLabel . '</div>
                    <div style="font-size: 12px; color: #475569; margin-top: 5px;">Kode TRX: ' . htmlspecialchars($trx['transaction_code']) . '</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Details Metadata Section -->
    <table class="details">
        <tr>
            <td class="details-label">Tanggal Transaksi</td>
            <td style="width: 10px;">:</td>
            <td class="details-value">' . $formattedDate . '</td>
        </tr>
        <tr>
            <td class="details-label">Waktu Input System</td>
            <td>:</td>
            <td class="details-value">' . $formattedTime . ' WIB</td>
        </tr>
        <tr>
            <td class="details-label">Operator Pelapor</td>
            <td>:</td>
            <td class="details-value">' . htmlspecialchars($trx['user_name']) . '</td>
        </tr>
    </table>

    <!-- Main Content Table -->
    <table class="table-items">
        <thead>
            <tr>
                <th style="width: 15%;">Kode Barang</th>
                <th style="width: 55%;">Nama Barang Penolong</th>
                <th style="width: 15%; text-align: center;">Tipe</th>
                <th style="width: 15%; text-align: right;">Jumlah (Qty)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>' . htmlspecialchars($trx['item_code']) . '</td>
                <td>
                    <div style="font-weight: bold;">' . htmlspecialchars($trx['item_name']) . '</div>
                </td>
                <td style="text-align: center; font-weight: bold; color: ' . $typeColor . ';">' . ($trx['type'] === 'in' ? 'Masuk' : 'Keluar') . '</td>
                <td style="text-align: right; font-weight: bold;">' . number_format($trx['quantity']) . ' ' . htmlspecialchars($trx['unit']) . '</td>
            </tr>
        </tbody>
    </table>

    <!-- Memo/Description -->
    <div style="margin-bottom: 40px;">
        <div style="font-weight: bold; color: #475569; margin-bottom: 5px;">Keterangan / Memo:</div>
        <div class="description-box">
            ' . ($trx['description'] ? nl2br(htmlspecialchars($trx['description'])) : 'Tidak ada keterangan.') . '
        </div>
    </div>

    <!-- Signatures -->
    <table class="signatures">
        <tr>
            <td>
                <div>Disetujui Oleh,</div>
                <div class="signature-line">( Supervisor Gudang )</div>
            </td>
            <td>
                <div>Dilaporkan Oleh,</div>
                <div class="signature-line">' . htmlspecialchars($trx['user_name']) . '</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dibuat otomatis oleh Sistem Informasi Persediaan Bahan Penolong secara sah dan tidak memerlukan tanda tangan basah jika dicetak dari sistem.
    </div>

</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Tampilkan PDF di browser (lihat langsung)
$dompdf->stream("Bukti_Transaksi_" . $trx['transaction_code'] . ".pdf", ["Attachment" => false]);
exit;
