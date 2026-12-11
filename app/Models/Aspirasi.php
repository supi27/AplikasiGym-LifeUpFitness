<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aspirasi extends Model
{
    protected $table = 'aspirasi';

    protected $fillable = [
        'pengirim_role',
        'pengirim_id',
        'nama_pengirim',
        'username_pengirim',
        'is_anonymous',
        'kategori',
        'subjek',
        'isi',
        'status',
        'tanggapan_admin',
        'ditanggapi_pada',
        'sesi_selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'ditanggapi_pada' => 'datetime',
            'sesi_selesai_pada' => 'datetime',
        ];
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(AspirasiPesan::class, 'aspirasi_id');
    }

    public function getNamaTampilAttribute(): string
    {
        if ($this->is_anonymous) {
            return 'Anonim (Anonymous)';
        }

        return "{$this->nama_pengirim} ({$this->username_pengirim})";
    }

    public function getKategoriLabelAttribute(): string
    {
        return match ($this->kategori) {
            'kritik' => 'Kritik',
            'saran' => 'Saran',
            'pengaduan' => 'Pengaduan',
            default => ucfirst($this->kategori),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'baru' => 'Baru',
            'dibaca' => 'Sudah Dibaca',
            'ditindaklanjuti' => 'Ditindaklanjuti',
            default => ucfirst($this->status),
        };
    }

    /**
     * Hapus otomatis kritik, saran & pengaduan tahun sebelumnya yang sudah selesai
     * (status ditindaklanjuti atau sesi chat sudah diakhiri) mulai H+2 di tahun baru (3 Januari),
     * agar tanggal 1–2 Januari Admin masih bisa mencetak laporan tahunan 1 Jan – 31 Des.
     * Masukan yang masih berstatus baru/dibaca & sesi chatnya belum ditutup tetap aman.
     */
    public static function jalankanPembersihanOtomatis(): int
    {
        $today = Carbon::today();

        if ($today->month === 1 && $today->day < 3) {
            return 0;
        }

        $awalTahunIni = $today->copy()->startOfYear();

        return self::where('created_at', '<', $awalTahunIni)
            ->where(function ($query) {
                $query->where('status', 'ditindaklanjuti')
                    ->orWhereNotNull('sesi_selesai_pada');
            })
            ->delete();
    }
}
