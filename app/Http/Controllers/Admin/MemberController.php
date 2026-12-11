<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Paket;
use App\Models\TentangKami;
use App\Notifications\GymNotification;
use App\Services\MasaAktifService;
use App\Services\UsernameGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request, MasaAktifService $masaAktifService): View
    {
        // Sinkronisasi otomatis: pindahkan member expired & kirim notif H-3/expired ke Admin
        $masaAktifService->periksaSemuaMember();

        $search = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['tanggal_berakhir', 'username', 'nama_lengkap', 'created_at'], true)
            ? (string) $request->query('sort')
            : 'tanggal_berakhir';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $query = Member::with('paket');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }

        $allMembers = $query->get();

        $sorter = fn (Member $m) => match ($sort) {
            'username' => strtolower($m->username),
            'nama_lengkap' => strtolower($m->nama_lengkap),
            'created_at' => $m->created_at?->timestamp ?? 0,
            default => $m->tanggal_berakhir?->timestamp ?? PHP_INT_MAX,
        };

        $sortCollection = fn ($col) => ($dir === 'desc' ? $col->sortByDesc($sorter) : $col->sortBy($sorter))->values();

        // Member Aktif
        $aktifMembers = $sortCollection($allMembers->filter(fn (Member $m) => $m->isAktif()));

        // Member Expired (otomatis masuk sini saat masa aktif habis)
        $expiredMembers = $sortCollection($allMembers->filter(fn (Member $m) => ! $m->isAktif()));

        $hampirHabisMembers = $sortCollection($aktifMembers->filter(fn (Member $m) => $m->isHampirHabis()));
        $pakets = Paket::where('aktif', true)->orderBy('harga')->get();
        $initialTab = in_array($request->query('tab'), ['aktif', 'hampir_habis', 'expired'], true)
            ? $request->query('tab')
            : 'aktif';

        return view('admin.member.index', compact(
            'aktifMembers',
            'expiredMembers',
            'hampirHabisMembers',
            'pakets',
            'initialTab',
            'search',
            'sort',
            'dir',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', 'unique:members,email'],
            'paket_id' => ['required', 'exists:paket,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $paket = Paket::findOrFail($validated['paket_id']);
        $username = UsernameGenerator::generate('member');

        $member = Member::create([
            'username' => $username,
            'password' => $validated['password'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'no_hp' => $validated['no_hp'],
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'paket_id' => $paket->id,
            'tanggal_mulai' => Carbon::today(),
            'tanggal_berakhir' => Carbon::today()->addDays($paket->durasi_hari),
            'status' => 'aktif',
        ]);

        $member->notify(new GymNotification(
            judul: "Selamat Datang di Lifeup Fitness, {$member->nama_lengkap}!",
            pesan: "Halo {$member->nama_lengkap}, selamat bergabung! Akun Anda ({$username}) telah aktif dengan paket {$paket->nama_paket} hingga {$member->tanggal_berakhir->translatedFormat('d M Y')}. Yuk mulai latihan, cek Jadwal Kelas, atau catat progres Anda di Workout Log!",
            kategori: 'selamat_datang',
            url: route('member.dashboard'),
        ));

        return back()->with('success', "Member berhasil ditambahkan dengan ID: {$username}.");
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', "unique:members,email,{$member->id}"],
            'paket_id' => ['nullable', 'exists:paket,id'],
            'tanggal_berakhir' => ['required', 'date'],
            'status' => ['required', 'in:aktif,kedaluwarsa'],
        ]);

        $validated['email'] = ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null;
        $member->update($validated);

        return back()->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        $member->delete();

        return back()->with('success', 'Data member berhasil dihapus (riwayat transaksi tetap terjaga).');
    }

    public function cetakPdf(): Response
    {
        $members = Member::with('paket')->orderBy('username')->get();
        $tentangKami = TentangKami::first();

        return Pdf::loadView('pdf.data-member', compact('members', 'tentangKami'))
            ->setPaper('a4', 'landscape')
            ->stream('Data-Member-Lifeup-Fitness.pdf');
    }
}
