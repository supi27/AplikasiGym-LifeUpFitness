<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\TentangKami;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TdeeController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $role = $user->role;

        $members = $role === 'trainer'
            ? Member::orderBy('nama_lengkap')->get(['id', 'username', 'nama_lengkap', 'jenis_kelamin'])
            : collect();

        return view('shared.tdee-pro', compact('role', 'user', 'members'));
    }

    public function cetakPdf(Request $request): Response
    {
        $user = auth()->user();

        $gender = in_array($request->query('gender'), ['L', 'P'], true) ? $request->query('gender') : ($user->jenis_kelamin ?? 'L');
        $age = max(10, min(90, (int) $request->query('age', 24)));
        $height = max(90, min(240, (float) $request->query('height', 170)));
        $weight = max(20, min(250, (float) $request->query('weight', 65)));
        $activity = (float) $request->query('activity', 1.55);
        if (! in_array($activity, [1.2, 1.375, 1.55, 1.725, 1.9], true)) {
            $activity = 1.55;
        }
        $goal = in_array($request->query('goal'), ['cutting', 'maintain', 'bulking'], true) ? $request->query('goal') : 'maintain';
        $macroPreset = in_array($request->query('macro_preset'), ['balanced', 'high_protein', 'low_carb'], true) ? $request->query('macro_preset') : 'balanced';

        // Identitas Resmi Member / Trainer untuk PDF TDEE Pro
        $identitas = [
            'id' => $user->username,
            'nama' => $user->nama_lengkap,
            'peran' => ucfirst($user->role),
            'no_hp' => $user->no_hp ?? '-',
            'info_paket' => '-',
            'disusun_oleh' => null,
        ];

        if ($user->isMember()) {
            $user->loadMissing('paket');
            $identitas['peran'] = 'Member Aktif';
            $identitas['info_paket'] = ($user->paket?->nama_paket ?? 'Paket Member')
                .' ('.ucfirst($user->status)
                .($user->tanggal_berakhir ? ' s.d. '.$user->tanggal_berakhir->format('d/m/Y') : '').')';
        } elseif ($user->isTrainer()) {
            $memberId = (int) $request->query('member_id', 0);
            $selectedMember = $memberId > 0 ? Member::with('paket')->find($memberId) : null;
            if ($selectedMember) {
                $identitas = [
                    'id' => $selectedMember->username,
                    'nama' => $selectedMember->nama_lengkap,
                    'peran' => 'Member Klien',
                    'no_hp' => $selectedMember->no_hp ?? '-',
                    'info_paket' => ($selectedMember->paket?->nama_paket ?? 'Paket Member')
                        .' ('.ucfirst($selectedMember->status)
                        .($selectedMember->tanggal_berakhir ? ' s.d. '.$selectedMember->tanggal_berakhir->format('d/m/Y') : '').')',
                    'disusun_oleh' => "{$user->nama_lengkap} ({$user->username})",
                ];
            } else {
                $identitas['peran'] = 'Personal Trainer';
                $identitas['info_paket'] = $user->spesialisasi ?: 'Instruktur Lifeup Fitness';
            }
        }

        $nama = $identitas['nama'];

        $baseBmr = (10 * $weight) + (6.25 * $height) - (5 * $age);
        $bmr = (int) round($gender === 'L' ? $baseBmr + 5 : $baseBmr - 161);
        $tdee = (int) round($bmr * $activity);
        $cutting = max(1200, $tdee - 450);
        $bulking = $tdee + 350;
        $targetCalories = match ($goal) {
            'cutting' => $cutting,
            'bulking' => $bulking,
            default => $tdee,
        };

        $ratios = match ($macroPreset) {
            'high_protein' => ['p' => 35, 'c' => 40, 'f' => 25, 'label' => 'Tinggi Protein (35/40/25)'],
            'low_carb' => ['p' => 35, 'c' => 25, 'f' => 40, 'label' => 'Low-Carb (35/25/40)'],
            default => ['p' => 30, 'c' => 40, 'f' => 30, 'label' => 'Seimbang (30/40/30)'],
        };

        $proteinGram = (int) round(($targetCalories * ($ratios['p'] / 100)) / 4);
        $carbsGram = (int) round(($targetCalories * ($ratios['c'] / 100)) / 4);
        $fatGram = (int) round(($targetCalories * ($ratios['f'] / 100)) / 9);
        $proteinMin = (int) round($weight * 1.6);
        $proteinMax = (int) round($weight * 2.6);

        $hMeter = $height / 100;
        $bmi = round($weight / ($hMeter * $hMeter), 1);
        $bmiLabel = $bmi < 18.5 ? 'Kurus' : ($bmi < 25 ? 'Ideal' : ($bmi < 30 ? 'Berlebih' : 'Obesitas'));
        $idealMin = (int) round(18.5 * $hMeter * $hMeter);
        $idealMax = (int) round(24.9 * $hMeter * $hMeter);
        $waterLiters = number_format(($weight * 35) / 1000, 1);

        $activityLabels = [
            '1.2' => 'Sedentari (Jarang olahraga / kerja duduk)',
            '1.375' => 'Ringan (Olahraga 1–3x / minggu)',
            '1.55' => 'Sedang (Olahraga rutin 3–5x / minggu)',
            '1.725' => 'Aktif (Latihan intens 6–7x / minggu)',
            '1.9' => 'Sangat Aktif (Atlet / latihan 2x sehari)',
        ];

        $tentangKami = TentangKami::first();

        return Pdf::loadView('pdf.tdee-harian', [
            'tentangKami' => $tentangKami,
            'identitas' => $identitas,
            'nama' => $nama,
            'genderLabel' => $gender === 'L' ? 'Laki-laki' : 'Perempuan',
            'age' => $age,
            'height' => $height,
            'weight' => $weight,
            'activityLabel' => $activityLabels[(string) $activity] ?? 'Sedang',
            'goalLabel' => ucfirst($goal),
            'bmr' => $bmr,
            'tdee' => $tdee,
            'cutting' => $cutting,
            'bulking' => $bulking,
            'targetCalories' => $targetCalories,
            'ratios' => $ratios,
            'proteinGram' => $proteinGram,
            'carbsGram' => $carbsGram,
            'fatGram' => $fatGram,
            'proteinMin' => $proteinMin,
            'proteinMax' => $proteinMax,
            'bmi' => $bmi,
            'bmiLabel' => $bmiLabel,
            'idealMin' => $idealMin,
            'idealMax' => $idealMax,
            'waterLiters' => $waterLiters,
        ])->setPaper('a4', 'portrait')->stream('Target-Harian-TDEE-Lifeup-Fitness.pdf');
    }
}
