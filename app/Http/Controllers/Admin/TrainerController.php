<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TentangKami;
use App\Models\Trainer;
use App\Services\UsernameGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TrainerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['username', 'nama_lengkap', 'tarif_sesi', 'created_at'], true)
            ? (string) $request->query('sort')
            : 'username';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $trainers = Trainer::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('username', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%")
                        ->orWhere('spesialisasi', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $dir)
            ->get();

        return view('admin.trainer.index', compact('trainers', 'search', 'sort', 'dir'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', 'unique:trainers,email'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'tarif_sesi' => ['required', 'numeric', 'min:0'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $username = UsernameGenerator::generate('trainer');

        Trainer::create([
            'username' => $username,
            'password' => $validated['password'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'no_hp' => $validated['no_hp'],
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'spesialisasi' => $validated['spesialisasi'],
            'tarif_sesi' => $validated['tarif_sesi'],
        ]);

        return back()->with('success', "Trainer berhasil ditambahkan dengan ID: {$username}.");
    }

    public function update(Request $request, Trainer $trainer): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', "unique:trainers,email,{$trainer->id}"],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'tarif_sesi' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['email'] = ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null;
        $trainer->update($validated);

        return back()->with('success', 'Data trainer berhasil diperbarui.');
    }

    public function destroy(Trainer $trainer): RedirectResponse
    {
        $trainer->delete();

        return back()->with('success', 'Data trainer berhasil dihapus.');
    }

    public function cetakPdf(): Response
    {
        $trainers = Trainer::orderBy('username')->get();
        $tentangKami = TentangKami::first();

        return Pdf::loadView('pdf.data-trainer', compact('trainers', 'tentangKami'))
            ->setPaper('a4', 'landscape')
            ->stream('Data-Trainer-Lifeup-Fitness.pdf');
    }
}
