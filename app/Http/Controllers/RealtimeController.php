<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Aspirasi;
use App\Models\AspirasiPesan;
use App\Models\ChatTrainerPesan;
use App\Models\JadwalKelas;
use App\Models\Member;
use App\Models\Paket;
use App\Models\PengajuanSesi;
use App\Models\Pengumuman;
use App\Models\TentangKami;
use App\Models\Trainer;
use App\Models\Transaksi;
use App\Notifications\GymNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RealtimeController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        $unreadNotifications = $user->unreadNotifications()
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'judul' => $n->data['judul'] ?? 'Pemberitahuan',
                'pesan' => $n->data['pesan'] ?? '',
                'kategori' => $n->data['kategori'] ?? 'umum',
                'url' => GymNotification::resolveUrlForUser($user, $n->data['url'] ?? null, $n->data['kategori'] ?? 'umum'),
                'created_at' => $n->created_at->diffForHumans(),
            ]);

        $unreadCount = $user->unreadNotifications()->count();
        $activeAnnouncements = Pengumuman::where('status', 'aktif')
            ->whereDate('tanggal_berakhir', '>=', today());
        $activeAnnouncementsCount = $activeAnnouncements->count();

        $payload = [
            'unread_count' => $unreadCount,
            'notifications' => $unreadNotifications,
            'active_announcements_count' => $activeAnnouncementsCount,
            'pending_pengajuan_count' => 0,
            'menunggu_bayar_sesi' => 0,
            'aspirasi_baru_count' => 0,
            'unread_chat_pt_count' => 0,
            'unread_aspirasi_chat_count' => 0,
            'timestamp' => now()->toIso8601String(),
        ];

        // Pantau seluruh perubahan teks & data di web (Tentang Kami, Pengumuman, Paket, Jadwal, dll.)
        $hashParts = [
            $unreadCount,
            $unreadNotifications->first()['id'] ?? '',
            Pengumuman::count(),
            (string) Pengumuman::max('updated_at'),
            (string) TentangKami::max('updated_at'),
            Paket::count(),
            (string) Paket::max('updated_at'),
            JadwalKelas::count(),
            (string) JadwalKelas::max('updated_at'),
            (string) $user->fresh()?->updated_at,
        ];

        if ($user->isAdmin()) {
            $aspirasiBaru = Aspirasi::where('status', 'baru')->count();
            $unreadAspirasiChat = AspirasiPesan::where('pengirim_role', '!=', 'admin')
                ->whereNull('dibaca_pada')
                ->count();
            $payload['aspirasi_baru_count'] = $aspirasiBaru;
            $payload['unread_aspirasi_chat_count'] = $unreadAspirasiChat;
            $hashParts[] = $aspirasiBaru;
            $hashParts[] = Aspirasi::count();
            $hashParts[] = (string) Aspirasi::max('updated_at');
            $hashParts[] = PengajuanSesi::count();
            $hashParts[] = (string) PengajuanSesi::max('updated_at');
            $hashParts[] = Transaksi::count();
            $hashParts[] = (string) Transaksi::max('updated_at');
            $hashParts[] = Member::count();
            $hashParts[] = (string) Member::max('updated_at');
            $hashParts[] = Trainer::count();
            $hashParts[] = (string) Trainer::max('updated_at');
            $hashParts[] = Admin::count();
            $hashParts[] = (string) Admin::max('updated_at');
        }

        if ($user->isTrainer()) {
            $pendingCount = PengajuanSesi::where('trainer_id', $user->id)
                ->where('status', 'menunggu_konfirmasi')
                ->count();
            $payload['pending_pengajuan_count'] = $pendingCount;
            $payload['unread_chat_pt_count'] = ChatTrainerPesan::where('trainer_id', $user->id)
                ->where('pengirim_role', 'member')
                ->whereNull('dibaca_pada')
                ->count();
            $myAspirasiIds = Aspirasi::where('pengirim_role', 'trainer')->where('pengirim_id', $user->id)->pluck('id');
            $payload['unread_aspirasi_chat_count'] = $myAspirasiIds->isEmpty()
                ? 0
                : AspirasiPesan::whereIn('aspirasi_id', $myAspirasiIds)->where('pengirim_role', 'admin')->whereNull('dibaca_pada')->count();
            $hashParts[] = $pendingCount;
            $hashParts[] = (string) PengajuanSesi::where('trainer_id', $user->id)->max('updated_at');
            $hashParts[] = Member::count();
            $hashParts[] = (string) Member::max('updated_at');
            $hashParts[] = (string) Aspirasi::where('pengirim_role', 'trainer')->where('pengirim_id', $user->id)->max('updated_at');
        }

        if ($user->isMember()) {
            $member = $user->fresh();
            $menungguBayar = PengajuanSesi::where('member_id', $member->id)
                ->whereIn('status', ['menunggu_pembayaran', 'pending'])
                ->count();
            $payload['sisa_hari'] = $member->sisa_hari;
            $payload['status_member'] = $member->status;
            $payload['menunggu_bayar_sesi'] = $menungguBayar;
            $payload['unread_chat_pt_count'] = ChatTrainerPesan::where('member_id', $member->id)
                ->where('pengirim_role', 'trainer')
                ->whereNull('dibaca_pada')
                ->count();
            $myAspirasiIds = Aspirasi::where('pengirim_role', 'member')->where('pengirim_id', $member->id)->pluck('id');
            $payload['unread_aspirasi_chat_count'] = $myAspirasiIds->isEmpty()
                ? 0
                : AspirasiPesan::whereIn('aspirasi_id', $myAspirasiIds)->where('pengirim_role', 'admin')->whereNull('dibaca_pada')->count();
            $hashParts[] = $member->sisa_hari;
            $hashParts[] = $menungguBayar;
            $hashParts[] = (string) PengajuanSesi::where('member_id', $member->id)->max('updated_at');
            $hashParts[] = (string) Transaksi::where('member_id', $member->id)->max('updated_at');
            $hashParts[] = Trainer::count();
            $hashParts[] = (string) Trainer::max('updated_at');
            $hashParts[] = (string) Aspirasi::where('pengirim_role', 'member')->where('pengirim_id', $member->id)->max('updated_at');
        }

        $payload['state_hash'] = md5(implode('|', $hashParts));

        return response()->json($payload);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }
}
