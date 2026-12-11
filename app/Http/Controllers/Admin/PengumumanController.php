<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Pengumuman;
use App\Models\TentangKami;
use App\Models\Trainer;
use App\Notifications\GymNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function index(Request $request): View
    {
        Pengumuman::jalankanPembersihanOtomatis();

        $tab = $request->query('tab', 'aktif');
        $bulan = (string) $request->query('bulan', 'semua');
        $tahun = (string) $request->query('tahun', 'semua');
        $tanggal = (string) $request->query('tanggal', '');

        $applyFilter = function ($query) use ($bulan, $tahun, $tanggal) {
            if ($tanggal !== '') {
                $query->whereDate('tanggal_mulai', '<=', $tanggal)
                    ->whereDate('tanggal_berakhir', '>=', $tanggal);
            } else {
                if ($tahun !== 'semua' && ctype_digit($tahun)) {
                    $query->whereYear('tanggal_mulai', (int) $tahun);
                }
                if ($bulan !== 'semua' && ctype_digit($bulan)) {
                    $query->whereMonth('tanggal_mulai', (int) $bulan);
                }
            }
        };

        $aktifQuery = Pengumuman::with('admin')->where('status', 'aktif');
        $applyFilter($aktifQuery);
        $pengumumanAktif = $aktifQuery->latest()->get();

        $arsipQuery = Pengumuman::with('admin')->where('status', 'arsip');
        $applyFilter($arsipQuery);
        $pengumumanArsip = $arsipQuery->latest()->get();

        return view('admin.pengumuman.index', compact(
            'tab',
            'bulan',
            'tahun',
            'tanggal',
            'pengumumanAktif',
            'pengumumanArsip',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $status = Carbon::parse($validated['tanggal_berakhir'])->lt(Carbon::today()) ? 'arsip' : 'aktif';

        $pengumuman = Pengumuman::create([
            ...$validated,
            'admin_id' => $request->user()->id,
            'status' => $status,
        ]);

        if ($status === 'aktif') {
            $excerpt = str($pengumuman->isi)->limit(120)->toString();
            Notification::send(Trainer::all(), new GymNotification(
                judul: 'Pengumuman Baru: '.$pengumuman->judul,
                pesan: $excerpt,
                kategori: 'pengumuman',
                url: route('trainer.pemberitahuan.index'),
            ));
            Notification::send(Member::all(), new GymNotification(
                judul: 'Pengumuman Baru: '.$pengumuman->judul,
                pesan: $excerpt,
                kategori: 'pengumuman',
                url: route('member.pemberitahuan.index'),
            ));
        }

        return back()->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $status = Carbon::parse($validated['tanggal_berakhir'])->lt(Carbon::today()) ? 'arsip' : 'aktif';

        $pengumuman->update([
            ...$validated,
            'status' => $status,
        ]);

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function arsipkan(Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->update(['status' => 'arsip']);

        return back()->with('success', 'Pengumuman berhasil dipindahkan ke arsip.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        $pengumuman->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    public function cetakArsip(Request $request): Response
    {
        Pengumuman::jalankanPembersihanOtomatis();

        $bulan = (string) $request->query('bulan', 'semua');
        $tahun = (string) $request->query('tahun', 'semua');
        $tanggal = (string) $request->query('tanggal', '');

        $query = Pengumuman::with('admin')->where('status', 'arsip');
        if ($tanggal !== '') {
            $query->whereDate('tanggal_mulai', '<=', $tanggal)
                ->whereDate('tanggal_berakhir', '>=', $tanggal);
        } else {
            if ($tahun !== 'semua' && ctype_digit($tahun)) {
                $query->whereYear('tanggal_mulai', (int) $tahun);
            }
            if ($bulan !== 'semua' && ctype_digit($bulan)) {
                $query->whereMonth('tanggal_mulai', (int) $bulan);
            }
        }

        $arsip = $query->orderByDesc('tanggal_berakhir')->get();
        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.arsip-pengumuman', compact('arsip', 'tentangKami'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Laporan-Arsip-Pengumuman-Lifeup.pdf');
    }
}
