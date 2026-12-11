<?php

namespace App\Models\Concerns;

use App\Services\WhatsAppService;

trait HasGymAccount
{
    abstract public function getRoleAttribute(): string;

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTrainer(): bool
    {
        return $this->role === 'trainer';
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function getFotoProfilUrlAttribute(): ?string
    {
        if (! $this->foto_profil) {
            return null;
        }

        return '/media/'.ltrim($this->foto_profil, '/');
    }

    public function getJenisKelaminLabelAttribute(): string
    {
        return $this->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        return WhatsAppService::chatUrl(
            $this->no_hp,
            "Halo {$this->nama_lengkap}, saya dari Lifeup Fitness."
        );
    }

    public function getDashboardRouteAttribute(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'trainer' => route('trainer.dashboard'),
            'member' => route('member.dashboard'),
            default => route('home'),
        };
    }
}
