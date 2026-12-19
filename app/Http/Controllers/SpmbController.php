<?php

namespace App\Http\Controllers;

use App\Exceptions\SpmbApiException;
use App\Models\SchoolYear;
use App\Models\SpmbImport;
use App\Models\Student;
use App\Services\SpmbApiClient;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class SpmbController extends Controller
{
    private const FILTER_KEYS = ['search', 'unit', 'status', 'payment_status', 'academic_year'];
    private const FILTERS = [...self::FILTER_KEYS, 'page'];
    private const ALREADY_IMPORTED = 'Pendaftar ini sudah ditarik ke data siswa.';
    private const NOT_ELIGIBLE = 'Hanya pendaftar SPMB yang sudah lunas dan tidak dibatalkan yang dapat ditarik ke data siswa.';
    private const RECEIPT_NOT_ELIGIBLE = 'Tanda bukti pembayaran hanya tersedia untuk pendaftar SPMB yang sudah lunas dan tidak dibatalkan.';

    public function index(Request $request, SpmbApiClient $client): View
    {
        $filters = array_filter(
            array_map(
                fn ($value) => is_scalar($value) ? (string) $value : null,
                $request->only(self::FILTERS)
            ),
            fn ($value) => $value !== null && $value !== ''
        );

        $useDefaults = !$request->hasAny(self::FILTER_KEYS);

        if ($useDefaults) {
            $filters['status'] = 'aktif';
            $filters['payment_status'] = 'unpaid';
            $filters['academic_year'] = $this->activeAcademicYear();
        }

        $error = null;
        $payload = ['data' => [], 'meta' => [], 'links' => []];

        try {
            $payload = $client->applicants($filters);

            if ($useDefaults) {
                $apiYear = $payload['meta']['active_academic_year'] ?? null;
                $apiYear = is_string($apiYear) ? trim($apiYear) : '';

                if ($apiYear !== '' && $apiYear !== $filters['academic_year']) {
                    $nextFilters = $filters;
                    $nextFilters['academic_year'] = $apiYear;

                    try {
                        $payload = $client->applicants($nextFilters);
                        $filters = $nextFilters;
                    } catch (SpmbApiException $e) {
                        $error = $this->messageWithFields($e);
                    }
                }
            }
        } catch (SpmbApiException $e) {
            $error = $this->messageWithFields($e);
        }

        $summary = null;
        $summaryMeta = [];
        $summaryError = null;
        try {
            $summaryPayload = $client->summary(array_intersect_key($filters, array_flip(['academic_year', 'unit'])));
            $summary = is_array($summaryPayload['data'] ?? null) ? $summaryPayload['data'] : null;
            $summaryMeta = is_array($summaryPayload['meta'] ?? null) ? $summaryPayload['meta'] : [];
        } catch (SpmbApiException $e) {
            $summaryError = $this->messageWithFields($e);
        }

        $applicants = $payload['data'] ?? [];
        $ids = array_values(array_filter(array_column($applicants, 'id'), fn ($id) => $id !== null));
        $imported = $ids === []
            ? collect()
            : SpmbImport::whereIn('applicant_id', $ids)->pluck('student_id', 'applicant_id');

        $metaYear = $payload['meta']['active_academic_year'] ?? null;
        $metaYear = is_string($metaYear) ? trim($metaYear) : '';
        $reportAcademicYear = $metaYear !== ''
            ? $metaYear
            : ($filters['academic_year'] ?? $this->activeAcademicYear());

        return view('pages.spmb.index', [
            'applicants' => $applicants,
            'meta' => $payload['meta'] ?? [],
            'links' => $payload['links'] ?? [],
            'filters' => $filters,
            'academicYears' => $this->academicYears($payload, $filters['academic_year'] ?? null),
            'reportAcademicYear' => $reportAcademicYear,
            'imported' => $imported,
            'error' => $error,
            'summary' => $summary,
            'summaryMeta' => $summaryMeta,
            'summaryError' => $summaryError,
        ]);
    }

    public function export(Request $request, SpmbApiClient $client)
    {
        $rules = [
            'unit' => ['nullable', Rule::in(['RA', 'SD', 'SMP', 'SMA'])],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'paid_from' => ['nullable', 'date_format:Y-m-d'],
            'paid_to' => ['nullable', 'date_format:Y-m-d'],
        ];

        if ($request->filled('paid_from')) {
            $rules['paid_to'][] = 'after_or_equal:paid_from';
        }

        $validated = $request->validate($rules);

        $filters = array_filter([
            'unit' => $validated['unit'] ?? null,
            'academic_year' => $validated['academic_year'] ?? null,
            'paid_from' => $validated['paid_from'] ?? null,
            'paid_to' => $validated['paid_to'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        $filters += [
            'status' => 'aktif',
            'payment_status' => 'paid',
            'per_page' => 100,
        ];

        $rows = [];
        $page = 1;
        $maxPages = 500;

        do {
            $filters['page'] = $page;

            try {
                $payload = $client->applicants($filters);
            } catch (SpmbApiException $e) {
                // ponytail: generic flash avoids leaking upstream details; log if ops needs diagnosis
                return redirect()->back()->withInput()->with(
                    'error',
                    'Gagal mengunduh laporan pemasukan SPMB. Silakan coba lagi.'
                );
            }

            foreach (($payload['data'] ?? []) as $row) {
                if (is_array($row)) {
                    $rows[] = $row;
                }
            }

            $lastPage = max(1, (int) ($payload['meta']['last_page'] ?? 1));
            $currentPage = max($page, (int) ($payload['meta']['current_page'] ?? $page));
            $page = $currentPage + 1;
        } while ($page <= $lastPage && $page <= $maxPages);

        $sanitize = function ($value): string {
            $value = (string) ($value ?? '');

            if ($value !== '' && in_array($value[0], ["\t", "\r"], true)) {
                return "'".$value;
            }

            return preg_match('/^[=+\-@]/', ltrim($value)) ? "'".$value : $value;
        };

        $filename = 'laporan-pembayaran-spmb-'.now()->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () use ($rows, $sanitize) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No',
                'Nomor Pendaftaran',
                'Nama',
                'NIK',
                'NISN',
                'Email',
                'No WA',
                'Unit',
                'Tahun Ajaran',
                'Metode Pembayaran',
                'Nominal',
                'Tanggal Lunas',
                'Catatan',
            ], ',', '"', '');

            foreach ($rows as $index => $row) {
                $cells = [
                    $index + 1,
                    $row['nomor_pendaftaran'] ?? '',
                    $row['nama'] ?? '',
                    $row['nik'] ?? '',
                    $row['nisn'] ?? '',
                    $row['email'] ?? '',
                    $row['no_wa'] ?? '',
                    $row['unit'] ?? ($row['tingkat'] ?? ''),
                    $row['academic_year'] ?? '',
                    $row['payment_method'] ?? '',
                    $row['payment_amount'] ?? '',
                    $row['paid_at'] ?? '',
                    $row['payment_note'] ?? '',
                ];

                fputcsv($out, array_map($sanitize, $cells), ',', '"', '');
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function preview(int $id, SpmbApiClient $client): JsonResponse
    {
        try {
            $payload = $client->detail($id);
        } catch (SpmbApiException $e) {
            $status = $e->apiStatus() >= 400 && $e->apiStatus() <= 599 ? $e->apiStatus() : 502;
            $message = $this->messageWithFields($e);

            return response()->json(['message' => $message, 'error' => $message], $status);
        }

        $applicant = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $warning = $this->tahunAjaranWarning($applicant['academic_year'] ?? null);

        if ($warning !== null) {
            return response()->json([
                'code' => $warning['code'],
                'title' => $warning['title'],
                'tahun_ajaran' => $warning['tahun_ajaran'],
                'message' => $warning['message'],
                'error' => $warning['message'],
                'manage_url' => $warning['manage_url'],
            ], 422);
        }

        $mapped = $this->mappedStudent($applicant);

        return response()->json($this->previewData($mapped, $applicant));
    }

    public function print(int $id, SpmbApiClient $client): View|RedirectResponse
    {
        try {
            $payload = $client->detail($id);
        } catch (SpmbApiException $e) {
            $redirect = back()->with('error', $this->messageWithFields($e));

            if ($e->fieldErrors() !== []) {
                $redirect = $redirect->withErrors($e->fieldErrors());
            }

            return $redirect;
        }

        $applicant = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $isCancelled = !empty($applicant['is_cancelled'])
            || strcasecmp(trim((string) ($applicant['status'] ?? '')), 'Dibatalkan') === 0;

        if (($applicant['payment_status'] ?? null) !== 'paid' || $isCancelled) {
            return back()->with('error', self::RECEIPT_NOT_ELIGIBLE);
        }

        return view('pages.spmb.print', [
            'applicant' => $applicant,
            'paidAt' => $this->receiptDate($applicant['paid_at'] ?? null),
            'createdAt' => $this->receiptDate($applicant['created_at'] ?? null, true),
        ]);
    }

    public function printDotMatrix(int $id, SpmbApiClient $client): View|RedirectResponse
    {
        try {
            $payload = $client->detail($id);
        } catch (SpmbApiException $e) {
            $redirect = back()->with('error', $this->messageWithFields($e));

            if ($e->fieldErrors() !== []) {
                $redirect = $redirect->withErrors($e->fieldErrors());
            }

            return $redirect;
        }

        $applicant = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $isCancelled = !empty($applicant['is_cancelled'])
            || strcasecmp(trim((string) ($applicant['status'] ?? '')), 'Dibatalkan') === 0;

        if (($applicant['payment_status'] ?? null) !== 'paid' || $isCancelled) {
            return back()->with('error', self::RECEIPT_NOT_ELIGIBLE);
        }

        return view('pages.spmb.print_dot_matrix', [
            'applicant' => $applicant,
            'paidAt' => $this->receiptDate($applicant['paid_at'] ?? null),
            'createdAt' => $this->receiptDate($applicant['created_at'] ?? null, true),
        ]);
    }

    private function receiptDate(mixed $value, bool $toJakarta = false): ?string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            $date = \Carbon\Carbon::parse($value);

            return ($toJakarta ? $date->timezone('Asia/Jakarta') : $date)->format('d/m/Y');
        } catch (Throwable) {
            return $value;
        }
    }

    public function tarik(Request $request, int $id, SpmbApiClient $client): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'nis' => ['required', 'string', 'max:25'],
            'kelas' => ['required', Rule::in(['RA', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'])],
            'grup' => ['nullable', 'string', 'max:255'],
            'tmt_masuk' => ['required', 'date'],
        ]);

        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator)->with('reopen_tarik', [
                'applicant_id' => $id,
                'old' => $request->only(['nis', 'kelas', 'grup', 'tmt_masuk']),
            ]);
        }

        $validated = $validator->validated();

        if (SpmbImport::where('applicant_id', $id)->exists()) {
            return back()->withInput()->with('error', self::ALREADY_IMPORTED);
        }

        try {
            $payload = $client->detail($id);
        } catch (SpmbApiException $e) {
            return back()->withInput()->with('error', $this->messageWithFields($e));
        }

        $applicant = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $isCancelled = !empty($applicant['is_cancelled'])
            || strcasecmp(trim((string) ($applicant['status'] ?? '')), 'Dibatalkan') === 0;

        if (($applicant['payment_status'] ?? null) !== 'paid' || $isCancelled) {
            return back()->withInput()->with('error', self::NOT_ELIGIBLE);
        }

        $warning = $this->tahunAjaranWarning($applicant['academic_year'] ?? null);
        if ($warning !== null) {
            return back()
                ->withInput()
                ->with('error', $warning['message'])
                ->with('tahun_ajaran_missing', $warning);
        }

        $grup = trim((string) ($validated['grup'] ?? ''));
        $grup = $grup === '' ? null : $grup;

        $data = array_merge($this->mappedStudent($applicant), [
            'nis' => $validated['nis'],
            'kelas' => $validated['kelas'],
            'grup' => $grup,
            'asal_kelas' => null,
            'tmt_masuk' => $validated['tmt_masuk'],
            'bulan_spp_terakhir' => date('Y-m-d', strtotime('-1 month', strtotime($validated['tmt_masuk']))),
        ]);

        try {
            $student = DB::transaction(function () use ($data, $id, $applicant, $request) {
                $student = Student::create($data);

                SpmbImport::create([
                    'applicant_id' => $id,
                    'nomor_pendaftaran' => $applicant['nomor_pendaftaran'] ?? null,
                    'student_id' => $student->id,
                    'imported_by' => $request->user()?->id,
                ]);

                return $student;
            });
        } catch (QueryException $e) {
            if (SpmbImport::where('applicant_id', $id)->exists()) {
                return back()->withInput()->with('error', self::ALREADY_IMPORTED);
            }

            throw $e;
        }

        return back()->with(
            'success',
            "Data siswa berhasil ditarik dari SPMB. NIS {$student->nis} - Nama: {$student->nama}."
        );
    }

    public function bayar(Request $request, int $id, SpmbApiClient $client): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(['offline', 'online'])],
            'paid_at' => ['nullable', 'date'],
            'payment_note' => ['nullable', 'string', 'max:500'],
        ]);

        $payload = array_filter([
            'payment_method' => $validated['payment_method'],
            'paid_at' => $validated['paid_at'] ?? null,
            'payment_note' => $validated['payment_note'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $result = $client->markPaid($id, $payload);
        } catch (SpmbApiException $e) {
            $redirect = back()->withInput()->with('error', $this->messageWithFields($e));

            if ($e->fieldErrors() !== []) {
                $redirect = $redirect->withErrors($e->fieldErrors());
            }

            return $redirect;
        }

        $nomor = $result['data']['nomor_pendaftaran'] ?? null;
        $changed = $result['changed'] ?? true;
        $message = $changed
            ? 'Pembayaran berhasil ditandai lunas.'
            : 'Pembayaran pendaftar sudah tercatat lunas.';

        if ($nomor) {
            $message .= ' Nomor pendaftaran: '.$nomor;
        }

        return redirect()->route('spmb.printDotMatrix', $id)->with('success', $message);
    }

    private function activeAcademicYear(): string
    {
        try {
            $year = SchoolYear::query()
                ->where('status', 1)
                ->orderByDesc('tahun_ajaran')
                ->value('tahun_ajaran');
        } catch (Throwable) {
            $year = null;
        }

        if (is_string($year) && $year !== '') {
            return $year;
        }

        $now = now();
        $year = (int) $now->format('Y');

        return (int) $now->format('n') >= 7
            ? "{$year}/".($year + 1)
            : ($year - 1)."/{$year}";
    }

    private function academicYears(array $payload, ?string $selected): array
    {
        $metaYears = $payload['meta']['academic_years'] ?? null;

        if (is_array($metaYears)) {
            $years = array_values(array_unique(array_filter(
                $metaYears,
                fn ($year) => is_string($year) && $year !== ''
            )));
        } else {
            try {
                $years = Schema::hasTable('tahun_ajaran')
                    ? SchoolYear::query()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran')->unique()->values()->all()
                    : [];
            } catch (Throwable) {
                $years = [];
            }
        }

        if ($selected !== null && $selected !== '' && !in_array($selected, $years, true)) {
            array_unshift($years, $selected);
        }

        return $years;
    }

    private function mappedStudent(array $applicant): array
    {
        $gender = strcasecmp(trim((string) ($applicant['gender'] ?? '')), 'Perempuan') === 0 ? 1 : 0;
        $tingkat = match (strtoupper(trim((string) ($applicant['tingkat'] ?? '')))) {
            'RA' => 'RA',
            'SD' => '0',
            'SMP' => '1',
            'SMA' => '2',
            default => '0',
        };
        $tahunAngkatan = trim(explode('/', (string) ($applicant['academic_year'] ?? ''))[0]);
        $namaOrtu = $this->firstNonEmpty([$applicant['nama_ayah'] ?? null, $applicant['nama_ibu'] ?? null], '-');
        $pekerjaanOrtu = $this->firstNonEmpty([$applicant['pekerjaan_ayah'] ?? null, $applicant['pekerjaan_ibu'] ?? null], '-');
        $tglLahir = $applicant['tgl_lahir'] ?? null;
        $tglLahirTs = $tglLahir ? strtotime((string) $tglLahir) : false;
        $tglLahir = $tglLahirTs ? date('Y-m-d', $tglLahirTs) : null;

        return [
            'nama' => trim((string) ($applicant['nama'] ?? '')),
            'tempat_lahir' => trim((string) ($applicant['tempat_lahir'] ?? '')),
            'tgl_lahir' => $tglLahir,
            'alamat' => trim((string) ($applicant['alamat'] ?? '')),
            'jenis_kelamin' => $gender,
            'agama' => 0,
            'nama_ortu' => $namaOrtu,
            'telp_ortu' => trim((string) ($applicant['no_wa'] ?? '')),
            'pekerjaan_ortu' => $pekerjaanOrtu,
            'tingkat' => $tingkat,
            'tahun_angkatan' => $tahunAngkatan,
            'asal_sekolah' => trim((string) ($applicant['asal_sekolah'] ?? '')),
            'smasuk' => !empty($applicant['is_pindahan']) ? 1 : 0,
            'status' => 1,
        ];
    }

    private function previewData(array $mapped, array $applicant): array
    {
        return [
            'nomor_pendaftaran' => $applicant['nomor_pendaftaran'] ?? null,
            'nama' => $mapped['nama'],
            'tempat_lahir' => $mapped['tempat_lahir'],
            'tgl_lahir' => $mapped['tgl_lahir'],
            'alamat' => $mapped['alamat'],
            'jenis_kelamin' => $mapped['jenis_kelamin'],
            'jenis_kelamin_label' => $mapped['jenis_kelamin'] === 1 ? 'Perempuan' : 'Laki-laki',
            'agama' => $mapped['agama'],
            'agama_label' => 'Islam',
            'nama_ortu' => $mapped['nama_ortu'],
            'telp_ortu' => $mapped['telp_ortu'],
            'pekerjaan_ortu' => $mapped['pekerjaan_ortu'],
            'tingkat' => $mapped['tingkat'],
            'tingkat_label' => ['RA' => 'RA', '0' => 'SD', '1' => 'SMP', '2' => 'SMA'][$mapped['tingkat']] ?? '-',
            'tahun_angkatan' => $mapped['tahun_angkatan'],
            'asal_sekolah' => $mapped['asal_sekolah'],
            'smasuk' => $mapped['smasuk'],
            'smasuk_label' => $mapped['smasuk'] === 1 ? 'Pindahan' : 'Reguler',
        ];
    }

    private function tahunAjaranWarning(?string $academicYear): ?array
    {
        $year = trim((string) $academicYear);
        $manageUrl = route('schoolYears.index');

        if ($year === '') {
            return [
                'code' => 'tahun_ajaran_missing',
                'title' => 'Tahun Ajaran Belum Tersedia',
                'tahun_ajaran' => '',
                'message' => 'Tahun Ajaran pendaftar belum diisi dan belum ada di data Tahun Ajaran SPP. Lengkapi data pendaftar atau tambahkan tahun ajaran terlebih dahulu.',
                'manage_url' => $manageUrl,
            ];
        }

        if (SchoolYear::where('tahun_ajaran', $year)->exists()) {
            return null;
        }

        return [
            'code' => 'tahun_ajaran_missing',
            'title' => 'Tahun Ajaran Belum Tersedia',
            'tahun_ajaran' => $year,
            'message' => "Tahun Ajaran {$year} belum ada di data Tahun Ajaran SPP. Tambahkan tahun ajaran tersebut terlebih dahulu.",
            'manage_url' => $manageUrl,
        ];
    }

    private function firstNonEmpty(array $values, string $fallback): string
    {
        foreach ($values as $value) {
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return $fallback;
    }

    private function messageWithFields(SpmbApiException $e): string
    {
        $fields = Arr::flatten($e->fieldErrors());

        return $fields === []
            ? $e->getMessage()
            : $e->getMessage().' '.implode(' ', $fields);
    }
}
