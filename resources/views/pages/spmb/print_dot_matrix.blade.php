<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Print Invoice SPMB</title>
    <style>
        body {
            font-size: 20px;
            font-weight: bold;
            font-family: 'Calibri', 'Gill Sans', 'Gill Sans MT', 'Trebuchet MS', sans-serif;
        }

        img {
            pointer-events: none;
            position: absolute;
            width: 100%;
            height: 100%;
            z-index: -1;
        }

        .noBukti {
            position: absolute;
            margin-top: 3.5cm;
            margin-left: 2.5cm;
        }

        .nis {
            position: absolute;
            margin-top: 4.5cm;
            margin-left: 2.5cm;
        }

        .nama {
            position: absolute;
            margin-top: 5.6cm;
            margin-left: 2.5cm;
        }

        .tingkat {
            position: absolute;
            margin-top: 6.7cm;
            margin-left: 2.5cm;
        }

        .kelas {
            position: absolute;
            margin-top: 7.7cm;
            margin-left: 2.5cm;
        }

        .terbilang {
            position: absolute;
            margin-top: 9.7cm;
            margin-left: 3cm;
            text-transform: capitalize;
            width: 8cm;
        }

        .tanggal {
            position: absolute;
            margin-top: 3.4cm;
            margin-left: 8.4cm;
        }

        .tahun {
            position: absolute;
            margin-top: 4.4cm;
            margin-left: 8.4cm;
        }

        .pembayaran {
            position: absolute;
            margin-top: 3.4cm;
            margin-left: 14.3cm;
        }

        .detail {
            position: absolute;
            margin-top: 4.7cm;
            margin-left: 12.5cm;
            width: 7cm;
        }

        br {
            margin-top: 100px;
        }

        .jumlah {
            position: absolute;
            margin-top: 7.2cm;
            margin-left: 14.3cm;
        }

        .jumlah-new {
            position: absolute;
            margin-top: 2.0cm;
            margin-left: 1.3cm;
        }


        .tanggal-invoice {
            position: absolute;
            margin-top: 8.7cm;
            margin-left: 14.3cm;
        }

        .admin {
            position: absolute;
            margin-top: 10.3cm;
            margin-left: 14cm;
        }
    </style>
    <script type="text/javascript">
        window.onload = function() {
            window.print();
        }
    </script>
</head>

<body style="margin: 0;">
    @php
        $value = fn ($key) => is_scalar($applicant[$key] ?? null) ? trim((string) $applicant[$key]) : '';
        $amountRaw = $applicant['payment_amount'] ?? null;
        $amount = is_numeric($amountRaw) ? (int) $amountRaw : 0;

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

        $paidDate = '-';
        if (is_string($paidAt) && $paidAt !== '') {
            try {
                $paidDate = \Carbon\Carbon::createFromFormat('d/m/Y', $paidAt)->format('d-M-Y');
            } catch (\Throwable) {
                try {
                    $paidDate = \Carbon\Carbon::parse($paidAt)->format('d-M-Y');
                } catch (\Throwable) {
                    $paidDate = $paidAt;
                }
            }
        }
    @endphp
    <img src="{{ url('/assets/img/template-invoice-alulum.png') }}" style="width: 21cm; height: 14cm;display:none;"
        alt="">
    <p class="noBukti">{{ $value('nomor_pendaftaran') }}</p>
    <p class="nis">{{ $value('nik') ?: $value('nisn') }}</p>
    <p class="nama">{{ $value('nama') }}</p>
    <p class="tingkat">{{ $value('tingkat') }}</p>
    <p class="terbilang">{{ $terbilang($amount) }}</p>
    @if ($value('payment_method') === 'online')
        <p class="jenis"></p>
    @endif
    <p class="tanggal">{{ $paidDate }}</p>
    <p class="tahun">{{ $value('academic_year') }}</p>
    <p class="detail">
        Uang Pendaftaran : @currency($amount)
        <span class="jumlah-new">@currency($amount)</span>
    </p>
    <p class="tanggal-invoice">{{ \Carbon\Carbon::now()->format('d F Y') }}</p>
    <p class="admin">{{ auth()->user()?->name }}</p>

    <script>
        window.onload = function() {

            window.print();

            window.onafterprint = function() {

                window.close();

            };

        };
    </script>
</body>

</html>
