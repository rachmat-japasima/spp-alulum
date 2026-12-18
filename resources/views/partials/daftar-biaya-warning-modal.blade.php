@php
    $daftarBiayaMissing = session('daftar_biaya_missing');
@endphp

<div class="modal fade" id="daftarBiayaWarningModal" tabindex="-1"
    aria-labelledby="daftarBiayaWarningModalLabel" aria-hidden="true"
    data-daftar-biaya-warning="1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="daftarBiayaWarningModalLabel">
                    {{ $daftarBiayaMissing['title'] ?? 'Daftar Biaya Belum Tersedia' }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="daftarBiayaWarningMessage">
                    {{ $daftarBiayaMissing['message'] ?? 'Daftar Biaya untuk Tahun Angkatan siswa belum tersedia. Tambahkan data Daftar Biaya terlebih dahulu.' }}
                </p>
            </div>
            <div class="modal-footer">
                <a href="{{ $daftarBiayaMissing['manage_url'] ?? route('fees.index') }}"
                    id="daftarBiayaWarningLink" class="btn btn-primary">Buka Daftar Biaya</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('addon-scripts')
    <script>
        window.showDaftarBiayaWarning = function(year) {
            const el = document.getElementById('daftarBiayaWarningModal');
            if (!el) {
                return;
            }
            const message = document.getElementById('daftarBiayaWarningMessage');
            if (message && year) {
                message.textContent = 'Daftar Biaya untuk Tahun Angkatan ' + year +
                    ' belum tersedia. Tambahkan data Daftar Biaya terlebih dahulu.';
            }
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
                modal.show();
            }
        };
        @if ($daftarBiayaMissing)
            document.addEventListener('DOMContentLoaded', function() {
                window.showDaftarBiayaWarning();
            });
        @endif
    </script>
@endpush
