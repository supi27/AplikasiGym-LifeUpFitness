<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Member;
use App\Models\TentangKami;
use App\Models\Trainer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class KartuIdentitasController extends Controller
{
    public function saya(Request $request): Response
    {
        $user = $request->user();
        if ($user instanceof Member) {
            $user->load('paket');
        }

        return $this->renderPdf($user);
    }

    public function show(string $role, int $id): Response
    {
        $user = match ($role) {
            'admin' => Admin::findOrFail($id),
            'trainer' => Trainer::findOrFail($id),
            'member' => Member::with('paket')->findOrFail($id),
            default => abort(404),
        };

        return $this->renderPdf($user);
    }

    private function renderPdf(Authenticatable $user): Response
    {
        $tentangKami = TentangKami::first();

        $fotoBase64 = null;
        if ($user->foto_profil) {
            $fullPath = storage_path('app/public/'.$user->foto_profil);
            if (is_file($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/jpeg';
                $fotoBase64 = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($fullPath));
            }
        }

        $loyalty = $user instanceof Member ? $user->loyaltyProgress() : null;

        $pdf = Pdf::loadView('pdf.kartu-identitas', compact('user', 'tentangKami', 'fotoBase64', 'loyalty'))
            ->setPaper([0, 0, 225, 360], 'landscape');

        return $pdf->stream("Kartu-Identitas-{$user->username}.pdf");
    }
}
