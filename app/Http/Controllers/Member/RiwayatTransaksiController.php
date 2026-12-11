<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\TentangKami;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RiwayatTransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user();
        $search = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('sort'), ['created_at', 'nominal', 'kode_transaksi'], true)
            ? (string) $request->query('sort')
            : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $transaksi = Transaksi::with(['paket', 'pengajuan.trainer', 'jadwal'])
            ->where('member_id', $member->id)
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('order_id', 'like', "%{$search}%")
                        ->orWhere('jenis', 'like', "%{$search}%")
                        ->orWhereHas('paket', fn ($p) => $p->where('nama_paket', 'like', "%{$search}%"));
                });
            })
            ->orderBy($sort, $dir)
            ->get();

        return view('member.riwayat.index', compact('member', 'transaksi', 'search', 'sort', 'dir'));
    }

    public function cetakPdf(Request $request): Response
    {
        $member = $request->user();
        $tanggalDari = trim((string) $request->query('tanggal_dari', ''));
        $tanggalSampai = trim((string) $request->query('tanggal_sampai', ''));

        $transaksi = Transaksi::with(['paket', 'pengajuan.trainer', 'jadwal'])
            ->where('member_id', $member->id)
            ->when($tanggalDari !== '', fn ($q) => $q->whereDate('created_at', '>=', $tanggalDari))
            ->when($tanggalSampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $tanggalSampai))
            ->latest()
            ->get();

        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.riwayat-transaksi', compact('member', 'transaksi', 'tentangKami'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Riwayat-Transaksi-{$member->username}.pdf");
    }

    public function strukPdf(Request $request, Transaksi $transaksi): Response
    {
        $member = $request->user();

        abort_unless($transaksi->member_id === $member->id, 403);
        abort_unless($transaksi->status === 'berhasil', 404);

        $transaksi->load(['member.paket', 'paket', 'pengajuan.trainer', 'jadwal']);
        $tentangKami = TentangKami::first();

        $pdf = Pdf::loadView('pdf.struk-pembayaran', compact('transaksi', 'tentangKami'))
            ->setPaper('a5', 'portrait');

        return $pdf->stream("Struk-Pembayaran-{$transaksi->kode_transaksi}.pdf");
    }
}
