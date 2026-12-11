<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ProgressBeratBadan;
use App\Models\WorkoutLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkoutProgressController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user();
        $activeTab = in_array($request->query('tab'), ['workout', 'progress'], true)
            ? (string) $request->query('tab')
            : 'workout';

        $workouts = WorkoutLog::where('member_id', $member->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        // Rekor PR tertinggi per nama gerakan
        $personalRecords = WorkoutLog::where('member_id', $member->id)
            ->where('beban_kg', '>', 0)
            ->orderByDesc('beban_kg')
            ->orderByDesc('volume_total')
            ->get()
            ->unique(fn ($w) => mb_strtolower(trim($w->nama_gerakan)))
            ->take(8)
            ->values();

        $progressAsc = ProgressBeratBadan::where('member_id', $member->id)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $progressDesc = $progressAsc->sortByDesc('id')->sortByDesc('tanggal')->values();
        $latestProgress = $progressAsc->last();
        $firstProgress = $progressAsc->first();
        $weightDelta = ($latestProgress && $firstProgress && $progressAsc->count() > 1)
            ? round((float) $latestProgress->berat_kg - (float) $firstProgress->berat_kg, 1)
            : null;

        $chartLabels = $progressAsc->map(fn ($p) => $p->tanggal->translatedFormat('d M'))->values();
        $chartWeights = $progressAsc->map(fn ($p) => (float) $p->berat_kg)->values();
        $chartTarget = $latestProgress?->target_kg ? (float) $latestProgress->target_kg : null;

        return view('member.workout.index', compact(
            'activeTab',
            'workouts',
            'personalRecords',
            'progressDesc',
            'latestProgress',
            'weightDelta',
            'chartLabels',
            'chartWeights',
            'chartTarget',
        ));
    }

    public function storeWorkout(Request $request): RedirectResponse
    {
        $member = $request->user();

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'nama_gerakan' => ['required', 'string', 'min:2', 'max:120'],
            'beban_kg' => ['required', 'numeric', 'min:0', 'max:999'],
            'jumlah_set' => ['required', 'integer', 'min:1', 'max:50'],
            'jumlah_reps' => ['required', 'integer', 'min:1', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $gerakan = trim($validated['nama_gerakan']);
        $beban = (float) $validated['beban_kg'];
        $set = (int) $validated['jumlah_set'];
        $reps = (int) $validated['jumlah_reps'];
        $volume = round($beban * $set * $reps, 2);

        $prevMax = (float) WorkoutLog::where('member_id', $member->id)
            ->whereRaw('LOWER(nama_gerakan) = ?', [mb_strtolower($gerakan)])
            ->max('beban_kg');

        $isPr = $beban > 0 && $beban > $prevMax;

        WorkoutLog::create([
            'member_id' => $member->id,
            'tanggal' => $validated['tanggal'],
            'nama_gerakan' => $gerakan,
            'beban_kg' => $beban,
            'jumlah_set' => $set,
            'jumlah_reps' => $reps,
            'volume_total' => $volume,
            'is_pr' => $isPr,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        $msg = $isPr
            ? "Rekor Baru (PR)! {$gerakan} ({$beban} kg × {$set} set × {$reps} reps) berhasil dicatat."
            : "Latihan {$gerakan} berhasil dicatat ke Workout Log.";

        return redirect()->route('member.workout.index', ['tab' => 'workout'])->with('success', $msg);
    }

    public function updateWorkout(Request $request, WorkoutLog $workout): RedirectResponse
    {
        $member = $request->user();
        abort_unless($workout->member_id === $member->id, 403);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'nama_gerakan' => ['required', 'string', 'min:2', 'max:120'],
            'beban_kg' => ['required', 'numeric', 'min:0', 'max:999'],
            'jumlah_set' => ['required', 'integer', 'min:1', 'max:50'],
            'jumlah_reps' => ['required', 'integer', 'min:1', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $gerakan = trim($validated['nama_gerakan']);
        $beban = (float) $validated['beban_kg'];
        $set = (int) $validated['jumlah_set'];
        $reps = (int) $validated['jumlah_reps'];
        $volume = round($beban * $set * $reps, 2);

        $otherMax = (float) WorkoutLog::where('member_id', $member->id)
            ->where('id', '!=', $workout->id)
            ->whereRaw('LOWER(nama_gerakan) = ?', [mb_strtolower($gerakan)])
            ->max('beban_kg');

        $isPr = $beban > 0 && $beban > $otherMax;

        $workout->update([
            'tanggal' => $validated['tanggal'],
            'nama_gerakan' => $gerakan,
            'beban_kg' => $beban,
            'jumlah_set' => $set,
            'jumlah_reps' => $reps,
            'volume_total' => $volume,
            'is_pr' => $isPr,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('member.workout.index', ['tab' => 'workout'])
            ->with('success', "Catatan latihan {$gerakan} berhasil diperbarui.");
    }

    public function destroyWorkout(Request $request, WorkoutLog $workout): RedirectResponse
    {
        abort_unless($workout->member_id === $request->user()->id, 403);
        $workout->delete();

        return redirect()->route('member.workout.index', ['tab' => 'workout'])->with('success', 'Catatan latihan berhasil dihapus.');
    }

    public function storeProgress(Request $request): RedirectResponse
    {
        $member = $request->user();

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'berat_kg' => ['required', 'numeric', 'min:20', 'max:300'],
            'tinggi_cm' => ['nullable', 'numeric', 'min:90', 'max:240'],
            'target_kg' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $berat = (float) $validated['berat_kg'];
        $tinggi = ! empty($validated['tinggi_cm']) ? (float) $validated['tinggi_cm'] : null;
        $bmi = $tinggi ? round($berat / pow($tinggi / 100, 2), 1) : null;

        ProgressBeratBadan::create([
            'member_id' => $member->id,
            'tanggal' => $validated['tanggal'],
            'berat_kg' => $berat,
            'tinggi_cm' => $tinggi,
            'bmi' => $bmi,
            'target_kg' => ! empty($validated['target_kg']) ? (float) $validated['target_kg'] : null,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('member.workout.index', ['tab' => 'progress'])->with('success', 'Progres berat badan berhasil dicatat.');
    }

    public function updateProgress(Request $request, ProgressBeratBadan $progress): RedirectResponse
    {
        abort_unless($progress->member_id === $request->user()->id, 403);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'berat_kg' => ['required', 'numeric', 'min:20', 'max:300'],
            'tinggi_cm' => ['nullable', 'numeric', 'min:90', 'max:240'],
            'target_kg' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $berat = (float) $validated['berat_kg'];
        $tinggi = ! empty($validated['tinggi_cm']) ? (float) $validated['tinggi_cm'] : null;
        $bmi = $tinggi ? round($berat / pow($tinggi / 100, 2), 1) : null;

        $progress->update([
            'tanggal' => $validated['tanggal'],
            'berat_kg' => $berat,
            'tinggi_cm' => $tinggi,
            'bmi' => $bmi,
            'target_kg' => ! empty($validated['target_kg']) ? (float) $validated['target_kg'] : null,
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('member.workout.index', ['tab' => 'progress'])
            ->with('success', 'Catatan progres berat badan berhasil diperbarui.');
    }

    public function destroyProgress(Request $request, ProgressBeratBadan $progress): RedirectResponse
    {
        abort_unless($progress->member_id === $request->user()->id, 403);
        $progress->delete();

        return redirect()->route('member.workout.index', ['tab' => 'progress'])->with('success', 'Catatan progres berat badan dihapus.');
    }
}
