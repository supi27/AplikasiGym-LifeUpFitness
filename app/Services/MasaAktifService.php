<?php

namespace App\Services;

use App\Mail\PengingatMasaAktifMail;
use App\Models\Admin;
use App\Models\Member;
use App\Models\Paket;
use App\Notifications\GymNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MasaAktifService
{
    public function perpanjang(Member $member, Paket $paket): Member
    {
        $today = Carbon::today();
        $berakhirSaatIni = $member->tanggal_berakhir ? $member->tanggal_berakhir->copy()->startOfDay() : null;
        $wasExpired = $member->status === 'kedaluwarsa' || ($berakhirSaatIni && $berakhirSaatIni->lt($today));

        if ($berakhirSaatIni && $berakhirSaatIni->gte($today) && $member->status === 'aktif') {
            $tanggalBerakhirBaru = $berakhirSaatIni->addDays($paket->durasi_hari);
        } else {
            $member->tanggal_mulai = $today;
            $tanggalBerakhirBaru = $today->copy()->addDays($paket->durasi_hari);
        }

        $member->paket_id = $paket->id;
        $member->tanggal_berakhir = $tanggalBerakhirBaru;
        $member->status = 'aktif';
        $member->pengingat_h3_dikirim_pada = null;
        $member->save();

        if ($wasExpired) {
            $this->notifyAdmins(
                judul: 'Member Kembali Aktif!',
                pesan: "Member {$member->nama_lengkap} ({$member->username}) telah memperpanjang paket {$paket->nama_paket} dan otomatis kembali ke daftar Member Aktif (berlaku s.d. {$tanggalBerakhirBaru->translatedFormat('d M Y')}).",
                kategori: 'member_aktif_kembali',
                url: route('admin.member.index'),
            );
        }

        return $member;
    }

    public function periksaSemuaMember(): array
    {
        $today = Carbon::today();
        $kedaluwarsaCount = 0;
        $pengingatCount = 0;

        $members = Member::all();

        foreach ($members as $member) {
            $end = $member->tanggal_berakhir->copy()->startOfDay();

            if ($end->lt($today)) {
                if ($member->status !== 'kedaluwarsa') {
                    $member->update(['status' => 'kedaluwarsa']);
                    $kedaluwarsaCount++;

                    $this->notifyAdmins(
                        judul: 'Member Kedaluwarsa (Expired)!',
                        pesan: "Masa aktif member {$member->nama_lengkap} ({$member->username}) telah habis pada {$end->translatedFormat('d M Y')} dan dipindahkan ke daftar Member Expired.",
                        kategori: 'member_expired',
                        url: route('admin.member.index', ['tab' => 'expired']),
                    );

                    $this->sendMemberExpiryChannels($member, 0, true);
                }

                continue;
            }

            $sisaHari = (int) $today->diffInDays($end);

            if ($sisaHari <= 3 && $sisaHari > 0 && $member->pengingat_h3_dikirim_pada === null) {
                $member->notify(new GymNotification(
                    judul: 'Masa Aktif Hampir Habis!',
                    pesan: "Masa aktif keanggotaan Lifeup Fitness Anda tersisa {$sisaHari} hari (berakhir {$end->translatedFormat('d M Y')}). Segera perpanjang melalui menu Paket Gym.",
                    kategori: 'masa_aktif',
                    url: route('member.paket.index'),
                ));

                $this->notifyAdmins(
                    judul: 'Masa Aktif Member Hampir Habis!',
                    pesan: "Member {$member->nama_lengkap} ({$member->username}) tersisa {$sisaHari} hari lagi (berakhir {$end->translatedFormat('d M Y')}).",
                    kategori: 'member_hampir_habis',
                    url: route('admin.member.index', ['tab' => 'hampir_habis']),
                );

                $this->sendMemberExpiryChannels($member, $sisaHari, false);

                $member->update(['pengingat_h3_dikirim_pada' => $today]);
                $pengingatCount++;
            }
        }

        return [
            'kedaluwarsa' => $kedaluwarsaCount,
            'pengingat_h3' => $pengingatCount,
        ];
    }

    public function periksaMemberTunggal(Member $member): void
    {
        $today = Carbon::today();
        $end = $member->tanggal_berakhir->copy()->startOfDay();

        if ($end->lt($today)) {
            if ($member->status !== 'kedaluwarsa') {
                $member->update(['status' => 'kedaluwarsa']);
                $this->notifyAdmins(
                    judul: 'Member Kedaluwarsa (Expired)!',
                    pesan: "Masa aktif member {$member->nama_lengkap} ({$member->username}) telah habis pada {$end->translatedFormat('d M Y')} dan dipindahkan ke daftar Member Expired.",
                    kategori: 'member_expired',
                    url: route('admin.member.index', ['tab' => 'expired']),
                );

                $this->sendMemberExpiryChannels($member, 0, true);
            }

            return;
        }

        $sisaHari = (int) $today->diffInDays($end);

        if ($sisaHari <= 3 && $sisaHari > 0 && $member->pengingat_h3_dikirim_pada === null) {
            $member->notify(new GymNotification(
                judul: 'Masa Aktif Hampir Habis!',
                pesan: "Masa aktif keanggotaan Anda tinggal {$sisaHari} hari lagi (berakhir {$end->translatedFormat('d M Y')}). Yuk perpanjang sekarang!",
                kategori: 'masa_aktif',
                url: route('member.paket.index'),
            ));

            $this->notifyAdmins(
                judul: 'Masa Aktif Member Hampir Habis!',
                pesan: "Member {$member->nama_lengkap} ({$member->username}) tersisa {$sisaHari} hari lagi (berakhir {$end->translatedFormat('d M Y')}).",
                kategori: 'member_hampir_habis',
                url: route('admin.member.index', ['tab' => 'hampir_habis']),
            );

            $this->sendMemberExpiryChannels($member, $sisaHari, false);

            $member->update(['pengingat_h3_dikirim_pada' => $today]);
        }
    }

    private function sendMemberExpiryChannels(Member $member, int $sisaHari, bool $isExpired): void
    {
        $endText = $member->tanggal_berakhir?->translatedFormat('d M Y') ?? '-';
        $waTitle = $isExpired ? 'Masa Aktif Keanggotaan Habis' : "Pengingat Masa Aktif (H-{$sisaHari})";
        $waMsg = $isExpired
            ? "Halo {$member->nama_lengkap} ({$member->username}), masa aktif keanggotaan Lifeup Fitness Anda telah habis pada {$endText}. Silakan perpanjang paket melalui QRIS di dashboard member agar aktif kembali."
            : "Halo {$member->nama_lengkap} ({$member->username}), masa aktif keanggotaan Lifeup Fitness Anda tersisa {$sisaHari} hari lagi (berakhir {$endText}). Segera perpanjang melalui menu Paket Gym!";

        try {
            app(WhatsAppService::class)->send($member->no_hp, $waTitle, $waMsg);
        } catch (Throwable $e) {
            Log::warning('Gagal kirim pengingat WA: '.$e->getMessage(), ['member' => $member->username]);
        }

        if (! empty($member->email)) {
            try {
                Mail::to($member->email)->send(new PengingatMasaAktifMail($member, $sisaHari, $isExpired));
            } catch (Throwable $e) {
                Log::warning('Gagal kirim email pengingat masa aktif: '.$e->getMessage(), [
                    'member' => $member->username,
                    'email' => $member->email,
                ]);
            }
        }
    }

    private function notifyAdmins(string $judul, string $pesan, string $kategori, string $url): void
    {
        foreach (Admin::all() as $admin) {
            $admin->notify(new GymNotification(
                judul: $judul,
                pesan: $pesan,
                kategori: $kategori,
                url: $url,
            ));
        }
    }
}
