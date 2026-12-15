<?php

namespace App\Http\Controllers;

use App\Exceptions\SpmbApiException;
use App\Models\SchoolYear;
use App\Services\SpmbApiClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Throwable;

class SpmbController extends Controller
{
    private const FILTERS = ['search', 'unit', 'status', 'payment_status', 'academic_year', 'page'];

    public function index(Request $request, SpmbApiClient $client): View
    {
        $filters = array_filter(
            $request->only(self::FILTERS),
            fn ($value) => $value !== null && $value !== ''
        );

        $error = null;
        $payload = ['data' => [], 'meta' => [], 'links' => []];

        try {
            $payload = $client->applicants($filters);
        } catch (SpmbApiException $e) {
            $error = $this->messageWithFields($e);
        }

        return view('pages.spmb.index', [
            'applicants' => $payload['data'] ?? [],
            'meta' => $payload['meta'] ?? [],
            'links' => $payload['links'] ?? [],
            'filters' => $filters,
            'academicYears' => $this->academicYears($payload, $filters['academic_year'] ?? null),
            'error' => $error,
        ]);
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

        return back()->with('success', $message);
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

    private function messageWithFields(SpmbApiException $e): string
    {
        $fields = Arr::flatten($e->fieldErrors());

        return $fields === []
            ? $e->getMessage()
            : $e->getMessage().' '.implode(' ', $fields);
    }
}
