<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AspirasiChatController;
use App\Http\Controllers\AspirasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatTrainerController;
use App\Http\Controllers\ForumKelasController;
use App\Http\Controllers\KartuIdentitasController;
use App\Http\Controllers\Member;
use App\Http\Controllers\PasswordResetOtpController;
use App\Http\Controllers\PemberitahuanActionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RealtimeController;
use App\Http\Controllers\RegistrasiController;
use App\Http\Controllers\TdeeController;
use App\Http\Controllers\Trainer;
use App\Http\Controllers\WebhookPembayaranController;
use Illuminate\Support\Facades\Route;

// Public Media (Hashed Profile Photos — restricted to profiles/ only)
Route::get('/media/{path}', function (string $path) {
    abort_if(str_contains($path, '..') || ! str_starts_with($path, 'profiles/'), 404);
    abort_unless(\Illuminate\Support\Facades\Storage::disk('public')->exists($path), 404);

    return \Illuminate\Support\Facades\Storage::disk('public')->response($path, null, [
        'Cache-Control' => 'public, max-age=604800',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*')->name('media.show');

// Public / Auth / Registrasi QR
Route::get('/', [AuthController::class, 'index'])->name('home');
Route::get('/login', fn () => redirect()->route('home', ['modal' => 'login']));
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:admin,trainer,member')->name('logout');
Route::post('/password/otp/request', [PasswordResetOtpController::class, 'requestOtp'])->middleware('throttle:5,1')->name('password.otp.request');
Route::post('/password/otp/reset', [PasswordResetOtpController::class, 'verifyAndReset'])->middleware('throttle:10,1')->name('password.otp.reset');

Route::post('/registrasi', [RegistrasiController::class, 'store'])->middleware('throttle:10,1')->name('registrasi.store');
Route::get('/registrasi/{orderId}/status', [RegistrasiController::class, 'status'])->name('registrasi.status');
Route::get('/registrasi/{orderId}/kartu', [RegistrasiController::class, 'kartuMember'])->name('registrasi.kartu');
Route::get('/registrasi/{orderId}/struk', [RegistrasiController::class, 'strukPembayaran'])->name('registrasi.struk');

// Webhook & Sandbox Simulator
Route::post('/webhook/payment', [WebhookPembayaranController::class, 'handle'])->name('webhook.payment');
Route::post('/webhook/payment/simulate', [WebhookPembayaranController::class, 'simulate'])->middleware('throttle:15,1')->name('webhook.payment.simulate');

// Authenticated Shared Routes (Profile, Kartu Identitas, Pemberitahuan & Realtime)
Route::middleware(['auth:admin,trainer,member', 'inactivity'])->group(function () {
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/kartu-identitas/saya', [KartuIdentitasController::class, 'saya'])->name('kartu-identitas.saya');
    Route::get('/pemberitahuan/riwayat/cetak', [PemberitahuanActionController::class, 'cetakPdf'])->name('pemberitahuan.riwayat.cetak');
    Route::post('/pemberitahuan/notifikasi/read-all', [PemberitahuanActionController::class, 'markAllRead'])->name('pemberitahuan.notifikasi.read-all');
    Route::post('/pemberitahuan/notifikasi/{id}/read', [PemberitahuanActionController::class, 'markRead'])->name('pemberitahuan.notifikasi.read');
    Route::delete('/pemberitahuan/notifikasi/{id}', [PemberitahuanActionController::class, 'destroyNotifikasi'])->name('pemberitahuan.notifikasi.destroy');
    Route::delete('/pemberitahuan/notifikasi', [PemberitahuanActionController::class, 'destroySemuaNotifikasi'])->name('pemberitahuan.notifikasi.destroy-all');
    Route::get('/realtime/status', [RealtimeController::class, 'status'])->name('realtime.status');
    Route::post('/realtime/notifications/read', [RealtimeController::class, 'markAllRead'])->name('realtime.notifications.read');

    // Forum Diskusi Kelas (Admin, Trainer Pengampu, & Member Terdaftar/Lunas)
    Route::get('/forum-kelas', [ForumKelasController::class, 'index'])->name('forum.kelas.index');
    Route::get('/forum-kelas/{jadwal}', [ForumKelasController::class, 'show'])->name('forum.kelas.show');
    Route::get('/forum-kelas/{jadwal}/messages', [ForumKelasController::class, 'messages'])->name('forum.kelas.messages');
    Route::post('/forum-kelas/{jadwal}/messages', [ForumKelasController::class, 'store'])->name('forum.kelas.store');
    Route::delete('/forum-kelas/{jadwal}/messages/{pesan}', [ForumKelasController::class, 'destroy'])->name('forum.kelas.destroy');

    // Chat Privat Konsultasi Member <-> Trainer (Khusus Sesi PT Lunas)
    Route::get('/chat-trainer', [ChatTrainerController::class, 'index'])->name('chat.trainer.index');
    Route::get('/chat-trainer/{partnerId}/messages', [ChatTrainerController::class, 'messages'])->name('chat.trainer.messages');
    Route::post('/chat-trainer/{partnerId}/messages', [ChatTrainerController::class, 'store'])->name('chat.trainer.store');
    Route::post('/chat-trainer/{partnerId}/akhiri', [ChatTrainerController::class, 'akhiriSesi'])->name('chat.trainer.akhiri');

    // Chat Pengaduan / Masukan dengan Admin + Tombol Akhiri Sesi
    Route::get('/aspirasi/{aspirasi}/chat', [AspirasiChatController::class, 'show'])->name('aspirasi.chat.show');
    Route::get('/aspirasi/{aspirasi}/chat/messages', [AspirasiChatController::class, 'messages'])->name('aspirasi.chat.messages');
    Route::post('/aspirasi/{aspirasi}/chat/messages', [AspirasiChatController::class, 'store'])->name('aspirasi.chat.store');
    Route::post('/aspirasi/{aspirasi}/chat/akhiri', [AspirasiChatController::class, 'akhiri'])->name('aspirasi.chat.akhiri');
});

// ADMIN ROUTES (ADM###)
Route::middleware(['auth:admin,trainer,member', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/pengumuman', [Admin\PengumumanController::class, 'index'])->name('pengumuman.index');
        Route::post('/pengumuman', [Admin\PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::put('/pengumuman/{pengumuman}', [Admin\PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::patch('/pengumuman/{pengumuman}/arsipkan', [Admin\PengumumanController::class, 'arsipkan'])->name('pengumuman.arsipkan');
        Route::delete('/pengumuman/{pengumuman}', [Admin\PengumumanController::class, 'destroy'])->name('pengumuman.destroy');
        Route::get('/pengumuman/arsip/cetak', [Admin\PengumumanController::class, 'cetakArsip'])->name('pengumuman.arsip.cetak');

        Route::get('/paket', [Admin\PaketController::class, 'index'])->name('paket.index');
        Route::get('/paket/cetak', [Admin\PaketController::class, 'cetakPdf'])->name('paket.cetak');
        Route::post('/paket', [Admin\PaketController::class, 'store'])->name('paket.store');
        Route::put('/paket/{paket}', [Admin\PaketController::class, 'update'])->name('paket.update');
        Route::delete('/paket/{paket}', [Admin\PaketController::class, 'destroy'])->name('paket.destroy');

        Route::get('/member', [Admin\MemberController::class, 'index'])->name('member.index');
        Route::get('/member/cetak', [Admin\MemberController::class, 'cetakPdf'])->name('member.cetak');
        Route::post('/member', [Admin\MemberController::class, 'store'])->name('member.store');
        Route::put('/member/{member}', [Admin\MemberController::class, 'update'])->name('member.update');
        Route::delete('/member/{member}', [Admin\MemberController::class, 'destroy'])->name('member.destroy');

        Route::get('/trainer', [Admin\TrainerController::class, 'index'])->name('trainer.index');
        Route::get('/trainer/cetak', [Admin\TrainerController::class, 'cetakPdf'])->name('trainer.cetak');
        Route::post('/trainer', [Admin\TrainerController::class, 'store'])->name('trainer.store');
        Route::put('/trainer/{trainer}', [Admin\TrainerController::class, 'update'])->name('trainer.update');
        Route::delete('/trainer/{trainer}', [Admin\TrainerController::class, 'destroy'])->name('trainer.destroy');

        Route::get('/jadwal', [Admin\JadwalKelasController::class, 'index'])->name('jadwal.index');
        Route::get('/jadwal/cetak', [Admin\JadwalKelasController::class, 'cetakPdf'])->name('jadwal.cetak');
        Route::post('/jadwal', [Admin\JadwalKelasController::class, 'store'])->name('jadwal.store');
        Route::put('/jadwal/{jadwal}', [Admin\JadwalKelasController::class, 'update'])->name('jadwal.update');
        Route::delete('/jadwal/{jadwal}', [Admin\JadwalKelasController::class, 'destroy'])->name('jadwal.destroy');

        Route::get('/laporan', [Admin\LaporanTransaksiController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/cetak', [Admin\LaporanTransaksiController::class, 'cetakPdf'])->name('laporan.cetak');
        Route::delete('/laporan/{transaksi}', [Admin\LaporanTransaksiController::class, 'destroy'])->name('laporan.destroy');

        Route::get('/kelola-admin', [Admin\KelolaAdminController::class, 'index'])->name('kelola-admin.index');
        Route::post('/kelola-admin', [Admin\KelolaAdminController::class, 'store'])->name('kelola-admin.store');
        Route::put('/kelola-admin/{admin}', [Admin\KelolaAdminController::class, 'update'])->name('kelola-admin.update');
        Route::delete('/kelola-admin/{admin}', [Admin\KelolaAdminController::class, 'destroy'])->name('kelola-admin.destroy');

        Route::get('/tentang-kami', [Admin\TentangKamiController::class, 'index'])->name('tentang-kami.index');
        Route::put('/tentang-kami', [Admin\TentangKamiController::class, 'update'])->name('tentang-kami.update');
        Route::patch('/tentang-kami/status', [Admin\TentangKamiController::class, 'updateStatus'])->name('tentang-kami.status');

        Route::get('/aspirasi', [Admin\AspirasiController::class, 'index'])->name('aspirasi.index');
        Route::get('/aspirasi/cetak', [Admin\AspirasiController::class, 'cetakPdf'])->name('aspirasi.cetak');
        Route::put('/aspirasi/{aspirasi}', [Admin\AspirasiController::class, 'tanggapi'])->name('aspirasi.tanggapi');
        Route::delete('/aspirasi/{aspirasi}', [Admin\AspirasiController::class, 'destroy'])->name('aspirasi.destroy');

        Route::get('/kartu-identitas/{role}/{id}', [KartuIdentitasController::class, 'show'])
            ->whereIn('role', ['admin', 'trainer', 'member'])
            ->name('kartu-identitas.show');
    });

// TRAINER ROUTES (TR###) - dengan auto-logout 5 menit inactivity
Route::middleware(['auth:trainer,admin,member', 'inactivity', 'role:trainer'])
    ->prefix('trainer')
    ->name('trainer.')
    ->group(function () {
        Route::get('/dashboard', [Trainer\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/pemberitahuan', [Trainer\PemberitahuanController::class, 'index'])->name('pemberitahuan.index');

        Route::get('/pengajuan', [Trainer\PengajuanController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/cetak', [Trainer\PengajuanController::class, 'cetakPdf'])->name('pengajuan.cetak');
        Route::post('/pengajuan/{pengajuan}/konfirmasi', [Trainer\PengajuanController::class, 'konfirmasi'])->name('pengajuan.konfirmasi');
        Route::post('/pengajuan/{pengajuan}/tolak', [Trainer\PengajuanController::class, 'tolak'])->name('pengajuan.tolak');
        Route::post('/pengajuan/{pengajuan}/selesaikan', [Trainer\PengajuanController::class, 'selesaikan'])->name('pengajuan.selesaikan');

        Route::get('/jadwal', [Trainer\JadwalController::class, 'index'])->name('jadwal.index');
        Route::get('/member', [Trainer\MemberController::class, 'index'])->name('member.index');
        Route::get('/tdee', [TdeeController::class, 'index'])->name('tdee.index');
        Route::get('/tdee/cetak', [TdeeController::class, 'cetakPdf'])->name('tdee.cetak');
        Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('aspirasi.index');
        Route::post('/aspirasi', [AspirasiController::class, 'store'])->name('aspirasi.store');
        Route::get('/tentang-kami', [Trainer\TentangKamiController::class, 'index'])->name('tentang-kami.index');
    });

// MEMBER ROUTES (MR###) - dengan auto-logout 5 menit inactivity
Route::middleware(['auth:member,trainer,admin', 'inactivity', 'role:member'])
    ->prefix('member')
    ->name('member.')
    ->group(function () {
        Route::get('/dashboard', [Member\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/kartu-member', [Member\DashboardController::class, 'kartuMember'])->name('kartu-member');
        Route::get('/pemberitahuan', [Member\PemberitahuanController::class, 'index'])->name('pemberitahuan.index');

        Route::get('/paket', [Member\PaketController::class, 'index'])->name('paket.index');
        Route::post('/paket/{paket}/beli', [Member\PaketController::class, 'beli'])->name('paket.beli');
        Route::get('/transaksi/{orderId}/status', [Member\PaketController::class, 'cekStatus'])->name('transaksi.status');
        Route::post('/transaksi/{orderId}/batalkan', [Member\PaketController::class, 'batalkanTransaksi'])->name('transaksi.batalkan');

        Route::get('/trainer', [Member\PemesananTrainerController::class, 'index'])->name('trainer.index');
        Route::get('/trainer/cetak', [Member\PemesananTrainerController::class, 'cetakPdf'])->name('trainer.cetak');
        Route::post('/trainer', [Member\PemesananTrainerController::class, 'store'])->name('trainer.store');
        Route::post('/trainer/{pengajuan}/bayar', [Member\PemesananTrainerController::class, 'bayar'])->name('trainer.bayar');
        Route::post('/trainer/{pengajuan}/batalkan', [Member\PemesananTrainerController::class, 'batalkan'])->name('trainer.batalkan');

        Route::get('/riwayat', [Member\RiwayatTransaksiController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/cetak', [Member\RiwayatTransaksiController::class, 'cetakPdf'])->name('riwayat.cetak');
        Route::get('/riwayat/{transaksi}/struk', [Member\RiwayatTransaksiController::class, 'strukPdf'])->name('riwayat.struk');

        // Workout Log (PR Tracker + Rest Timer + Stopwatch) & Progress Tracker Berat Badan
        Route::get('/workout', [Member\WorkoutProgressController::class, 'index'])->name('workout.index');
        Route::post('/workout', [Member\WorkoutProgressController::class, 'storeWorkout'])->name('workout.store');
        Route::put('/workout/{workout}', [Member\WorkoutProgressController::class, 'updateWorkout'])->name('workout.update');
        Route::delete('/workout/{workout}', [Member\WorkoutProgressController::class, 'destroyWorkout'])->name('workout.destroy');
        Route::post('/progress', [Member\WorkoutProgressController::class, 'storeProgress'])->name('progress.store');
        Route::put('/progress/{progress}', [Member\WorkoutProgressController::class, 'updateProgress'])->name('progress.update');
        Route::delete('/progress/{progress}', [Member\WorkoutProgressController::class, 'destroyProgress'])->name('progress.destroy');

        Route::get('/jadwal', [Member\JadwalKelasController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal/{jadwal}/daftar', [Member\JadwalKelasController::class, 'daftar'])->name('jadwal.daftar');

        Route::get('/tdee', [TdeeController::class, 'index'])->name('tdee.index');
        Route::get('/tdee/cetak', [TdeeController::class, 'cetakPdf'])->name('tdee.cetak');

        Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('aspirasi.index');
        Route::post('/aspirasi', [AspirasiController::class, 'store'])->name('aspirasi.store');

        Route::get('/tentang-kami', [Member\TentangKamiController::class, 'index'])->name('tentang-kami.index');
    });
