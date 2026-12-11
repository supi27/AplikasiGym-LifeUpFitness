<?php

namespace App\Http\Controllers;

use App\Models\ForumKelasPesan;
use App\Models\JadwalKelas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumKelasController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        ForumKelasPesan::jalankanPembersihanOtomatis();

        $query = JadwalKelas::with(['trainer'])
            ->withCount(['peserta', 'forumPesan']);

        if ($user->isTrainer()) {
            $query->where('trainer_id', $user->id);
        }

        $kelasList = $query->orderBy('nama_kelas')->get();

        if ($user->isMember()) {
            $kelasList = $kelasList->filter(function (JadwalKelas $jadwal) use ($user) {
                return $jadwal->statusMember($user->id)['forum_access'] !== 'none';
            })->values();
        }

        return view('shared.forum-kelas-index', compact('kelasList'));
    }

    public function show(Request $request, JadwalKelas $jadwal): View
    {
        $user = $request->user();
        ForumKelasPesan::jalankanPembersihanOtomatis();
        $access = $this->resolveAccess($user, $jadwal);

        $jadwal->load(['trainer']);
        $pesertaSesi = $jadwal->peserta()
            ->with('member')
            ->whereDate('tanggal_sesi', $access['tanggal_sesi'])
            ->get();
        $jadwal->setRelation('peserta', $pesertaSesi);

        $messages = ForumKelasPesan::where('jadwal_id', $jadwal->id)
            ->when($access['mode'] === 'read_only', fn ($q) => $q->where(function ($sub) use ($access) {
                $sub->whereDate('tanggal_sesi', $access['tanggal_sesi'])->orWhereNull('tanggal_sesi');
            }))
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->map(fn ($m) => $this->formatMessage($m, $user));

        return view('shared.forum-kelas-show', [
            'jadwal' => $jadwal,
            'initialMessages' => $messages,
            'currentRole' => $user->role,
            'currentId' => $user->id,
            'canPost' => $access['mode'] === 'write',
            'readOnlyUntil' => $access['read_only_until'],
            'sesiTanggal' => $access['tanggal_sesi'],
        ]);
    }

    public function messages(Request $request, JadwalKelas $jadwal): JsonResponse
    {
        $user = $request->user();
        $access = $this->resolveAccess($user, $jadwal);

        $afterId = (int) $request->query('after_id', 0);

        $rows = ForumKelasPesan::where('jadwal_id', $jadwal->id)
            ->when($access['mode'] === 'read_only', fn ($q) => $q->where(function ($sub) use ($access) {
                $sub->whereDate('tanggal_sesi', $access['tanggal_sesi'])->orWhereNull('tanggal_sesi');
            }))
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn ($m) => $this->formatMessage($m, $user));

        return response()->json([
            'ok' => true,
            'messages' => $rows,
        ]);
    }

    public function store(Request $request, JadwalKelas $jadwal): JsonResponse
    {
        $user = $request->user();
        $access = $this->resolveAccess($user, $jadwal);

        if ($access['mode'] !== 'write') {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi kelas telah berakhir. Forum dalam mode baca saja (read-only 24 jam).',
            ], 403);
        }

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $msg = ForumKelasPesan::create([
            'jadwal_id' => $jadwal->id,
            'tanggal_sesi' => $access['tanggal_sesi'],
            'pengirim_role' => $user->role,
            'pengirim_id' => $user->id,
            'nama_pengirim' => $user->nama_lengkap,
            'username_pengirim' => $user->username,
            'pesan' => trim($validated['pesan']),
        ]);

        return response()->json([
            'ok' => true,
            'message' => $this->formatMessage($msg, $user),
        ], 201);
    }

    public function destroy(Request $request, JadwalKelas $jadwal, ForumKelasPesan $pesan): JsonResponse
    {
        $user = $request->user();
        $this->resolveAccess($user, $jadwal);
        abort_unless($pesan->jadwal_id === $jadwal->id, 404);

        $isOwner = $pesan->pengirim_role === $user->role && (int) $pesan->pengirim_id === (int) $user->id;
        abort_unless($user->isAdmin() || $isOwner, 403);

        $pesan->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * @return array{mode: string, tanggal_sesi: string, read_only_until: ?\Carbon\Carbon}
     */
    private function resolveAccess(object $user, JadwalKelas $jadwal): array
    {
        if ($user->isAdmin()) {
            return [
                'mode' => 'write',
                'tanggal_sesi' => $jadwal->sesiAktifTanggal()->toDateString(),
                'read_only_until' => null,
            ];
        }

        if ($user->isTrainer() && (int) $jadwal->trainer_id === (int) $user->id) {
            return [
                'mode' => 'write',
                'tanggal_sesi' => $jadwal->sesiAktifTanggal()->toDateString(),
                'read_only_until' => null,
            ];
        }

        if ($user->isMember()) {
            $status = $jadwal->statusMember($user->id);
            if ($status['forum_access'] !== 'none' && $status['forum_tanggal']) {
                return [
                    'mode' => $status['forum_access'],
                    'tanggal_sesi' => $status['forum_tanggal'],
                    'read_only_until' => $status['read_only_until'],
                ];
            }
        }

        abort(403, 'Forum kelas hanya tersedia untuk Trainer pengampu dan Member yang terdaftar pada sesi aktif (serta mode baca 24 jam setelah kelas berakhir).');
    }

    private function formatMessage(ForumKelasPesan $m, object $user): array
    {
        $isMe = $m->pengirim_role === $user->role && (int) $m->pengirim_id === (int) $user->id;

        return [
            'id' => $m->id,
            'role' => $m->pengirim_role,
            'nama' => $m->nama_pengirim,
            'username' => $m->username_pengirim,
            'pesan' => $m->pesan,
            'waktu' => $m->created_at->timezone('Asia/Makassar')->format('d M, H:i').' WITA',
            'is_me' => $isMe,
            'can_delete' => $isMe || $user->isAdmin(),
        ];
    }
}
