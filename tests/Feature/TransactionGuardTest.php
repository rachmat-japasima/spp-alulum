<?php

namespace Tests\Feature;

use App\Models\Fee;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionGuardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Artisan::call('migrate', ['--force' => true]);

        $this->createLegacyTables();
        $this->clearTables();
    }

    private function createLegacyTables(): void
    {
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

        if (!Schema::hasTable('daftar_biaya')) {
            Schema::create('daftar_biaya', function (Blueprint $table) {
                $table->id();
                $table->integer('tahun_angkatan');
                $table->integer('pembangunan_ra')->default(0);
                $table->integer('pembangunan_sd')->default(0);
                $table->integer('pembangunan_smp')->default(0);
                $table->integer('pembangunan_sma')->default(0);
                $table->integer('seleksi_masuk')->default(0);
                foreach (range(1, 12) as $kelas) {
                    $table->integer('kelas_'.$kelas)->default(0);
                }
                $table->integer('ra')->default(0);
                foreach (['ra', 'sd', 'smp', 'sma'] as $unit) {
                    $table->integer('pemeliharaan_'.$unit)->default(0);
                    $table->integer('perlengkapan_'.$unit)->default(0);
                }
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('potongan')) {
            Schema::create('potongan', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->nullable();
                $table->integer('besaran')->default(0);
                $table->string('jenis')->nullable();
                $table->string('no_surat')->nullable();
                $table->text('keterangan')->nullable();
                $table->integer('status')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('siswa_potongan')) {
            Schema::create('siswa_potongan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_siswa');
                $table->unsignedBigInteger('id_potongan');
                $table->text('keterangan')->nullable();
                $table->string('status')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('transaksi')) {
            Schema::create('transaksi', function (Blueprint $table) {
                $table->id();
                $table->string('no_bukti')->nullable();
                $table->unsignedBigInteger('id_siswa')->nullable();
                $table->string('tahun_ajaran')->nullable();
                $table->string('nis')->nullable();
                $table->string('tingkat')->nullable();
                $table->timestamp('tgl_transaksi')->nullable();
                $table->integer('jumlah_bulan')->nullable()->default(0);
                $table->string('bulan')->nullable();
                $table->integer('jumlah_up')->nullable()->default(0);
                $table->integer('jumlah_us')->nullable()->default(0);
                $table->integer('jumlah_upp')->nullable()->default(0);
                $table->integer('jumlah_upk')->nullable()->default(0);
                $table->integer('jumlah_potongan')->nullable()->default(0);
                $table->integer('jumlah_lainnya')->nullable()->default(0);
                $table->integer('total')->nullable()->default(0);
                $table->unsignedBigInteger('id_user')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('status')->nullable();
                $table->string('jenis')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        foreach ([
            'transaksi_uang_sekolah' => true,
            'transaksi_uang_pembangunan' => false,
            'transaksi_uang_pemeliharaan' => false,
            'transaksi_uang_peralatan' => false,
            'transaksi_lainnya' => false,
        ] as $name => $hasBulan) {
            if (!Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $table) use ($hasBulan) {
                    $table->id();
                    $table->unsignedBigInteger('id_transaksi');
                    if ($hasBulan) {
                        $table->string('bulan')->nullable();
                    }
                    $table->integer('total')->nullable()->default(0);
                    $table->text('keterangan')->nullable();
                    $table->timestamps();
                    $table->softDeletes();
                });
            }
        }

        if (!Schema::hasTable('transaksi_potongan')) {
            Schema::create('transaksi_potongan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_transaksi');
                $table->unsignedBigInteger('id_potongan');
                $table->integer('total')->nullable()->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    private function clearTables(): void
    {
        foreach ([
            'transaksi_potongan',
            'transaksi_lainnya',
            'transaksi_uang_peralatan',
            'transaksi_uang_pemeliharaan',
            'transaksi_uang_pembangunan',
            'transaksi_uang_sekolah',
            'transaksi',
            'siswa_potongan',
            'potongan',
            'daftar_biaya',
            'siswa',
            'tahun_ajaran',
        ] as $table) {
            DB::table($table)->delete();
        }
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

    private function student(array $overrides = []): Student
    {
        return Student::create(array_merge([
            'nis' => '20260001',
            'nama' => 'Aisyah',
            'tingkat' => '0',
            'tahun_angkatan' => '2026',
            'kelas' => '1',
            'grup' => 'A',
            'status' => 1,
        ], $overrides));
    }

    private function fee(string $year = '2026'): Fee
    {
        $data = ['tahun_angkatan' => $year];
        foreach ([
            'pembangunan_ra', 'pembangunan_sd', 'pembangunan_smp', 'pembangunan_sma',
            'seleksi_masuk', 'ra',
        ] as $column) {
            $data[$column] = 0;
        }
        foreach (range(1, 12) as $kelas) {
            $data['kelas_'.$kelas] = 100000;
        }
        foreach (['ra', 'sd', 'smp', 'sma'] as $unit) {
            $data['pemeliharaan_'.$unit] = 50000;
            $data['perlengkapan_'.$unit] = 40000;
        }

        return Fee::create($data);
    }

    private function payPayload(Student $student, array $overrides = []): array
    {
        return array_merge([
            'tahun_ajaran' => '2026/2027',
            'student_id' => $student->id,
            'uang_sekolah' => 100000,
            'tingkat' => '0',
            'bulan' => ['2026-07-01'],
        ], $overrides);
    }

    public function test_pay_without_daftar_biaya_blocks_and_creates_nothing(): void
    {
        $student = $this->student();
        $this->fee('2025');

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/transactions')
            ->post('/dashboard/transactions/pay', $this->payPayload($student));

        $response->assertRedirect('/dashboard/transactions');
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        });
        $response->assertSessionHas('daftar_biaya_missing', function ($warning) {
            return ($warning['tahun_angkatan'] ?? null) === '2026'
                && ($warning['title'] ?? null) === 'Daftar Biaya Belum Tersedia'
                && ($warning['manage_url'] ?? null) === route('fees.index')
                && str_contains($warning['message'] ?? '', 'Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        });
        $this->assertSame('100000', (string) session()->getOldInput('uang_sekolah'));
        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('transaksi_uang_sekolah', 0);
    }

    public function test_pay_without_daftar_biaya_redirect_page_renders_warning_modal(): void
    {
        $student = $this->student();

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/transactions')
            ->followingRedirects()
            ->post('/dashboard/transactions/pay', $this->payPayload($student));

        $response->assertOk();
        $response->assertSee('id="daftarBiayaWarningModal"', false);
        $response->assertSee('data-daftar-biaya-warning="1"', false);
        $response->assertSee('Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        $response->assertSee(route('fees.index'), false);
        $response->assertSee('Buka Daftar Biaya');
        $response->assertSee('Tutup');
        $response->assertSee('window.showDaftarBiayaWarning();', false);
    }

    public function test_pay_with_daftar_biaya_succeeds_as_before(): void
    {
        $student = $this->student();
        $this->fee('2026');

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/transactions')
            ->post('/dashboard/transactions/pay', $this->payPayload($student));

        $response->assertRedirect(route('transactions.show', $student->id));
        $response->assertSessionMissing('daftar_biaya_missing');
        $this->assertDatabaseCount('transaksi', 1);
        $this->assertDatabaseHas('transaksi', [
            'id_siswa' => $student->id,
            'tahun_ajaran' => '2026/2027',
            'status' => 'Success',
            'total' => 100000,
        ]);
        $this->assertDatabaseHas('transaksi_uang_sekolah', [
            'bulan' => 'Juli',
            'total' => 100000,
        ]);
        $this->assertStringStartsWith('2026-07-01', (string) $student->fresh()->bulan_spp_terakhir);
    }

    public function test_store_without_daftar_biaya_blocks_with_modal_data_and_input(): void
    {
        $student = $this->student();
        $this->fee('2025');

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/transactions')
            ->post('/dashboard/transactions', ['id' => $student->id]);

        $response->assertRedirect('/dashboard/transactions');
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        });
        $response->assertSessionHas('daftar_biaya_missing', function ($warning) {
            return ($warning['tahun_angkatan'] ?? null) === '2026'
                && ($warning['manage_url'] ?? null) === route('fees.index');
        });
        $this->assertSame((string) $student->id, (string) session()->getOldInput('id'));
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_store_without_daftar_biaya_redirect_page_renders_warning_modal(): void
    {
        $student = $this->student();

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/transactions')
            ->followingRedirects()
            ->post('/dashboard/transactions', ['id' => $student->id]);

        $response->assertOk();
        $response->assertSee('id="daftarBiayaWarningModal"', false);
        $response->assertSee('Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        $response->assertSee(route('fees.index'), false);
        $response->assertSee('Buka Daftar Biaya');
        $response->assertSee('Tutup');
    }

    public function test_store_with_daftar_biaya_opens_detail_and_selector_embeds_year_attributes(): void
    {
        $student = $this->student();
        $this->student(['nis' => '20270001', 'nama' => 'Citra', 'tahun_angkatan' => '2027']);
        $this->fee('2026');

        $index = $this->actingAs($this->kasir())->get('/dashboard/transactions');

        $index->assertOk();
        $index->assertSee('data-tahun-angkatan="2026"', false);
        $index->assertSee('data-daftar-biaya-tersedia="1"', false);
        $index->assertSee('data-tahun-angkatan="2027"', false);
        $index->assertSee('data-daftar-biaya-tersedia="0"', false);
        $index->assertSee('id="daftarBiayaWarningModal"', false);

        $response = $this->actingAs($this->kasir())
            ->post('/dashboard/transactions', ['id' => $student->id]);

        $response->assertOk();
        $response->assertSee('Detail Transaksi Pembayaran');
        $response->assertSee('Aisyah');
        $response->assertSee('data-tahun-angkatan="2026"', false);
        $response->assertSee('data-daftar-biaya-tersedia="1"', false);
        $response->assertSee('data-tahun-angkatan="2027"', false);
        $response->assertSee('data-daftar-biaya-tersedia="0"', false);
        $response->assertSee("option.attr('data-daftar-biaya-tersedia') === '0'", false);
        $response->assertSee("window.showDaftarBiayaWarning(option.attr('data-tahun-angkatan')", false);

        $show = $this->actingAs($this->kasir())->get(route('transactions.show', $student->id));
        $show->assertOk();
        $show->assertSee('Aisyah');
    }

    public function test_index_trims_tahun_angkatan_when_checking_daftar_biaya_availability(): void
    {
        $this->student(['nis' => '20260002', 'nama' => 'Dewi', 'tahun_angkatan' => ' 2026 ']);
        $this->fee('2026');

        $response = $this->actingAs($this->kasir())->get('/dashboard/transactions');

        $response->assertOk();
        $response->assertSee('data-tahun-angkatan="2026"', false);
        $response->assertSee('data-daftar-biaya-tersedia="1"', false);
    }

    public function test_show_without_daftar_biaya_redirects_to_index_with_warning(): void
    {
        $student = $this->student();
        $this->fee('2025');

        $response = $this->actingAs($this->kasir())
            ->get(route('transactions.show', $student->id));

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        });
        $response->assertSessionHas('daftar_biaya_missing', function ($warning) {
            return ($warning['tahun_angkatan'] ?? null) === '2026'
                && ($warning['manage_url'] ?? null) === route('fees.index');
        });
        $response->assertStatus(302);
    }

    public function test_show_without_daftar_biaya_redirect_page_renders_warning_modal(): void
    {
        $student = $this->student();

        $response = $this->actingAs($this->kasir())
            ->followingRedirects()
            ->get(route('transactions.show', $student->id));

        $response->assertOk();
        $response->assertSee('id="daftarBiayaWarningModal"', false);
        $response->assertSee('Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        $response->assertSee(route('fees.index'), false);
        $response->assertSee('Buka Daftar Biaya');
        $response->assertSee('Tutup');
    }

    public function test_pay_from_detail_page_without_daftar_biaya_redirects_to_index_without_writes(): void
    {
        $student = $this->student();
        $this->fee('2025');

        $response = $this->actingAs($this->kasir())
            ->from(route('transactions.show', $student->id))
            ->post('/dashboard/transactions/pay', $this->payPayload($student));

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Daftar Biaya untuk Tahun Angkatan 2026 belum tersedia');
        });
        $response->assertSessionHas('daftar_biaya_missing', function ($warning) {
            return ($warning['tahun_angkatan'] ?? null) === '2026'
                && ($warning['manage_url'] ?? null) === route('fees.index');
        });
        $this->assertDatabaseCount('transaksi', 0);
        $this->assertDatabaseCount('transaksi_uang_sekolah', 0);
    }

    public function test_index_marks_student_without_matching_daftar_biaya_as_unavailable(): void
    {
        $this->student(['nis' => '20250001', 'nama' => 'Budi', 'tahun_angkatan' => '2025']);
        $this->fee('2026');

        $response = $this->actingAs($this->kasir())->get('/dashboard/transactions');

        $response->assertOk();
        $response->assertSee('data-tahun-angkatan="2025"', false);
        $response->assertSee('data-daftar-biaya-tersedia="0"', false);
    }

    public function test_pay_blocks_student_with_empty_tahun_angkatan(): void
    {
        $student = $this->student(['tahun_angkatan' => '']);
        $this->fee('2026');

        $response = $this->actingAs($this->kasir())
            ->from('/dashboard/transactions')
            ->post('/dashboard/transactions/pay', $this->payPayload($student));

        $response->assertRedirect('/dashboard/transactions');
        $response->assertSessionHas('error', function ($message) {
            return str_contains($message, 'Tahun Angkatan siswa belum diisi');
        });
        $response->assertSessionHas('daftar_biaya_missing', function ($warning) {
            return ($warning['tahun_angkatan'] ?? null) === ''
                && ($warning['manage_url'] ?? null) === route('fees.index');
        });
        $this->assertDatabaseCount('transaksi', 0);
    }
}
