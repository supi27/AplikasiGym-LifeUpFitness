<?php

namespace App\Services;

use App\Mail\HasilPembayaranMail;
use App\Models\JadwalKelas;
use App\Models\Member;
use App\Models\Paket;
use App\Models\PendaftaranTertunda;
use App\Models\PengajuanSesi;
use App\Models\PesertaKelas;
use App\Models\Transaksi;
use App\Notifications\GymNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class PembayaranService
{
    public const DEFAULT_QR_EXPIRY_MINUTES = 30;

    public function __construct(
        private readonly MasaAktifService $masaAktifService,
    ) {}

    public function qrExpiryMinutes(): int
    {
        return max(1, (int) env('PAYMENT_QR_EXPIRY_MINUTES', self::DEFAULT_QR_EXPIRY_MINUTES));
    }

    public function generateWebhookSecret(): string
    {
        return (string) config('services.payment.webhook_secret', env('PAYMENT_GATEWAY_WEBHOOK_SECRET', ''));
    }

    public function generateSignature(string $orderId, string $status, string $nominal): string
    {
        return hash_hmac('sha256', "{$orderId}|{$status}|{$nominal}", $this->generateWebhookSecret());
    }

    public function verifySignature(string $orderId, string $status, string $nominal, string $signature): bool
    {
        $expected = $this->generateSignature($orderId, $status, $nominal);

        return hash_equals($expected, $signature);
    }

    public function buildQrPayload(string $orderId, float $nominal, string $label): string
    {
        $formattedAmount = number_format($nominal, 0, '', '');

        return "00020101021226580014ID.CO.LIFEUP.WWW01189360000000000000010215{$orderId}520479975303360540{$formattedAmount}5802ID5914LIFEUP FITNESS6009INDONESIA6214{$label}";
    }

    public function buatPendaftaranTertunda(array $data, Paket $paket): PendaftaranTertunda
    {
        $orderId = 'REG-'.strtoupper(Str::random(12));
        $sessionToken = Str::random(48);
        $expiryMinutes = $this->qrExpiryMinutes();

        return PendaftaranTertunda::create([
            'order_id' => $orderId,
            'session_token' => $sessionToken,
            'nama_lengkap' => $data['nama_lengkap'],
            'no_hp' => $data['no_hp'],
            'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
            'jenis_kelamin' => $data['jenis_kelamin'],
            'paket_id' => $paket->id,
            'password_hash' => Hash::make($data['password']),
            'nominal' => $paket->harga,
            'qr_payload' => $this->buildQrPayload($orderId, (float) $paket->harga, 'REGISTRASI'),
            'status' => 'menunggu',
            'expires_at' => Carbon::now()->addMinutes($expiryMinutes),
        ]);
    }

    public function buatTagihanPerpanjangan(Member $member, Paket $paket): Transaksi
    {
        $orderId = 'RNW-'.strtoupper(Str::random(12));
        $expiryMinutes = $this->qrExpiryMinutes();

        return Transaksi::create([
            'kode_transaksi' => 'TRX-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'member_id' => $member->id,
            'jenis' => 'perpanjangan',
            'paket_id' => $paket->id,
            'nominal' => $paket->harga,
            'metode' => 'QRIS',
            'status' => 'pending',
            'order_id' => $orderId,
            'qr_payload' => $this->buildQrPayload($orderId, (float) $paket->harga, 'PERPANJANGAN'),
            'kedaluwarsa_pada' => Carbon::now()->addMinutes($expiryMinutes),
        ]);
    }

    public function buatTagihanSesiTrainer(PengajuanSesi $pengajuan): Transaksi
    {
        $orderId = 'SES-'.strtoupper(Str::random(12));
        $expiryMinutes = $this->qrExpiryMinutes();

        return Transaksi::create([
            'kode_transaksi' => 'TRX-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'member_id' => $pengajuan->member_id,
            'jenis' => 'sesi_trainer',
            'pengajuan_id' => $pengajuan->id,
            'nominal' => $pengajuan->harga,
            'metode' => 'QRIS',
            'status' => 'pending',
            'order_id' => $orderId,
            'qr_payload' => $this->buildQrPayload($orderId, (float) $pengajuan->harga, 'SESITRAINER'),
            'kedaluwarsa_pada' => Carbon::now()->addMinutes($expiryMinutes),
        ]);
    }

    public function buatTagihanKelas(Member $member, JadwalKelas $jadwal): Transaksi
    {
        $orderId = 'KLS-'.strtoupper(Str::random(12));
        $expiryMinutes = $this->qrExpiryMinutes();

        return Transaksi::create([
            'kode_transaksi' => 'TRX-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'member_id' => $member->id,
            'jenis' => 'kelas',
            'jadwal_id' => $jadwal->id,
            'nominal' => $jadwal->biaya,
            'metode' => 'QRIS',
            'status' => 'pending',
            'order_id' => $orderId,
            'qr_payload' => $this->buildQrPayload($orderId, (float) $jadwal->biaya, 'KELAS'),
            'kedaluwarsa_pada' => Carbon::now()->addMinutes($expiryMinutes),
        ]);
    }

    public function prosesWebhook(string $orderId, string $statusGateway, string $nominal, ?string $gatewayRef = null): array
    {
        if (str_starts_with($orderId, 'REG-')) {
            return $this->finalisasiRegistrasi($orderId, $statusGateway, $nominal, $gatewayRef);
        }

        return $this->finalisasiTransaksi($orderId, $statusGateway, $nominal, $gatewayRef);
    }

    private function finalisasiRegistrasi(string $orderId, string $statusGateway, string $nominal, ?string $gatewayRef): array
    {
        return DB::transaction(function () use ($orderId, $statusGateway, $nominal, $gatewayRef): array {
            $pending = PendaftaranTertunda::where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $pending) {
                return ['ok' => false, 'message' => 'Data pendaftaran tidak ditemukan.'];
            }

            if (in_array($pending->status, ['berhasil', 'gagal', 'kedaluwarsa'], true)) {
                return ['ok' => true, 'message' => 'Sudah diproses sebelumnya (idempoten).', 'type' => 'registrasi', 'status' => $pending->status];
            }

            if ($pending->expires_at && $pending->expires_at->isPast()) {
                $pending->update(['status' => 'kedaluwarsa']);

                return [
                    'ok' => false,
                    'message' => 'Batas waktu pembayaran QRIS (30 menit) telah habis. Pendaftaran otomatis gagal, silakan mendaftar ulang.',
                    'type' => 'registrasi',
                    'status' => 'kedaluwarsa',
                ];
            }

            if ((float) $nominal !== (float) $pending->nominal) {
                return ['ok' => false, 'message' => 'Nominal tidak sesuai.'];
            }

            if (in_array($statusGateway, ['settlement', 'berhasil', 'paid'], true)) {
                $paket = Paket::withTrashed()->findOrFail($pending->paket_id);
                $username = UsernameGenerator::generate('member');
                $today = Carbon::today();

                $member = Member::create([
                    'username' => $username,
                    'password' => $pending->password_hash,
                    'nama_lengkap' => $pending->nama_lengkap,
                    'jenis_kelamin' => $pending->jenis_kelamin,
                    'no_hp' => $pending->no_hp,
                    'email' => $pending->email,
                    'paket_id' => $paket->id,
                    'tanggal_mulai' => $today,
                    'tanggal_berakhir' => $today->copy()->addDays($paket->durasi_hari),
                    'status' => 'aktif',
                ]);

                $transaksi = Transaksi::create([
                    'kode_transaksi' => 'TRX-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                    'member_id' => $member->id,
                    'jenis' => 'registrasi',
                    'paket_id' => $paket->id,
                    'nominal' => $pending->nominal,
                    'metode' => 'QRIS',
                    'status' => 'berhasil',
                    'order_id' => $pending->order_id,
                    'gateway_ref' => $gatewayRef ?? 'GW-'.strtoupper(Str::random(8)),
                    'dibayar_pada' => now(),
                ]);

                $pending->update([
                    'status' => 'berhasil',
                    'created_username' => $username,
                    'created_member_id' => $member->id,
                ]);

                $member->notify(new GymNotification(
                    judul: "Selamat Datang di Lifeup Fitness, {$member->nama_lengkap}!",
                    pesan: "Halo {$member->nama_lengkap}, selamat bergabung! Akun Anda ({$username}) telah aktif dengan paket {$paket->nama_paket} hingga {$member->tanggal_berakhir->translatedFormat('d M Y')}. Yuk mulai latihan, cek Jadwal Kelas, atau catat progres Anda di Workout Log!",
                    kategori: 'selamat_datang',
                    url: route('member.dashboard'),
                ));

                $this->sendPaymentResultEmail(
                    email: $member->email,
                    namaLengkap: $member->nama_lengkap,
                    username: $username,
                    status: 'berhasil',
                    jenisLabel: 'Registrasi Member Baru',
                    itemLabel: "Paket {$paket->nama_paket} ({$paket->durasi_hari} hari)",
                    nominal: (float) $pending->nominal,
                    orderId: $pending->order_id,
                    kodeTransaksi: $transaksi->kode_transaksi,
                    gatewayRef: $transaksi->gateway_ref,
                    catatan: "Akun member Anda ({$username}) telah aktif hingga {$member->tanggal_berakhir->translatedFormat('d M Y')}. Silakan login menggunakan username {$username}.",
                );

                return ['ok' => true, 'message' => 'Registrasi berhasil difinalisasi.', 'type' => 'registrasi', 'status' => 'berhasil'];
            }

            $finalStatus = $statusGateway === 'expired' ? 'kedaluwarsa' : 'gagal';
            $pending->update(['status' => $finalStatus]);

            $paketGagal = Paket::withTrashed()->find($pending->paket_id);
            $this->sendPaymentResultEmail(
                email: $pending->email,
                namaLengkap: $pending->nama_lengkap,
                username: null,
                status: $finalStatus,
                jenisLabel: 'Registrasi Member Baru',
                itemLabel: 'Paket '.($paketGagal?->nama_paket ?? 'Gym'),
                nominal: (float) $pending->nominal,
                orderId: $pending->order_id,
                kodeTransaksi: null,
                gatewayRef: $gatewayRef,
                catatan: 'Pembayaran registrasi belum berhasil sehingga akun belum dibuat. Silakan ulangi pendaftaran melalui halaman utama.',
            );

            return ['ok' => true, 'message' => 'Pembayaran registrasi tidak berhasil. Akun tidak dibuat.', 'type' => 'registrasi', 'status' => $finalStatus];
        });
    }

    private function finalisasiTransaksi(string $orderId, string $statusGateway, string $nominal, ?string $gatewayRef): array
    {
        return DB::transaction(function () use ($orderId, $statusGateway, $nominal, $gatewayRef): array {
            $transaksi = Transaksi::with(['member', 'paket', 'pengajuan.trainer', 'jadwal'])
                ->where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $transaksi) {
                return ['ok' => false, 'message' => 'Transaksi tidak ditemukan.'];
            }

            if (in_array($transaksi->status, ['berhasil', 'gagal', 'kedaluwarsa'], true)) {
                return ['ok' => true, 'message' => 'Transaksi sudah final (idempoten).', 'type' => $transaksi->jenis, 'status' => $transaksi->status];
            }

            if ($transaksi->kedaluwarsa_pada && $transaksi->kedaluwarsa_pada->isPast()) {
                $transaksi->update(['status' => 'gagal']);

                if ($transaksi->jenis === 'sesi_trainer' && $transaksi->pengajuan && $transaksi->pengajuan->status === 'pending') {
                    $transaksi->pengajuan->update(['status' => 'gagal']);
                }

                return [
                    'ok' => false,
                    'message' => 'Batas waktu pembayaran QRIS (30 menit) telah habis. Pembayaran otomatis gagal, silakan buat transaksi ulang.',
                    'type' => $transaksi->jenis,
                    'status' => 'gagal',
                ];
            }

            if ((float) $nominal !== (float) $transaksi->nominal) {
                return ['ok' => false, 'message' => 'Nominal tidak sesuai.'];
            }

            if (in_array($statusGateway, ['settlement', 'berhasil', 'paid'], true)) {
                $transaksi->update([
                    'status' => 'berhasil',
                    'gateway_ref' => $gatewayRef ?? 'GW-'.strtoupper(Str::random(8)),
                    'dibayar_pada' => now(),
                ]);

                if ($transaksi->jenis === 'perpanjangan' && $transaksi->member && $transaksi->paket) {
                    $this->masaAktifService->perpanjang($transaksi->member, $transaksi->paket);

                    $transaksi->member->notify(new GymNotification(
                        judul: 'Perpanjangan Paket Berhasil!',
                        pesan: "Paket {$transaksi->paket->nama_paket} berhasil dibayar. Masa aktif Anda kini hingga {$transaksi->member->fresh()->tanggal_berakhir->translatedFormat('d M Y')}.",
                        kategori: 'pembayaran',
                        url: route('member.dashboard'),
                    ));
                } elseif ($transaksi->jenis === 'sesi_trainer' && $transaksi->pengajuan) {
                    $transaksi->pengajuan->update(['status' => 'sukses']);

                    if ($transaksi->member) {
                        $transaksi->member->notify(new GymNotification(
                            judul: 'Pembayaran Sesi Trainer Sukses!',
                            pesan: "Sesi bersama {$transaksi->pengajuan->trainer->nama_lengkap} pada {$transaksi->pengajuan->tanggal_sesi->translatedFormat('d M Y')} jam ".substr($transaksi->pengajuan->jam_mulai, 0, 5).' telah terkonfirmasi lunas.',
                            kategori: 'sesi_trainer',
                            url: route('member.trainer.index'),
                        ));
                    }

                    if ($transaksi->pengajuan->trainer) {
                        $transaksi->pengajuan->trainer->notify(new GymNotification(
                            judul: 'Pembayaran Sesi Member Lunas!',
                            pesan: "Member {$transaksi->member->nama_lengkap} telah melunasi sesi pada {$transaksi->pengajuan->tanggal_sesi->translatedFormat('d M Y')} jam ".substr($transaksi->pengajuan->jam_mulai, 0, 5).'.',
                            kategori: 'sesi_trainer',
                            url: route('trainer.pengajuan.index'),
                        ));
                    }
                } elseif ($transaksi->jenis === 'kelas' && $transaksi->member && $transaksi->jadwal) {
                    $tanggalSesi = $transaksi->jadwal->sesiAktifTanggal()->toDateString();

                    PesertaKelas::firstOrCreate(
                        [
                            'member_id' => $transaksi->member_id,
                            'jadwal_id' => $transaksi->jadwal_id,
                            'tanggal_sesi' => $tanggalSesi,
                        ],
                        [
                            'transaksi_id' => $transaksi->id,
                        ]
                    );

                    $tglLabel = $transaksi->jadwal->sesiAktifTanggal()->translatedFormat('d M Y');
                    $transaksi->member->notify(new GymNotification(
                        judul: 'Pendaftaran Kelas Berhasil!',
                        pesan: "Anda terdaftar di kelas {$transaksi->jadwal->nama_kelas} ({$transaksi->jadwal->hari}, {$tglLabel}).",
                        kategori: 'kelas',
                        url: route('member.jadwal.index'),
                    ));
                }

                $this->sendTransactionEmail($transaksi, 'berhasil');

                return ['ok' => true, 'message' => 'Pembayaran berhasil diproses.', 'type' => $transaksi->jenis, 'status' => 'berhasil'];
            }

            $finalStatus = $statusGateway === 'expired' ? 'kedaluwarsa' : 'gagal';
            $transaksi->update(['status' => $finalStatus]);

            if ($transaksi->jenis === 'sesi_trainer' && $transaksi->pengajuan) {
                $transaksi->pengajuan->update(['status' => 'pending']);

                if ($transaksi->member) {
                    $transaksi->member->notify(new GymNotification(
                        judul: 'Pembayaran Sesi Trainer Pending',
                        pesan: 'Pembayaran sesi trainer belum berhasil. Anda dapat mencoba bayar ulang atau membatalkan pengajuan.',
                        kategori: 'sesi_trainer',
                        url: route('member.trainer.index'),
                    ));
                }
            }

            $this->sendTransactionEmail($transaksi, $finalStatus);

            return ['ok' => true, 'message' => 'Pembayaran gagal atau kedaluwarsa.', 'type' => $transaksi->jenis, 'status' => $finalStatus];
        });
    }

    private function sendTransactionEmail(Transaksi $transaksi, string $status): void
    {
        $member = $transaksi->member;
        if (! $member || empty($member->email)) {
            return;
        }

        $jenisLabel = match ($transaksi->jenis) {
            'perpanjangan' => 'Perpanjangan Paket Gym',
            'sesi_trainer' => 'Pemesanan Sesi Trainer',
            'kelas' => 'Pendaftaran Kelas Gym',
            default => ucfirst(str_replace('_', ' ', $transaksi->jenis)),
        };

        $itemLabel = match ($transaksi->jenis) {
            'perpanjangan' => 'Paket '.($transaksi->paket?->nama_paket ?? 'Gym'),
            'sesi_trainer' => 'Sesi bersama '.($transaksi->pengajuan?->trainer?->nama_lengkap ?? 'Trainer'),
            'kelas' => 'Kelas '.($transaksi->jadwal?->nama_kelas ?? 'Gym'),
            default => $jenisLabel,
        };

        $catatan = null;
        if ($status === 'berhasil' && $transaksi->jenis === 'perpanjangan') {
            $catatan = 'Masa aktif keanggotaan Anda kini berlaku hingga '.$member->fresh()->tanggal_berakhir->translatedFormat('d M Y').'.';
        } elseif ($status === 'berhasil' && $transaksi->jenis === 'sesi_trainer' && $transaksi->pengajuan) {
            $catatan = 'Jadwal sesi Anda pada '.$transaksi->pengajuan->tanggal_sesi->translatedFormat('d M Y').' jam '.substr($transaksi->pengajuan->jam_mulai, 0, 5).' telah terkonfirmasi lunas.';
        }

        $this->sendPaymentResultEmail(
            email: $member->email,
            namaLengkap: $member->nama_lengkap,
            username: $member->username,
            status: $status,
            jenisLabel: $jenisLabel,
            itemLabel: $itemLabel,
            nominal: (float) $transaksi->nominal,
            orderId: $transaksi->order_id,
            kodeTransaksi: $transaksi->kode_transaksi,
            gatewayRef: $transaksi->gateway_ref,
            catatan: $catatan,
        );
    }

    private function sendPaymentResultEmail(
        ?string $email,
        string $namaLengkap,
        ?string $username,
        string $status,
        string $jenisLabel,
        string $itemLabel,
        float $nominal,
        string $orderId,
        ?string $kodeTransaksi,
        ?string $gatewayRef,
        ?string $catatan = null,
    ): void {
        if (empty($email)) {
            return;
        }

        try {
            Mail::to($email)->send(new HasilPembayaranMail(
                namaLengkap: $namaLengkap,
                username: $username,
                status: $status,
                jenisLabel: $jenisLabel,
                itemLabel: $itemLabel,
                nominalFormatted: 'Rp '.number_format($nominal, 0, ',', '.'),
                orderId: $orderId,
                kodeTransaksi: $kodeTransaksi,
                gatewayRef: $gatewayRef,
                waktuWita: now()->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i').' WITA',
                catatan: $catatan,
            ));
        } catch (Throwable $e) {
            Log::warning('Gagal kirim email hasil pembayaran: '.$e->getMessage(), [
                'order_id' => $orderId,
                'email' => $email,
            ]);
        }
    }
}
