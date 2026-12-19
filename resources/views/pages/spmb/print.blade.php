<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Pembayaran SPMB - {{ $applicant['nomor_pendaftaran'] ?? 'Pendaftar' }}</title>
    <style>
        @page {
            size: A4;
            margin: 12mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 24px;
            font-family: 'Calibri', 'Gill Sans', 'Gill Sans MT', 'Trebuchet MS', sans-serif;
            font-size: 14px;
            color: #1f2937;
            background: #f3f4f6;
        }

        .actions {
            max-width: 21cm;
            margin: 0 auto 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .btn {
            display: inline-block;
            padding: 8px 16px;
            border: 0;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            background: #0f766e;
            color: #fff;
        }

        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }

        .receipt {
            max-width: 21cm;
            margin: 0 auto;
            width: 100%;
            background: #fff;
            padding: 1.2cm 1.4cm;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .receipt-header {
            display: flex;
            align-items: center;
            gap: 16px;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .receipt-header img {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .school-name {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
        }

        .school-subtitle {
            font-size: 12px;
            color: #6b7280;
            margin: 2px 0 0;
        }

        .receipt-title {
            text-align: center;
            margin: 0 0 4px;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .receipt-number {
            text-align: center;
            margin: 0 0 20px;
            font-size: 14px;
        }

        .receipt-table {
            width: 100%;
            border-collapse: collapse;
        }

        .receipt-table th,
        .receipt-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }

        .receipt-table th {
            width: 34%;
            font-weight: 600;
            color: #4b5563;
        }

        .receipt-table tr:last-child th,
        .receipt-table tr:last-child td {
            border-bottom: 0;
        }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            background: #dcfce7;
            color: #166534;
        }

        .total-box {
            margin-top: 18px;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            background: #f9fafb;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
        }

        .total-label {
            font-weight: 600;
            color: #374151;
        }

        .total-value {
            font-size: 20px;
            font-weight: 700;
        }

        .terbilang {
            margin-top: 6px;
            font-size: 13px;
            font-style: italic;
            color: #4b5563;
        }

        .signature {
            margin-top: 36px;
            display: flex;
            justify-content: flex-end;
        }

        .signature-box {
            width: 7cm;
            text-align: center;
        }

        .signature-line {
            margin-top: 64px;
            border-top: 1px solid #374151;
            padding-top: 4px;
            font-size: 13px;
        }

        @media print {
            body {
                padding: 3px;
                background: #fff;
            }

            .actions {
                display: none;
            }

            .receipt {
                max-width: none;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>
    @php
        $value = fn ($key) => is_scalar($applicant[$key] ?? null) ? trim((string) $applicant[$key]) : '';
        $paymentStatus = $value('payment_status');
        $paymentStatusLabel = [
            'paid' => 'Lunas',
            'unpaid' => 'Belum Lunas',
            'refunded' => 'Dikembalikan',
        ][$paymentStatus] ?? $paymentStatus;
        $methodLabel = [
            'offline' => 'Offline (Tunai di kantor)',
            'online' => 'Online',
        ][$value('payment_method')] ?? $value('payment_method');

        $amountRaw = $applicant['payment_amount'] ?? null;
        $hasAmount = $amountRaw !== null && $amountRaw !== '' && is_numeric($amountRaw);
        $amount = $hasAmount ? (int) $amountRaw : 0;

        $terbilang = function (int $n) use (&$terbilang): string {
            if ($n === 0) {
                return '';
            }

            $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

            if ($n < 12) {
                return $satuan[$n];
            }
            if ($n < 20) {
                return trim($terbilang($n - 10) . ' belas');
            }
            if ($n < 100) {
                return trim($terbilang(intdiv($n, 10)) . ' puluh ' . $terbilang($n % 10));
            }
            if ($n < 200) {
                return trim('seratus ' . $terbilang($n - 100));
            }
            if ($n < 1000) {
                return trim($terbilang(intdiv($n, 100)) . ' ratus ' . $terbilang($n % 100));
            }
            if ($n < 2000) {
                return trim('seribu ' . $terbilang($n - 1000));
            }
            if ($n < 1000000) {
                return trim($terbilang(intdiv($n, 1000)) . ' ribu ' . $terbilang($n % 1000));
            }
            if ($n < 1000000000) {
                return trim($terbilang(intdiv($n, 1000000)) . ' juta ' . $terbilang($n % 1000000));
            }
            if ($n < 1000000000000) {
                return trim($terbilang(intdiv($n, 1000000000)) . ' miliar ' . $terbilang($n % 1000000000));
            }

            return (string) $n;
        };

        $rows = [
            ['Nomor Pendaftaran', $value('nomor_pendaftaran') !== '' ? $value('nomor_pendaftaran') : null],
            ['Nama', $value('nama') !== '' ? $value('nama') : null],
            ['NIS', $value('nis') ?: null],
            ['NISN', $value('nisn') ?: null],
            ['NIK', $value('nik') ?: null],
            ['Email', $value('email') ?: null],
            ['No. WhatsApp', $value('no_wa') ?: null],
            ['Tingkat', $value('tingkat') ?: null],
            ['Tahun Ajaran', $value('academic_year') ?: null],
            ['Status Pendaftaran', $value('status') ?: null],
            ['Metode Pembayaran', $methodLabel ?: null],
            ['Tanggal Lunas', $paidAt],
            ['Catatan', $value('payment_note') ?: null],
            ['Tanggal Daftar', $createdAt],
        ];
    @endphp

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('spmb.index') }}">Kembali ke SPMB</a>
        <button type="button" class="btn" onclick="window.print()">Cetak</button>
    </div>

    <div class="receipt">
        <div class="receipt-header">
            <img src="{{ asset('assets/img/global/logo-emblem.png') }}" alt="Logo">
            <div>
                <p class="school-name">SPP Al Ulum Terpadu</p>
                <p class="school-subtitle">Yayasan Amanah Karamah</p>
            </div>
        </div>

        <h1 class="receipt-title">Bukti Pembayaran SPMB</h1>
        <p class="receipt-number">
            Nomor Pendaftaran:
            <strong>{{ $value('nomor_pendaftaran') !== '' ? $value('nomor_pendaftaran') : '-' }}</strong>
        </p>

        <table class="receipt-table">
            <tbody>
                @foreach ($rows as [$label, $rowValue])
                    @if ($rowValue !== null && $rowValue !== '')
                        <tr>
                            <th>{{ $label }}</th>
                            <td>{{ $rowValue }}</td>
                        </tr>
                    @endif
                @endforeach
                <tr>
                    <th>Status Pembayaran</th>
                    <td><span class="badge">{{ $paymentStatusLabel ?: '-' }}</span></td>
                </tr>
            </tbody>
        </table>

        @if ($hasAmount)
            <div class="total-box">
                <div class="total-row">
                    <span class="total-label">Jumlah Pembayaran</span>
                    <span class="total-value">Rp {{ number_format($amount, 0, ',', '.') }}</span>
                </div>
                <div class="terbilang">Terbilang: {{ $amount === 0 ? 'nol' : ucfirst($terbilang($amount)) }} rupiah</div>
            </div>
        @endif

        <div class="signature">
            <div class="signature-box">
                <div>Medan, {{ $paidAt ?? $createdAt ?? now('Asia/Jakarta')->format('d/m/Y') }}</div>
                <div class="signature-line">Petugas</div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function() {
            window.print();
        });
    </script>
</body>

</html>
