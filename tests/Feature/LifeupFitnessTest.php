<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\JadwalKelas;
use App\Models\Member;
use App\Models\Paket;
use App\Models\PendaftaranTertunda;
use App\Models\PengajuanSesi;
use App\Models\Pengumuman;
use App\Models\PesertaKelas;
use App\Models\Trainer;
use App\Services\PembayaranService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LifeupFitnessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function asRole(Admin|Trainer|Member $account): self
    {
        foreach (['admin', 'trainer', 'member'] as $guard) {
            auth()->guard($guard)->logout();
        }

        return $this->actingAs($account, $account->role);
    }

    public function test_tabel_tiap_role_terpisah_tanpa_tabel_users(): void
    {
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('admins'));
        $this->assertTrue(Schema::hasTable('trainers'));
        $this->assertTrue(Schema::hasTable('members'));

        $this->assertDatabaseHas('admins', ['username' => 'ADM001']);
        $this->assertDatabaseHas('trainers', ['username' => 'TR001']);
        $this->assertDatabaseHas('members', ['username' => 'MR001']);
    }

    public function test_login_salah_menampilkan_pesan_tepat(): void
    {
        $response = $this->post('/login', [
            'username' => 'ADM001',
            'password' => 'salah-banget',
        ]);

        $response->assertSessionHasErrors([
            'login' => 'Username atau password salah',
        ]);
        $this->assertGuest('admin');
        $this->assertGuest('trainer');
        $this->assertGuest('member');
    }

    public function test_login_tiap_peran_dan_proteksi_lintas_peran(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();

        $this->asRole($admin)->get('/admin/dashboard')->assertOk();
        $this->asRole($trainer)->get('/trainer/dashboard')->assertOk();
        $this->asRole($member)->get('/member/dashboard')->assertOk();

        // Lintas peran ditolak 403
        $this->asRole($member)->get('/admin/dashboard')->assertForbidden();
        $this->asRole($trainer)->get('/admin/dashboard')->assertForbidden();
        $this->asRole($admin)->get('/member/dashboard')->assertForbidden();
    }

    public function test_registrasi_qr_hanya_membuat_akun_setelah_pembayaran_valid_dan_idempoten(): void
    {
        $paket = Paket::firstOrFail();
        $membersBefore = Member::count();

        $regResponse = $this->postJson('/registrasi', [
            'nama_lengkap' => 'Andi Wijaya',
            'no_hp' => '081299998888',
            'jenis_kelamin' => 'L',
            'paket_id' => $paket->id,
            'password' => 'rahasia123',
        ]);

        $regResponse->assertOk()->assertJson(['ok' => true]);
        $orderId = $regResponse->json('order_id');
        $token = $regResponse->json('session_token');

        // Sebelum dibayar, tidak ada akun baru di tabel members
        $this->assertEquals($membersBefore, Member::count());

        $pending = PendaftaranTertunda::where('order_id', $orderId)->firstOrFail();
        $this->assertNotEquals('rahasia123', $pending->password_hash);
        $this->assertTrue(Hash::check('rahasia123', $pending->password_hash));

        // Signature palsu ditolak 403
        $this->postJson('/webhook/payment', [
            'order_id' => $orderId,
            'status' => 'settlement',
            'nominal' => (float) $paket->harga,
        ], ['X-Lifeup-Signature' => 'palsu'])->assertForbidden();

        $this->assertEquals($membersBefore, Member::count());

        // Webhook valid HMAC-SHA256
        $service = app(PembayaranService::class);
        $nominalStr = number_format((float) $paket->harga, 2, '.', '');
        $sig = $service->generateSignature($orderId, 'settlement', $nominalStr);

        $this->postJson('/webhook/payment', [
            'order_id' => $orderId,
            'status' => 'settlement',
            'nominal' => $nominalStr,
        ], ['X-Lifeup-Signature' => $sig])->assertOk();

        $this->assertEquals($membersBefore + 1, Member::count());

        // Kirim ulang webhook yang sama (idempotensi)
        $this->postJson('/webhook/payment', [
            'order_id' => $orderId,
            'status' => 'settlement',
            'nominal' => $nominalStr,
        ], ['X-Lifeup-Signature' => $sig])->assertOk();

        $this->assertEquals($membersBefore + 1, Member::count());

        $statusResponse = $this->getJson("/registrasi/{$orderId}/status?token={$token}");
        $statusResponse->assertOk()
            ->assertJson([
                'status' => 'berhasil',
                'username' => 'MR003',
            ]);
    }

    public function test_alur_pengajuan_dan_pembayaran_sesi_trainer(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();

        $this->asRole($member)->post('/member/trainer', [
            'trainer_id' => $trainer->id,
            'tanggal_sesi' => Carbon::tomorrow()->format('Y-m-d'),
            'jam_mulai' => '17:00',
            'catatan' => 'Latihan dada dan bahu',
        ])->assertRedirect();

        $pengajuan = PengajuanSesi::latest()->firstOrFail();
        $this->assertEquals('menunggu_konfirmasi', $pengajuan->status);

        $this->asRole($trainer)
            ->post("/trainer/pengajuan/{$pengajuan->id}/konfirmasi")
            ->assertRedirect();

        $this->assertEquals('menunggu_pembayaran', $pengajuan->fresh()->status);

        $payRes = $this->asRole($member)->postJson("/member/trainer/{$pengajuan->id}/bayar");
        $payRes->assertOk();

        $this->postJson('/webhook/payment/simulate', [
            'order_id' => $payRes->json('order_id'),
            'status' => 'failed',
        ])->assertOk();

        $this->assertEquals('pending', $pengajuan->fresh()->status);

        $retryRes = $this->asRole($member)->postJson("/member/trainer/{$pengajuan->id}/bayar");
        $retryRes->assertOk();

        $this->postJson('/webhook/payment/simulate', [
            'order_id' => $retryRes->json('order_id'),
            'status' => 'settlement',
        ])->assertOk();

        $this->assertEquals('sukses', $pengajuan->fresh()->status);
    }

    public function test_perpanjangan_paket_h3_reminder_dan_arsip_pengumuman(): void
    {
        $this->artisan('member:cek-masa-aktif')->assertSuccessful();
        $mr2 = Member::where('username', 'MR002')->firstOrFail();
        $this->assertGreaterThanOrEqual(1, $mr2->notifications()->count());

        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $expired = Pengumuman::create([
            'admin_id' => $admin->id,
            'judul' => 'Pengumuman Kemarin',
            'isi' => 'Sudah lewat.',
            'tanggal_mulai' => Carbon::today()->subDays(5),
            'tanggal_berakhir' => Carbon::yesterday(),
            'status' => 'aktif',
        ]);

        $this->artisan('pengumuman:arsipkan')->assertSuccessful();
        $this->assertEquals('arsip', $expired->fresh()->status);

        $member = Member::where('username', 'MR001')->firstOrFail();
        $oldEnd = $member->tanggal_berakhir->copy();
        $paket = Paket::firstOrFail();

        $beli = $this->actingAs($member, 'member')->postJson("/member/paket/{$paket->id}/beli")->assertOk();
        $this->postJson('/webhook/payment/simulate', [
            'order_id' => $beli->json('order_id'),
            'status' => 'settlement',
        ])->assertOk();

        $this->assertEquals(
            $oldEnd->addDays($paket->durasi_hari)->toDateString(),
            $member->fresh()->tanggal_berakhir->toDateString()
        );
    }

    public function test_auto_logout_10_menit_inactivity_untuk_member_dan_trainer(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();

        // 5 menit belum auto-logout
        $this->actingAs($member, 'member')
            ->withSession(['last_activity_at' => time() - 305])
            ->get('/member/dashboard')
            ->assertOk();

        // Lewat 10 menit langsung auto-logout
        $response = $this->actingAs($member, 'member')
            ->withSession(['last_activity_at' => time() - 605])
            ->get('/member/dashboard');

        $response->assertRedirect('/');
        $this->assertGuest('member');
    }

    public function test_upload_foto_profil_menggunakan_path_ter_hash(): void
    {
        Storage::fake('public');
        $member = Member::where('username', 'MR001')->firstOrFail();

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $this->actingAs($member, 'member')
            ->withSession(['last_activity_at' => time()])
            ->put('/profile', [
                'nama_lengkap' => 'Budi Santoso Updated',
                'jenis_kelamin' => 'L',
                'no_hp' => '081200000201',
                'cropped_photo' => $tinyPng,
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertNotNull($member->foto_profil);
        $this->assertMatchesRegularExpression('/^profiles\/[a-f0-9]{16}\/[a-f0-9]{64}\.png$/', $member->foto_profil);
        Storage::disk('public')->assertExists($member->foto_profil);
        $this->get($member->foto_profil_url)->assertOk();
    }

    public function test_cetak_kartu_identitas_untuk_admin_trainer_dan_member(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();

        $this->asRole($admin)->get("/admin/kartu-identitas/member/{$member->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asRole($admin)->get("/admin/kartu-identitas/trainer/{$trainer->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asRole($trainer)->get('/kartu-identitas/saya')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asRole($member)->get('/kartu-identitas/saya')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asRole($member)->get("/admin/kartu-identitas/trainer/{$trainer->id}")
            ->assertForbidden();
    }

    public function test_semua_halaman_utama_tiap_role_bebas_error_dan_fitur_baru_berjalan(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();

        foreach (['/admin/dashboard', '/admin/pengumuman', '/admin/paket', '/admin/member', '/admin/trainer', '/admin/jadwal', '/admin/laporan', '/admin/kelola-admin', '/admin/tentang-kami'] as $url) {
            $this->asRole($admin)->get($url)->assertOk();
        }

        foreach (['/trainer/dashboard', '/trainer/pemberitahuan', '/trainer/pengajuan', '/trainer/jadwal', '/trainer/member', '/trainer/tdee', '/trainer/tentang-kami'] as $url) {
            $this->asRole($trainer)->get($url)->assertOk();
        }

        foreach (['/member/dashboard', '/member/pemberitahuan', '/member/paket', '/member/trainer', '/member/riwayat', '/member/jadwal', '/member/tdee', '/member/tentang-kami'] as $url) {
            $this->asRole($member)->get($url)->assertOk();
        }

        $this->asRole($member)->get('/pemberitahuan/riwayat/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($member)->get('/member/trainer/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($trainer)->get('/trainer/pengajuan/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($admin)->get('/admin/member/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($admin)->get('/admin/trainer/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($admin)->get('/admin/paket/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($admin)->get('/admin/jadwal/cetak')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($member)->get('/member/tdee/cetak?gender=L&age=24&height=170&weight=65&activity=1.55&goal=maintain&macro_preset=balanced')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->asRole($trainer)->get('/trainer/tdee/cetak?gender=L&age=24&height=170&weight=65&activity=1.55&goal=bulking&macro_preset=high_protein')->assertOk()->assertHeader('content-type', 'application/pdf');

        $paket = Paket::firstOrFail();
        $beli = $this->asRole($member)->postJson("/member/paket/{$paket->id}/beli")->assertOk();
        $orderId = $beli->json('order_id');
        $this->asRole($member)->postJson("/member/transaksi/{$orderId}/batalkan")
            ->assertOk()
            ->assertJson(['status' => 'gagal']);

        $this->assertStringStartsWith('https://wa.me/6281200000201', (string) $member->whatsapp_url);

        $this->asRole($admin)->put('/admin/tentang-kami', [
            'nama_gym' => 'Lifeup Fitness',
            'deskripsi' => '<p><strong>Lifeup</strong> <span style="color:#C25400">Modern</span><script>alert(1)</script></p>',
            'alamat' => 'Jl. Ahmad Yani 88',
            'kontak' => '0812-3456-7890',
            'jam_operasional_html' => '<ul><li><b>Senin - Jumat:</b> <span style="color:#15803D">06:00 - 22:00</span></li></ul>',
        ])->assertRedirect();

        $this->asRole($member)->get('/member/tentang-kami')
            ->assertOk()
            ->assertSee('<strong>Lifeup</strong>', false)
            ->assertSee('06:00 - 22:00', false)
            ->assertDontSee('alert(1)', false);

        // Kritik, Saran & Pengaduan (dengan nama dan anonim)
        $this->asRole($member)->post('/member/aspirasi', [
            'kategori' => 'saran',
            'subjek' => 'Tambah Rak Dumbbell',
            'isi' => 'Mohon tambah dumbbell 12kg.',
            'is_anonymous' => 0,
        ])->assertRedirect();

        $this->asRole($trainer)->post('/trainer/aspirasi', [
            'kategori' => 'pengaduan',
            'subjek' => 'AC Ruang Yoga',
            'isi' => 'AC kurang dingin saat sore.',
            'is_anonymous' => 1,
        ])->assertRedirect();

        $this->asRole($admin)->get('/admin/aspirasi')
            ->assertOk()
            ->assertSee('Budi Santoso (MR001)')
            ->assertSee('Anonim (Identitas Disembunyikan)')
            ->assertDontSee('Coach Raka Pratama (TR001)');

        $this->asRole($admin)->get('/admin/aspirasi/cetak')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_menerima_notifikasi_member_hampir_habis_dan_expired_serta_kembali_aktif_setelah_perpanjang(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();
        $paket = Paket::firstOrFail();

        // 1. Kondisi H-2 (hampir habis): muncul notif kuning ke admin & peringatan di halaman Data Member
        $member->update([
            'status' => 'aktif',
            'tanggal_berakhir' => now()->addDays(2)->toDateString(),
            'pengingat_h3_dikirim_pada' => null,
        ]);

        $this->asRole($admin)->get('/admin/member')
            ->assertOk()
            ->assertSee('Hampir Habis');

        $this->assertTrue(
            $admin->notifications()->get()->contains(fn ($n) => ($n->data['kategori'] ?? '') === 'member_hampir_habis')
        );

        // 2. Kondisi Expired: otomatis masuk daftar Member Expired & notif ke admin
        $member->update([
            'status' => 'aktif',
            'tanggal_berakhir' => now()->subDay()->toDateString(),
        ]);

        $this->asRole($admin)->get('/admin/member')
            ->assertOk()
            ->assertSee('Member Expired', false)
            ->assertSee('counts.expired">1</span>', false);

        $member->refresh();
        $this->assertSame('kedaluwarsa', $member->status);
        $this->assertTrue(
            $admin->notifications()->get()->contains(fn ($n) => ($n->data['kategori'] ?? '') === 'member_expired')
        );

        // 3. Perpanjang paket: otomatis kembali ke Member Aktif & notif ke admin
        app(\App\Services\MasaAktifService::class)->perpanjang($member, $paket);
        $member->refresh();
        $this->assertSame('aktif', $member->status);
        $this->assertTrue($member->isAktif());
        $this->assertTrue(
            $admin->notifications()->get()->contains(fn ($n) => ($n->data['kategori'] ?? '') === 'member_aktif_kembali')
        );
    }

    public function test_lupa_password_otp_email_dan_pengingat_h3_email(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        config(['mail.default' => 'log', 'services.payment.sandbox_mode' => true]);

        $member = Member::where('username', 'MR001')->firstOrFail();
        $member->update([
            'email' => 'budi.lifeup@example.com',
            'tanggal_berakhir' => now()->addDays(2)->toDateString(),
            'pengingat_h3_dikirim_pada' => null,
        ]);

        // 1. Uji Email Pengingat H-3
        app(\App\Services\MasaAktifService::class)->periksaMemberTunggal($member);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PengingatMasaAktifMail::class, function ($mail) {
            return $mail->hasTo('budi.lifeup@example.com');
        });

        // 2. Uji Request OTP Lupa Password via Email
        $otpRes = $this->postJson('/password/otp/request', [
            'identifier' => 'budi.lifeup@example.com',
        ])->assertOk()->assertJson(['ok' => true, 'username' => 'MR001']);

        $demoOtp = $otpRes->json('demo_otp');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $demoOtp);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ResetPasswordOtpMail::class, function ($mail) {
            return $mail->hasTo('budi.lifeup@example.com');
        });

        // 3. Uji Verifikasi OTP & Reset Password Baru
        $this->postJson('/password/otp/reset', [
            'identifier' => 'budi.lifeup@example.com',
            'otp' => $demoOtp,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertOk()->assertJson(['ok' => true, 'username' => 'MR001']);

        // 4. Pastikan email konfirmasi ganti password OTP terkirim & login berhasil
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PasswordBerhasilDiubahMail::class, function ($mail) {
            return $mail->hasTo('budi.lifeup@example.com');
        });

        $this->post('/login', [
            'username' => 'MR001',
            'password' => 'passwordbaru123',
        ])->assertRedirect('/member/dashboard');
    }

    public function test_email_hasil_pembayaran_dan_ganti_password_profil(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $paket = Paket::firstOrFail();

        // 1. Registrasi & pembayaran QRIS berhasil -> kirim HasilPembayaranMail
        $reg = $this->postJson('/registrasi', [
            'nama_lengkap' => 'Rina Email',
            'jenis_kelamin' => 'P',
            'no_hp' => '081234567890',
            'email' => 'rina.lifeup@example.com',
            'paket_id' => $paket->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertOk();

        $orderId = $reg->json('order_id');
        $this->postJson('/webhook/payment/simulate', [
            'order_id' => $orderId,
            'status' => 'settlement',
        ])->assertOk();

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\HasilPembayaranMail::class, function ($mail) use ($orderId) {
            return $mail->hasTo('rina.lifeup@example.com')
                && $mail->orderId === $orderId
                && $mail->status === 'berhasil';
        });

        // 2. Ganti password lewat Profil -> kirim PasswordBerhasilDiubahMail
        $member = Member::where('email', 'rina.lifeup@example.com')->firstOrFail();
        $this->actingAs($member, 'member')
            ->put('/profile', [
                'nama_lengkap' => 'Rina Email',
                'jenis_kelamin' => 'P',
                'no_hp' => '081234567890',
                'email' => 'rina.lifeup@example.com',
                'current_password' => 'rahasia123',
                'new_password' => 'barurahasia123',
                'new_password_confirmation' => 'barurahasia123',
            ])->assertRedirect();

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\PasswordBerhasilDiubahMail::class, function ($mail) {
            return $mail->hasTo('rina.lifeup@example.com')
                && str_contains($mail->metode, 'Profil');
        });
    }

    public function test_workout_log_progress_forum_kelas_dan_chat_privat_trainer(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();
        $jadwal = JadwalKelas::where('trainer_id', $trainer->id)->firstOrFail();

        // 1. Workout Log & PR detection
        $this->actingAs($member, 'member')
            ->post('/member/workout', [
                'tanggal' => now()->toDateString(),
                'nama_gerakan' => 'Bench Press',
                'beban_kg' => 60,
                'jumlah_set' => 4,
                'jumlah_reps' => 8,
            ])->assertRedirect();

        $this->assertDatabaseHas('workout_logs', [
            'member_id' => $member->id,
            'nama_gerakan' => 'Bench Press',
            'beban_kg' => 60,
            'is_pr' => true,
        ]);

        // 2. Progress Berat Badan & BMI otomatis
        $this->actingAs($member, 'member')
            ->post('/member/progress', [
                'tanggal' => now()->toDateString(),
                'berat_kg' => 70,
                'tinggi_cm' => 175,
                'target_kg' => 67,
            ])->assertRedirect();

        $this->assertDatabaseHas('progress_berat_badan', [
            'member_id' => $member->id,
            'berat_kg' => 70,
            'bmi' => 22.9,
        ]);

        // 3. Forum Kelas: Trainer pengampu langsung bisa akses & kirim pesan
        $this->actingAs($trainer, 'trainer')
            ->postJson("/forum-kelas/{$jadwal->id}/messages", [
                'pesan' => 'Halo semua peserta kelas, siapkan matras ya!',
            ])->assertCreated()->assertJson(['ok' => true]);

        // Member yang belum ikut kelas diblokir 403
        auth('trainer')->logout();
        PesertaKelas::where('jadwal_id', $jadwal->id)->where('member_id', $member->id)->delete();
        $this->actingAs($member, 'member')
            ->get("/forum-kelas/{$jadwal->id}")
            ->assertForbidden();

        // Setelah Member terdaftar di kelas sesi aktif, langsung bisa akses & kirim pesan
        PesertaKelas::create([
            'jadwal_id' => $jadwal->id,
            'member_id' => $member->id,
            'tanggal_sesi' => $jadwal->sesiAktifTanggal()->toDateString(),
        ]);
        $this->actingAs($member, 'member')
            ->postJson("/forum-kelas/{$jadwal->id}/messages", [
                'pesan' => 'Siap Coach, sampai ketemu di kelas!',
            ])->assertCreated()->assertJson(['ok' => true]);

        // 4. Chat Privat PT: Diblokir jika belum punya sesi PT berstatus sukses
        PengajuanSesi::where('member_id', $member->id)->where('trainer_id', $trainer->id)->delete();
        $this->actingAs($member, 'member')
            ->postJson("/chat-trainer/{$trainer->id}/messages", ['pesan' => 'Halo coach'])
            ->assertForbidden();

        // Setelah sesi PT lunas (sukses), Member & Trainer bisa chat privat
        PengajuanSesi::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer->id,
            'tanggal_sesi' => now()->addDay()->toDateString(),
            'jam_mulai' => '17:00',
            'harga' => 120000,
            'status' => 'sukses',
        ]);

        $this->actingAs($member, 'member')
            ->postJson("/chat-trainer/{$trainer->id}/messages", ['pesan' => 'Coach, besok fokus upper body ya'])
            ->assertCreated()->assertJson(['ok' => true]);

        auth('member')->logout();
        $this->actingAs($trainer, 'trainer')
            ->postJson("/chat-trainer/{$member->id}/messages", ['pesan' => 'Siap, nanti kita cek juga progres PR Bench Press!'])
            ->assertCreated()->assertJson(['ok' => true]);

        $this->assertDatabaseCount('chat_trainer_pesan', 2);
    }

    public function test_multi_sesi_pt_akhiri_sesi_dan_chat_pengaduan_admin(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();

        // 1. Member pesan 4 sesi PT -> harga = 4 * tarif_sesi
        $this->actingAs($member, 'member')
            ->post('/member/trainer', [
                'trainer_id' => $trainer->id,
                'tanggal_sesi' => now()->addDays(2)->toDateString(),
                'jam_mulai' => '18:00',
                'jumlah_sesi' => 4,
            ])->assertRedirect();

        $pengajuan = PengajuanSesi::where('member_id', $member->id)
            ->where('trainer_id', $trainer->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(4, $pengajuan->jumlah_sesi);
        $this->assertEquals((float) $trainer->tarif_sesi * 4, (float) $pengajuan->harga);

        // 2. Simulasi sudah lunas (sukses), lalu Trainer klik Akhiri Sesi
        $pengajuan->update(['status' => 'sukses']);
        auth('member')->logout();

        $this->actingAs($trainer, 'trainer')
            ->post("/trainer/pengajuan/{$pengajuan->id}/selesaikan")
            ->assertRedirect();

        $this->assertSame('selesai', $pengajuan->fresh()->status);

        // 3. Pengaduan -> Chat Member & Admin -> Admin Akhiri Sesi Pengaduan
        auth('trainer')->logout();
        $aspirasi = \App\Models\Aspirasi::create([
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'nama_pengirim' => $member->nama_lengkap,
            'username_pengirim' => $member->username,
            'is_anonymous' => false,
            'kategori' => 'pengaduan',
            'subjek' => 'Loker rusak',
            'isi' => 'Kunci loker nomor 7 macet.',
            'status' => 'baru',
        ]);

        $this->actingAs($member, 'member')
            ->postJson("/aspirasi/{$aspirasi->id}/chat/messages", ['pesan' => 'Mohon dicek ya min'])
            ->assertCreated();

        auth('member')->logout();
        $this->actingAs($admin, 'admin')
            ->postJson("/aspirasi/{$aspirasi->id}/chat/messages", ['pesan' => 'Siap, segera kami perbaiki hari ini.'])
            ->assertCreated();

        $this->actingAs($admin, 'admin')
            ->post("/aspirasi/{$aspirasi->id}/chat/akhiri")
            ->assertRedirect();

        $this->assertNotNull($aspirasi->fresh()->sesi_selesai_pada);

        // Setelah sesi diakhiri, kirim pesan baru ditolak (422)
        auth('admin')->logout();
        $this->actingAs($member, 'member')
            ->postJson("/aspirasi/{$aspirasi->id}/chat/messages", ['pesan' => 'Tes setelah ditutup'])
            ->assertStatus(422);
    }

    public function test_single_device_login_otomatis_keluarkan_device_lama(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();

        // Device 1 login -> active_session_id tersimpan
        $this->post('/login', [
            'username' => 'MR001',
            'password' => 'password123',
        ])->assertRedirect('/member/dashboard');

        $device1SessionId = $member->fresh()->active_session_id;
        $this->assertNotEmpty($device1SessionId);

        // Simulasikan Device 2 login ke akun yang sama (active_session_id berubah)
        $member->forceFill(['active_session_id' => 'session-device-2-baru'])->save();

        // Request berikutnya dari Device 1 (AJAX realtime poll) langsung ditolak 401 & logout otomatis
        $this->getJson('/realtime/status')
            ->assertStatus(401)
            ->assertJson(['ok' => false, 'reason' => 'logged_in_elsewhere']);

        $this->assertGuest('member');

        // Uji juga untuk Admin: login di device 2 -> device 1 otomatis dikembalikan ke halaman welcome (modal login)
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $this->post('/login', [
            'username' => 'ADM001',
            'password' => 'password123',
        ])->assertRedirect('/admin/dashboard');

        $admin->forceFill(['active_session_id' => 'admin-device-2-baru'])->save();

        $this->get('/admin/dashboard')
            ->assertRedirect('/?modal=login&reason=logged_in_elsewhere');

        $this->assertGuest('admin');

        // Pastikan GET /login tidak pernah 405 Method Not Allowed
        $this->get('/login')->assertRedirect('/?modal=login');
    }

    public function test_paket_gym_include_kelas_dari_jadwal_kelas(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();
        $paket = $member->paket()->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();

        $kelasIncluded = \App\Models\JadwalKelas::create([
            'trainer_id' => $trainer->id,
            'nama_kelas' => 'Boxing Intensive VIP',
            'hari' => 'Rabu',
            'jam_mulai' => '18:00',
            'jam_selesai' => '19:00',
            'kapasitas' => 15,
            'biaya' => 75000,
        ]);

        $kelasBerbayarLain = \App\Models\JadwalKelas::create([
            'trainer_id' => $trainer->id,
            'nama_kelas' => 'Muay Thai Khusus',
            'hari' => 'Jumat',
            'jam_mulai' => '19:00',
            'jam_selesai' => '20:00',
            'kapasitas' => 10,
            'biaya' => 90000,
        ]);

        // 1. Admin mencentang kelasIncluded agar masuk ke dalam paket member
        $this->asRole($admin)->put("/admin/paket/{$paket->id}", [
            'nama_paket' => $paket->nama_paket,
            'harga' => (float) $paket->harga,
            'durasi_hari' => $paket->durasi_hari,
            'deskripsi' => $paket->deskripsi,
            'aktif' => 1,
            'jadwal_kelas_ids' => [$kelasIncluded->id],
        ])->assertRedirect();

        $this->assertTrue($paket->fresh()->jadwalKelas->contains('id', $kelasIncluded->id));
        $this->assertFalse($paket->fresh()->jadwalKelas->contains('id', $kelasBerbayarLain->id));

        // 2. Halaman Admin Paket & Member Paket menampilkan nama kelas yang termasuk paket
        $this->asRole($admin)->get('/admin/paket')
            ->assertOk()
            ->assertSee('Boxing Intensive VIP');

        $this->asRole($member)->get('/member/paket')
            ->assertOk()
            ->assertSee('Boxing Intensive VIP');

        // 3. Member mendaftar ke kelas berbayar yang INCLUDE paket -> langsung terdaftar gratis (tanpa QR)
        $this->asRole($member)->postJson("/member/jadwal/{$kelasIncluded->id}/daftar")
            ->assertOk()
            ->assertJson(['ok' => true, 'free' => true]);

        $this->assertDatabaseHas('peserta_kelas', [
            'member_id' => $member->id,
            'jadwal_id' => $kelasIncluded->id,
        ]);

        // 4. Member mendaftar ke kelas berbayar yang TIDAK include paket -> tetap muncul tagihan QR
        $this->asRole($member)->postJson("/member/jadwal/{$kelasBerbayarLain->id}/daftar")
            ->assertOk()
            ->assertJson(['ok' => true, 'free' => false]);
    }

    public function test_auto_hapus_tahunan_h_plus_2_dan_filter_kritik_saran(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();

        $selesaiTahunLalu = \App\Models\Aspirasi::create([
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'nama_pengirim' => $member->nama_lengkap,
            'username_pengirim' => $member->username,
            'is_anonymous' => false,
            'kategori' => 'kritik',
            'subjek' => 'AC Ruang Beban 2026',
            'isi' => 'AC kurang dingin.',
            'status' => 'ditindaklanjuti',
            'sesi_selesai_pada' => \Carbon\Carbon::create(2026, 12, 20, 10, 0, 0),
        ]);
        \App\Models\Aspirasi::whereKey($selesaiTahunLalu->id)->update(['created_at' => '2026-12-15 09:00:00']);

        $belumSelesaiTahunLalu = \App\Models\Aspirasi::create([
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'nama_pengirim' => $member->nama_lengkap,
            'username_pengirim' => $member->username,
            'is_anonymous' => false,
            'kategori' => 'pengaduan',
            'subjek' => 'Treadmill Belum Selesai 2026',
            'isi' => 'Masih dalam perbaikan.',
            'status' => 'baru',
        ]);
        \App\Models\Aspirasi::whereKey($belumSelesaiTahunLalu->id)->update(['created_at' => '2026-12-30 14:00:00']);

        try {
            // 1 Januari 2027 (H+0 Tahun Baru): arsip 2026 BELUM dihapus agar bisa cetak PDF tahunan
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2027, 1, 1, 10, 0, 0));
            $this->asRole($admin)->get('/admin/aspirasi?tahun=2026&bulan=12')
                ->assertOk()
                ->assertSee('AC Ruang Beban 2026')
                ->assertSee('Treadmill Belum Selesai 2026');

            $this->asRole($admin)->get('/admin/aspirasi?tanggal=2026-12-15')
                ->assertOk()
                ->assertSee('AC Ruang Beban 2026')
                ->assertDontSee('Treadmill Belum Selesai 2026');

            // 3 Januari 2027 (H+2 Tahun Baru): yang sudah selesai terhapus otomatis, yang masih aktif tetap aman
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2027, 1, 3, 10, 0, 0));
            \App\Models\Aspirasi::jalankanPembersihanOtomatis();

            $this->assertDatabaseMissing('aspirasi', ['id' => $selesaiTahunLalu->id]);
            $this->assertDatabaseHas('aspirasi', ['id' => $belumSelesaiTahunLalu->id]);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_title_admin_hanya_owner_yang_berhak_mengubah(): void
    {
        $owner = Admin::where('username', 'ADM001')->firstOrFail();
        $this->assertTrue($owner->isOwner());

        // 1. Owner menambahkan Admin 1
        $this->asRole($owner)->post('/admin/kelola-admin', [
            'nama_lengkap' => 'Siti Admin Satu',
            'title' => 'Admin 1',
            'jenis_kelamin' => 'P',
            'no_hp' => '081200000011',
            'password' => 'password123',
        ])->assertRedirect();

        $admin1 = Admin::where('nama_lengkap', 'Siti Admin Satu')->firstOrFail();
        $this->assertSame('Admin 1', $admin1->title);

        // 2. Owner mengubah title Admin 1 -> Admin 2 (berhasil)
        $this->asRole($owner)->put("/admin/kelola-admin/{$admin1->id}", [
            'nama_lengkap' => 'Siti Admin Dua',
            'title' => 'Admin 2',
            'jenis_kelamin' => 'P',
            'no_hp' => '081200000011',
        ])->assertRedirect();

        $this->assertSame('Admin 2', $admin1->fresh()->title);

        // 2b. Tidak boleh menambahkan title Owner, Admin 4, atau title yang sudah dipakai (Admin 2)
        $this->asRole($owner)->post('/admin/kelola-admin', [
            'nama_lengkap' => 'Admin Duplikat',
            'title' => 'Admin 2',
            'jenis_kelamin' => 'L',
            'no_hp' => '081200000012',
            'password' => 'password123',
        ])->assertSessionHasErrors('title');

        $this->asRole($owner)->post('/admin/kelola-admin', [
            'nama_lengkap' => 'Admin Empat',
            'title' => 'Admin 4',
            'jenis_kelamin' => 'L',
            'no_hp' => '081200000013',
            'password' => 'password123',
        ])->assertSessionHasErrors('title');

        $this->asRole($owner)->post('/admin/kelola-admin', [
            'nama_lengkap' => 'Owner Kedua',
            'title' => 'Owner',
            'jenis_kelamin' => 'L',
            'no_hp' => '081200000014',
            'password' => 'password123',
        ])->assertSessionHasErrors('title');

        // 3. Admin non-Owner mencoba mengubah title admin lain -> ditolak
        auth('admin')->logout();
        $this->asRole($admin1)->put("/admin/kelola-admin/{$owner->id}", [
            'nama_lengkap' => $owner->nama_lengkap,
            'title' => 'Admin 3',
            'jenis_kelamin' => $owner->jenis_kelamin,
            'no_hp' => $owner->no_hp,
        ])->assertSessionHasErrors('title');

        $this->assertSame('Owner', $owner->fresh()->title);

        // 4. Admin non-Owner tidak dapat menghapus Owner
        $this->asRole($admin1)->delete("/admin/kelola-admin/{$owner->id}")
            ->assertSessionHasErrors('admin');

        $this->assertNull($owner->fresh()->deleted_at);
    }

    public function test_auto_hapus_3_bulan_riwayat_chat_trainer_dan_forum_kelas(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();
        $trainer1 = Trainer::where('username', 'TR001')->firstOrFail();
        $trainer2 = Trainer::where('username', 'TR002')->firstOrFail();
        $jadwal = \App\Models\JadwalKelas::firstOrFail();

        // 1. Sesi Trainer 1 sudah selesai 100 hari lalu -> chat lama wajib terhapus
        \App\Models\PengajuanSesi::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer1->id,
            'tanggal_sesi' => now()->subDays(105)->toDateString(),
            'jam_mulai' => '09:00',
            'jumlah_sesi' => 2,
            'harga' => 300000,
            'status' => 'selesai',
            'sesi_selesai_pada' => now()->subDays(100),
        ]);

        $chatLamaSelesai = \App\Models\ChatTrainerPesan::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer1->id,
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'pesan' => 'Chat lama 100 hari lalu',
        ]);
        \App\Models\ChatTrainerPesan::whereKey($chatLamaSelesai->id)->update(['created_at' => now()->subDays(100)]);

        // 2. Sesi Trainer 2 masih aktif (sukses) -> chat lama tetap aman
        \App\Models\PengajuanSesi::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer2->id,
            'tanggal_sesi' => now()->toDateString(),
            'jam_mulai' => '10:00',
            'jumlah_sesi' => 4,
            'harga' => 540000,
            'status' => 'sukses',
        ]);

        $chatSesiAktif = \App\Models\ChatTrainerPesan::create([
            'member_id' => $member->id,
            'trainer_id' => $trainer2->id,
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'pesan' => 'Chat sesi aktif tetap aman',
        ]);
        \App\Models\ChatTrainerPesan::whereKey($chatSesiAktif->id)->update(['created_at' => now()->subDays(100)]);

        // 3. Forum Kelas: pesan 100 hari lalu terhapus, pesan baru tetap aman
        $forumLama = \App\Models\ForumKelasPesan::create([
            'jadwal_id' => $jadwal->id,
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'nama_pengirim' => $member->nama_lengkap,
            'username_pengirim' => $member->username,
            'pesan' => 'Diskusi 100 hari lalu',
        ]);
        \App\Models\ForumKelasPesan::whereKey($forumLama->id)->update(['created_at' => now()->subDays(100)]);

        $forumBaru = \App\Models\ForumKelasPesan::create([
            'jadwal_id' => $jadwal->id,
            'pengirim_role' => 'member',
            'pengirim_id' => $member->id,
            'nama_pengirim' => $member->nama_lengkap,
            'username_pengirim' => $member->username,
            'pesan' => 'Diskusi hari ini',
        ]);

        \App\Models\Pengumuman::jalankanPembersihanOtomatis();

        $this->assertDatabaseMissing('chat_trainer_pesan', ['id' => $chatLamaSelesai->id]);
        $this->assertDatabaseHas('chat_trainer_pesan', ['id' => $chatSesiAktif->id]);
        $this->assertDatabaseMissing('forum_kelas_pesan', ['id' => $forumLama->id]);
        $this->assertDatabaseHas('forum_kelas_pesan', ['id' => $forumBaru->id]);
    }

    public function test_jadwal_kelas_opsi_a_reset_sesi_readonly_24j_dan_hapus_48j(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();
        $trainer = Trainer::where('username', 'TR001')->firstOrFail();

        $kelas = \App\Models\JadwalKelas::create([
            'trainer_id' => $trainer->id,
            'nama_kelas' => 'Cardio Burn Mingguan',
            'hari' => 'Rabu',
            'jam_mulai' => '18:00',
            'jam_selesai' => '19:00',
            'kapasitas' => 15,
            'biaya' => 50000,
        ]);

        try {
            // 1. Rabu 16 Des 2026 jam 10:00 (sebelum sesi selesai) -> sesi aktif = 2026-12-16
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 16, 10, 0, 0));
            $this->assertSame('2026-12-16', $kelas->sesiAktifTanggal()->toDateString());

            PesertaKelas::create([
                'jadwal_id' => $kelas->id,
                'member_id' => $member->id,
                'tanggal_sesi' => '2026-12-16',
            ]);

            $statusAktif = $kelas->statusMember($member->id);
            $this->assertTrue($statusAktif['registered_active']);
            $this->assertSame('write', $statusAktif['forum_access']);

            // Member kirim pesan saat sesi aktif
            $this->asRole($member)->postJson("/forum-kelas/{$kelas->id}/messages", [
                'pesan' => 'Siap ikut Cardio Burn sore ini!',
            ])->assertCreated();

            $pesan = \App\Models\ForumKelasPesan::where('jadwal_id', $kelas->id)->firstOrFail();
            $this->assertSame('2026-12-16', $pesan->tanggal_sesi->toDateString());

            // 2. Lewat jam selesai (16 Des 2026 jam 19:30) -> sesi aktif maju ke 23 Des, status reset, forum read-only 24 jam
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 16, 19, 30, 0));
            $this->assertSame('2026-12-23', $kelas->sesiAktifTanggal()->toDateString());

            $statusPasca = $kelas->statusMember($member->id);
            $this->assertFalse($statusPasca['registered_active']);
            $this->assertSame('read_only', $statusPasca['forum_access']);

            // Member masih bisa baca forum (200), tapi tidak bisa kirim pesan (403)
            $this->asRole($member)->get("/forum-kelas/{$kelas->id}")
                ->assertOk()
                ->assertSee('Baca Saja (Read-Only)');

            $this->asRole($member)->postJson("/forum-kelas/{$kelas->id}/messages", [
                'pesan' => 'Coba kirim setelah selesai',
            ])->assertForbidden();

            // 3. Lewat 24 jam (17 Des 2026 jam 20:00) -> akses forum ditutup (403), pesan belum dihapus (< 48 jam)
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 17, 20, 0, 0));
            $this->asRole($member)->get("/forum-kelas/{$kelas->id}")->assertForbidden();
            \App\Models\ForumKelasPesan::jalankanPembersihanOtomatis();
            $this->assertDatabaseHas('forum_kelas_pesan', ['id' => $pesan->id]);

            // 4. Lewat 48 jam (18 Des 2026 jam 20:00) -> pesan forum otomatis terhapus!
            \Carbon\Carbon::setTestNow(\Carbon\Carbon::create(2026, 12, 18, 20, 0, 0));
            \App\Models\ForumKelasPesan::jalankanPembersihanOtomatis();
            $this->assertDatabaseMissing('forum_kelas_pesan', ['id' => $pesan->id]);
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_pemberitahuan_selamat_datang_hanya_untuk_member_baru(): void
    {
        $admin = Admin::where('username', 'ADM001')->firstOrFail();
        $memberLama = Member::where('username', 'MR001')->firstOrFail();
        $paket = Paket::firstOrFail();

        $notifLamaSebelum = $memberLama->notifications()->count();

        // Admin menambahkan member baru -> member baru dapat notif selamat datang, member lama tidak
        $this->asRole($admin)->post('/admin/member', [
            'nama_lengkap' => 'Andi Member Baru',
            'jenis_kelamin' => 'L',
            'no_hp' => '081299887766',
            'email' => 'andi.baru@example.com',
            'paket_id' => $paket->id,
            'password' => 'password123',
        ])->assertRedirect();

        $memberBaru = Member::where('nama_lengkap', 'Andi Member Baru')->firstOrFail();

        $this->assertTrue(
            $memberBaru->notifications()->get()->contains(
                fn ($n) => ($n->data['kategori'] ?? '') === 'selamat_datang'
                    && str_contains($n->data['judul'] ?? '', 'Selamat Datang di Lifeup Fitness')
            )
        );

        // Member lama tidak menerima notifikasi selamat datang
        $this->assertSame($notifLamaSebelum, $memberLama->notifications()->count());
    }

    public function test_qris_batas_waktu_30_menit_otomatis_gagal_jika_lewat(): void
    {
        $paket = Paket::firstOrFail();
        $member = Member::where('username', 'MR001')->firstOrFail();
        $service = app(\App\Services\PembayaranService::class);

        // 1. Registrasi baru punya batas waktu 30 menit
        $reg = $this->postJson('/registrasi', [
            'nama_lengkap' => 'Calon Member Telat',
            'jenis_kelamin' => 'L',
            'no_hp' => '081277776666',
            'email' => 'telat@example.com',
            'paket_id' => $paket->id,
            'password' => 'password123',
        ])->assertOk();

        $pending = \App\Models\PendaftaranTertunda::where('order_id', $reg->json('order_id'))->firstOrFail();
        $this->assertGreaterThanOrEqual(29, (int) now()->diffInMinutes($pending->expires_at));
        $this->assertLessThanOrEqual(30, (int) now()->diffInMinutes($pending->expires_at));

        // Simulasikan lewat 30 menit -> webhook settlement ditolak & status jadi kedaluwarsa (akun tidak dibuat)
        $pending->update(['expires_at' => now()->subMinute()]);
        $resReg = $service->prosesWebhook($pending->order_id, 'settlement', (string) $pending->nominal);
        $this->assertFalse($resReg['ok']);
        $this->assertSame('kedaluwarsa', $pending->fresh()->status);
        $this->assertDatabaseMissing('members', ['email' => 'telat@example.com']);

        // 2. Transaksi QRIS member (perpanjangan) lewat 30 menit -> otomatis gagal & ditolak
        $trx = $service->buatTagihanPerpanjangan($member, $paket);
        $trx->update(['kedaluwarsa_pada' => now()->subMinute()]);

        $resTrx = $service->prosesWebhook($trx->order_id, 'settlement', (string) $trx->nominal);
        $this->assertFalse($resTrx['ok']);
        $this->assertSame('gagal', $trx->fresh()->status);
    }

    public function test_kartu_loyalitas_member_12_kali_perpanjangan_otomatis_reset(): void
    {
        $member = Member::where('username', 'MR001')->firstOrFail();
        $paket = Paket::firstOrFail();

        \App\Models\Transaksi::where('member_id', $member->id)
            ->whereIn('jenis', ['registrasi', 'perpanjangan'])
            ->delete();

        // Buat 12 transaksi perpanjangan berhasil -> penuh 12/12 siklus #1
        for ($i = 1; $i <= 12; $i++) {
            \App\Models\Transaksi::create([
                'kode_transaksi' => 'TRX-LOY-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'member_id' => $member->id,
                'jenis' => 'perpanjangan',
                'paket_id' => $paket->id,
                'nominal' => $paket->harga,
                'metode' => 'QRIS',
                'status' => 'berhasil',
                'order_id' => 'LOY-ORDER-'.$i,
                'dibayar_pada' => now()->subDays(13 - $i),
            ]);
        }

        $penuh = $member->fresh()->loyaltyProgress();
        $this->assertSame(12, $penuh['terisi']);
        $this->assertSame(1, $penuh['siklus']);
        $this->assertTrue($penuh['penuh']);

        // Perpanjangan ke-13 -> otomatis reset ke 1/12 siklus #2
        \App\Models\Transaksi::create([
            'kode_transaksi' => 'TRX-LOY-013',
            'member_id' => $member->id,
            'jenis' => 'perpanjangan',
            'paket_id' => $paket->id,
            'nominal' => $paket->harga,
            'metode' => 'QRIS',
            'status' => 'berhasil',
            'order_id' => 'LOY-ORDER-13',
            'dibayar_pada' => now(),
        ]);

        $reset = $member->fresh()->loyaltyProgress();
        $this->assertSame(1, $reset['terisi']);
        $this->assertSame(2, $reset['siklus']);
        $this->assertFalse($reset['penuh']);

        // Pastikan PDF kartu identitas 2 sisi berhasil dirender
        $this->asRole($member)->get('/kartu-identitas/saya')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
