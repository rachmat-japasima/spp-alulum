<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SpmbTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        config([
            'spmb.base_url' => 'https://spmb.test',
            'spmb.token' => 'test-token',
        ]);
    }

    private function kasir(): User
    {
        $user = new User([
            'name' => 'Kasir',
            'email' => 'kasir@example.test',
            'roles' => 'Admin',
            'status' => 'Active',
        ]);
        $user->id = 1;
        $user->email_verified_at = now();

        return $user;
    }

    private function applicant(array $overrides = []): array
    {
        return array_merge([
            'id' => 1,
            'nama' => 'Aisyah',
            'nisn' => '800001',
            'nik' => '7100010000',
            'tingkat' => 'SD',
            'academic_year' => '2026/2027',
            'status' => 'Aktif',
            'is_cancelled' => false,
            'payment_status' => 'unpaid',
            'payment_amount' => 250000,
            'nomor_pendaftaran' => null,
        ], $overrides);
    }

    private function listResponse(array $data, array $meta = [], array $links = []): array
    {
        return [
            'data' => $data,
            'meta' => array_merge([
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => 25,
                'total' => count($data),
                'from' => count($data) ? 1 : null,
                'to' => count($data) ?: null,
            ], $meta),
            'links' => $links,
        ];
    }

    public function test_index_renders_list_and_shows_bayar_only_for_unpaid_active_rows(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant(['id' => 1, 'nama' => 'Aisyah', 'payment_status' => 'unpaid', 'payment_amount' => 250000]),
                $this->applicant([
                    'id' => 2,
                    'nama' => 'Budi',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0001',
                ]),
                $this->applicant([
                    'id' => 3,
                    'nama' => 'Citra',
                    'status' => 'Dibatalkan',
                    'is_cancelled' => true,
                    'payment_status' => 'unpaid',
                ]),
                $this->applicant(['id' => 4, 'nama' => 'Dewi', 'payment_status' => 'refunded']),
            ], [
                'current_page' => 1,
                'last_page' => 2,
                'total' => 4,
                'from' => 1,
                'to' => 4,
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Sistem Penerimaan Murid Baru');
        $response->assertSee('Aisyah');
        $response->assertSee('Budi');
        $response->assertSee('Citra');
        $response->assertSee('Dewi');
        $response->assertSee('SPMB-SD-2026-0001');
        $response->assertSee('Rp 250.000');
        $response->assertSee('Belum Lunas');
        $response->assertSee('Lunas');
        $response->assertSee('Dikembalikan');
        $response->assertSee('bayarModal1', false);
        $response->assertSee(route('spmb.bayar', 1), false);
        $response->assertDontSee('bayarModal2', false);
        $response->assertDontSee('bayarModal3', false);
        $response->assertDontSee('bayarModal4', false);
        $response->assertSee('Halaman 1 dari 2');
        $response->assertSee('page=2', false);
    }

    public function test_filters_are_forwarded_as_query_params_with_bearer_token(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'current_page' => 2,
                'last_page' => 2,
                'total' => 30,
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb?search=aisyah&unit=SD&status=aktif&payment_status=unpaid&page=2');

        $response->assertOk();

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return $request->method() === 'GET'
                && str_contains($request->url(), 'https://spmb.test/api/spmb/v1/applicants')
                && ($query['search'] ?? null) === 'aisyah'
                && ($query['unit'] ?? null) === 'SD'
                && ($query['status'] ?? null) === 'aktif'
                && ($query['payment_status'] ?? null) === 'unpaid'
                && ($query['page'] ?? null) === '2'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request->hasHeader('Accept', 'application/json');
        });
    }

    public function test_academic_year_filter_is_forwarded_and_selected(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?academic_year=2026/2027');

        $response->assertOk();
        $response->assertSee('name="academic_year"', false);
        $response->assertSee('Semua Tahun Ajaran');
        $response->assertSee('value="2026/2027" selected', false);

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['academic_year'] ?? null) === '2026/2027';
        });
    }

    public function test_academic_year_options_come_from_api_meta(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2030/2031', '2026/2027'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?academic_year=2030/2031');

        $response->assertOk();
        $response->assertSee('value="2030/2031" selected', false);
        $response->assertSee('value="2026/2027"', false);
    }

    public function test_selected_academic_year_not_in_api_meta_is_prepended(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?academic_year=2099/2100');

        $response->assertOk();
        $response->assertSee('value="2099/2100" selected', false);
        $response->assertSeeInOrder(['value="2099/2100" selected', 'value="2026/2027"'], false);
    }

    public function test_academic_year_filter_not_sent_when_absent(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Semua Tahun Ajaran');

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return !array_key_exists('academic_year', $query);
        });
    }

    public function test_bayar_posts_mark_paid_payload_and_flashes_nomor_pendaftaran(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants/5/mark-paid' => Http::response([
                'data' => $this->applicant([
                    'id' => 5,
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0009',
                ]),
                'changed' => true,
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb?status=aktif')
            ->post('/dashboard/spmb/5/bayar', [
                'payment_method' => 'offline',
                'paid_at' => '2026-07-10',
                'payment_note' => 'Tunai di kantor',
            ]);

        $response->assertRedirect('/dashboard/spmb?status=aktif');
        $response->assertSessionHas('success', fn($message) => str_contains($message, 'SPMB-SD-2026-0009'));

        Http::assertSent(function (ClientRequest $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://spmb.test/api/spmb/v1/applicants/5/mark-paid'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request->hasHeader('Accept', 'application/json')
                && $request->data() === [
                    'payment_method' => 'offline',
                    'paid_at' => '2026-07-10',
                    'payment_note' => 'Tunai di kantor',
                ];
        });
    }

    public function test_bayar_surfaces_409_conflict_as_flash(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants/3/mark-paid' => Http::response([
                'error' => [
                    'code' => 'conflict',
                    'message' => 'Pendaftaran sudah dibatalkan.',
                ],
            ], 409),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/3/bayar', [
                'payment_method' => 'offline',
            ]);

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', fn($message) => str_contains($message, 'Pendaftaran sudah dibatalkan.'));
        $response->assertSessionMissing('success');
    }

    public function test_bayar_surfaces_422_message_and_field_errors_as_flash(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants/7/mark-paid' => Http::response([
                'error' => [
                    'code' => 'validation_failed',
                    'message' => 'Data yang diberikan tidak valid.',
                    'fields' => [
                        'payment_method' => ['Metode pembayaran wajib diisi saat menandai lunas.'],
                    ],
                ],
            ], 422),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/7/bayar', [
                'payment_method' => 'online',
            ]);

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Data yang diberikan tidak valid.')
                && str_contains($message, 'Metode pembayaran wajib diisi saat menandai lunas.');
        });
        $response->assertSessionHasErrors('payment_method');
    }

    public function test_index_shows_graceful_error_state_on_connection_failure(): void
    {
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb?unit=SD');

        $response->assertOk();
        $response->assertSee('Tidak dapat terhubung ke layanan SPMB');
        $response->assertSee('Coba Lagi');
        $response->assertDontSee('cURL error 28');
    }

    public function test_index_shows_graceful_error_state_on_503_api_not_configured(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response([
                'error' => [
                    'code' => 'api_not_configured',
                    'message' => 'API integrasi SPMB belum dikonfigurasi.',
                ],
            ], 503),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Integrasi SPMB belum dikonfigurasi');
        $response->assertSee('Coba Lagi');
    }

    public function test_index_shows_empty_state_when_no_applicants(): void
    {
        Http::fake([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Tidak ada pendaftar SPMB yang ditemukan.');
    }
}
