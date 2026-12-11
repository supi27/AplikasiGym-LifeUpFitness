<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalKelas;
use App\Models\Paket;
use App\Models\TentangKami;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaketController extends Controller
{
    public function index(): View
    {
        $pakets = Paket::with(['jadwalKelas' => function ($query) {
            $query->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
                ->orderBy('jam_mulai');
        }])->orderBy('harga')->get();

        $semuaKelas = JadwalKelas::with('trainer')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
            ->orderBy('jam_mulai')
            ->get();

        return view('admin.paket.index', compact('pakets', 'semuaKelas'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_paket' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:1000'],
            'durasi_hari' => ['required', 'integer', 'min:1', 'max:3650'],
            'deskripsi' => ['nullable', 'string'],
            'aktif' => ['nullable', 'boolean'],
            'jadwal_kelas_ids' => ['nullable', 'array'],
            'jadwal_kelas_ids.*' => ['integer', 'exists:jadwal_kelas,id'],
        ]);

        $paket = Paket::create([
            'nama_paket' => $validated['nama_paket'],
            'harga' => $validated['harga'],
            'durasi_hari' => $validated['durasi_hari'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        $paket->jadwalKelas()->sync($validated['jadwal_kelas_ids'] ?? []);

        return back()->with('success', 'Kategori paket berhasil ditambahkan.');
    }

    public function update(Request $request, Paket $paket): RedirectResponse
    {
        $validated = $request->validate([
            'nama_paket' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:1000'],
            'durasi_hari' => ['required', 'integer', 'min:1', 'max:3650'],
            'deskripsi' => ['nullable', 'string'],
            'aktif' => ['nullable', 'boolean'],
            'jadwal_kelas_ids' => ['nullable', 'array'],
            'jadwal_kelas_ids.*' => ['integer', 'exists:jadwal_kelas,id'],
        ]);

        $paket->update([
            'nama_paket' => $validated['nama_paket'],
            'harga' => $validated['harga'],
            'durasi_hari' => $validated['durasi_hari'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        $paket->jadwalKelas()->sync($validated['jadwal_kelas_ids'] ?? []);

        return back()->with('success', 'Kategori paket berhasil diperbarui.');
    }

    public function destroy(Paket $paket): RedirectResponse
    {
        $paket->delete();

        return back()->with('success', 'Kategori paket berhasil dihapus.');
    }

    public function cetakPdf(): Response
    {
        $pakets = Paket::with(['jadwalKelas' => function ($query) {
            $query->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')")
                ->orderBy('jam_mulai');
        }])->orderBy('harga')->get();
        $tentangKami = TentangKami::first();

        return Pdf::loadView('pdf.kategori-paket', compact('pakets', 'tentangKami'))
            ->setPaper('a4', 'portrait')
            ->stream('Kategori-Paket-Lifeup-Fitness.pdf');
    }
}
