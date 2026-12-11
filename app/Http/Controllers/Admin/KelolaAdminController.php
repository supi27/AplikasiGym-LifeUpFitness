<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\UsernameGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelolaAdminController extends Controller
{
    public const ASSIGNABLE_TITLES = ['Admin 1', 'Admin 2', 'Admin 3'];

    public function index(Request $request): View
    {
        $admins = Admin::orderByRaw("CASE WHEN LOWER(title) = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $isOwner = $request->user()->isOwner();
        $assignableTitles = self::ASSIGNABLE_TITLES;
        $usedTitleOwners = $admins
            ->filter(fn (Admin $adm) => in_array($adm->title, self::ASSIGNABLE_TITLES, true))
            ->mapWithKeys(fn (Admin $adm) => [$adm->title => $adm->id])
            ->all();

        $availableTitles = array_values(array_diff(self::ASSIGNABLE_TITLES, array_keys($usedTitleOwners)));

        return view('admin.kelola-admin.index', compact(
            'admins',
            'isOwner',
            'assignableTitles',
            'usedTitleOwners',
            'availableTitles',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $currentAdmin = $request->user();
        $isOwner = $currentAdmin->isOwner();

        $usedTitles = Admin::whereIn('title', self::ASSIGNABLE_TITLES)->pluck('title')->all();
        $availableTitles = array_values(array_diff(self::ASSIGNABLE_TITLES, $usedTitles));

        if (empty($availableTitles)) {
            return back()->withErrors([
                'title' => 'Slot title Admin 1 sampai Admin 3 sudah penuh (1 title hanya untuk 1 orang).',
            ]);
        }

        $rules = [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ];

        if ($isOwner) {
            $rules['title'] = ['required', 'string', Rule::in(self::ASSIGNABLE_TITLES)];
        }

        $validated = $request->validate($rules);

        if ($isOwner) {
            $title = $validated['title'];
            if (in_array($title, $usedTitles, true)) {
                return back()->withErrors([
                    'title' => "Title {$title} sudah digunakan oleh admin lain (1 title hanya untuk 1 orang).",
                ]);
            }
        } else {
            $title = $availableTitles[0];
        }

        $username = UsernameGenerator::generate('admin');

        Admin::create([
            'username' => $username,
            'password' => $validated['password'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'title' => $title,
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'no_hp' => $validated['no_hp'],
        ]);

        return back()->with('success', "Admin baru berhasil ditambahkan dengan ID: {$username} ({$title}).");
    }

    public function update(Request $request, Admin $admin): RedirectResponse
    {
        $currentAdmin = $request->user();
        $isOwner = $currentAdmin->isOwner();

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'no_hp' => ['required', 'string', 'max:20'],
            'title' => ['nullable', 'string', 'max:50'],
        ]);

        $payload = [
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'no_hp' => $validated['no_hp'],
        ];

        $requestedTitle = trim((string) ($validated['title'] ?? ''));

        if ($requestedTitle !== '' && strcasecmp($requestedTitle, (string) $admin->title) !== 0) {
            if (! $isOwner) {
                return back()->withErrors(['title' => 'Hanya Owner yang berhak mengubah title admin.']);
            }

            if ($admin->isOwner()) {
                return back()->withErrors(['title' => 'Title Owner bersifat permanen dan tidak dapat diubah.']);
            }

            if (! in_array($requestedTitle, self::ASSIGNABLE_TITLES, true)) {
                return back()->withErrors(['title' => 'Title hanya tersedia pilihan Admin 1, Admin 2, atau Admin 3.']);
            }

            $sudahDipakai = Admin::where('id', '!=', $admin->id)
                ->where('title', $requestedTitle)
                ->exists();

            if ($sudahDipakai) {
                return back()->withErrors([
                    'title' => "Title {$requestedTitle} sudah digunakan oleh admin lain (1 title hanya untuk 1 orang).",
                ]);
            }

            $payload['title'] = $requestedTitle;
        }

        $admin->update($payload);

        return back()->with('success', 'Data admin berhasil diperbarui.');
    }

    public function destroy(Request $request, Admin $admin): RedirectResponse
    {
        if ($admin->id === $request->user()->id) {
            return back()->withErrors(['admin' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        if ($admin->isOwner()) {
            return back()->withErrors(['admin' => 'Akun Owner tidak dapat dihapus.']);
        }

        $admin->delete();

        return back()->with('success', 'Akun admin berhasil dihapus.');
    }
}
