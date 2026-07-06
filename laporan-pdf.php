<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

Auth::requireLogin();
$db = Database::connect();

// Ambil filter input
$startDate = trim($_GET['start_date'] ?? date('Y-m-01'));
$endDate = trim($_GET['end_date'] ?? date('Y-m-d'));
$typeFilter = trim($_GET['type'] ?? '');
$itemId = (int) ($_GET['item_id'] ?? 0);

// Buat query
$query = "
    SELECT t.*, i.name as item_name, i.code as item_code, i.unit, u.name as user_name 
    FROM transactions t
    JOIN items i ON t.item_id = i.id
    JOIN users u ON t.user_id = u.id
    WHERE t.transaction_date BETWEEN ? AND ?
";
$params = [$startDate, $endDate];

if ($typeFilter !== '') {
    $query .= " AND t.type = ?";
    $params[] = $typeFilter;
}

if ($itemId > 0) {
    $query .= " AND t.item_id = ?";
    $params[] = $itemId;
}

$query .= " ORDER BY t.transaction_date ASC, t.created_at ASC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$reportData = $stmt->fetchAll();

// Ambil item spesifik jika di filter
$itemNameFilter = 'Semua Barang';
if ($itemId > 0) {
    $stmtItem = $db->prepare("SELECT name FROM items WHERE id = ? LIMIT 1");
    $stmtItem->execute([$itemId]);
    $itemNameFilter = $stmtItem->fetchColumn() ?: 'Semua Barang';
}

// Label tipe
$typeLabelFilter = 'Semua Tipe';
if ($typeFilter === 'in') {
    $typeLabelFilter = 'Penerimaan (Barang Masuk)';
} elseif ($typeFilter === 'out_usage') {
    $typeLabelFilter = 'Pemakaian (Barang Keluar)';
} elseif ($typeFilter === 'out_damaged') {
    $typeLabelFilter = 'Barang Rusak / Afval';
}

// Muat Dompdf Autoloader
require_once __DIR__ . '/vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);

// Hitung totals
$totalIn = 0;
$totalOut = 0;
$totalRows = count($reportData);

// Buat baris HTML
$rowsHtml = '';
if (empty($reportData)) {
    $rowsHtml = '<tr><td colspan="8" style="text-align: center; padding: 20px; color: #64748b;">Tidak ada data transaksi yang cocok dengan parameter filter.</td></tr>';
} else {
    foreach ($reportData as $row) {
        if ($row['type'] === 'in') {
            $totalIn += $row['quantity'];
            $typeText = 'Masuk';
            $typeCol = '#16a34a';
        } else {
            $totalOut += $row['quantity'];
            $typeText = ($row['type'] === 'out_usage') ? 'Pakai' : 'Rusak';
            $typeCol = ($row['type'] === 'out_usage') ? '#2563eb' : '#d97706';
        }

        $rowsHtml .= '
        <tr>
            <td style="font-size: 11px;">' . date('d/m/Y', strtotime($row['transaction_date'])) . '</td>
            <td style="font-weight: bold; font-size: 11px;">' . htmlspecialchars($row['transaction_code']) . '</td>
            <td style="font-size: 11px; font-family: monospace;">' . htmlspecialchars($row['item_code']) . '</td>
            <td style="font-size: 11px;">' . htmlspecialchars($row['item_name']) . '</td>
            <td style="text-align: center; font-weight: bold; color: ' . $typeCol . '; font-size: 11px;">' . $typeText . '</td>
            <td style="text-align: right; font-weight: bold; font-size: 11px;">' . number_format($row['quantity']) . ' ' . htmlspecialchars($row['unit']) . '</td>
            <td style="font-size: 10px; color: #475569;">' . htmlspecialchars($row['description'] ?: '-') . '</td>
            <td style="font-size: 10px;">' . htmlspecialchars($row['user_name']) . '</td>
        </tr>';
    }
}

$formattedStart = date('d/m/Y', strtotime($startDate));
$formattedEnd = date('d/m/Y', strtotime($endDate));
$printDate = date('d/m/Y H:i');

$html = '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi Persediaan</title>
    <style>
        body {
            font-family: "Helvetica Neue", "Helvetica", Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 12px;
            line-height: 1.5;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .subtitle {
            font-size: 10px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 20px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 10px;
            border-radius: 6px;
        }
        .meta-table td {
            padding: 3px 10px;
            vertical-align: top;
        }
        .meta-label {
            font-weight: bold;
            color: #475569;
            width: 120px;
        }
        .table-report {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .table-report th {
            background-color: #0f172a;
            border: 1px solid #334155;
            padding: 8px 6px;
            font-weight: bold;
            color: #ffffff;
            font-size: 10px;
            text-align: left;
        }
        .table-report td {
            border: 1px solid #e2e8f0;
            padding: 8px 6px;
            vertical-align: top;
        }
        .table-report tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .summary-row {
            background-color: #f1f5f9 !important;
            font-weight: bold;
        }
        .summary-row td {
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
        }
        .signatures {
            width: 100%;
            margin-top: 40px;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 50%;
            text-align: center;
        }
        .signature-line {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
        }
        .footer-note {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <div class="brand">LAPORAN MUTASI & TRANSAKSI PERSEDIAAN</div>
                    <div class="subtitle">Sistem Informasi Persediaan Bahan Penunjang Produksi</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Metadata Context Box -->
    <table class="meta-table">
        <tr>
            <td class="meta-label">Periode Laporan</td>
            <td style="width: 5px;">:</td>
            <td>' . $formattedStart . ' s/d ' . $formattedEnd . '</td>
            
            <td class="meta-label">Tipe Transaksi</td>
            <td style="width: 5px;">:</td>
            <td>' . $typeLabelFilter . '</td>
        </tr>
        <tr>
            <td class="meta-label">Filter Barang</td>
            <td>:</td>
            <td>' . htmlspecialchars($itemNameFilter) . '</td>
            
            <td class="meta-label">Dicetak Pada</td>
            <td>:</td>
            <td>' . $printDate . ' WIB</td>
        </tr>
    </table>

    <!-- Main Data Table -->
    <table class="table-report">
        <thead>
            <tr>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 18%;">Kode TRX</th>
                <th style="width: 12%;">Kode Brg</th>
                <th style="width: 20%;">Nama Barang</th>
                <th style="width: 8%; text-align: center;">Tipe</th>
                <th style="width: 12%; text-align: right;">Jumlah</th>
                <th style="width: 12%;">Memo / Catatan</th>
                <th style="width: 8%;">Operator</th>
            </tr>
        </thead>
        <tbody>
            ' . $rowsHtml . '
            
            <!-- Summary Row -->
            <tr class="summary-row">
                <td colspan="4" style="text-align: right; font-size: 11px;">TOTAL RINGKASAN (' . $totalRows . ' Baris Data) :</td>
                <td style="text-align: center; font-size: 11px; font-weight: bold; background-color: #f1f5f9;">MUTASI</td>
                <td style="text-align: right; font-size: 11px;">
                    <div style="color: #16a34a;">Masuk: +' . number_format($totalIn) . '</div>
                    <div style="color: #2563eb;">Keluar: -' . number_format($totalOut) . '</div>
                </td>
                <td colspan="2" style="background-color: #f1f5f9;"></td>
            </tr>
        </tbody>
    </table>

    <!-- Signatures -->
    <table class="signatures">
        <tr>
            <td>
                <div>Disetujui Oleh,</div>
                <div class="signature-line">( Supervisor Gudang )</div>
            </td>
            <td>
                <div>Dilaporkan Oleh,</div>
                <div class="signature-line">' . htmlspecialchars(Auth::getName()) . '</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Laporan Mutasi Persediaan Bahan Penolong - Dicetak oleh ' . htmlspecialchars(Auth::getUsername()) . ' - Halaman 1
    </div>

</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = "Laporan_Persediaan_" . date('Ymd_His') . ".pdf";
$dompdf->stream($filename, ["Attachment" => false]);
exit;
