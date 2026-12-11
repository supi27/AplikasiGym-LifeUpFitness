<?php

namespace App\Http\Controllers;

use App\Mail\PasswordBerhasilDiubahMail;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfilePhotoService $photoService,
    ) {}

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $tableName = $user->getTable();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'min:9', 'max:20'],
            'email' => ['nullable', 'email', 'max:120', "unique:{$tableName},email,{$user->id}"],
            'cropped_photo' => ['nullable', 'string'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan akun lain.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        // Cek perubahan password
        $passwordChanged = false;
        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Password lama tidak sesuai.'])->with('open_profile_modal', true);
            }

            $user->password = $validated['new_password'];
            $passwordChanged = true;
        }

        // Hapus foto
        if ($request->boolean('hapus_foto')) {
            $this->photoService->deleteExisting($user);
            $user->foto_profil = null;
        } elseif (! empty($validated['cropped_photo'])) {
            try {
                $user->foto_profil = $this->photoService->storeCroppedBase64($user, $validated['cropped_photo']);
            } catch (InvalidArgumentException $e) {
                return back()->withErrors(['foto_profil' => $e->getMessage()])->with('open_profile_modal', true);
            }
        } elseif ($request->hasFile('foto_profil')) {
            $user->foto_profil = $this->photoService->storeUploadedFile($user, $request->file('foto_profil'));
        }

        $user->nama_lengkap = $validated['nama_lengkap'];
        $user->jenis_kelamin = $validated['jenis_kelamin'];
        $user->no_hp = $validated['no_hp'];
        $user->email = ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null;
        $user->save();

        if ($passwordChanged && ! empty($user->email)) {
            try {
                Mail::to($user->email)->send(new PasswordBerhasilDiubahMail(
                    namaLengkap: $user->nama_lengkap,
                    username: $user->username,
                    metode: 'Pengaturan Profil Akun',
                    waktuWita: now()->timezone('Asia/Makassar')->translatedFormat('d M Y, H:i').' WITA',
                ));
            } catch (Throwable $e) {
                Log::warning('Gagal kirim email notifikasi ganti password profil: '.$e->getMessage(), [
                    'username' => $user->username,
                ]);
            }
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
