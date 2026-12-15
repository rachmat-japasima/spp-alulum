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
                <div class="statistics-card">
                    <form method="GET" action="{{ route('spmb.index') }}" class="row g-2 align-items-end mb-4">
                        <div class="col-12 col-lg-4">
                            <input type="text" name="search" class="form-control"
                                placeholder="Cari nama, NISN, NIK, no. pendaftaran..."
                                value="{{ $filters['search'] ?? '' }}">
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <select name="unit" class="form-select">
                                <option value="">Semua Unit</option>
                                @foreach (['RA', 'SD', 'SMP', 'SMA'] as $unit)
                                    <option value="{{ $unit }}" @selected(($filters['unit'] ?? '') === $unit)>{{ $unit }}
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
                        <div class="col-6 col-md-3 col-lg-2">
                            <select name="payment_status" class="form-select">
                                @foreach (['semua' => 'Semua Pembayaran', 'unpaid' => 'Belum Lunas', 'paid' => 'Lunas', 'refunded' => 'Dikembalikan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['payment_status'] ?? 'semua') === $value)>
                                        {{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <select name="academic_year" class="form-select">
                                <option value="">Semua Tahun Ajaran</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year }}" @selected(($filters['academic_year'] ?? '') === $year)>
                                        {{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-end gap-2 mt-1">
                            <button type="submit" class="btn btn-primary btn-radius">Filter</button>
                            <a href="{{ route('spmb.index') }}" class="btn btn-secondary btn-radius">Reset</a>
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
                    <form method="POST" action="{{ route('spmb.bayar', $item['id']) }}" class="modal-content">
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
                            <button type="submit" class="btn btn-primary">Simpan Pembayaran</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
</x-app-layout>
