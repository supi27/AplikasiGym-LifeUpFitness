<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKelas;
use App\Models\TentangKami;
use App\Models\Trainer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class JadwalKelasController extends Controller
{
    public function index(): View
    {
        $jadwals = JadwalKelas::with('trainer')->withCount('peserta')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->get();

        $trainers = Trainer::orderBy('nama_lengkap')->get();

        return view('admin.jadwal.index', compact('jadwals', 'trainers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:100'],
            'trainer_id' => ['required', 'exists:trainers,id'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'tanggal' => ['nullable', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:500'],
            'biaya' => ['required', 'numeric', 'min:0'],
        ]);

        if (! empty($validated['tanggal'])) {
            $validated['hari'] = JadwalKelas::namaHariDariTanggal($validated['tanggal']);
        } else {
            $validated['tanggal'] = null;
        }

        JadwalKelas::create($validated);

        return back()->with('success', 'Jadwal kelas berhasil ditambahkan.');
    }

    public function update(Request $request, JadwalKelas $jadwal): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:100'],
            'trainer_id' => ['required', 'exists:trainers,id'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'tanggal' => ['nullable', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:500'],
            'biaya' => ['required', 'numeric', 'min:0'],
        ]);

        if (! empty($validated['tanggal'])) {
            $validated['hari'] = JadwalKelas::namaHariDariTanggal($validated['tanggal']);
        } else {
            $validated['tanggal'] = null;
        }

        $jadwal->update($validated);

        return back()->with('success', 'Jadwal kelas berhasil diperbarui.');
    }

    public function destroy(JadwalKelas $jadwal): RedirectResponse
    {
        $jadwal->delete();

        return back()->with('success', 'Jadwal kelas berhasil dihapus.');
    }

    public function cetakPdf(): Response
    {
        $jadwals = JadwalKelas::with('trainer')->withCount('peserta')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->get();
        $tentangKami = TentangKami::first();

        return Pdf::loadView('pdf.jadwal-kelas', compact('jadwals', 'tentangKami'))
            ->setPaper('a4', 'landscape')
            ->stream('Jadwal-Kelas-Lifeup-Fitness.pdf');
    }
}
