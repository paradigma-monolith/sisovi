<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Tiket Pendaftaran Screening Kesehatan</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8fafc;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .header {
            background-color: #00B9AD;
            color: #ffffff;
            padding: 20px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 20px;
        }

        .content {
            padding: 30px 20px;
        }

        .info-box {
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .info-box h2 {
            margin-top: 0;
            font-size: 16px;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .info-row {
            margin-bottom: 8px;
        }

        .info-label {
            font-weight: bold;
            color: #475569;
            display: inline-block;
            width: 150px;
        }

        .info-value {
            color: #0f172a;
            font-weight: 600;
        }

        .footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 15px 20px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }

        .text-center {
            text-align: center;
        }

        .mt-4 {
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Tiket Pendaftaran Screening Kesehatan</h1>
            <p style="margin: 5px 0 0 0; font-size: 14px;">SISOVI - Balai Kekarantinaan Kesehatan Kelas I Bandung</p>
        </div>

        <div class="content">
            <p>Halo <strong>{{ $pendaftaran->penggunaJasa->nama }}</strong>,</p>
            <p>Terima kasih telah melakukan pendaftaran screening kesehatan. Berikut adalah detail pendaftaran Anda:</p>

            <div class="info-box">
                <h2>Informasi Pendaftaran</h2>
                <div class="info-row">
                    <span class="info-label">Tanggal:</span>
                    <span class="info-value">{{ \Carbon\Carbon::parse($pendaftaran->tanggal_pendaftaran)->translatedFormat('d F Y') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Unit Kerja:</span>
                    <span class="info-value">{{ $pendaftaran->unitKerja->nama_unit_kerja }}</span>
                </div>
            </div>

            <div class="info-box">
                <h2>Data Pengguna Jasa</h2>
                <div class="info-row">
                    <span class="info-label">Nama:</span>
                    <span class="info-value">{{ $pendaftaran->penggunaJasa->nama }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">No. HP/WA:</span>
                    <span class="info-value">{{ $pendaftaran->penggunaJasa->no_hp }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Negara Tujuan:</span>
                    <span class="info-value">{{ $pendaftaran->penggunaJasa->negara_tujuan }}</span>
                </div>
            </div>

            <div class="info-box">
                <h2>Layanan yang Dipilih</h2>
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($pendaftaran->pelayanan as $layanan)
                    <li>{{ $layanan->jenisPelayananUnitKerja->jenisPelayanan->nama_pelayanan }}</li>
                    @endforeach
                </ul>
            </div>

            <p class="mt-4 text-center" style="color: #ef4444; font-weight: bold; font-size: 14px;">
                Harap tunjukkan email ini kepada petugas saat Anda datang ke unit pelayanan.
            </p>
        </div>

        <div class="footer">
            <p style="margin: 0;">Email ini dihasilkan otomatis oleh sistem SISOVI.</p>
            <p style="margin: 5px 0 0 0;">Mohon untuk tidak membalas email ini.</p>
        </div>
    </div>
</body>

</html>