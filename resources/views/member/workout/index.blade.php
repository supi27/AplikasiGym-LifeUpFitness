@extends('layouts.dashboard')
@section('title', 'Workout & Progres')
@section('page-title', 'Workout Log & Progres Latihan')
@section('page-subtitle', 'Catat beban latihan harian (PR Tracker), gunakan Rest Timer antar-set, dan pantau grafik berat badan Anda.')
@section('page-actions')
    <a href="{{ route('member.tdee.index') }}" class="sketch-btn sketch-btn-yellow px-4 py-2 text-xs sm:text-sm">
        Kalkulator TDEE Pro →
    </a>
@endsection

@section('content')
<div class="space-y-6"
     x-data="workoutProgressApp({
         initialTab: '{{ $activeTab }}',
         chartLabels: {{ Js::from($chartLabels) }},
         chartWeights: {{ Js::from($chartWeights) }},
         chartTarget: {{ Js::from($chartTarget) }}
     })">

    {{-- Tab Bar --}}
    <div class="flex flex-wrap gap-2.5">
        <button type="button"
                @click="switchTab('workout')"
                :class="tab === 'workout' ? 'bg-[#111111] text-[#FFC400] shadow-[3px_3px_0px_#FF7A00]' : 'bg-white text-[#111111] hover:bg-[#FFF8E1]'"
                class="px-4 py-2.5 rounded-xl border-[2.5px] border-[#111111] font-display font-bold text-sm transition cursor-pointer">
            🏋️ Workout Log &amp; Rest Timer ({{ $workouts->count() }})
        </button>
        <button type="button"
                @click="switchTab('progress')"
                :class="tab === 'progress' ? 'bg-[#111111] text-[#FFC400] shadow-[3px_3px_0px_#FF7A00]' : 'bg-white text-[#111111] hover:bg-[#FFF8E1]'"
                class="px-4 py-2.5 rounded-xl border-[2.5px] border-[#111111] font-display font-bold text-sm transition cursor-pointer">
            📈 Progress Berat Badan ({{ $progressDesc->count() }})
        </button>
    </div>

    {{-- ================= TAB 1: WORKOUT LOG, PR TRACKER & REST TIMER ================= --}}
    <div x-show="tab === 'workout'" x-cloak class="space-y-6">

        {{-- Rest Timer & Stopwatch Card (2 Mode: Rest Timer Antar-Set & Stopwatch Plank/Dead Hang) --}}
        <div class="sketch-card-yellow p-4 sm:p-5 space-y-3.5">
            {{-- Mode Switcher --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b-2 border-[#111111]/20">
                <div class="inline-flex rounded-xl border-2 border-[#111111] bg-white p-0.5 gap-0.5">
                    <button type="button"
                            @click="timerMode = 'rest'"
                            :class="timerMode === 'rest' ? 'bg-[#111111] text-[#FFC400]' : 'text-[#111111] hover:bg-[#FFF4CC]'"
                            class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer">
                        ⏱️ Rest Timer
                    </button>
                    <button type="button"
                            @click="timerMode = 'stopwatch'"
                            :class="timerMode === 'stopwatch' ? 'bg-[#111111] text-[#FFC400]' : 'text-[#111111] hover:bg-[#FFF4CC]'"
                            class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer">
                        ⏲️ Stopwatch (Plank / Dead Hang)
                    </button>
                </div>

                <p class="text-[11px] font-bold text-[#111111]/75 hidden sm:block">Atur istirahat atau ukur durasi gerakan</p>
            </div>

            {{-- MODE A: REST TIMER ANTAR-SET --}}
            <div x-show="timerMode === 'rest'" class="space-y-3.5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#111111] text-[#FFC400] flex items-center justify-center font-display font-bold text-lg border-2 border-[#111111] shrink-0"
                             :class="alarmRinging ? 'animate-bounce' : ''">
                            ⏱️
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-base sm:text-lg text-[#111111]">Rest Timer Antar-Set</h2>
                            <p class="text-xs font-semibold text-[#111111]/80">Pilih preset atau atur durasi manual. Pastikan mode hening HP mati agar suara alarm terdengar.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-4 py-2 rounded-xl bg-[#111111] text-[#FFC400] font-display font-bold text-2xl tabular-nums min-w-[96px] text-center"
                              x-text="formattedTimer">01:00</span>

                        <button type="button" @click="toggleTimer()"
                                class="sketch-btn px-4 py-2 text-xs"
                                :class="timerRunning ? 'sketch-btn-orange' : 'sketch-btn-white'">
                            <span x-text="timerRunning ? 'Jeda' : 'Mulai'"></span>
                        </button>
                        <button type="button" @click="resetTimer()" class="sketch-btn sketch-btn-white px-3 py-2 text-xs">Reset</button>
                    </div>
                </div>

                <div class="pt-3 border-t-2 border-dashed border-[#111111]/25 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="setTimer(30)" class="sketch-btn sketch-btn-white px-2.5 py-1.5 text-xs">30d</button>
                        <button type="button" @click="setTimer(60)" class="sketch-btn sketch-btn-white px-2.5 py-1.5 text-xs">60d</button>
                        <button type="button" @click="setTimer(90)" class="sketch-btn sketch-btn-white px-2.5 py-1.5 text-xs">90d</button>
                        <button type="button" @click="setTimer(120)" class="sketch-btn sketch-btn-white px-2.5 py-1.5 text-xs">120d</button>

                        <div class="inline-flex items-center gap-1.5 ml-0 sm:ml-2 bg-white/90 px-2.5 py-1 rounded-xl border-2 border-[#111111]">
                            <span class="text-[11px] font-extrabold uppercase text-[#111111]">Manual:</span>
                            <input type="number" min="0" max="59" x-model="manualMin" @input="applyManualTimer()" placeholder="0"
                                   class="w-12 text-center font-bold text-xs bg-[#FFFBF0] border border-[#111111] rounded-md py-1 outline-none">
                            <span class="text-xs font-extrabold">m</span>
                            <input type="number" min="0" max="59" x-model="manualSec" @input="applyManualTimer()" placeholder="45"
                                   class="w-12 text-center font-bold text-xs bg-[#FFFBF0] border border-[#111111] rounded-md py-1 outline-none">
                            <span class="text-xs font-extrabold">d</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="alarmEnabled = !alarmEnabled; if (alarmEnabled) { unlockAudio(); playBeep(); } else { triggerVibrate([120]); }"
                                class="sketch-btn px-3.5 py-1.5 text-xs"
                                :class="alarmEnabled ? 'bg-[#111111] text-[#FFC400]' : 'sketch-btn-white text-[#111111]'">
                            <span x-text="alarmEnabled ? '🔔 Alarm Suara' : '📳 Mode Getar'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- MODE B: STOPWATCH GERAKAN STATIS (PLANK, DEAD HANG, WALL SIT, DLL.) --}}
            <div x-show="timerMode === 'stopwatch'" x-cloak class="space-y-3.5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#111111] text-[#FFC400] flex items-center justify-center font-display font-bold text-lg border-2 border-[#111111] shrink-0">
                            ⏲️
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-base sm:text-lg text-[#111111]">Stopwatch Gerakan Statis</h2>
                            <p class="text-xs font-semibold text-[#111111]/80">Ukur durasi Plank, Dead Hang, Wall Sit, atau Hollow Hold dengan akurat.</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-4 py-2 rounded-xl bg-[#111111] text-[#FFC400] font-display font-bold text-2xl tabular-nums min-w-[126px] text-center"
                              x-text="formattedStopwatch">00:00.0</span>

                        <button type="button" @click="toggleStopwatch()"
                                class="sketch-btn px-4 py-2 text-xs"
                                :class="swRunning ? 'sketch-btn-orange' : 'sketch-btn-white'">
                            <span x-text="swRunning ? 'Jeda' : 'Mulai'"></span>
                        </button>
                        <button type="button" @click="recordLap()" :disabled="swMs === 0" class="sketch-btn sketch-btn-white px-3 py-2 text-xs disabled:opacity-50">Lap</button>
                        <button type="button" @click="resetStopwatch()" class="sketch-btn sketch-btn-white px-3 py-2 text-xs">Reset</button>
                    </div>
                </div>

                <div class="pt-3 border-t-2 border-dashed border-[#111111]/25 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach (['Plank', 'Dead Hang', 'Wall Sit', 'Hollow Hold'] as $staticEx)
                            <button type="button"
                                    @click="swExercise = '{{ $staticEx }}'"
                                    :class="swExercise === '{{ $staticEx }}' ? 'bg-[#111111] text-[#FFC400]' : 'bg-white text-[#111111] hover:bg-[#FFF4CC]'"
                                    class="px-2.5 py-1 rounded-lg border-2 border-[#111111] text-xs font-extrabold transition cursor-pointer">
                                {{ $staticEx }}
                            </button>
                        @endforeach
                    </div>

                    <button type="button"
                            @click="applyStopwatchToForm()"
                            :disabled="swMs < 1000"
                            class="sketch-btn sketch-btn-orange px-3.5 py-1.5 text-xs disabled:opacity-50">
                        Masukkan ke Form Workout Log ↓
                    </button>
                </div>

                <template x-if="swLaps.length > 0">
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <template x-for="(lap, idx) in swLaps" :key="idx">
                            <span class="px-2.5 py-1 rounded-lg bg-white border-2 border-[#111111] text-[11px] font-extrabold text-[#111111]">
                                Lap <span x-text="idx + 1"></span>: <span class="text-[#C25400]" x-text="lap"></span>
                            </span>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        {{-- Modal Pop-Up Alarm Rest Timer Selesai --}}
        <div x-show="alarmModalOpen"
             x-cloak
             x-transition.opacity.duration.150ms
             @keydown.escape.window="dismissAlarm()"
             data-lenis-prevent
             class="fixed inset-0 z-[75] flex items-center justify-center bg-black/65 backdrop-blur-xs p-4">
            <div class="sketch-modal w-full max-w-sm overflow-hidden">
                <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                    <h3 class="font-display font-bold text-base text-[#111111]">⏱️ Waktu Istirahat Selesai!</h3>
                    <button type="button" @click="dismissAlarm()" title="Matikan alarm"
                            class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6 text-center space-y-4">
                    <p class="text-sm font-bold text-[#111111]">Istirahat selesai! Yuk lanjut ke set berikutnya dengan semangat! 💪</p>
                    <button type="button" @click="dismissAlarm()" class="sketch-btn sketch-btn-orange px-6 py-2.5 text-sm">
                        Matikan Alarm &amp; Lanjut
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Form Catat Latihan --}}
            <div class="lg:col-span-5 sketch-card p-5 space-y-4">
                <div>
                    <h3 class="font-display font-bold text-lg text-[#111111]">Catat Latihan Hari Ini</h3>
                    <p class="text-xs text-gray-600">Sistem otomatis menandai <strong>🏆 PR (Personal Record)</strong> jika beban memecahkan rekor sebelumnya.</p>
                </div>

                {{-- Preset Gerakan Cepat --}}
                <div class="flex flex-wrap gap-1.5">
                    @foreach (['Bench Press', 'Squat', 'Deadlift', 'Lat Pulldown', 'Shoulder Press', 'Bicep Curl', 'Leg Press', 'Incline Dumbbell Press'] as $preset)
                        <button type="button"
                                @click="gerakan = '{{ $preset }}'"
                                class="px-2.5 py-1 rounded-lg bg-[#FFF4CC] hover:bg-[#FFC400] border border-[#111111] text-[11px] font-bold text-[#111111] transition cursor-pointer">
                            + {{ $preset }}
                        </button>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('member.workout.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Tanggal</label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="sketch-input text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Nama Gerakan</label>
                            <input type="text" name="nama_gerakan" x-model="gerakan" required placeholder="Contoh: Bench Press" class="sketch-input text-sm font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Beban (kg)</label>
                            <input type="number" step="0.5" min="0" max="999" name="beban_kg" value="{{ old('beban_kg') }}" required placeholder="60" class="sketch-input text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Set</label>
                            <input type="number" min="1" max="50" name="jumlah_set" value="{{ old('jumlah_set') }}" required placeholder="4" class="sketch-input text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Repetisi</label>
                            <input type="number" min="1" max="500" name="jumlah_reps" value="{{ old('jumlah_reps') }}" required placeholder="10" class="sketch-input text-sm font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Catatan (Opsional)</label>
                        <input type="text" name="catatan" x-model="catatanWorkout" placeholder="Contoh: Set terakhir agak berat, form rapi" class="sketch-input text-sm">
                    </div>

                    <button type="submit" class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">
                        Simpan Catatan Latihan
                    </button>
                </form>
            </div>

            {{-- Rekor PR & Riwayat Latihan --}}
            <div class="lg:col-span-7 space-y-5">
                @if ($personalRecords->isNotEmpty())
                    <div class="sketch-card p-5 space-y-3">
                        <h3 class="font-display font-bold text-base text-[#111111]">🏆 Rekor Tertinggi (Personal Records)</h3>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            @foreach ($personalRecords as $pr)
                                <div class="p-3 rounded-xl bg-[#FFFBF0] border-2 border-[#111111]">
                                    <p class="text-[11px] font-extrabold text-gray-600 truncate" title="{{ $pr->nama_gerakan }}">{{ $pr->nama_gerakan }}</p>
                                    <p class="font-display font-bold text-xl text-[#111111] mt-0.5">{{ rtrim(rtrim(number_format((float) $pr->beban_kg, 2, ',', '.'), '0'), ',') }} kg</p>
                                    <p class="text-[10px] font-bold text-[#C25400]">{{ $pr->jumlah_set }}×{{ $pr->jumlah_reps }} • {{ $pr->tanggal->translatedFormat('d M') }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="sketch-card overflow-hidden">
                    <div class="bg-[#111111] text-[#FFC400] px-5 py-3 flex items-center justify-between">
                        <h3 class="font-display font-bold text-sm sm:text-base">Riwayat Workout Log</h3>
                        <span class="text-xs font-bold text-white/80">{{ $workouts->count() }} catatan</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#FFF4CC] border-b-2 border-[#111111] text-xs font-extrabold uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Gerakan</th>
                                    <th class="px-4 py-2.5">Beban &amp; Set</th>
                                    <th class="px-4 py-2.5">Volume</th>
                                    <th class="px-4 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($workouts as $w)
                                    <tr class="hover:bg-[#FFFBF0]">
                                        <td class="px-4 py-3 text-xs font-bold whitespace-nowrap">{{ $w->tanggal->translatedFormat('d M Y') }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-[#111111]">{{ $w->nama_gerakan }}</span>
                                                @if ($w->is_pr)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#FFC400] border border-[#111111] text-[10px] font-extrabold">🏆 PR</span>
                                                @endif
                                            </div>
                                            @if ($w->catatan)
                                                <p class="text-[11px] text-gray-600 mt-0.5">{{ $w->catatan }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-bold whitespace-nowrap">
                                            {{ rtrim(rtrim(number_format((float) $w->beban_kg, 2, ',', '.'), '0'), ',') }} kg
                                            <span class="text-xs text-gray-600">({{ $w->jumlah_set }} × {{ $w->jumlah_reps }})</span>
                                        </td>
                                        <td class="px-4 py-3 text-xs font-bold text-[#C25400] whitespace-nowrap">
                                            {{ number_format((float) $w->volume_total, 0, ',', '.') }} kg
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                        @click="openEditWorkout({
                                                            url: '{{ route('member.workout.update', $w) }}',
                                                            tanggal: '{{ $w->tanggal->toDateString() }}',
                                                            nama_gerakan: @js($w->nama_gerakan),
                                                            beban_kg: '{{ (float) $w->beban_kg }}',
                                                            jumlah_set: '{{ $w->jumlah_set }}',
                                                            jumlah_reps: '{{ $w->jumlah_reps }}',
                                                            catatan: @js($w->catatan ?? '')
                                                        })"
                                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-[11px]">Ubah</button>
                                                <form method="POST" action="{{ route('member.workout.destroy', $w) }}" data-confirm="Hapus catatan latihan ini?" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-[11px] text-[#C25400]">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-500 font-semibold">
                                            Belum ada catatan latihan. Yuk catat latihan pertama Anda hari ini!
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= TAB 2: PROGRESS TRACKER BERAT BADAN ================= --}}
    <div x-show="tab === 'progress'" x-cloak class="space-y-6">
        {{-- Ringkasan Progres --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="sketch-card-yellow p-4">
                <p class="text-[11px] font-extrabold uppercase text-[#111111]/80">Berat Terkini</p>
                <p class="font-display font-bold text-2xl text-[#111111] mt-1">
                    {{ $latestProgress ? number_format((float) $latestProgress->berat_kg, 1, ',', '.').' kg' : '—' }}
                </p>
            </div>
            <div class="sketch-card p-4">
                <p class="text-[11px] font-extrabold uppercase text-gray-500">Perubahan Total</p>
                <p class="font-display font-bold text-2xl mt-1 {{ $weightDelta !== null && $weightDelta < 0 ? 'text-emerald-700' : 'text-[#C25400]' }}">
                    @if ($weightDelta === null)
                        —
                    @else
                        {{ $weightDelta > 0 ? '+' : '' }}{{ number_format($weightDelta, 1, ',', '.') }} kg
                    @endif
                </p>
            </div>
            <div class="sketch-card p-4">
                <p class="text-[11px] font-extrabold uppercase text-gray-500">BMI Terakhir</p>
                <p class="font-display font-bold text-2xl text-[#111111] mt-1">
                    {{ $latestProgress?->bmi ? number_format((float) $latestProgress->bmi, 1, ',', '.') : '—' }}
                </p>
            </div>
            <div class="sketch-card p-4">
                <p class="text-[11px] font-extrabold uppercase text-gray-500">Target Berat</p>
                <p class="font-display font-bold text-2xl text-[#111111] mt-1">
                    {{ $latestProgress?->target_kg ? number_format((float) $latestProgress->target_kg, 1, ',', '.').' kg' : '—' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Form Catat Berat Badan --}}
            <div class="lg:col-span-4 sketch-card p-5 space-y-4">
                <div>
                    <h3 class="font-display font-bold text-lg text-[#111111]">Catat Berat Badan</h3>
                    <p class="text-xs text-gray-600">Catat rutin seminggu sekali untuk memantau hasil Cutting / Bulking.</p>
                </div>
                <form method="POST" action="{{ route('member.progress.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="sketch-input text-sm font-bold">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Berat (kg)</label>
                            <input type="number" step="0.1" min="20" max="300" name="berat_kg" value="{{ old('berat_kg') }}" required placeholder="68.5" class="sketch-input text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold uppercase mb-1">Tinggi (cm)</label>
                            <input type="number" step="0.5" min="90" max="240" name="tinggi_cm" value="{{ old('tinggi_cm', $latestProgress?->tinggi_cm) }}" placeholder="170" class="sketch-input text-sm font-bold">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Target Berat (kg — Opsional)</label>
                        <input type="number" step="0.1" min="20" max="300" name="target_kg" value="{{ old('target_kg', $latestProgress?->target_kg) }}" placeholder="65" class="sketch-input text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Catatan (Opsional)</label>
                        <input type="text" name="catatan" value="{{ old('catatan') }}" placeholder="Contoh: Minggu ke-2 program cutting" class="sketch-input text-sm">
                    </div>
                    <button type="submit" class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">Simpan Progres</button>
                </form>
            </div>

            {{-- Grafik + Tabel Riwayat Berat Badan --}}
            <div class="lg:col-span-8 space-y-5">
                <div class="sketch-card p-5">
                    <h3 class="font-display font-bold text-base text-[#111111] mb-3">Grafik Perkembangan Berat Badan (kg)</h3>
                    @if ($progressDesc->isEmpty())
                        <p class="py-10 text-center text-sm font-semibold text-gray-500">Tambahkan minimal 1 catatan berat badan untuk menampilkan grafik progres.</p>
                    @else
                        <div class="h-60">
                            <canvas id="weightProgressChart"></canvas>
                        </div>
                    @endif
                </div>

                <div class="sketch-card overflow-hidden">
                    <div class="bg-[#111111] text-[#FFC400] px-5 py-3 flex items-center justify-between">
                        <h3 class="font-display font-bold text-sm">Riwayat Pengukuran</h3>
                        <span class="text-xs font-bold text-white/80">{{ $progressDesc->count() }} data</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#FFF4CC] border-b-2 border-[#111111] text-xs font-extrabold uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Berat</th>
                                    <th class="px-4 py-2.5">BMI</th>
                                    <th class="px-4 py-2.5">Catatan</th>
                                    <th class="px-4 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($progressDesc as $p)
                                    <tr class="hover:bg-[#FFFBF0]">
                                        <td class="px-4 py-2.5 text-xs font-bold whitespace-nowrap">{{ $p->tanggal->translatedFormat('d M Y') }}</td>
                                        <td class="px-4 py-2.5 font-display font-bold">{{ number_format((float) $p->berat_kg, 1, ',', '.') }} kg</td>
                                        <td class="px-4 py-2.5 text-xs font-bold">{{ $p->bmi ? number_format((float) $p->bmi, 1, ',', '.') : '-' }}</td>
                                        <td class="px-4 py-2.5 text-xs text-gray-600">{{ $p->catatan ?: '-' }}</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                        @click="openEditProgress({
                                                            url: '{{ route('member.progress.update', $p) }}',
                                                            tanggal: '{{ $p->tanggal->toDateString() }}',
                                                            berat_kg: '{{ (float) $p->berat_kg }}',
                                                            tinggi_cm: '{{ $p->tinggi_cm ? (float) $p->tinggi_cm : '' }}',
                                                            target_kg: '{{ $p->target_kg ? (float) $p->target_kg : '' }}',
                                                            catatan: @js($p->catatan ?? '')
                                                        })"
                                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-[11px]">Ubah</button>
                                                <form method="POST" action="{{ route('member.progress.destroy', $p) }}" data-confirm="Hapus catatan berat badan ini?" class="inline">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-[11px] text-[#C25400]">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500 font-semibold">Belum ada data berat badan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL UBAH WORKOUT LOG --}}
    <div x-show="editWorkoutModal"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="editWorkoutModal = false"
         data-lenis-prevent
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="editWorkoutModal = false">
            <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h3 class="font-display font-bold text-base text-[#111111]">Ubah Catatan Latihan</h3>
                <button type="button" @click="editWorkoutModal = false" title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editWorkoutForm.url" class="p-5 space-y-3">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Tanggal</label>
                        <input type="date" name="tanggal" x-model="editWorkoutForm.tanggal" required class="sketch-input text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Nama Gerakan</label>
                        <input type="text" name="nama_gerakan" x-model="editWorkoutForm.nama_gerakan" required class="sketch-input text-sm font-bold">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Beban (kg)</label>
                        <input type="number" step="0.5" min="0" max="999" name="beban_kg" x-model="editWorkoutForm.beban_kg" required class="sketch-input text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Set</label>
                        <input type="number" min="1" max="50" name="jumlah_set" x-model="editWorkoutForm.jumlah_set" required class="sketch-input text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Repetisi</label>
                        <input type="number" min="1" max="500" name="jumlah_reps" x-model="editWorkoutForm.jumlah_reps" required class="sketch-input text-sm font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Catatan (Opsional)</label>
                    <input type="text" name="catatan" x-model="editWorkoutForm.catatan" class="sketch-input text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editWorkoutModal = false" class="sketch-btn sketch-btn-white px-4 py-2 text-xs">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-2 text-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL UBAH PROGRES BERAT BADAN --}}
    <div x-show="editProgressModal"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="editProgressModal = false"
         data-lenis-prevent
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="editProgressModal = false">
            <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h3 class="font-display font-bold text-base text-[#111111]">Ubah Progres Berat Badan</h3>
                <button type="button" @click="editProgressModal = false" title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editProgressForm.url" class="p-5 space-y-3">
                @csrf @method('PUT')
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Tanggal</label>
                    <input type="date" name="tanggal" x-model="editProgressForm.tanggal" required class="sketch-input text-sm font-bold">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Berat (kg)</label>
                        <input type="number" step="0.1" min="20" max="300" name="berat_kg" x-model="editProgressForm.berat_kg" required class="sketch-input text-sm font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase mb-1">Tinggi (cm)</label>
                        <input type="number" step="0.5" min="90" max="240" name="tinggi_cm" x-model="editProgressForm.tinggi_cm" class="sketch-input text-sm font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Target Berat (kg — Opsional)</label>
                    <input type="number" step="0.1" min="20" max="300" name="target_kg" x-model="editProgressForm.target_kg" class="sketch-input text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-extrabold uppercase mb-1">Catatan (Opsional)</label>
                    <input type="text" name="catatan" x-model="editProgressForm.catatan" class="sketch-input text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editProgressModal = false" class="sketch-btn sketch-btn-white px-4 py-2 text-xs">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-2 text-xs">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function workoutProgressApp(cfg) {
        return {
            tab: cfg.initialTab || 'workout',
            timerMode: 'rest',
            gerakan: '',
            catatanWorkout: @js(old('catatan', '')),
            timerDefault: 60,
            timerSeconds: 60,
            manualMin: 1,
            manualSec: 0,
            alarmEnabled: true,
            alarmRinging: false,
            alarmModalOpen: false,
            alarmLoopHandle: null,
            timerRunning: false,
            timerHandle: null,
            audioCtx: null,
            beepAudio: null,
            swExercise: 'Plank',
            swMs: 0,
            swRunning: false,
            swStartAt: 0,
            swHandle: null,
            swLaps: [],
            editWorkoutModal: false,
            editWorkoutForm: { url: '', tanggal: '', nama_gerakan: '', beban_kg: '', jumlah_set: '', jumlah_reps: '', catatan: '' },
            editProgressModal: false,
            editProgressForm: { url: '', tanggal: '', berat_kg: '', tinggi_cm: '', target_kg: '', catatan: '' },
            chartInstance: null,

            openEditWorkout(data) {
                this.editWorkoutForm = { ...data };
                this.editWorkoutModal = true;
            },

            openEditProgress(data) {
                this.editProgressForm = { ...data };
                this.editProgressModal = true;
            },

            init() {
                if (this.tab === 'progress') {
                    this.$nextTick(() => this.renderWeightChart());
                }
            },

            switchTab(next) {
                this.tab = next;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', next);
                window.history.replaceState({}, '', url);
                if (next === 'progress') {
                    this.$nextTick(() => this.renderWeightChart());
                }
            },

            get formattedTimer() {
                const m = String(Math.floor(this.timerSeconds / 60)).padStart(2, '0');
                const s = String(this.timerSeconds % 60).padStart(2, '0');
                return `${m}:${s}`;
            },

            setTimer(sec) {
                this.dismissAlarm();
                this.stopTimer();
                this.timerDefault = sec;
                this.timerSeconds = sec;
                this.manualMin = Math.floor(sec / 60);
                this.manualSec = sec % 60;
            },

            applyManualTimer() {
                const m = Math.max(0, Math.min(59, parseInt(this.manualMin, 10) || 0));
                const s = Math.max(0, Math.min(59, parseInt(this.manualSec, 10) || 0));
                const total = (m * 60) + s;
                if (total > 0) {
                    this.dismissAlarm();
                    this.stopTimer();
                    this.timerDefault = total;
                    this.timerSeconds = total;
                }
            },

            toggleTimer() {
                this.dismissAlarm();
                this.unlockAudio();
                if (this.timerRunning) {
                    this.stopTimer();
                    return;
                }
                if (this.timerSeconds <= 0) {
                    this.timerSeconds = this.timerDefault;
                }
                if (!this.alarmEnabled) this.triggerVibrate([40]);
                this.timerRunning = true;
                this.timerHandle = setInterval(() => {
                    if (this.timerSeconds > 1) {
                        this.timerSeconds--;
                    } else {
                        this.timerSeconds = 0;
                        this.stopTimer();
                        this.onTimerFinished();
                    }
                }, 1000);
            },

            stopTimer() {
                this.timerRunning = false;
                if (this.timerHandle) {
                    clearInterval(this.timerHandle);
                    this.timerHandle = null;
                }
            },

            resetTimer() {
                this.dismissAlarm();
                this.stopTimer();
                this.timerSeconds = this.timerDefault;
            },

            onTimerFinished() {
                this.alarmRinging = true;
                this.alarmModalOpen = true;
                clearInterval(this.alarmLoopHandle);

                if (this.alarmEnabled) {
                    this.playBeep();
                    this.alarmLoopHandle = setInterval(() => {
                        if (!this.alarmRinging) return;
                        this.playBeep();
                    }, 1800);
                } else {
                    // Alarm suara OFF -> otomatis Mode Getar
                    this.triggerVibrate([300, 120, 300, 120, 400]);
                    this.alarmLoopHandle = setInterval(() => {
                        if (!this.alarmRinging) return;
                        this.triggerVibrate([250, 120, 250]);
                    }, 1800);
                }
            },

            dismissAlarm() {
                this.alarmRinging = false;
                this.alarmModalOpen = false;
                if (this.alarmLoopHandle) {
                    clearInterval(this.alarmLoopHandle);
                    this.alarmLoopHandle = null;
                }
                if (this.beepAudio) {
                    try { this.beepAudio.pause(); this.beepAudio.currentTime = 0; } catch (e) {}
                }
                if (navigator.vibrate) {
                    try { navigator.vibrate(0); } catch (e) {}
                }
            },

            triggerVibrate(pattern) {
                if (navigator.vibrate) {
                    try { navigator.vibrate(pattern); } catch (e) {}
                }
            },

            unlockAudio() {
                try {
                    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                    if (AudioContextClass) {
                        if (!this.audioCtx) this.audioCtx = new AudioContextClass();
                        if (this.audioCtx.state === 'suspended') this.audioCtx.resume();
                        const buf = this.audioCtx.createBuffer(1, 1, 22050);
                        const src = this.audioCtx.createBufferSource();
                        src.buffer = buf;
                        src.connect(this.audioCtx.destination);
                        src.start(0);
                    }
                    if (!this.beepAudio) {
                        this.beepAudio = new Audio(this.buildBeepWavDataUri());
                        this.beepAudio.preload = 'auto';
                        this.beepAudio.muted = true;
                        const p = this.beepAudio.play();
                        if (p && p.then) {
                            p.then(() => {
                                this.beepAudio.pause();
                                this.beepAudio.currentTime = 0;
                                this.beepAudio.muted = false;
                            }).catch(() => { this.beepAudio.muted = false; });
                        }
                    }
                } catch (e) {}
            },

            buildBeepWavDataUri() {
                const sampleRate = 8000;
                const duration = 0.45;
                const numSamples = Math.floor(sampleRate * duration);
                const buffer = new ArrayBuffer(44 + numSamples);
                const view = new DataView(buffer);
                const writeStr = (off, s) => { for (let i = 0; i < s.length; i++) view.setUint8(off + i, s.charCodeAt(i)); };
                writeStr(0, 'RIFF');
                view.setUint32(4, 36 + numSamples, true);
                writeStr(8, 'WAVE');
                writeStr(12, 'fmt ');
                view.setUint32(16, 16, true);
                view.setUint16(20, 1, true);
                view.setUint16(22, 1, true);
                view.setUint32(24, sampleRate, true);
                view.setUint32(28, sampleRate, true);
                view.setUint16(32, 1, true);
                view.setUint16(34, 8, true);
                writeStr(36, 'data');
                view.setUint32(40, numSamples, true);
                for (let i = 0; i < numSamples; i++) {
                    const t = i / sampleRate;
                    const env = (t < 0.14 || (t > 0.22 && t < 0.38)) ? 1 : 0;
                    const sample = 128 + Math.round(90 * env * Math.sin(2 * Math.PI * 880 * t));
                    view.setUint8(44 + i, sample);
                }
                let binary = '';
                const bytes = new Uint8Array(buffer);
                for (let i = 0; i < bytes.length; i++) binary += String.fromCharCode(bytes[i]);
                return 'data:audio/wav;base64,' + btoa(binary);
            },

            playBeep() {
                try {
                    if (this.beepAudio) {
                        this.beepAudio.muted = false;
                        this.beepAudio.currentTime = 0;
                        this.beepAudio.play().catch(() => {});
                    }
                    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                    if (AudioContextClass) {
                        if (!this.audioCtx) this.audioCtx = new AudioContextClass();
                        if (this.audioCtx.state === 'suspended') this.audioCtx.resume();
                        [0, 0.22, 0.44].forEach((offset) => {
                            const osc = this.audioCtx.createOscillator();
                            const gain = this.audioCtx.createGain();
                            osc.type = 'sine';
                            osc.frequency.value = 880;
                            gain.gain.value = 0.25;
                            osc.connect(gain);
                            gain.connect(this.audioCtx.destination);
                            osc.start(this.audioCtx.currentTime + offset);
                            osc.stop(this.audioCtx.currentTime + offset + 0.16);
                        });
                    }
                } catch (e) {}
            },

            get formattedStopwatch() {
                const totalTenths = Math.floor(this.swMs / 100);
                const tenths = totalTenths % 10;
                const totalSec = Math.floor(totalTenths / 10);
                const m = String(Math.floor(totalSec / 60)).padStart(2, '0');
                const s = String(totalSec % 60).padStart(2, '0');
                return `${m}:${s}.${tenths}`;
            },

            toggleStopwatch() {
                if (!this.alarmEnabled) this.triggerVibrate([35]);
                if (this.swRunning) {
                    this.swRunning = false;
                    clearInterval(this.swHandle);
                    this.swHandle = null;
                    return;
                }
                this.swStartAt = Date.now() - this.swMs;
                this.swRunning = true;
                this.swHandle = setInterval(() => {
                    this.swMs = Date.now() - this.swStartAt;
                }, 100);
            },

            recordLap() {
                if (this.swMs <= 0) return;
                if (!this.alarmEnabled) this.triggerVibrate([30]);
                this.swLaps.push(this.formattedStopwatch);
            },

            resetStopwatch() {
                this.swRunning = false;
                if (this.swHandle) {
                    clearInterval(this.swHandle);
                    this.swHandle = null;
                }
                this.swMs = 0;
                this.swLaps = [];
            },

            applyStopwatchToForm() {
                const secs = Math.max(1, Math.round(this.swMs / 1000));
                this.gerakan = this.swExercise || 'Plank';
                this.catatanWorkout = `Durasi tahan: ${this.formattedStopwatch} (${secs} detik)`;
                if (!this.alarmEnabled) this.triggerVibrate([50]);
            },

            renderWeightChart() {
                const canvas = document.getElementById('weightProgressChart');
                if (!canvas || !window.Chart || !cfg.chartLabels.length) return;
                if (this.chartInstance) {
                    this.chartInstance.destroy();
                }
                const datasets = [{
                    label: 'Berat Badan (kg)',
                    data: cfg.chartWeights,
                    borderColor: '#111111',
                    backgroundColor: 'rgba(255, 196, 0, 0.35)',
                    borderWidth: 3,
                    pointBackgroundColor: '#FF7A00',
                    pointBorderColor: '#111111',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    tension: 0.3,
                    fill: true,
                }];
                if (cfg.chartTarget) {
                    datasets.push({
                        label: 'Target (' + cfg.chartTarget + ' kg)',
                        data: cfg.chartLabels.map(() => cfg.chartTarget),
                        borderColor: '#10B981',
                        borderWidth: 2,
                        borderDash: [6, 6],
                        pointRadius: 0,
                        fill: false,
                    });
                }
                this.chartInstance = new window.Chart(canvas, {
                    type: 'line',
                    data: { labels: cfg.chartLabels, datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: true } },
                        scales: { y: { beginAtZero: false } },
                    },
                });
            },
        };
    }
</script>
@endpush
