<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Aspirasi;
use App\Notifications\GymNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class AspirasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $aspirasis = Aspirasi::where('pengirim_role', $user->role)
            ->where('pengirim_id', $user->id)
            ->latest()
            ->get();

        return view('shared.aspirasi', compact('aspirasis'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'kategori' => ['required', 'in:kritik,saran,pengaduan'],
            'subjek' => ['required', 'string', 'min:3', 'max:150'],
            'isi' => ['required', 'string', 'min:5'],
            'is_anonymous' => ['nullable', 'boolean'],
        ], [
            'kategori.required' => 'Pilih kategori kritik, saran, atau pengaduan.',
            'subjek.required' => 'Subjek wajib diisi.',
            'isi.required' => 'Isi pesan wajib diisi.',
        ]);

        $isAnon = $request->boolean('is_anonymous');

        $aspirasi = Aspirasi::create([
            'pengirim_role' => $user->role,
            'pengirim_id' => $user->id,
            'nama_pengirim' => $user->nama_lengkap,
            'username_pengirim' => $user->username,
            'is_anonymous' => $isAnon,
            'kategori' => $validated['kategori'],
            'subjek' => $validated['subjek'],
            'isi' => $validated['isi'],
            'status' => 'baru',
        ]);

        $pengirimLabel = $isAnon ? 'Anonim' : "{$user->nama_lengkap} ({$user->username})";

        Notification::send(Admin::all(), new GymNotification(
            judul: "{$aspirasi->kategori_label} Baru: {$aspirasi->subjek}",
            pesan: "Dari {$pengirimLabel}: ".str($aspirasi->isi)->limit(100)->toString(),
            kategori: 'aspirasi',
            url: route('admin.aspirasi.index'),
        ));

        return back()->with('success', "{$aspirasi->kategori_label} Anda berhasil dikirim ke Admin!");
    }
}
