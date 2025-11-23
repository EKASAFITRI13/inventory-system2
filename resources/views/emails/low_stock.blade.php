<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #dc2626;
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .warning-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 30px;
        }
        .alert-box {
            background-color: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .alert-box h2 {
            margin-top: 0;
            color: #dc2626;
            font-size: 18px;
        }
        .stock-info {
            background-color: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 1px solid #e5e7eb;
        }
        .stock-info table {
            width: 100%;
            border-collapse: collapse;
        }
        .stock-info td {
            padding: 10px;
            border-bottom: 1px solid #e5e7eb;
        }
        .stock-info tr:last-child td {
            border-bottom: none;
        }
        .stock-info td:first-child {
            font-weight: bold;
            width: 50%;
            color: #6b7280;
        }
        .stock-info td:last-child {
            text-align: right;
        }
        .stock-critical {
            color: #dc2626;
            font-size: 24px;
            font-weight: bold;
        }
        .action-box {
            background-color: #fff7ed;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .action-box strong {
            color: #92400e;
        }
        .action-box ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        .action-box li {
            margin: 8px 0;
        }
        .tip-box {
            background-color: #fef3c7;
            padding: 15px;
            border-radius: 4px;
            margin-top: 20px;
            border-left: 4px solid #f59e0b;
        }
        .footer {
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            padding: 20px;
            border-top: 1px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="warning-icon">⚠️</div>
            <h1>Peringatan Stok Menipis</h1>
        </div>
        
        <div class="content">
            <div class="alert-box">
                <h2>Stok Barang Tersisa 20 atau Kurang!</h2>
                <p>Barang berikut memerlukan perhatian segera untuk penambahan stok:</p>
            </div>

            <div class="stock-info">
                <table>
                    <tr>
                        <td>Nama Barang:</td>
                        <td><strong>{{ $item->name }}</strong></td>
                    </tr>
                    <tr>
                        <td>Stok Tersedia:</td>
                        <td>
                            <span class="stock-critical">{{ $item->available_stock }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td>Total Stok:</td>
                        <td>{{ $item->total_stock }}</td>
                    </tr>
                    <tr>
                        <td>Stok Dipinjam:</td>
                        <td>{{ $item->unavailable_stock }}</td>
                    </tr>
                </table>
            </div>

            <div class="action-box">
                <strong>📋 Tindakan yang Disarankan:</strong>
                <ul>
                    <li>Segera lakukan pemesanan stok baru</li>
                    <li>Periksa riwayat peminjaman untuk estimasi kebutuhan</li>
                    <li>Hubungi supplier untuk konfirmasi ketersediaan</li>
                    <li>Pertimbangkan untuk meningkatkan buffer stok minimum</li>
                </ul>
            </div>

            <div class="tip-box">
                💡 <strong>Tips:</strong> Untuk barang dengan tingkat peminjaman tinggi, pertimbangkan untuk menaikkan jumlah stok minimum agar tidak sering kehabisan.
            </div>
        </div>

        <div class="footer">
            <p>
                Email ini dikirim secara otomatis oleh Sistem Manajemen Inventori<br>
                Tanggal: {{ now()->format('d F Y, H:i') }} WIB
            </p>
        </div>
    </div>
</body>
</html>