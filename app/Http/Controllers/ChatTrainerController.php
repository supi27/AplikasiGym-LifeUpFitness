<?php

namespace App\Http\Controllers;

use App\Models\ChatTrainerPesan;
use App\Models\Member;
use App\Models\PengajuanSesi;
use App\Models\ProgressBeratBadan;
use App\Models\Trainer;
use App\Models\WorkoutLog;
use App\Notifications\GymNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatTrainerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isMember() || $user->isTrainer(), 403);

        ChatTrainerPesan::jalankanPembersihanOtomatis();

        $partnerParam = (int) $request->query('partner', 0);

        if ($user->isMember()) {
            $trainerIds = PengajuanSesi::where('member_id', $user->id)
                ->whereIn('status', ['sukses', 'selesai'])
                ->distinct()
                ->pluck('trainer_id');

            $partners = Trainer::whereIn('id', $trainerIds)
                ->orderBy('nama_lengkap')
                ->get()
                ->map(function (Trainer $trainer) use ($user) {
                    $lastMsg = ChatTrainerPesan::where('member_id', $user->id)
                        ->where('trainer_id', $trainer->id)
                        ->latest('id')
                        ->first();
                    $unread = ChatTrainerPesan::where('member_id', $user->id)
                        ->where('trainer_id', $trainer->id)
                        ->where('pengirim_role', 'trainer')
                        ->whereNull('dibaca_pada')
                        ->count();
                    $activeSessions = PengajuanSesi::where('member_id', $user->id)
                        ->where('trainer_id', $trainer->id)
                        ->where('status', 'sukses')
                        ->sum('jumlah_sesi');

                    return [
                        'id' => $trainer->id,
                        'nama' => $trainer->nama_lengkap,
                        'username' => $trainer->username,
                        'subtitle' => $trainer->spesialisasi ?: 'Personal Trainer',
                        'foto' => $trainer->foto_profil_url,
                        'last_pesan' => $lastMsg?->pesan,
                        'last_waktu' => $lastMsg?->created_at?->diffForHumans(),
                        'unread' => $unread,
                        'is_active' => $activeSessions > 0,
                        'active_sessions' => (int) $activeSessions,
                    ];
                })->values();
        } else {
            $memberIds = PengajuanSesi::where('trainer_id', $user->id)
                ->whereIn('status', ['sukses', 'selesai'])
                ->distinct()
                ->pluck('member_id');

            $partners = Member::whereIn('id', $memberIds)
                ->orderBy('nama_lengkap')
                ->get()
                ->map(function (Member $member) use ($user) {
                    $lastMsg = ChatTrainerPesan::where('member_id', $member->id)
                        ->where('trainer_id', $user->id)
                        ->latest('id')
                        ->first();
                    $unread = ChatTrainerPesan::where('member_id', $member->id)
                        ->where('trainer_id', $user->id)
                        ->where('pengirim_role', 'member')
                        ->whereNull('dibaca_pada')
                        ->count();
                    $latestWeight = ProgressBeratBadan::where('member_id', $member->id)->latest('tanggal')->latest('id')->first();
                    $prCount = WorkoutLog::where('member_id', $member->id)->where('is_pr', true)->count();
                    $activeSessions = PengajuanSesi::where('member_id', $member->id)
                        ->where('trainer_id', $user->id)
                        ->where('status', 'sukses')
                        ->sum('jumlah_sesi');

                    return [
                        'id' => $member->id,
                        'nama' => $member->nama_lengkap,
                        'username' => $member->username,
                        'subtitle' => $latestWeight
                            ? 'BB: '.number_format((float) $latestWeight->berat_kg, 1, ',', '.')." kg • {$prCount} PR"
                            : "Member PT • {$prCount} PR",
                        'foto' => $member->foto_profil_url,
                        'last_pesan' => $lastMsg?->pesan,
                        'last_waktu' => $lastMsg?->created_at?->diffForHumans(),
                        'unread' => $unread,
                        'is_active' => $activeSessions > 0,
                        'active_sessions' => (int) $activeSessions,
                    ];
                })->values();
        }

        $activePartner = $partners->firstWhere('id', $partnerParam) ?? $partners->first();
        $initialMessages = collect();

        if ($activePartner) {
            [$memberId, $trainerId] = $this->resolvePair($user, $activePartner['id']);

            ChatTrainerPesan::where('member_id', $memberId)
                ->where('trainer_id', $trainerId)
                ->where('pengirim_role', '!=', $user->role)
                ->whereNull('dibaca_pada')
                ->update(['dibaca_pada' => now()]);

            $initialMessages = ChatTrainerPesan::where('member_id', $memberId)
                ->where('trainer_id', $trainerId)
                ->orderBy('id')
                ->limit(200)
                ->get()
                ->map(fn ($m) => $this->formatMessage($m, $user));
        }

        return view('shared.chat-trainer', [
            'partners' => $partners,
            'activePartner' => $activePartner,
            'initialMessages' => $initialMessages,
        ]);
    }

    public function messages(Request $request, int $partnerId): JsonResponse
    {
        $user = $request->user();
        [$memberId, $trainerId] = $this->resolveAndAuthorizePair($user, $partnerId, allowFinished: true);

        ChatTrainerPesan::where('member_id', $memberId)
            ->where('trainer_id', $trainerId)
            ->where('pengirim_role', '!=', $user->role)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        $afterId = (int) $request->query('after_id', 0);

        $rows = ChatTrainerPesan::where('member_id', $memberId)
            ->where('trainer_id', $trainerId)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn ($m) => $this->formatMessage($m, $user));

        $isActive = PengajuanSesi::where('member_id', $memberId)
            ->where('trainer_id', $trainerId)
            ->where('status', 'sukses')
            ->exists();

        return response()->json([
            'ok' => true,
            'is_active' => $isActive,
            'messages' => $rows,
        ]);
    }

    public function store(Request $request, int $partnerId): JsonResponse
    {
        $user = $request->user();
        [$memberId, $trainerId] = $this->resolveAndAuthorizePair($user, $partnerId, allowFinished: false);

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $msg = ChatTrainerPesan::create([
            'member_id' => $memberId,
            'trainer_id' => $trainerId,
            'pengirim_role' => $user->role,
            'pengirim_id' => $user->id,
            'pesan' => trim($validated['pesan']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => $this->formatMessage($msg, $user),
        ], 201);
    }

    public function akhiriSesi(Request $request, int $partnerId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isTrainer(), 403);

        $updated = PengajuanSesi::where('member_id', $partnerId)
            ->where('trainer_id', $user->id)
            ->where('status', 'sukses')
            ->update([
                'status' => 'selesai',
                'sesi_selesai_pada' => now(),
            ]);

        if ($updated === 0) {
            return back()->withErrors(['sesi' => 'Tidak ada sesi PT aktif yang perlu diakhiri untuk member ini.']);
        }

        $member = Member::find($partnerId);
        if ($member) {
            $member->notify(new GymNotification(
                judul: 'Sesi Personal Trainer Selesai!',
                pesan: "Trainer {$user->nama_lengkap} telah mengakhiri sesi PT Anda. Terima kasih telah berlatih bersama Lifeup Fitness!",
                kategori: 'sesi_trainer',
                url: route('member.trainer.index'),
            ));
        }

        return redirect()->route('chat.trainer.index', ['partner' => $partnerId])
            ->with('success', 'Sesi PT bersama member telah diakhiri.');
    }

    private function resolvePair(object $user, int $partnerId): array
    {
        return $user->isMember()
            ? [(int) $user->id, $partnerId]
            : [$partnerId, (int) $user->id];
    }

    private function resolveAndAuthorizePair(object $user, int $partnerId, bool $allowFinished = false): array
    {
        abort_unless($user->isMember() || $user->isTrainer(), 403);
        [$memberId, $trainerId] = $this->resolvePair($user, $partnerId);

        $statuses = $allowFinished ? ['sukses', 'selesai'] : ['sukses'];
        $hasPt = PengajuanSesi::where('member_id', $memberId)
            ->where('trainer_id', $trainerId)
            ->whereIn('status', $statuses)
            ->exists();

        abort_unless($hasPt, 403, 'Chat konsultasi privat hanya tersedia bagi Member dan Trainer yang memiliki sesi PT aktif.');

        return [$memberId, $trainerId];
    }

    private function formatMessage(ChatTrainerPesan $m, object $user): array
    {
        return [
            'id' => $m->id,
            'role' => $m->pengirim_role,
            'pesan' => $m->pesan,
            'waktu' => $m->created_at->timezone('Asia/Makassar')->format('d M, H:i').' WITA',
            'is_me' => $m->pengirim_role === $user->role && (int) $m->pengirim_id === (int) $user->id,
        ];
    }
}
