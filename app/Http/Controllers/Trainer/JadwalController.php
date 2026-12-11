<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\JadwalKelas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $trainer = $request->user();

        $jadwals = JadwalKelas::withCount('peserta')
            ->where('trainer_id', $trainer->id)
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->get();

        return view('trainer.jadwal.index', compact('jadwals', 'trainer'));
    }
}
