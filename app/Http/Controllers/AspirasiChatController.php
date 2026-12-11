<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use App\Models\AspirasiPesan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AspirasiChatController extends Controller
{
    public function show(Request $request, Aspirasi $aspirasi): View
    {
        $user = $request->user();
        $this->authorizeAccess($user, $aspirasi);

        AspirasiPesan::where('aspirasi_id', $aspirasi->id)
            ->where('pengirim_role', '!=', $user->role)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        $initialMessages = AspirasiPesan::where('aspirasi_id', $aspirasi->id)
            ->orderBy('id')
            ->limit(200)
            ->get()
            ->map(fn ($m) => $this->formatMessage($m, $user));

        $backUrl = $user->isAdmin()
            ? route('admin.aspirasi.index')
            : route($user->role.'.aspirasi.index');

        return view('shared.aspirasi-chat', [
            'aspirasi' => $aspirasi,
            'initialMessages' => $initialMessages,
            'isClosed' => $aspirasi->sesi_selesai_pada !== null,
            'backUrl' => $backUrl,
        ]);
    }

    public function messages(Request $request, Aspirasi $aspirasi): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAccess($user, $aspirasi);

        AspirasiPesan::where('aspirasi_id', $aspirasi->id)
            ->where('pengirim_role', '!=', $user->role)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        $afterId = (int) $request->query('after_id', 0);

        $rows = AspirasiPesan::where('aspirasi_id', $aspirasi->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn ($m) => $this->formatMessage($m, $user));

        return response()->json([
            'ok' => true,
            'is_closed' => $aspirasi->fresh()->sesi_selesai_pada !== null,
            'messages' => $rows,
        ]);
    }

    public function store(Request $request, Aspirasi $aspirasi): JsonResponse
    {
        $user = $request->user();
        $this->authorizeAccess($user, $aspirasi);

        if ($aspirasi->sesi_selesai_pada !== null) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi chat pengaduan ini telah diakhiri oleh Admin.',
            ], 422);
        }

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $displayName = $user->isAdmin()
            ? 'Admin ('.$user->nama_lengkap.')'
            : ($aspirasi->is_anonymous ? 'Pengirim Anonim' : $user->nama_lengkap);

        $msg = AspirasiPesan::create([
            'aspirasi_id' => $aspirasi->id,
            'pengirim_role' => $user->role,
            'pengirim_id' => $user->id,
            'nama_pengirim' => $displayName,
            'pesan' => trim($validated['pesan']),
        ]);

        if ($user->isAdmin() && $aspirasi->status === 'baru') {
            $aspirasi->update(['status' => 'dibaca']);
        }

        return response()->json([
            'ok' => true,
            'message' => $this->formatMessage($msg, $user),
        ], 201);
    }

    public function akhiri(Request $request, Aspirasi $aspirasi): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $aspirasi->update([
            'status' => 'ditindaklanjuti',
            'ditanggapi_pada' => $aspirasi->ditanggapi_pada ?? now(),
            'sesi_selesai_pada' => now(),
        ]);

        return redirect()->route('aspirasi.chat.show', $aspirasi)
            ->with('success', 'Sesi chat pengaduan telah diakhiri dan status ditandai Ditindaklanjuti.');
    }

    private function authorizeAccess(object $user, Aspirasi $aspirasi): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $isSender = $aspirasi->pengirim_role === $user->role && (int) $aspirasi->pengirim_id === (int) $user->id;
        abort_unless($isSender, 403, 'Anda tidak memiliki izin untuk membuka chat pengaduan ini.');
    }

    private function formatMessage(AspirasiPesan $m, object $user): array
    {
        return [
            'id' => $m->id,
            'role' => $m->pengirim_role,
            'nama' => $m->nama_pengirim,
            'pesan' => $m->pesan,
            'waktu' => $m->created_at->timezone('Asia/Makassar')->format('d M, H:i').' WITA',
            'is_me' => $m->pengirim_role === $user->role && (int) $m->pengirim_id === (int) $user->id,
        ];
    }
}
