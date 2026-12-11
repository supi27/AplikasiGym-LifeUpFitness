<?php

namespace App\Services;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ProfilePhotoService
{
    public function storeCroppedBase64(Authenticatable $account, string $base64Data): string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/', $base64Data, $matches)) {
            throw new InvalidArgumentException('Format gambar tidak valid. Gunakan JPEG, PNG, atau WebP.');
        }

        $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran gambar maksimal 2 MB.');
        }

        $imageInfo = @getimagesizefromstring($binary);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        if ($imageInfo === false || ! in_array($imageInfo['mime'] ?? '', $allowedMimes, true)) {
            throw new InvalidArgumentException('Isi berkas bukan gambar JPEG, PNG, atau WebP yang valid.');
        }

        $this->deleteExisting($account);

        $hashedDir = substr(hash('sha256', 'lifeup-profile-'.$account->role.'-'.$account->id), 0, 16);
        $hashedName = hash('sha256', $account->username.'|'.Str::uuid()->toString().'|'.microtime(true)).'.'.$ext;
        $path = "profiles/{$hashedDir}/{$hashedName}";

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function storeUploadedFile(Authenticatable $account, UploadedFile $file): string
    {
        $this->deleteExisting($account);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $hashedDir = substr(hash('sha256', 'lifeup-profile-'.$account->role.'-'.$account->id), 0, 16);
        $hashedName = hash('sha256', $account->username.'|'.Str::uuid()->toString().'|'.microtime(true)).'.'.$ext;
        $path = "profiles/{$hashedDir}/{$hashedName}";

        Storage::disk('public')->put($path, $file->get());

        return $path;
    }

    public function deleteExisting(Authenticatable $account): void
    {
        if ($account->foto_profil && Storage::disk('public')->exists($account->foto_profil)) {
            Storage::disk('public')->delete($account->foto_profil);
        }
    }
}
