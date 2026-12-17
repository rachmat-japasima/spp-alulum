<?php

namespace App\Services;

use App\Exceptions\SpmbApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SpmbApiClient
{
    public function applicants(array $filters = []): array
    {
        $query = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        $response = $this->send(fn (PendingRequest $client) => $client->get('/applicants', $query));

        return $this->handle($response);
    }

    public function detail(int $id): array
    {
        $response = $this->send(fn (PendingRequest $client) => $client->get("/applicants/{$id}"));

        return $this->handle($response);
    }

    public function summary(array $filters = []): array
    {
        $query = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        $response = $this->send(fn (PendingRequest $client) => $client->get('/summary', $query));

        return $this->handle($response);
    }

    public function markPaid(int $id, array $payload): array
    {
        // ponytail: no retry on POST, mark-paid is a write; repeat calls are idempotent via changed:false
        $response = $this->send(fn (PendingRequest $client) => $client->post("/applicants/{$id}/mark-paid", $payload));

        return $this->handle($response);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('spmb.base_url'), '/').'/api/spmb/v1')
            ->withToken((string) config('spmb.token'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('spmb.timeout', 15));
    }

    private function send(callable $callback): Response
    {
        if (trim((string) config('spmb.token')) === '') {
            throw new SpmbApiException(
                'Integrasi SPMB belum dikonfigurasi. Hubungi administrator untuk mengatur SPMB_API_TOKEN.',
                'api_not_configured',
                [],
                503
            );
        }

        try {
            return $callback($this->client());
        } catch (ConnectionException $e) {
            throw new SpmbApiException(
                'Tidak dapat terhubung ke layanan SPMB. Periksa koneksi atau coba lagi nanti.',
                'connection_error'
            );
        }
    }

    private function handle(Response $response): array
    {
        $json = $response->json();

        if ($response->successful()) {
            return is_array($json) ? $json : [];
        }

        $status = $response->status();
        $error = is_array($json) && is_array($json['error'] ?? null) ? $json['error'] : [];
        $code = (string) ($error['code'] ?? 'http_'.$status);
        $serverMessage = $error['message'] ?? null;
        $fields = is_array($error['fields'] ?? null) ? $error['fields'] : [];

        $message = match (true) {
            $status === 503 || $code === 'api_not_configured' => 'Integrasi SPMB belum dikonfigurasi. Hubungi administrator untuk mengatur token API.',
            $status === 401 || $code === 'unauthenticated' => 'Autentikasi API SPMB gagal. Periksa konfigurasi SPMB_API_TOKEN.',
            $status === 404 || $code === 'not_found' => $serverMessage ?: 'Pendaftar tidak ditemukan.',
            $status === 409 || $code === 'conflict' => $serverMessage ?: 'Status pendaftaran tidak memungkinkan perubahan pembayaran.',
            $status === 422 || $code === 'validation_failed' => $serverMessage ?: 'Data yang dikirim tidak valid.',
            $status === 429 || $code === 'rate_limited' => 'Terlalu banyak permintaan ke layanan SPMB. Coba lagi nanti.',
            $status >= 500 => 'Layanan SPMB sedang mengalami gangguan. Coba lagi nanti.',
            default => $serverMessage ?: 'Permintaan ke layanan SPMB gagal.',
        };

        throw new SpmbApiException($message, $code, $fields, $status);
    }
}
