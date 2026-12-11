<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $fillable = [
        'admin_id',
        'judul',
        'isi',
        'tanggal_mulai',
        'tanggal_berakhir',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id')->withTrashed();
    }

    /**
     * 1) Arsipkan otomatis pengumuman aktif yang telah melewati tanggal_berakhir.
     * 2) Hapus otomatis arsip pengumuman tahun sebelumnya mulai H+2 di tahun baru (3 Januari),
     *    sehingga tanggal 1–2 Januari Admin masih dapat mencetak laporan tahunan 1 Jan – 31 Des.
     * 3) Hapus otomatis riwayat notifikasi akun yang sudah dibaca lebih dari 30 hari.
     */
    public static function jalankanPembersihanOtomatis(): array
    {
        $today = Carbon::today();

        $diarsipkan = self::where('status', 'aktif')
            ->whereDate('tanggal_berakhir', '<', $today)
            ->update(['status' => 'arsip']);

        $arsipDihapus = 0;
        if ($today->month > 1 || $today->day >= 3) {
            $awalTahunIni = $today->copy()->startOfYear();
            $arsipDihapus = self::where('status', 'arsip')
                ->whereDate('tanggal_berakhir', '<', $awalTahunIni)
                ->delete();
        }

        $notifDihapus = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', Carbon::now()->subDays(30))
            ->delete();

        $aspirasiDihapus = Aspirasi::jalankanPembersihanOtomatis();
        $chatTrainerDihapus = ChatTrainerPesan::jalankanPembersihanOtomatis();
        $forumKelasDihapus = ForumKelasPesan::jalankanPembersihanOtomatis();

        return [
            'diarsipkan' => $diarsipkan,
            'arsip_dihapus' => $arsipDihapus,
            'notif_dihapus' => $notifDihapus,
            'aspirasi_dihapus' => $aspirasiDihapus,
            'chat_trainer_dihapus' => $chatTrainerDihapus,
            'forum_kelas_dihapus' => $forumKelasDihapus,
        ];
    }
}
