<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('SPMB') }}
        </h2>
    </x-slot>

    <div class="content">
        <div class="row">
            <div class="col-12">
                <h2 class="content-title">{{ __('Sistem Penerimaan Murid Baru') }}</h2>
                <h5 class="content-desc mb-4">{{ __('Kelola pendaftaran dan konfirmasi pembayaran SPMB.') }}</h5>
            </div>

            @if (session('success'))
                <div class="col-12">
                    <div class="alert alert-success">{{ session('success') }}</div>
                </div>
            @endif

            @if (session('error'))
                <div class="col-12">
                    <div class="alert alert-danger">{{ session('error') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="col-12">
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $errorMessage)
                                <li>{{ $errorMessage }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="col-12">
                @if ($summaryError)
                    <div class="alert alert-warning py-2 mb-3 small" role="alert">Ringkasan SPMB tidak tersedia.</div>
                @elseif (is_array($summary))
                    @php
                        $rupiah = fn ($value) => 'Rp ' . number_format((int) $value, 0, ',', '.');
                        $summaryCards = [
                            ['label' => 'Total Pendaftar', 'value' => (int) ($summary['total_applicants'] ?? 0)],
                            ['label' => 'Sudah Bayar', 'value' => (int) ($summary['paid'] ?? 0)],
                            ['label' => 'Belum Bayar', 'value' => (int) ($summary['unpaid'] ?? 0)],
                            ['label' => 'Total Pemasukan', 'value' => $rupiah($summary['income_total'] ?? 0)],
                            ['label' => 'Pemasukan Bulan Ini', 'value' => $rupiah($summary['income_this_month'] ?? 0)],
                        ];
                    @endphp
                    <div class="mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <h5 class="mb-0">Ringkasan SPMB</h5>
                                @if (!empty($summaryMeta['academic_year']))
                                    <div class="text-muted small">
                                        @if (($filters['academic_year'] ?? '') === '')
                                            Tahun Ajaran aktif: {{ $summaryMeta['academic_year'] }}
                                        @else
                                            Tahun Ajaran {{ $summaryMeta['academic_year'] }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <span class="text-muted small">
                                Dibatalkan: {{ (int) ($summary['cancelled'] ?? 0) }} &middot;
                                Dikembalikan: {{ (int) ($summary['refunded'] ?? 0) }}
                            </span>
                        </div>
                        <div class="row g-2 mb-2">
                            @foreach ($summaryCards as $card)
                                <div class="col-12 col-sm-6 col-lg">
                                    <div class="card h-100">
                                        <div class="card-body py-2 px-3">
                                            <div class="text-muted small">{{ $card['label'] }}</div>
                                            <div class="fw-semibold fs-5">{{ $card['value'] }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="row g-2">
                            @foreach (['RA', 'SD', 'SMP', 'SMA'] as $unit)
                                @php
                                    $unitSummary = $summary['by_unit'][$unit] ?? [];
                                @endphp
                                <div class="col-6 col-lg-3">
                                    <div class="card h-100">
                                        <div class="card-body py-2 px-3 small">
                                            <div class="fw-semibold">{{ $unit }}</div>
                                            <div class="text-muted">
                                                {{ (int) ($unitSummary['paid'] ?? 0) }}/{{ (int) ($unitSummary['total_applicants'] ?? 0) }}
                                                &middot; {{ $rupiah($unitSummary['income_total'] ?? 0) }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-12">
                @php
                    $scalarOr = fn ($value, $default = '') => is_scalar($value) ? (string) $value : $default;
                    $defaultReportYear = $scalarOr($reportAcademicYear ?? $filters['academic_year'] ?? '');
                    $oldReportYear = old('academic_year', $defaultReportYear);
                    $reportAcademicYear = $oldReportYear === null
                        ? ''
                        : $scalarOr($oldReportYear, $defaultReportYear);
                    $reportYears = $academicYears;
                    if ($reportAcademicYear !== '' && !in_array($reportAcademicYear, $reportYears, true)) {
                        array_unshift($reportYears, $reportAcademicYear);
                    }
                    $reportUnit = $scalarOr(old('unit', ''));
                    $reportPaidFrom = $scalarOr(old('paid_from', request('paid_from')));
                    $reportPaidTo = $scalarOr(old('paid_to', request('paid_to')));
                @endphp
                <div class="statistics-card card mb-4">
                    <div class="card-body">
                        <h5 class="mb-1">Laporan Pemasukan</h5>
                        <p class="text-muted small mb-3">Ekspor data pembayaran lunas sesuai periode.</p>
                        <form method="GET" action="{{ route('spmb.export') }}" class="row g-2 align-items-end">
                            <div class="col-12 col-sm-6 col-lg-3">
                                <label for="report_academic_year" class="form-label small mb-1">Tahun Ajaran</label>
                                <select name="academic_year" id="report_academic_year" class="form-select">
                                    <option value="">Semua Tahun Ajaran</option>
                                    @foreach ($reportYears as $year)
                                        <option value="{{ $year }}" @selected($reportAcademicYear === $year)>
                                            {{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg-2">
                                <label for="report_unit" class="form-label small mb-1">Unit</label>
                                <select name="unit" id="report_unit" class="form-select">
                                    <option value="">Semua Unit</option>
                                    @foreach (['RA', 'SD', 'SMP', 'SMA'] as $unit)
                                        <option value="{{ $unit }}" @selected($reportUnit === $unit)>
                                            {{ $unit }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg-2">
                                <label for="export_paid_from" class="form-label small mb-1">Tanggal Lunas Dari</label>
                                <input type="date" name="paid_from" id="export_paid_from" class="form-control"
                                    value="{{ $reportPaidFrom }}">
                            </div>
                            <div class="col-12 col-sm-6 col-lg-2">
                                <label for="export_paid_to" class="form-label small mb-1">Tanggal Lunas Sampai</label>
                                <input type="date" name="paid_to" id="export_paid_to" class="form-control"
                                    value="{{ $reportPaidTo }}">
                            </div>
                            <div class="col-12 col-sm-auto">
                                <button type="submit" class="btn btn-success btn-radius">Unduh CSV</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="statistics-card">
                    <form method="GET" action="{{ route('spmb.index') }}" class="row g-2 align-items-end mb-4">
                        <div class="col-12">
                            <div class="row">

                                <div class="col-12 col-lg-6">
                                    <input type="text" name="search" class="form-control"
                                        placeholder="Cari nama, NISN, NIK, no. pendaftaran..."
                                        value="{{ $filters['search'] ?? '' }}">
                                </div>
                                <div class="col-12 col-lg-4 d-flex flex-wrap justify-content-start gap-2 mt-1">
                                    <button type="submit" class="btn btn-primary btn-radius">Filter</button>
                                    <a href="{{ route('spmb.index') }}" class="btn btn-secondary btn-radius">Reset</a>
                                </div>
                            </div>

                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <select name="unit" class="form-select">
                                <option value="">Semua Unit</option>
                                @foreach (['RA', 'SD', 'SMP', 'SMA'] as $unit)
                                    <option value="{{ $unit }}" @selected(($filters['unit'] ?? '') === $unit)>
                                        {{ $unit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <select name="status" class="form-select">
                                @foreach (['semua' => 'Semua Status', 'aktif' => 'Aktif', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['status'] ?? 'semua') === $value)>
                                        {{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-3">
                            <select name="payment_status" class="form-select">
                                @foreach (['semua' => 'Semua Pembayaran', 'unpaid' => 'Belum Lunas', 'paid' => 'Lunas', 'refunded' => 'Dikembalikan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['payment_status'] ?? 'semua') === $value)>
                                        {{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-3">
                            <select name="academic_year" class="form-select">
                                <option value="">Semua Tahun Ajaran</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year }}" @selected(($filters['academic_year'] ?? '') === $year)>
                                        {{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>

                    @if ($error)
                        <div
                            class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span>Gagal memuat data SPMB: {{ $error }}</span>
                            <a href="{{ route('spmb.index', request()->query()) }}"
                                class="btn btn-sm btn-outline-danger">Coba Lagi</a>
                        </div>
                    @elseif (empty($applicants))
                        <div class="alert alert-info mb-0">Tidak ada pendaftar SPMB yang ditemukan.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped align-middle" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Nama</th>
                                        <th>NISN / NIK</th>
                                        <th>Tingkat</th>
                                        <th>Tahun Ajaran</th>
                                        <th>Status</th>
                                        <th>Pembayaran</th>
                                        <th>Nominal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($applicants as $item)
                                        @php
                                            $paymentStatus = $item['payment_status'] ?? null;
                                            $isCancelled = !empty($item['is_cancelled']);
                                            $canPay = $paymentStatus === 'unpaid' && !$isCancelled;
                                            $isImported = $imported->has($item['id']);
                                            $canTarik = $paymentStatus === 'paid' && !$isCancelled && !$isImported;
                                            $paymentBadge = match ($paymentStatus) {
                                                'paid' => ['bg-success', 'Lunas'],
                                                'unpaid' => ['bg-warning text-dark', 'Belum Lunas'],
                                                'refunded' => ['bg-secondary', 'Dikembalikan'],
                                                default => ['bg-light text-dark', (string) ($paymentStatus ?? '-')],
                                            };
                                        @endphp
                                        <tr>
                                            <td>{{ ($meta['from'] ?? 1) + $loop->index }}</td>
                                            <td>
                                                {{ $item['nama'] ?? '-' }}
                                                @if (!empty($item['nomor_pendaftaran']))
                                                    <span class="badge bg-success text-xs">
                                                        No.
                                                        {{ $item['nomor_pendaftaran'] ?? '-' }}
                                                    </span>
                                                @endif

                                            </td>
                                            <td>
                                                <span class="badge bg-white text-black">
                                                    {{ $item['nisn'] ?? '-' }}
                                                </span> /
                                                <span class="badge bg-white text-black">
                                                    {{ $item['nik'] ?? '-' }}
                                                </span>
                                            </td>

                                            <td>
                                                @if ($item['tingkat'] == 'RA')
                                                    <span class="badge bg-info">RA</span>
                                                @elseif ($item['tingkat'] == 'SD')
                                                    <span class="badge bg-danger">SD</span>
                                                @elseif ($item['tingkat'] == 'SMP')
                                                    <span class="badge bg-primary">SMP</span>
                                                @elseif ($item['tingkat'] == 'SMA')
                                                    <span class="badge bg-secondary">SMA</span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $item['academic_year'] ?? '-' }}</td>
                                            <td>
                                                <span class="badge {{ $isCancelled ? 'bg-danger' : 'bg-info' }}">
                                                    {{ $isCancelled ? 'Dibatalkan' : $item['status'] ?? '-' }}
                                                </span>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge {{ $paymentBadge[0] }}">{{ $paymentBadge[1] }}</span>
                                            </td>
                                            <td>
                                                @if (isset($item['payment_amount']))
                                                    Rp {{ number_format((int) $item['payment_amount'], 0, ',', '.') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                @if ($canPay)
                                                    <button type="button" class="btn btn-primary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#bayarModal{{ $item['id'] }}">Bayar</button>
                                                @elseif ($canTarik)
                                                    <button type="button" class="btn btn-success btn-sm tarik-data-btn"
                                                        data-bs-toggle="modal" data-bs-target="#tarikDataModal"
                                                        data-applicant-id="{{ $item['id'] }}"
                                                        data-preview-url="{{ route('spmb.preview', $item['id']) }}"
                                                        data-tarik-url="{{ route('spmb.tarik', $item['id']) }}"
                                                        data-nama="{{ $item['nama'] ?? '-' }}">Tarik Data</button>
                                                @elseif ($paymentStatus === 'paid' && !$isCancelled && $isImported)
                                                    <span class="badge bg-success">Sudah ditarik</span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="text-muted small">
                                @if (isset($meta['total']))
                                    Menampilkan {{ $meta['from'] ?? 0 }}-{{ $meta['to'] ?? 0 }} dari
                                    {{ $meta['total'] }} data
                                @endif
                            </span>
                            @if (!empty($meta['last_page']) && $meta['last_page'] > 1)
                                @php
                                    $currentPage = (int) ($meta['current_page'] ?? 1);
                                    $lastPage = (int) $meta['last_page'];
                                    $query = Arr::except($filters, ['page']);
                                @endphp
                                <nav aria-label="Navigasi halaman SPMB">
                                    <ul class="pagination mb-0">
                                        <li class="page-item {{ $currentPage <= 1 ? 'disabled' : '' }}">
                                            <a class="page-link"
                                                href="{{ route('spmb.index', array_merge($query, ['page' => max(1, $currentPage - 1)])) }}"
                                                @if ($currentPage <= 1) tabindex="-1" aria-disabled="true" @endif>Sebelumnya</a>
                                        </li>
                                        <li class="page-item disabled">
                                            <span class="page-link">Halaman {{ $currentPage }} dari {{ $lastPage }}</span>
                                        </li>
                                        <li class="page-item {{ $currentPage >= $lastPage ? 'disabled' : '' }}">
                                            <a class="page-link"
                                                href="{{ route('spmb.index', array_merge($query, ['page' => min($lastPage, $currentPage + 1)])) }}"
                                                @if ($currentPage >= $lastPage) tabindex="-1" aria-disabled="true" @endif>Berikutnya</a>
                                        </li>
                                    </ul>
                                </nav>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @foreach ($applicants as $item)
        @if (($item['payment_status'] ?? null) === 'unpaid' && empty($item['is_cancelled']))
            <div class="modal fade" id="bayarModal{{ $item['id'] }}" tabindex="-1"
                aria-labelledby="bayarModalLabel{{ $item['id'] }}" aria-hidden="true">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('spmb.bayar', $item['id']) }}" class="modal-content"
                        data-single-submit>
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="bayarModalLabel{{ $item['id'] }}">
                                Bayar Pendaftaran - {{ $item['nama'] ?? '-' }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="payment_method_{{ $item['id'] }}" class="form-label">Metode
                                    Pembayaran</label>
                                <select name="payment_method" id="payment_method_{{ $item['id'] }}"
                                    class="form-select" required>
                                    <option value="offline" @selected(old('payment_method', 'offline') === 'offline')>Offline (Tunai di kantor)
                                    </option>
                                    <option value="online" @selected(old('payment_method') === 'online')>Online</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="paid_at_{{ $item['id'] }}" class="form-label">Tanggal
                                    Pembayaran</label>
                                <input type="date" name="paid_at" id="paid_at_{{ $item['id'] }}"
                                    class="form-control" value="{{ old('paid_at', now()->format('Y-m-d')) }}">
                            </div>
                            <div class="mb-3">
                                <label for="payment_note_{{ $item['id'] }}" class="form-label">Catatan
                                    (opsional)
                                </label>
                                <textarea name="payment_note" id="payment_note_{{ $item['id'] }}" class="form-control" rows="3"
                                    maxlength="500">{{ old('payment_note') }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Ya, Tandai Lunas</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    <div class="modal fade" id="tarikDataModal" tabindex="-1" aria-labelledby="tarikDataModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" id="tarikDataForm" class="modal-content" data-confirm-action="tarik"
                data-confirm-nama="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="tarikDataModalLabel">Tarik Data SPMB</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="tarikDataLoading" class="text-muted">Memuat data pendaftar...</div>
                    <div id="tarikDataError" class="alert alert-danger d-none"></div>
                    <div id="tarikDataContent" class="d-none">
                        <h6 class="mb-2">Data Pendaftar SPMB</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6"><small class="text-muted">Nomor Pendaftaran</small>
                                <div id="previewNomorPendaftaran">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Nama</small>
                                <div id="previewNama">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Tempat, Tanggal Lahir</small>
                                <div id="previewTtl">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Jenis Kelamin</small>
                                <div id="previewJenisKelamin">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Agama</small>
                                <div id="previewAgama">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Alamat</small>
                                <div id="previewAlamat">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Nama Orang Tua</small>
                                <div id="previewNamaOrtu">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">No. WhatsApp Orang Tua</small>
                                <div id="previewTelpOrtu">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Pekerjaan Orang Tua</small>
                                <div id="previewPekerjaanOrtu">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Tingkat</small>
                                <div id="previewTingkat">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Tahun Ajaran</small>
                                <div id="previewTahunAngkatan">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Asal Sekolah</small>
                                <div id="previewAsalSekolah">-</div>
                            </div>
                            <div class="col-md-6"><small class="text-muted">Jenis Masuk</small>
                                <div id="previewSmasuk">-</div>
                            </div>
                        </div>
                        <h6 class="mb-2">Data Siswa</h6>
                        <div class="row g-2">
                            <div class="col-md-6 mb-2">
                                <label for="tarik_nis" class="form-label">NIS</label>
                                <input type="text" name="nis" id="tarik_nis" class="form-control"
                                    value="{{ old('nis') }}" maxlength="25" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="tarik_kelas" class="form-label">Kelas</label>
                                <select name="kelas" id="tarik_kelas" class="form-select" required>
                                    <option value="">Pilih kelas</option>
                                    @foreach (array_merge(['RA'], range(1, 12)) as $kelas)
                                        <option value="{{ $kelas }}" @selected(old('kelas') == (string) $kelas)>
                                            {{ $kelas }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="tarik_grup" class="form-label">Grup</label>
                                <input type="text" name="grup" id="tarik_grup" class="form-control"
                                    value="{{ old('grup') }}" maxlength="255">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="tarik_tmt_masuk" class="form-label">Tanggal Masuk</label>
                                <input type="date" name="tmt_masuk" id="tarik_tmt_masuk" class="form-control"
                                    value="{{ old('tmt_masuk', now()->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="tarikDataSubmit" disabled>Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="spmbConfirmModal" tabindex="-1" aria-labelledby="spmbConfirmModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="spmbConfirmModalLabel">Konfirmasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="spmbConfirmMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="spmbConfirmSubmit">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="tahunAjaranWarningModal" tabindex="-1"
        aria-labelledby="tahunAjaranWarningModalLabel" aria-hidden="true"
        data-tahun-ajaran-warning="1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tahunAjaranWarningModalLabel">
                        {{ session('tahun_ajaran_missing.title') ?? 'Tahun Ajaran Belum Tersedia' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0" id="tahunAjaranWarningMessage">
                        {{ session('tahun_ajaran_missing.message') ?? '' }}
                    </p>
                </div>
                <div class="modal-footer">
                    <a href="{{ session('tahun_ajaran_missing.manage_url') ?? route('schoolYears.index') }}"
                        id="tahunAjaranWarningLink" class="btn btn-primary">Buka Tahun Ajaran</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @push('addon-scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const reopenTarik = @json(session('reopen_tarik'));
                const tahunAjaranMissing = @json(session('tahun_ajaran_missing'));

                const tahunAjaranWarningEl = document.getElementById('tahunAjaranWarningModal');
                const tahunAjaranWarningTitle = document.getElementById('tahunAjaranWarningModalLabel');
                const tahunAjaranWarningMessage = document.getElementById('tahunAjaranWarningMessage');
                const tahunAjaranWarningLink = document.getElementById('tahunAjaranWarningLink');
                const showTahunAjaranWarning = function(payload) {
                    if (!tahunAjaranWarningEl || !payload) {
                        return false;
                    }
                    if (tahunAjaranWarningTitle && payload.title) {
                        tahunAjaranWarningTitle.textContent = payload.title;
                    }
                    if (tahunAjaranWarningMessage) {
                        tahunAjaranWarningMessage.textContent = payload.message || '';
                    }
                    if (tahunAjaranWarningLink && payload.manage_url) {
                        tahunAjaranWarningLink.href = payload.manage_url;
                    }
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const warningModal = bootstrap.Modal.getInstance(tahunAjaranWarningEl) ||
                            new bootstrap.Modal(tahunAjaranWarningEl);
                        warningModal.show();
                        return true;
                    }
                    return false;
                };

                document.querySelectorAll('form[data-single-submit]').forEach(function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.dataset.submitting === '1') {
                            event.preventDefault();
                            return;
                        }
                        form.dataset.submitting = '1';
                        const submitButton = event.submitter || form.querySelector('button[type="submit"]');
                        if (submitButton) {
                            submitButton.disabled = true;
                        }
                    });
                });

                const confirmEl = document.getElementById('spmbConfirmModal');
                const confirmTitle = document.getElementById('spmbConfirmModalLabel');
                const confirmMessage = document.getElementById('spmbConfirmMessage');
                const confirmButton = document.getElementById('spmbConfirmSubmit');
                if (confirmEl && confirmTitle && confirmMessage && confirmButton &&
                    typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const confirmModal = bootstrap.Modal.getInstance(confirmEl) || new bootstrap.Modal(confirmEl);
                    const confirmConfig = {
                        tarik: {
                            title: 'Konfirmasi Tarik Data',
                            message: function(nama) {
                                return 'Tarik data pendaftar ' + nama +
                                    ' dari SPMB menjadi data siswa SPP? Pastikan NIS, kelas, grup (opsional), dan tanggal masuk sudah benar.';
                            },
                            label: 'Ya, Tarik Data'
                        }
                    };
                    let pendingForm = null;
                    let submitting = false;

                    document.addEventListener('submit', function(event) {
                        const form = event.target;
                        if (!form || !form.dataset || !form.dataset.confirmAction) {
                            return;
                        }
                        if (form.dataset.confirmSubmitting === '1') {
                            event.preventDefault();
                            return;
                        }
                        const config = confirmConfig[form.dataset.confirmAction];
                        if (!config) {
                            return;
                        }
                        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                            return;
                        }
                        event.preventDefault();
                        pendingForm = form;
                        confirmTitle.textContent = config.title;
                        confirmMessage.textContent = config.message(form.dataset.confirmNama || '-');
                        confirmButton.textContent = config.label;
                        confirmButton.disabled = false;
                        submitting = false;
                        confirmModal.show();
                    });

                    confirmButton.addEventListener('click', function() {
                        if (submitting || !pendingForm) {
                            return;
                        }
                        submitting = true;
                        confirmButton.disabled = true;
                        const form = pendingForm;
                        pendingForm = null;
                        form.dataset.confirmSubmitting = '1';
                        const targetSubmit = form.querySelector('button[type="submit"]');
                        if (targetSubmit) {
                            targetSubmit.disabled = true;
                        }
                        confirmModal.hide();
                        form.submit();
                    });

                    confirmEl.addEventListener('hidden.bs.modal', function() {
                        if (pendingForm) {
                            delete pendingForm.dataset.confirmSubmitting;
                        }
                        pendingForm = null;
                        submitting = false;
                        confirmButton.disabled = false;
                    });
                }

                const modalEl = document.getElementById('tarikDataModal');
                if (!modalEl) {
                    return;
                }

                const form = document.getElementById('tarikDataForm');
                const title = document.getElementById('tarikDataModalLabel');
                const loading = document.getElementById('tarikDataLoading');
                const errorBox = document.getElementById('tarikDataError');
                const content = document.getElementById('tarikDataContent');
                const submit = document.getElementById('tarikDataSubmit');
                if (!form || !title || !loading || !errorBox || !content || !submit) {
                    return;
                }
                let requestSeq = 0;
                let tarikModalShown = false;
                let pendingTahunAjaranWarning = null;

                const setText = function(id, value) {
                    const element = document.getElementById(id);
                    if (!element) {
                        return;
                    }
                    element.textContent = (value === null || value === undefined || value ===
                            '') ?
                        '-' :
                        value;
                };

                const fillPreview = function(data) {
                    setText('previewNomorPendaftaran', data.nomor_pendaftaran);
                    setText('previewNama', data.nama);
                    setText('previewTtl', [data.tempat_lahir, data.tgl_lahir].filter(Boolean).join(', '));
                    setText('previewJenisKelamin', data.jenis_kelamin_label);
                    setText('previewAgama', data.agama_label);
                    setText('previewAlamat', data.alamat);
                    setText('previewNamaOrtu', data.nama_ortu);
                    setText('previewTelpOrtu', data.telp_ortu);
                    setText('previewPekerjaanOrtu', data.pekerjaan_ortu);
                    setText('previewTingkat', data.tingkat_label);
                    setText('previewTahunAngkatan', data.tahun_angkatan);
                    setText('previewAsalSekolah', data.asal_sekolah);
                    setText('previewSmasuk', data.smasuk_label);
                    const nisInput = document.getElementById('tarik_nis');
                    if (nisInput && !nisInput.value) {
                        const nomor = data.nomor_pendaftaran;
                        nisInput.value = (nomor === null || nomor === undefined) ? '' : String(nomor);
                    }
                };

                const hideTarikAndShowWarning = function(payload) {
                    if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                        showTahunAjaranWarning(payload);
                        return;
                    }
                    const modalInstance = bootstrap.Modal.getInstance(modalEl) ||
                        new bootstrap.Modal(modalEl);
                    const onHidden = function() {
                        modalEl.removeEventListener('hidden.bs.modal', onHidden);
                        showTahunAjaranWarning(payload);
                    };
                    modalEl.addEventListener('hidden.bs.modal', onHidden);
                    modalInstance.hide();
                };

                const queueTahunAjaranWarning = function(payload) {
                    if (tarikModalShown && modalEl.classList.contains('show')) {
                        hideTarikAndShowWarning(payload);
                        return;
                    }
                    pendingTahunAjaranWarning = payload;
                };

                modalEl.addEventListener('shown.bs.modal', function() {
                    tarikModalShown = true;
                    if (pendingTahunAjaranWarning) {
                        const payload = pendingTahunAjaranWarning;
                        pendingTahunAjaranWarning = null;
                        hideTarikAndShowWarning(payload);
                    }
                });

                modalEl.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    if (!button) {
                        return;
                    }

                    const seq = ++requestSeq;
                    form.reset();
                    form.action = button.dataset.tarikUrl;
                    form.dataset.confirmNama = button.dataset.nama || '';
                    title.textContent = 'Tarik Data - ' + (button.dataset.nama || '');
                    loading.classList.remove('d-none');
                    errorBox.classList.add('d-none');
                    content.classList.add('d-none');
                    submit.disabled = true;

                    fetch(button.dataset.previewUrl, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(async function(response) {
                            const data = await response.json().catch(function() {
                                return {};
                            });
                            if (!response.ok) {
                                if (data.code === 'tahun_ajaran_missing') {
                                    return {
                                        __tahunAjaranMissing: data
                                    };
                                }
                                throw new Error(data.message || data.error ||
                                    'Gagal memuat data SPMB.');
                            }
                            return data;
                        })
                        .then(function(data) {
                            if (seq !== requestSeq) {
                                return;
                            }
                            if (data && data.__tahunAjaranMissing) {
                                submit.disabled = true;
                                queueTahunAjaranWarning(data.__tahunAjaranMissing);
                                return;
                            }
                            fillPreview(data);
                            loading.classList.add('d-none');
                            content.classList.remove('d-none');
                            submit.disabled = false;
                        })
                        .catch(function(error) {
                            if (seq !== requestSeq) {
                                return;
                            }
                            loading.classList.add('d-none');
                            errorBox.textContent = error.message || 'Gagal memuat data SPMB.';
                            errorBox.classList.remove('d-none');
                        });
                });

                modalEl.addEventListener('hidden.bs.modal', function() {
                    requestSeq++;
                    tarikModalShown = false;
                    pendingTahunAjaranWarning = null;
                });

                if (tahunAjaranMissing) {
                    showTahunAjaranWarning(tahunAjaranMissing);
                } else if (reopenTarik && reopenTarik.applicant_id !== undefined && reopenTarik.applicant_id !== null) {
                    const trigger = Array.from(document.querySelectorAll('.tarik-data-btn')).find(function(button) {
                        return button.dataset.applicantId === String(reopenTarik.applicant_id);
                    });
                    if (trigger) {
                        trigger.click();
                    }
                }
            });
        </script>
    @endpush
</x-app-layout>
