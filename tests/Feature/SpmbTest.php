<?php

namespace Tests\Feature;

use App\Models\SchoolYear;
use App\Models\SpmbImport;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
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

        Artisan::call('migrate', ['--force' => true]);

        if (!Schema::hasTable('siswa')) {
            Schema::create('siswa', function (Blueprint $table) {
                $table->id();
                $table->string('nis')->nullable();
                $table->string('nama')->nullable();
                $table->string('tempat_lahir')->nullable();
                $table->date('tgl_lahir')->nullable();
                $table->text('alamat')->nullable();
                $table->string('jenis_kelamin')->nullable();
                $table->string('agama')->nullable();
                $table->string('nama_ortu')->nullable();
                $table->string('telp_ortu')->nullable();
                $table->string('pekerjaan_ortu')->nullable();
                $table->string('tingkat')->nullable();
                $table->string('tahun_angkatan')->nullable();
                $table->string('kelas', 10)->nullable()->default('0');
                $table->string('grup')->nullable();
                $table->integer('smasuk')->nullable();
                $table->string('status')->nullable()->default('1');
                $table->bigInteger('sisa_uang_pembangunan')->nullable()->default(0);
                $table->integer('bulan_spp_terakhir_old')->nullable()->default(0);
                $table->date('bulan_spp_terakhir')->nullable();
                $table->string('asal_kelas')->nullable()->default('0');
                $table->string('asal_sekolah')->nullable();
                $table->date('tmt_masuk')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('tahun_ajaran')) {
            Schema::create('tahun_ajaran', function (Blueprint $table) {
                $table->id();
                $table->string('tahun_ajaran');
                $table->integer('status')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        DB::table('spmb_imports')->delete();
        DB::table('siswa')->delete();
        DB::table('tahun_ajaran')->delete();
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

    private function detailApplicant(array $overrides = []): array
    {
        return array_merge([
            'id' => 5,
            'nama' => 'Aisyah',
            'nisn' => '800001',
            'nik' => '7100010000',
            'tempat_lahir' => 'Bandung',
            'tgl_lahir' => '2014-03-02',
            'alamat' => 'Jl. Pesantren No. 1',
            'gender' => 'Perempuan',
            'agama' => 'Islam',
            'nama_ayah' => 'Ahmad',
            'nama_ibu' => 'Siti',
            'no_wa' => '081234567890',
            'pekerjaan_ayah' => 'Petani',
            'pekerjaan_ibu' => 'Guru',
            'tingkat' => 'SD',
            'academic_year' => '2026/2027',
            'asal_sekolah' => 'SD Negeri 1',
            'is_pindahan' => false,
            'status' => 'Aktif',
            'is_cancelled' => false,
            'payment_status' => 'paid',
            'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
        ], $overrides);
    }

    private function validTarikPayload(array $overrides = []): array
    {
        return array_merge([
            'nis' => '20260001',
            'kelas' => '1',
            'grup' => 'A',
            'tmt_masuk' => '2026-07-01',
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

    private function summaryResponse(array $overrides = [], array $metaOverrides = []): array
    {
        $emptyUnit = [
            'total_applicants' => 0,
            'paid' => 0,
            'unpaid' => 0,
            'cancelled' => 0,
            'income_total' => 0,
        ];

        return [
            'data' => array_merge([
                'total_applicants' => 12,
                'paid' => 5,
                'unpaid' => 4,
                'cancelled' => 2,
                'refunded' => 1,
                'income_total' => 1250000,
                'income_this_month' => 500000,
                'by_unit' => [
                    'RA' => $emptyUnit,
                    'SD' => [
                        'total_applicants' => 5,
                        'paid' => 2,
                        'unpaid' => 2,
                        'cancelled' => 1,
                        'income_total' => 750000,
                    ],
                    'SMP' => $emptyUnit,
                    'SMA' => $emptyUnit,
                ],
            ], $overrides),
            'meta' => array_merge([
                'academic_year' => '2026/2027',
                'unit' => null,
                'active_academic_year' => '2026/2027',
                'generated_at' => '2026-12-17T08:00:00+07:00',
            ], $metaOverrides),
        ];
    }

    private function fakeSpmb(array $fakes): void
    {
        Http::fake($fakes + [
            'https://spmb.test/api/spmb/v1/summary*' => Http::response($this->summaryResponse()),
        ]);
    }

    public function test_index_renders_list_and_shows_bayar_only_for_unpaid_active_rows(): void
    {
        $this->fakeSpmb([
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
        $this->fakeSpmb([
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
                && !array_key_exists('academic_year', $query)
                && ($query['page'] ?? null) === '2'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request->hasHeader('Accept', 'application/json');
        });
    }

    public function test_academic_year_filter_is_forwarded_and_selected(): void
    {
        $this->fakeSpmb([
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
        $this->fakeSpmb([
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
        $this->fakeSpmb([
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

    public function test_academic_year_filter_not_sent_when_cleared_to_all(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb?academic_year=');

        $response->assertOk();
        $response->assertSee('Semua Tahun Ajaran');

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return !array_key_exists('academic_year', $query);
        });
    }

    public function test_index_applies_default_filters_on_first_visit(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);
        SchoolYear::create(['tahun_ajaran' => '2025/2026', 'status' => 0]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027', '2025/2026'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb?page=2');

        $response->assertOk();
        $response->assertSee('value="aktif" selected', false);
        $response->assertSee('value="unpaid" selected', false);
        $response->assertSee('value="2026/2027" selected', false);

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['status'] ?? null) === 'aktif'
                && ($query['payment_status'] ?? null) === 'unpaid'
                && ($query['academic_year'] ?? null) === '2026/2027'
                && ($query['page'] ?? null) === '2';
        });
    }

    public function test_default_filters_refetch_with_api_active_academic_year(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::sequence()
                ->push($this->listResponse([
                    $this->applicant(['id' => 1, 'nama' => 'Pendaftar Lama']),
                ], [
                    'active_academic_year' => '2027/2028',
                    'academic_years' => ['2026/2027', '2027/2028'],
                ]))
                ->push($this->listResponse([
                    $this->applicant(['id' => 2, 'nama' => 'Pendaftar Baru', 'academic_year' => '2027/2028']),
                ], [
                    'active_academic_year' => '2027/2028',
                    'academic_years' => ['2027/2028', '2026/2027'],
                ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Pendaftar Baru');
        $response->assertDontSee('Pendaftar Lama');
        $response->assertSee('value="2027/2028" selected', false);

        Http::assertSentCount(3);

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['status'] ?? null) === 'aktif'
                && ($query['payment_status'] ?? null) === 'unpaid'
                && ($query['academic_year'] ?? null) === '2026/2027';
        });

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['status'] ?? null) === 'aktif'
                && ($query['payment_status'] ?? null) === 'unpaid'
                && ($query['academic_year'] ?? null) === '2027/2028';
        });

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return str_contains($request->url(), 'https://spmb.test/api/spmb/v1/summary')
                && $query === ['academic_year' => '2027/2028'];
        });
    }

    public function test_default_filters_make_single_call_when_api_active_year_matches_local(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'active_academic_year' => '2026/2027',
                'academic_years' => ['2026/2027'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('value="2026/2027" selected', false);
        Http::assertSentCount(2);
    }

    public function test_default_filters_make_single_call_when_api_active_year_missing_or_empty(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'active_academic_year' => '   ',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('value="2026/2027" selected', false);
        Http::assertSentCount(2);

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['academic_year'] ?? null) === '2026/2027';
        });
    }

    public function test_explicit_query_does_not_use_api_active_academic_year_override(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'active_academic_year' => '2027/2028',
                'academic_years' => ['2026/2027', '2027/2028'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?academic_year=2026/2027');

        $response->assertOk();
        $response->assertSee('value="2026/2027" selected', false);
        $response->assertSee('value="2027/2028" selected', false);
        Http::assertSentCount(2);
        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return str_contains($request->url(), 'https://spmb.test/api/spmb/v1/applicants')
                && ($query['academic_year'] ?? null) === '2026/2027';
        });
    }

    public function test_explicit_empty_filters_disable_defaults(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?status=semua&payment_status=semua&academic_year=');

        $response->assertOk();
        $response->assertSee('value="semua" selected', false);
        $response->assertDontSee('value="aktif" selected', false);
        $response->assertDontSee('value="unpaid" selected', false);
        $filterHtml = $this->filterFormHtml($response->getContent());
        $this->assertStringNotContainsString('value="2026/2027" selected', $filterHtml);

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['status'] ?? null) === 'semua'
                && ($query['payment_status'] ?? null) === 'semua'
                && !array_key_exists('academic_year', $query);
        });
    }

    public function test_explicit_filters_override_defaults(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027', '2025/2026'],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?status=aktif&payment_status=paid&academic_year=2025/2026');

        $response->assertOk();
        $response->assertSee('value="aktif" selected', false);
        $response->assertSee('value="paid" selected', false);
        $response->assertSee('value="2025/2026" selected', false);
        $response->assertDontSee('value="unpaid" selected', false);

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return ($query['status'] ?? null) === 'aktif'
                && ($query['payment_status'] ?? null) === 'paid'
                && ($query['academic_year'] ?? null) === '2025/2026'
                && !array_key_exists('search', $query)
                && !array_key_exists('unit', $query);
        });
    }

    public function test_default_academic_year_falls_back_to_calendar_without_active_school_year(): void
    {
        Carbon::setTestNow('2027-01-15');

        try {
            $this->fakeSpmb([
                'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                    'academic_years' => [],
                ])),
            ]);

            $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

            $response->assertOk();
            $response->assertSee('value="2026/2027" selected', false);

            Http::assertSent(function (ClientRequest $request) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

                return ($query['status'] ?? null) === 'aktif'
                    && ($query['payment_status'] ?? null) === 'unpaid'
                    && ($query['academic_year'] ?? null) === '2026/2027';
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_summary_cards_render_values_and_summary_query_uses_only_year_and_unit(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
            ])),
            'https://spmb.test/api/spmb/v1/summary*' => Http::response($this->summaryResponse()),
        ]);

        $response = $this->actingAs($this->kasir())->get(
            '/dashboard/spmb?search=aisyah&unit=SD&status=aktif&payment_status=unpaid&academic_year=2026/2027&page=2'
        );

        $response->assertOk();
        $response->assertSee('Ringkasan SPMB');
        $response->assertSee('Tahun Ajaran 2026/2027');
        $response->assertSee('Total Pendaftar');
        $response->assertSee('Sudah Bayar');
        $response->assertSee('Belum Bayar');
        $response->assertSee('Total Pemasukan');
        $response->assertSee('Pemasukan Bulan Ini');
        $response->assertSee('Rp 1.250.000');
        $response->assertSee('Rp 500.000');
        $response->assertSee('Dibatalkan: 2');
        $response->assertSee('Dikembalikan: 1');
        $response->assertSee('2/5');
        $response->assertSee('Rp 750.000');
        $response->assertSee('0/0');
        $response->assertSee('RA');
        $response->assertSee('SMA');

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return str_contains($request->url(), 'https://spmb.test/api/spmb/v1/summary')
                && $query === ['unit' => 'SD', 'academic_year' => '2026/2027'];
        });
    }

    public function test_summary_scope_is_explicit_when_academic_year_filter_is_empty(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027', '2027/2028'],
            ])),
            'https://spmb.test/api/spmb/v1/summary*' => Http::response($this->summaryResponse([], [
                'academic_year' => '2027/2028',
                'active_academic_year' => '2027/2028',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb?academic_year=');

        $response->assertOk();
        $response->assertSee('Ringkasan SPMB');
        $response->assertSee('Tahun Ajaran aktif: 2027/2028');

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return str_contains($request->url(), 'https://spmb.test/api/spmb/v1/summary')
                && $query === [];
        });
    }

    public function test_summary_failure_shows_compact_alert_and_still_renders_applicants(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant(['id' => 1, 'nama' => 'Aisyah']),
            ])),
            'https://spmb.test/api/spmb/v1/summary*' => Http::response([
                'error' => [
                    'code' => 'server_error',
                    'message' => 'Internal SQL detail should not leak.',
                ],
            ], 500),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb?unit=SD');

        $response->assertOk();
        $response->assertSee('Ringkasan SPMB tidak tersedia.');
        $response->assertSee('Aisyah');
        $response->assertDontSee('Internal SQL detail should not leak.');
    }

    public function test_export_streams_multipage_csv_with_bom_headers_filename_and_pagination(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::sequence()
                ->push($this->listResponse([
                    [
                        'id' => 1,
                        'nomor_pendaftaran' => 'SPMB-SD-2026-0001',
                        'nama' => 'Aisyah',
                        'nik' => '7100010000',
                        'nisn' => '800001',
                        'email' => 'aisyah@example.test',
                        'no_wa' => '081234567890',
                        'tingkat' => 'SD',
                        'academic_year' => '2026/2027',
                        'payment_method' => 'offline',
                        'payment_amount' => 250000,
                        'paid_at' => '2026-07-10',
                        'payment_note' => 'Tunai, di kantor',
                    ],
                ], [
                    'current_page' => 1,
                    'last_page' => 2,
                    'per_page' => 100,
                ]))
                ->push($this->listResponse([
                    [
                        'id' => 2,
                        'nomor_pendaftaran' => 'SPMB-SMP-2026-0002',
                        'nama' => 'Budi',
                        'nik' => '7100010001',
                        'nisn' => '800002',
                        'email' => 'budi@example.test',
                        'no_wa' => '081234567891',
                        'tingkat' => 'SMP',
                        'academic_year' => '2026/2027',
                        'payment_method' => 'online',
                        'payment_amount' => 300000,
                        'paid_at' => '2026-07-11',
                        'payment_note' => '',
                    ],
                ], [
                    'current_page' => 2,
                    'last_page' => 2,
                    'per_page' => 100,
                ])),
        ]);

        $response = $this->actingAs($this->kasir())->get(
            '/dashboard/spmb/export?unit=SD&academic_year=2026/2027&paid_from=2026-07-01&paid_to=2026-07-31'
        );

        $response->assertOk();
        $response->assertDownload();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertMatchesRegularExpression(
            '/laporan-pembayaran-spmb-\d{8}-\d{4}\.csv/',
            (string) $response->headers->get('content-disposition')
        );

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $lines = array_values(array_filter(explode("\n", trim(substr($content, 3))), fn ($line) => $line !== ''));
        $this->assertCount(3, $lines);

        $this->assertSame([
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
        ], str_getcsv($lines[0]));

        $first = str_getcsv($lines[1]);
        $second = str_getcsv($lines[2]);
        $this->assertSame('1', $first[0]);
        $this->assertSame('SPMB-SD-2026-0001', $first[1]);
        $this->assertSame('Aisyah', $first[2]);
        $this->assertSame('SD', $first[7]);
        $this->assertSame('250000', $first[10]);
        $this->assertSame('Tunai, di kantor', $first[12]);
        $this->assertSame('2', $second[0]);
        $this->assertSame('Budi', $second[2]);
        $this->assertSame('SMP', $second[7]);

        Http::assertSentCount(2);
        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return $request->url() !== '' && str_contains($request->url(), 'https://spmb.test/api/spmb/v1/applicants')
                && ($query['unit'] ?? null) === 'SD'
                && ($query['academic_year'] ?? null) === '2026/2027'
                && ($query['status'] ?? null) === 'aktif'
                && ($query['payment_status'] ?? null) === 'paid'
                && ($query['paid_from'] ?? null) === '2026-07-01'
                && ($query['paid_to'] ?? null) === '2026-07-31'
                && ($query['per_page'] ?? null) === '100'
                && ($query['page'] ?? null) === '1';
        });
        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return str_contains($request->url(), 'https://spmb.test/api/spmb/v1/applicants')
                && ($query['page'] ?? null) === '2'
                && ($query['per_page'] ?? null) === '100';
        });
    }

    public function test_export_sanitizes_formula_injection_cells(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                [
                    'id' => 1,
                    'nomor_pendaftaran' => '=HYPERLINK("http://evil.test")',
                    'nama' => '+cmd|calc',
                    'nik' => '-7100010000',
                    'nisn' => '@SUM(A1:A2)',
                    'email' => 'normal@example.test',
                    'no_wa' => '0812',
                    'tingkat' => 'RA',
                    'academic_year' => '2026/2027',
                    'payment_method' => 'offline',
                    'payment_amount' => 100000,
                    'paid_at' => '2026-07-10',
                    'payment_note' => '-1+1',
                ],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/export');

        $response->assertOk();
        $lines = array_values(array_filter(
            explode("\n", trim(substr($response->streamedContent(), 3))),
            fn ($line) => $line !== ''
        ));
        $row = str_getcsv($lines[1]);

        $this->assertSame("'=HYPERLINK(\"http://evil.test\")", $row[1]);
        $this->assertSame("'+cmd|calc", $row[2]);
        $this->assertSame("'-7100010000", $row[3]);
        $this->assertSame("'@SUM(A1:A2)", $row[4]);
        $this->assertSame('normal@example.test', $row[5]);
        $this->assertSame("'-1+1", $row[12]);
    }

    public function test_export_sanitizes_tab_cr_and_leading_whitespace_formula_cells(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                [
                    'id' => 1,
                    'nomor_pendaftaran' => "\t=SUM(A1)",
                    'nama' => "\r=1+1",
                    'nik' => " =CMD|' /C calc'!A0",
                    'nisn' => "\tplain",
                    'email' => "\rplain@example.test",
                    'no_wa' => "  \t@evil",
                    'tingkat' => 'RA',
                    'academic_year' => '2026/2027',
                    'payment_method' => 'offline',
                    'payment_amount' => 100000,
                    'paid_at' => '2026-07-10',
                    'payment_note' => '  +1',
                ],
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/export');

        $response->assertOk();
        $lines = explode("\n", trim(substr($response->streamedContent(), 3)));
        $row = str_getcsv($lines[1], ',', '"', '');

        $this->assertSame("'\t=SUM(A1)", $row[1]);
        $this->assertSame("'\r=1+1", $row[2]);
        $this->assertSame("' =CMD|' /C calc'!A0", $row[3]);
        $this->assertSame("'\tplain", $row[4]);
        $this->assertSame("'\rplain@example.test", $row[5]);
        $this->assertSame("'  \t@evil", $row[6]);
        $this->assertSame("'  +1", $row[12]);
    }

    public function test_export_validates_dates_and_paid_range(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $this->actingAs($this->kasir())
            ->get('/dashboard/spmb/export?paid_from=17-12-2026')
            ->assertRedirect()
            ->assertSessionHasErrors('paid_from');

        $this->actingAs($this->kasir())
            ->get('/dashboard/spmb/export?paid_to=2026-13-99')
            ->assertRedirect()
            ->assertSessionHasErrors('paid_to');

        $this->actingAs($this->kasir())
            ->get('/dashboard/spmb/export?paid_from=2026-07-31&paid_to=2026-07-01')
            ->assertRedirect()
            ->assertSessionHasErrors('paid_to');

        $this->actingAs($this->kasir())
            ->get('/dashboard/spmb/export?unit=SD&paid_to=2026-07-31')
            ->assertOk();

        Http::assertSent(function (ClientRequest $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return str_contains($request->url(), 'https://spmb.test/api/spmb/v1/applicants')
                && !array_key_exists('paid_from', $query)
                && ($query['paid_to'] ?? null) === '2026-07-31';
        });
    }

    public function test_export_redirects_back_with_generic_flash_on_api_error(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response([
                'error' => [
                    'code' => 'server_error',
                    'message' => 'SQLSTATE[HY000] secret internal detail',
                ],
            ], 500),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/export');

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', 'Gagal mengunduh laporan pemasukan SPMB. Silakan coba lagi.');
        $this->assertStringNotContainsString(
            'SQLSTATE',
            (string) session('error')
        );
    }

    private function reportFormHtml(string $html): string
    {
        $parts = explode(route('spmb.export'), $html);
        $this->assertCount(2, $parts, 'Report export form should render exactly once.');

        return explode('</form>', $parts[1], 2)[0];
    }

    private function tarikModalHtml(string $html): string
    {
        $start = strpos($html, 'id="tarikDataModal"');
        $this->assertNotFalse($start, 'Tarik Data modal should render.');
        $end = strpos($html, 'id="spmbConfirmModal"', $start);
        $this->assertNotFalse($end, 'Confirmation modal should follow Tarik Data modal.');

        return substr($html, $start, $end - $start);
    }

    public function test_tarik_modal_omits_asal_kelas_and_grup_is_optional(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $modal = $this->tarikModalHtml($response->getContent());
        $this->assertStringNotContainsString('Asal Kelas', $modal);
        $this->assertStringNotContainsString('asal_kelas', $modal);
        $this->assertStringContainsString('id="tarik_grup"', $modal);
        $this->assertMatchesRegularExpression('/<input[^>]*id="tarik_grup"[^>]*>/', $modal);
        preg_match('/<input[^>]*id="tarik_grup"[^>]*>/', $modal, $grupInput);
        $this->assertStringNotContainsString('required', $grupInput[0]);
    }

    public function test_tarik_modal_wires_nis_default_from_preview_and_keeps_it_editable(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant([
                    'id' => 5,
                    'nama' => 'Aisyah',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
                ]),
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $content = $response->getContent();
        $modal = $this->tarikModalHtml($content);
        $this->assertStringContainsString('id="tarik_nis"', $modal);
        $this->assertStringNotContainsString('tarik_nis" readonly', $modal);
        $this->assertStringContainsString("document.getElementById('tarik_nis')", $content);
        $this->assertStringContainsString('if (nisInput && !nisInput.value)', $content);
        $this->assertStringContainsString('const nomor = data.nomor_pendaftaran;', $content);
    }

    public function test_preview_returns_null_nomor_pendaftaran_when_missing(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['nomor_pendaftaran' => null]),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/preview');

        $response->assertOk();
        $this->assertNull($response->json('nomor_pendaftaran'));
    }

    public function test_tarik_accepts_missing_empty_or_whitespace_grup_and_stores_null(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['id' => 5]),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/6' => Http::response([
                'data' => $this->detailApplicant(['id' => 6]),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/7' => Http::response([
                'data' => $this->detailApplicant(['id' => 7]),
            ]),
        ]);

        $cases = [
            5 => ['nis' => '20260005', 'kelas' => '1', 'tmt_masuk' => '2026-07-01'],
            6 => ['nis' => '20260006', 'kelas' => '1', 'grup' => '', 'tmt_masuk' => '2026-07-01'],
            7 => ['nis' => '20260007', 'kelas' => '1', 'grup' => '   ', 'tmt_masuk' => '2026-07-01'],
        ];

        foreach ($cases as $id => $payload) {
            $response = $this->actingAs($this->kasir())
                ->from('/dashboard/spmb')
                ->post("/dashboard/spmb/{$id}/tarik", $payload);

            $response->assertRedirect('/dashboard/spmb');
            $response->assertSessionHasNoErrors();
            $response->assertSessionHas('success');
            $this->assertDatabaseHas('siswa', [
                'nis' => $payload['nis'],
                'kelas' => '1',
                'grup' => null,
                'asal_kelas' => null,
            ]);
        }

        $this->assertDatabaseCount('siswa', 3);
    }

    private function filterFormHtml(string $html): string
    {
        $parts = explode('<form method="GET" action="'.route('spmb.index').'"', $html);
        $this->assertCount(2, $parts, 'Filter form should render exactly once.');

        return explode('</form>', $parts[1], 2)[0];
    }

    public function test_index_renders_report_card_between_summary_and_filter_table_with_defaults(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2025/2026', '2026/2027'],
                'active_academic_year' => '2026/2027',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?unit=SD&academic_year=2025/2026');

        $response->assertOk();
        $response->assertSeeInOrder([
            'Ringkasan SPMB',
            'Laporan Pemasukan',
            'Cari nama, NISN, NIK, no. pendaftaran...',
        ]);
        $response->assertSee('Ekspor data pembayaran lunas sesuai periode.');
        $response->assertSee(route('spmb.export'), false);
        $response->assertSee('Unduh CSV');
        $response->assertSee('for="report_academic_year"', false);
        $response->assertSee('for="report_unit"', false);
        $response->assertSee('for="export_paid_from"', false);
        $response->assertSee('for="export_paid_to"', false);

        $reportHtml = $this->reportFormHtml($response->getContent());
        $this->assertStringContainsString('name="academic_year"', $reportHtml);
        $this->assertStringContainsString('name="unit"', $reportHtml);
        $this->assertStringContainsString('name="paid_from"', $reportHtml);
        $this->assertStringContainsString('name="paid_to"', $reportHtml);
        $this->assertStringContainsString('Semua Tahun Ajaran', $reportHtml);
        $this->assertStringContainsString('value="2026/2027" selected', $reportHtml);
        $this->assertStringNotContainsString('value="2025/2026" selected', $reportHtml);
        $this->assertStringContainsString('<option value="">Semua Unit</option>', $reportHtml);
        $this->assertStringNotContainsString('value="SD" selected', $reportHtml);
        $this->assertStringNotContainsString('type="hidden"', $reportHtml);
    }

    public function test_report_form_includes_default_academic_year_option_when_missing_from_meta(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
                'active_academic_year' => '2028/2029',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $reportHtml = $this->reportFormHtml($response->getContent());
        $this->assertStringContainsString('value="2028/2029" selected', $reportHtml);
        $this->assertStringContainsString('value="2026/2027"', $reportHtml);
    }

    public function test_export_validation_errors_preserve_old_report_inputs(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
                'active_academic_year' => '2026/2027',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/export?unit=SD&academic_year=2026/2027&paid_from=2026-07-31&paid_to=2026-07-01');

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHasErrors('paid_to');
        $this->assertSame('SD', session()->getOldInput('unit'));
        $this->assertSame('2026/2027', session()->getOldInput('academic_year'));
        $this->assertSame('2026-07-31', session()->getOldInput('paid_from'));
        $this->assertSame('2026-07-01', session()->getOldInput('paid_to'));

        $index = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $index->assertOk();
        $reportHtml = $this->reportFormHtml($index->getContent());
        $this->assertStringContainsString('value="SD" selected', $reportHtml);
        $this->assertStringContainsString('value="2026/2027" selected', $reportHtml);
        $this->assertStringContainsString('value="2026-07-31"', $reportHtml);
        $this->assertStringContainsString('value="2026-07-01"', $reportHtml);
    }

    public function test_export_validation_error_with_empty_report_selects_keeps_semua_options_without_duplicates(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
                'active_academic_year' => '2026/2027',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/export?academic_year=&unit=&paid_from=2026-07-31&paid_to=2026-07-01');

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHasErrors('paid_to');

        $index = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $index->assertOk();
        $reportHtml = $this->reportFormHtml($index->getContent());
        $this->assertStringContainsString('<option value="">Semua Tahun Ajaran</option>', $reportHtml);
        $this->assertStringContainsString('<option value="">Semua Unit</option>', $reportHtml);
        $this->assertSame(2, substr_count($reportHtml, '<option value="">'));
        $this->assertStringNotContainsString('<option value="" selected', $reportHtml);
        $this->assertStringNotContainsString('value="2026/2027" selected', $reportHtml);
    }

    public function test_export_array_query_params_are_rejected_and_dashboard_renders_safely(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
                'active_academic_year' => '2026/2027',
            ])),
        ]);

        foreach (['academic_year', 'unit', 'paid_from', 'paid_to'] as $field) {
            $response = $this->actingAs($this->kasir())
                ->from('/dashboard/spmb')
                ->get('/dashboard/spmb/export?'.http_build_query([$field => ['x']]));

            $response->assertRedirect('/dashboard/spmb');
            $response->assertSessionHasErrors($field);

            $index = $this->actingAs($this->kasir())->get('/dashboard/spmb');

            $index->assertOk();
            $index->assertSee('Laporan Pemasukan');
            $reportHtml = $this->reportFormHtml($index->getContent());
            $this->assertStringContainsString('<option value="">Semua Tahun Ajaran</option>', $reportHtml);
            $this->assertStringContainsString('<option value="">Semua Unit</option>', $reportHtml);
            $this->assertStringNotContainsString('[', $reportHtml);
        }
    }

    public function test_dashboard_ignores_array_filter_query_params(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([], [
                'academic_years' => ['2026/2027'],
                'active_academic_year' => '2026/2027',
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->get('/dashboard/spmb?academic_year[]=x&unit[]=SD&search[]=abc');

        $response->assertOk();
        $response->assertSee('Laporan Pemasukan');
        $response->assertSee('Semua Tahun Ajaran');
    }

    public function test_bayar_posts_mark_paid_payload_and_flashes_nomor_pendaftaran(): void
    {
        $this->fakeSpmb([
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

        $response->assertRedirect(route('spmb.printDotMatrix', 5));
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

    public function test_bayar_already_paid_redirects_to_dot_matrix_receipt(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5/mark-paid' => Http::response([
                'data' => $this->applicant([
                    'id' => 5,
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0009',
                ]),
                'changed' => false,
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/bayar', [
                'payment_method' => 'online',
            ]);

        $response->assertRedirect(route('spmb.printDotMatrix', 5));
        $response->assertSessionHas('success', fn ($message) => str_contains($message, 'sudah tercatat lunas'));
    }

    public function test_print_renders_paid_receipt_fields_and_hides_empty_or_unavailable_data(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant([
                    'id' => 5,
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
                    'nama' => 'Aisyah',
                    'nis' => null,
                    'nisn' => '800001',
                    'nik' => '7100010000',
                    'email' => '',
                    'no_wa' => '081234567890',
                    'tingkat' => 'SD',
                    'academic_year' => '2026/2027',
                    'status' => 'Aktif',
                    'payment_status' => 'paid',
                    'payment_method' => 'offline',
                    'payment_amount' => 250000,
                    'paid_at' => '2026-07-10',
                    'payment_note' => '',
                    'created_at' => '2026-06-15T18:30:00Z',
                ]),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/print');

        $response->assertOk();
        $response->assertSee('Bukti Pembayaran SPMB');
        $response->assertSee('Nomor Pendaftaran');
        $response->assertSee('SPMB-SD-2026-0007');
        $response->assertSee('Aisyah');
        $response->assertSee('800001');
        $response->assertSee('7100010000');
        $response->assertSee('081234567890');
        $response->assertSee('SD');
        $response->assertSee('2026/2027');
        $response->assertSee('Aktif');
        $response->assertSee('Lunas');
        $response->assertSee('Offline (Tunai di kantor)');
        $response->assertSee('10/07/2026');
        $response->assertSee('16/06/2026');
        $response->assertSee('Rp 250.000');
        $response->assertSee('Terbilang: Dua ratus lima puluh ribu rupiah');
        $response->assertSee('window.print()', false);
        $response->assertSee('Cetak');

        $content = $response->getContent();
        $this->assertStringNotContainsString('<th>NIS</th>', $content);
        $this->assertStringNotContainsString('<th>Email</th>', $content);
        $this->assertStringNotContainsString('<th>Catatan</th>', $content);
        $this->assertStringNotContainsString('Kelas', $content);
        $this->assertStringNotContainsString('Grup', $content);
        $this->assertStringNotContainsString('Potongan', $content);
        $this->assertStringNotContainsString('Sisa UP', $content);
        $this->assertStringNotContainsString('No. Bukti', $content);
        $this->assertStringNotContainsString('Uang Pembangunan', $content);

        Http::assertSent(function (ClientRequest $request) {
            return $request->method() === 'GET'
                && $request->url() === 'https://spmb.test/api/spmb/v1/applicants/5';
        });
    }

    public function test_print_shows_nis_and_payment_note_when_present(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant([
                    'id' => 5,
                    'nis' => '20260001',
                    'payment_status' => 'paid',
                    'payment_method' => 'online',
                    'payment_amount' => 1250000,
                    'paid_at' => '2026-07-11',
                    'payment_note' => 'Transfer BNI',
                    'email' => 'aisyah@example.test',
                ]),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/print');

        $response->assertOk();
        $response->assertSee('<th>NIS</th>', false);
        $response->assertSee('20260001');
        $response->assertSee('aisyah@example.test');
        $response->assertSee('Online');
        $response->assertSee('Transfer BNI');
        $response->assertSee('Rp 1.250.000');
        $response->assertSee('Terbilang: Satu juta dua ratus lima puluh ribu rupiah');
    }

    public function test_print_rejects_unpaid_applicant(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['payment_status' => 'unpaid']),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/5/print');

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', 'Tanda bukti pembayaran hanya tersedia untuk pendaftar SPMB yang sudah lunas dan tidak dibatalkan.');
    }

    public function test_print_rejects_cancelled_applicant_even_when_paid(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant([
                    'payment_status' => 'paid',
                    'status' => 'Dibatalkan',
                ]),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/6' => Http::response([
                'data' => $this->detailApplicant([
                    'id' => 6,
                    'payment_status' => 'paid',
                    'is_cancelled' => true,
                ]),
            ]),
        ]);

        foreach ([5, 6] as $id) {
            $response = $this->actingAs($this->kasir())
                ->from('/dashboard/spmb')
                ->get("/dashboard/spmb/{$id}/print");

            $response->assertRedirect('/dashboard/spmb');
            $response->assertSessionHas('error', 'Tanda bukti pembayaran hanya tersedia untuk pendaftar SPMB yang sudah lunas dan tidak dibatalkan.');
        }
    }

    public function test_print_handles_api_failure_and_field_errors(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/99' => Http::response([
                'error' => [
                    'code' => 'not_found',
                    'message' => 'Pendaftar tidak ditemukan.',
                ],
            ], 404),
            'https://spmb.test/api/spmb/v1/applicants/7' => Http::response([
                'error' => [
                    'code' => 'validation_failed',
                    'message' => 'Data tidak valid.',
                    'fields' => [
                        'id' => ['Pendaftar tidak dapat ditampilkan.'],
                    ],
                ],
            ], 422),
        ]);

        $notFound = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/99/print');

        $notFound->assertRedirect('/dashboard/spmb');
        $notFound->assertSessionHas('error', fn ($message) => str_contains($message, 'Pendaftar tidak ditemukan.'));

        $invalid = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/7/print');

        $invalid->assertRedirect('/dashboard/spmb');
        $invalid->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Data tidak valid.')
                && str_contains($message, 'Pendaftar tidak dapat ditampilkan.');
        });
        $invalid->assertSessionHasErrors('id');
    }

    public function test_dot_matrix_print_renders_paid_receipt_values(): void
    {
        Carbon::setTestNow('2026-07-11 18:30:00');

        try {
            $this->fakeSpmb([
                'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                    'data' => $this->detailApplicant([
                        'id' => 5,
                        'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
                        'nama' => 'Aisyah',
                        'nisn' => '800001',
                        'nik' => '7100010000',
                        'tingkat' => 'SD',
                        'academic_year' => '2026/2027',
                        'payment_status' => 'paid',
                        'payment_method' => 'offline',
                        'payment_amount' => 250000,
                        'paid_at' => '2026-07-10',
                        'created_at' => '2026-06-15T18:30:00Z',
                    ]),
                ]),
            ]);

            $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/print-dot-matrix');

            $response->assertOk();
            $response->assertSee('SPMB-SD-2026-0007');
            $response->assertSee('7100010000');
            $response->assertSee('Aisyah');
            $response->assertSee('<p class="tingkat">SD</p>', false);
            $response->assertSee('dua ratus lima puluh ribu');
            $response->assertSee('<p class="tanggal">10-Jul-2026</p>', false);
            $response->assertSee('<p class="tahun">2026/2027</p>', false);
            $response->assertSee('Rp. 250.000');
            $response->assertSee('<p class="tanggal-invoice">12 July 2026</p>', false);
            $response->assertSee('Kasir');
            $response->assertSee('window.print()', false);
            $response->assertSee('window.close()', false);

            $second = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/print-dot-matrix');
            $second->assertOk();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dot_matrix_print_handles_nullable_fields(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant([
                    'id' => 5,
                    'nomor_pendaftaran' => null,
                    'nik' => null,
                    'nisn' => null,
                    'payment_status' => 'paid',
                    'payment_method' => null,
                    'payment_amount' => null,
                    'paid_at' => null,
                    'created_at' => null,
                ]),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/print-dot-matrix');

        $response->assertOk();
        $response->assertSee('Rp. 0');
        $response->assertSee('Kasir');
    }

    public function test_dot_matrix_print_rejects_unpaid_and_cancelled_applicants(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant([
                    'payment_status' => 'unpaid',
                ]),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/6' => Http::response([
                'data' => $this->detailApplicant([
                    'id' => 6,
                    'payment_status' => 'paid',
                    'status' => 'Dibatalkan',
                ]),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/7' => Http::response([
                'data' => $this->detailApplicant([
                    'id' => 7,
                    'payment_status' => 'paid',
                    'is_cancelled' => true,
                ]),
            ]),
        ]);

        foreach ([5, 6, 7] as $id) {
            $response = $this->actingAs($this->kasir())
                ->from('/dashboard/spmb')
                ->get("/dashboard/spmb/{$id}/print-dot-matrix");

            $response->assertRedirect('/dashboard/spmb');
            $response->assertSessionHas('error', 'Tanda bukti pembayaran hanya tersedia untuk pendaftar SPMB yang sudah lunas dan tidak dibatalkan.');
        }
    }

    public function test_dot_matrix_print_handles_api_failure_and_field_errors(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/99' => Http::response([
                'error' => [
                    'code' => 'not_found',
                    'message' => 'Pendaftar tidak ditemukan.',
                ],
            ], 404),
            'https://spmb.test/api/spmb/v1/applicants/8' => Http::response([
                'error' => [
                    'code' => 'validation_failed',
                    'message' => 'Data tidak valid.',
                    'fields' => [
                        'id' => ['Pendaftar tidak dapat ditampilkan.'],
                    ],
                ],
            ], 422),
        ]);

        $notFound = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/99/print-dot-matrix');

        $notFound->assertRedirect('/dashboard/spmb');
        $notFound->assertSessionHas('error', fn ($message) => str_contains($message, 'Pendaftar tidak ditemukan.'));

        $invalid = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->get('/dashboard/spmb/8/print-dot-matrix');

        $invalid->assertRedirect('/dashboard/spmb');
        $invalid->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Data tidak valid.')
                && str_contains($message, 'Pendaftar tidak dapat ditampilkan.');
        });
        $invalid->assertSessionHasErrors('id');
    }

    public function test_bayar_surfaces_409_conflict_as_flash(): void
    {
        $this->fakeSpmb([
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
        $this->fakeSpmb([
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
        $this->fakeSpmb([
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
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Tidak ada pendaftar SPMB yang ditemukan.');
    }

    public function test_preview_returns_mapped_applicant_fields_with_no_wa_as_telp_ortu(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 0]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant([
                    'nama_ayah' => '  ',
                    'nama_ibu' => ' Siti ',
                    'no_wa' => '081299900011',
                    'is_pindahan' => true,
                ]),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/preview');

        $response->assertOk()->assertJson([
            'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
            'nama' => 'Aisyah',
            'tempat_lahir' => 'Bandung',
            'tgl_lahir' => '2014-03-02',
            'alamat' => 'Jl. Pesantren No. 1',
            'jenis_kelamin' => 1,
            'jenis_kelamin_label' => 'Perempuan',
            'agama' => 0,
            'nama_ortu' => 'Siti',
            'telp_ortu' => '081299900011',
            'pekerjaan_ortu' => 'Petani',
            'tingkat' => '0',
            'tingkat_label' => 'SD',
            'tahun_angkatan' => '2026',
            'asal_sekolah' => 'SD Negeri 1',
            'smasuk' => 1,
            'smasuk_label' => 'Pindahan',
        ]);

        Http::assertSent(function (ClientRequest $request) {
            return $request->method() === 'GET'
                && $request->url() === 'https://spmb.test/api/spmb/v1/applicants/5'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $request->hasHeader('Accept', 'application/json');
        });
    }

    public function test_preview_maps_gender_perempuan_to_one_and_laki_laki_to_zero(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['gender' => '  perempuan  ']),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/6' => Http::response([
                'data' => $this->detailApplicant(['id' => 6, 'gender' => 'Laki-laki']),
            ]),
        ]);

        $this->actingAs($this->kasir())
            ->get('/dashboard/spmb/5/preview')
            ->assertOk()
            ->assertJson(['jenis_kelamin' => 1, 'jenis_kelamin_label' => 'Perempuan']);

        $this->actingAs($this->kasir())
            ->get('/dashboard/spmb/6/preview')
            ->assertOk()
            ->assertJson(['jenis_kelamin' => 0, 'jenis_kelamin_label' => 'Laki-laki']);
    }

    public function test_preview_returns_json_error_on_api_failure(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/99' => Http::response([
                'error' => [
                    'code' => 'not_found',
                    'message' => 'Pendaftar tidak ditemukan.',
                ],
            ], 404),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/99/preview');

        $response->assertStatus(404);
        $response->assertJson(['message' => 'Pendaftar tidak ditemukan.']);
    }

    public function test_tarik_creates_siswa_and_spmb_import_with_mapped_values(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['is_pindahan' => true]),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload());

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('success', function ($message) {
            return str_contains($message, '20260001') && str_contains($message, 'Aisyah');
        });

        $student = \App\Models\Student::query()->where('nis', '20260001')->firstOrFail();

        $this->assertDatabaseHas('siswa', [
            'id' => $student->id,
            'nis' => '20260001',
            'nama' => 'Aisyah',
            'tempat_lahir' => 'Bandung',
            'tgl_lahir' => '2014-03-02',
            'alamat' => 'Jl. Pesantren No. 1',
            'jenis_kelamin' => 1,
            'agama' => 0,
            'nama_ortu' => 'Ahmad',
            'telp_ortu' => '081234567890',
            'pekerjaan_ortu' => 'Petani',
            'tingkat' => '0',
            'tahun_angkatan' => '2026',
            'kelas' => '1',
            'grup' => 'A',
            'asal_kelas' => null,
            'asal_sekolah' => 'SD Negeri 1',
            'smasuk' => 1,
            'status' => 1,
            'tmt_masuk' => '2026-07-01',
            'bulan_spp_terakhir' => '2026-06-01',
        ]);

        $this->assertDatabaseHas('spmb_imports', [
            'applicant_id' => 5,
            'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
            'student_id' => $student->id,
            'imported_by' => 1,
        ]);

        Http::assertSent(function (ClientRequest $request) {
            return $request->method() === 'GET'
                && $request->url() === 'https://spmb.test/api/spmb/v1/applicants/5';
        });
    }

    public function test_tarik_validation_failure_flashes_reopen_context_and_old_values(): void
    {
        $this->fakeSpmb([]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb?status=aktif&payment_status=paid')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload([
                'kelas' => '13',
            ]));

        $response->assertRedirect('/dashboard/spmb?status=aktif&payment_status=paid');
        $response->assertSessionHasErrors('kelas');
        $response->assertSessionHas('reopen_tarik', function ($context) {
            return ($context['applicant_id'] ?? null) === 5
                && ($context['old'] ?? null) === [
                    'nis' => '20260001',
                    'kelas' => '13',
                    'grup' => 'A',
                    'tmt_masuk' => '2026-07-01',
                ];
        });
        $this->assertSame('20260001', session()->getOldInput('nis'));
        $this->assertNull(session()->getOldInput('asal_kelas'));

        Http::assertNothingSent();
    }

    public function test_tarik_validation_error_page_reopens_modal_and_prefills_old_values(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant([
                    'id' => 5,
                    'nama' => 'Aisyah',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
                ]),
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb?status=aktif&payment_status=paid')
            ->followingRedirects()
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload([
                'tmt_masuk' => '2026-99-99',
            ]));

        $response->assertOk();
        $response->assertSee('data-applicant-id="5"', false);
        $response->assertSee(
            'const reopenTarik = {"applicant_id":5,"old":{"nis":"20260001","kelas":"1","grup":"A","tmt_masuk":"2026-99-99"}};',
            false
        );
        $response->assertSee('value="20260001"', false);
        $response->assertSee('value="1" selected', false);
        $response->assertSee('value="A"', false);
        $response->assertDontSee('TK A');
        $response->assertSee('value="2026-99-99"', false);
    }

    public function test_tarik_twice_returns_already_imported_error_and_creates_only_one_student(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(),
            ]),
        ]);

        $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload())
            ->assertRedirect('/dashboard/spmb');

        $second = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload(['nis' => '20260002']));

        $second->assertRedirect('/dashboard/spmb');
        $second->assertSessionHas('error', 'Pendaftar ini sudah ditarik ke data siswa.');
        $this->assertDatabaseCount('siswa', 1);
        $this->assertDatabaseCount('spmb_imports', 1);
    }

    public function test_tarik_rejects_unpaid_applicant(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['payment_status' => 'unpaid']),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload());

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'sudah lunas');
        });
        $this->assertDatabaseCount('siswa', 0);
        $this->assertDatabaseCount('spmb_imports', 0);
    }

    public function test_tarik_surfaces_api_error_as_flash(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'error' => [
                    'code' => 'not_found',
                    'message' => 'Pendaftar tidak ditemukan.',
                ],
            ], 404),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload());

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', fn ($message) => str_contains($message, 'Pendaftar tidak ditemukan.'));
        $this->assertDatabaseCount('siswa', 0);
        $this->assertDatabaseCount('spmb_imports', 0);
    }

    public function test_index_renders_confirmation_modal_and_confirm_attributes(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant(['id' => 1, 'nama' => 'Aisyah', 'payment_status' => 'unpaid']),
                $this->applicant([
                    'id' => 2,
                    'nama' => 'Budi',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0002',
                ]),
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('spmbConfirmModal', false);
        $response->assertSee('data-confirm-action="tarik"', false);
        $response->assertSee('data-single-submit', false);
        $response->assertSee('data-applicant-id="2"', false);
        $response->assertDontSee('data-confirm-action="bayar"', false);
        $response->assertSee('Konfirmasi Tarik Data');
        $response->assertSee('Ya, Tandai Lunas');
        $response->assertSee('Ya, Tarik Data');
    }

    public function test_index_shows_tarik_data_for_paid_unimported_and_sudah_ditarik_for_imported(): void
    {
        SpmbImport::create([
            'applicant_id' => 3,
            'nomor_pendaftaran' => 'SPMB-SD-2026-0003',
            'student_id' => 99,
            'imported_by' => 1,
        ]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant(['id' => 1, 'nama' => 'Aisyah', 'payment_status' => 'unpaid']),
                $this->applicant([
                    'id' => 2,
                    'nama' => 'Budi',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0002',
                ]),
                $this->applicant([
                    'id' => 3,
                    'nama' => 'Citra',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0003',
                ]),
                $this->applicant(['id' => 4, 'nama' => 'Dewi', 'payment_status' => 'refunded']),
                $this->applicant([
                    'id' => 5,
                    'nama' => 'Eka',
                    'payment_status' => 'paid',
                    'is_cancelled' => true,
                ]),
            ])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('Tarik Data');
        $response->assertSee('Sudah ditarik');
        $response->assertSee('bayarModal1', false);
        $response->assertDontSee('bayarModal2', false);
        $response->assertSee(route('spmb.preview', 2), false);
        $response->assertSee(route('spmb.tarik', 2), false);
        $response->assertDontSee(route('spmb.tarik', 3), false);
        $response->assertDontSee(route('spmb.tarik', 4), false);
        $response->assertDontSee(route('spmb.tarik', 5), false);
    }

    public function test_preview_returns_tahun_ajaran_warning_when_missing_in_spp(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['academic_year' => '2027/2028']),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb/5/preview');

        $response->assertStatus(422);
        $response->assertJson([
            'code' => 'tahun_ajaran_missing',
            'title' => 'Tahun Ajaran Belum Tersedia',
            'tahun_ajaran' => '2027/2028',
            'message' => 'Tahun Ajaran 2027/2028 belum ada di data Tahun Ajaran SPP. Tambahkan tahun ajaran tersebut terlebih dahulu.',
            'error' => 'Tahun Ajaran 2027/2028 belum ada di data Tahun Ajaran SPP. Tambahkan tahun ajaran tersebut terlebih dahulu.',
            'manage_url' => route('schoolYears.index'),
        ]);
        $response->assertJsonMissing(['nama' => 'Aisyah']);
    }

    public function test_tarik_blocks_when_tahun_ajaran_missing_and_creates_nothing(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['academic_year' => '2027/2028']),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload());

        $response->assertRedirect('/dashboard/spmb');
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Tahun Ajaran 2027/2028 belum ada di data Tahun Ajaran SPP');
        });
        $response->assertSessionHas('tahun_ajaran_missing', function ($warning) {
            return ($warning['tahun_ajaran'] ?? null) === '2027/2028'
                && ($warning['title'] ?? null) === 'Tahun Ajaran Belum Tersedia'
                && ($warning['manage_url'] ?? null) === route('schoolYears.index')
                && str_contains($warning['message'] ?? '', 'Tahun Ajaran 2027/2028 belum ada di data Tahun Ajaran SPP');
        });
        $this->assertSame('20260001', session()->getOldInput('nis'));
        $this->assertDatabaseCount('siswa', 0);
        $this->assertDatabaseCount('spmb_imports', 0);
    }

    public function test_tarik_blocks_when_academic_year_is_null_or_empty(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['id' => 5, 'academic_year' => null]),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/6' => Http::response([
                'data' => $this->detailApplicant(['id' => 6, 'academic_year' => '']),
            ]),
            'https://spmb.test/api/spmb/v1/applicants/7' => Http::response([
                'data' => $this->detailApplicant(['id' => 7, 'academic_year' => '   ']),
            ]),
        ]);

        foreach ([5, 6, 7] as $id) {
            $response = $this->actingAs($this->kasir())
                ->from('/dashboard/spmb')
                ->post("/dashboard/spmb/{$id}/tarik", $this->validTarikPayload(['nis' => '2026000'.$id]));

            $response->assertRedirect('/dashboard/spmb');
            $response->assertSessionHas('error', function ($message) {
                return str_contains($message, 'Tahun Ajaran pendaftar belum diisi');
            });
            $response->assertSessionHas('tahun_ajaran_missing', function ($warning) {
                return ($warning['tahun_ajaran'] ?? null) === ''
                    && ($warning['manage_url'] ?? null) === route('schoolYears.index');
            });
        }

        $this->assertDatabaseCount('siswa', 0);
        $this->assertDatabaseCount('spmb_imports', 0);
    }

    public function test_tarik_missing_tahun_ajaran_redirect_page_renders_warning_modal(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['academic_year' => '2027/2028']),
            ]),
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([
                $this->applicant([
                    'id' => 5,
                    'nama' => 'Aisyah',
                    'payment_status' => 'paid',
                    'nomor_pendaftaran' => 'SPMB-SD-2026-0007',
                ]),
            ])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/spmb')
            ->followingRedirects()
            ->post('/dashboard/spmb/5/tarik', $this->validTarikPayload());

        $response->assertOk();
        $response->assertSee('id="tahunAjaranWarningModal"', false);
        $response->assertSee('data-tahun-ajaran-warning="1"', false);
        $response->assertSee('Tahun Ajaran 2027/2028 belum ada di data Tahun Ajaran SPP');
        $response->assertSee(route('schoolYears.index'), false);
        $response->assertSee('Buka Tahun Ajaran');
        $response->assertSee('Tutup');
        $response->assertSee('const tahunAjaranMissing = ', false);
    }

    public function test_index_renders_tahun_ajaran_warning_modal_markup(): void
    {
        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())->get('/dashboard/spmb');

        $response->assertOk();
        $response->assertSee('id="tahunAjaranWarningModal"', false);
        $response->assertSee('data-tahun-ajaran-warning="1"', false);
        $response->assertSee('id="tahunAjaranWarningLink"', false);
        $response->assertSee(route('schoolYears.index'), false);
        $response->assertSee('Buka Tahun Ajaran');
        $response->assertSee('Tutup');
        $response->assertSee("data.code === 'tahun_ajaran_missing'", false);
    }

    public function test_preview_guard_response_matches_tarik_warning_modal_js_contract(): void
    {
        SchoolYear::create(['tahun_ajaran' => '2026/2027', 'status' => 1]);

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants/5' => Http::response([
                'data' => $this->detailApplicant(['academic_year' => '2028/2029']),
            ]),
        ]);

        $response = $this->actingAs($this->kasir())
            ->withHeaders(['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'])
            ->get('/dashboard/spmb/5/preview');

        $response->assertStatus(422);
        $response->assertHeader('content-type', 'application/json');
        $payload = $response->json();

        $this->assertSame([
            'code',
            'title',
            'tahun_ajaran',
            'message',
            'error',
            'manage_url',
        ], array_keys($payload));
        $this->assertSame('tahun_ajaran_missing', $payload['code']);
        $this->assertSame('Tahun Ajaran Belum Tersedia', $payload['title']);
        $this->assertSame('2028/2029', $payload['tahun_ajaran']);
        $this->assertStringContainsString('Tahun Ajaran 2028/2029 belum ada di data Tahun Ajaran SPP.', $payload['message']);
        $this->assertSame($payload['message'], $payload['error']);
        $this->assertSame(route('schoolYears.index'), $payload['manage_url']);
        $response->assertJsonMissing(['nama' => 'Aisyah']);
    }

    public function test_index_auto_opens_missing_tahun_ajaran_warning_with_complete_content_and_guards_tarik_modal(): void
    {
        $warning = [
            'code' => 'tahun_ajaran_missing',
            'title' => 'Tahun Ajaran Belum Tersedia',
            'tahun_ajaran' => '2028/2029',
            'message' => 'Tahun Ajaran 2028/2029 belum ada di data Tahun Ajaran SPP. Tambahkan tahun ajaran tersebut terlebih dahulu.',
            'manage_url' => route('schoolYears.index'),
        ];

        $this->fakeSpmb([
            'https://spmb.test/api/spmb/v1/applicants*' => Http::response($this->listResponse([])),
        ]);

        $response = $this->actingAs($this->kasir())
            ->withSession(['tahun_ajaran_missing' => $warning])
            ->get('/dashboard/spmb');

        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('id="tahunAjaranWarningModal"', false);
        $response->assertSee('data-tahun-ajaran-warning="1"', false);
        $response->assertSee('id="tahunAjaranWarningModalLabel"', false);
        $response->assertSee('id="tahunAjaranWarningMessage"', false);
        $response->assertSee('Tahun Ajaran Belum Tersedia');
        $response->assertSee($warning['message']);
        $response->assertSee('id="tahunAjaranWarningLink"', false);
        $response->assertSee('href="'.route('schoolYears.index').'"', false);
        $response->assertSee('Buka Tahun Ajaran');
        $response->assertSee('data-bs-dismiss="modal">Tutup', false);
        $this->assertStringContainsString(
            'const tahunAjaranMissing = '.json_encode($warning),
            $html
        );
        $this->assertMatchesRegularExpression(
            '/if \(tahunAjaranMissing\) \{\s*showTahunAjaranWarning\(tahunAjaranMissing\);/',
            $html
        );
        $response->assertSee('if (data && data.__tahunAjaranMissing)', false);
        $response->assertSee('queueTahunAjaranWarning(data.__tahunAjaranMissing);', false);
        $response->assertSee("modalEl.addEventListener('shown.bs.modal'", false);
        $response->assertSee('pendingTahunAjaranWarning', false);
        $response->assertSee('hideTarikAndShowWarning', false);
        $response->assertSee('showTahunAjaranWarning(payload);', false);
    }
}
