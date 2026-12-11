@extends('layouts.dashboard')
@section('title', 'Kalkulator TDEE Pro')
@section('page-title', 'Kalkulator TDEE & Nutrisi Pro')
@section('page-subtitle', $role === 'trainer' ? 'Hitung kebutuhan kalori, makronutrisi, BMI, dan air harian untuk diri sendiri maupun klien member Anda.' : 'Analisis kalori harian, makronutrisi (Protein/Karbo/Lemak), BMI, berat ideal, dan kebutuhan air khusus Member Lifeup Fitness.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5"
     x-data="tdeeProCalculator({
         role: '{{ $role }}',
         defaultGender: '{{ $user->jenis_kelamin ?? 'L' }}',
         defaultName: '{{ addslashes($user->nama_lengkap) }}',
         printBaseUrl: '{{ route($role.'.tdee.cetak') }}'
     })">

    {{-- KOLOM KIRI: FORM INPUT PRO --}}
    <div class="lg:col-span-5 sketch-card p-5 space-y-4">
        <div class="flex items-center justify-between gap-2 pb-2 border-b-2 border-dashed border-gray-300">
            <div>
                <h2 class="font-display font-bold text-lg text-[#111111]">Data Pengukuran</h2>
                <p class="text-xs text-gray-600">Masukkan angka pengukuran aktual Anda.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#111111] text-[#FFC400] text-[10px] font-extrabold uppercase tracking-wider">PRO EDITION</span>
        </div>

        @if ($role === 'trainer' && $members->isNotEmpty())
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Hitung Untuk Klien / Member (Opsional)</label>
                <select x-model="selectedClient" @change="applyClientPreset()" class="sketch-input text-sm font-bold">
                    <option value="">— Hitung Mandiri ({{ $user->nama_lengkap }}) —</option>
                    @foreach ($members as $m)
                        <option value="{{ $m->id }}|{{ $m->nama_lengkap }}|{{ $m->jenis_kelamin }}">{{ $m->username }} — {{ $m->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Gender</label>
                <select x-model="gender" class="sketch-input text-sm font-bold">
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Usia (Tahun)</label>
                <input type="number" min="10" max="90" x-model="age" placeholder="Contoh: 24" class="sketch-input text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Tinggi Badan (cm)</label>
                <input type="number" min="90" max="240" x-model="height" placeholder="Contoh: 170" class="sketch-input text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Berat Badan (kg)</label>
                <input type="number" min="20" max="250" x-model="weight" placeholder="Contoh: 65" class="sketch-input text-sm font-bold">
            </div>
        </div>

        <div>
            <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Tingkat Aktivitas Harian</label>
            <select x-model.number="activity" class="sketch-input text-sm font-bold">
                <option value="1.2">Sedentari — Jarang olahraga / kerja duduk</option>
                <option value="1.375">Ringan — Olahraga ringan 1–3x / minggu</option>
                <option value="1.55">Sedang — Olahraga rutin 3–5x / minggu</option>
                <option value="1.725">Aktif — Latihan intens 6–7x / minggu</option>
                <option value="1.9">Sangat Aktif — Atlet / latihan 2x sehari</option>
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Target Program</label>
                <select x-model="goal" class="sketch-input text-sm font-bold">
                    <option value="cutting">Cutting (−450 kkal / Fat Loss)</option>
                    <option value="maintain">Maintain (Stabilkan BB)</option>
                    <option value="bulking">Bulking (+350 kkal / Massa Otot)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Pola Makronutrisi</label>
                <select x-model="macroPreset" class="sketch-input text-sm font-bold">
                    <option value="balanced">Seimbang (30P / 40K / 30L)</option>
                    <option value="high_protein">Tinggi Protein (35P / 40K / 25L)</option>
                    <option value="low_carb">Low-Carb (35P / 25K / 40L)</option>
                </select>
            </div>
        </div>

        <div class="pt-2 space-y-2">
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="resetForm()" class="sketch-btn sketch-btn-white px-4 py-2 text-xs">
                    Reset
                </button>
                <button type="button" @click="copySummary()" :disabled="tdee === 0"
                        class="sketch-btn sketch-btn-yellow px-4 py-2 text-xs flex-1 disabled:opacity-50">
                    <span x-text="copied ? '✓ Ringkasan Tersalin!' : (role === 'trainer' ? '📋 Salin Ringkasan Klien' : '📋 Salin Target Harian Saya')"></span>
                </button>
            </div>
            <a :href="tdee > 0 ? printUrl : '#'"
               :target="tdee > 0 ? '_blank' : null"
               @click="if (tdee === 0) $event.preventDefault()"
               :class="tdee === 0 ? 'opacity-50 pointer-events-none' : ''"
               class="w-full sketch-btn sketch-btn-orange px-4 py-2.5 text-xs">
                🖨️ Cetak Target Harian Saya (PDF)
            </a>
        </div>
    </div>

    {{-- KOLOM KANAN: HASIL LENGKAP PRO (KALORI, MAKRO, BMI, BERAT IDEAL, AIR HARIAN) --}}
    <div class="lg:col-span-7 space-y-5">
        {{-- Ringkasan Kalori & 3 Target --}}
        <div class="sketch-card-yellow p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#111111]/80 block">
                        Target Kalori Harian (<span x-text="goalLabel"></span>)
                    </span>
                    <div class="flex items-baseline gap-2 mt-0.5">
                        <span class="font-display font-bold text-4xl text-[#111111] tabular-nums" x-text="formatNum(targetCalories)"></span>
                        <span class="font-bold text-sm text-[#111111]">kkal / hari</span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <span class="px-3 py-1 rounded-full bg-[#111111] text-[#FFC400] font-display font-bold text-xs"
                          x-text="'TDEE: ' + formatNum(tdee) + ' kkal'"></span>
                    <span class="px-3 py-0.5 rounded-full bg-white border-2 border-[#111111] text-[#111111] font-bold text-[11px]"
                          x-text="'BMR: ' + formatNum(bmr) + ' kkal'"></span>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2.5 text-center">
                <button type="button" @click="goal = 'cutting'"
                        :class="goal === 'cutting' ? 'bg-[#111111] text-[#FFC400] shadow-[3px_3px_0px_#FF7A00]' : 'bg-white text-[#111111]'"
                        class="p-3 rounded-xl border-2 border-[#111111] transition cursor-pointer">
                    <span class="text-[10px] font-extrabold uppercase block opacity-80">Cutting</span>
                    <span class="font-display font-bold text-lg tabular-nums block" x-text="formatNum(cuttingCalories)"></span>
                    <span class="text-[10px] font-bold opacity-80">kkal/hari</span>
                </button>
                <button type="button" @click="goal = 'maintain'"
                        :class="goal === 'maintain' ? 'bg-[#111111] text-[#FFC400] shadow-[3px_3px_0px_#FF7A00]' : 'bg-white text-[#111111]'"
                        class="p-3 rounded-xl border-2 border-[#111111] transition cursor-pointer">
                    <span class="text-[10px] font-extrabold uppercase block opacity-80">Maintain</span>
                    <span class="font-display font-bold text-lg tabular-nums block" x-text="formatNum(tdee)"></span>
                    <span class="text-[10px] font-bold opacity-80">kkal/hari</span>
                </button>
                <button type="button" @click="goal = 'bulking'"
                        :class="goal === 'bulking' ? 'bg-[#111111] text-[#FFC400] shadow-[3px_3px_0px_#FF7A00]' : 'bg-white text-[#111111]'"
                        class="p-3 rounded-xl border-2 border-[#111111] transition cursor-pointer">
                    <span class="text-[10px] font-extrabold uppercase block opacity-80">Bulking</span>
                    <span class="font-display font-bold text-lg tabular-nums block" x-text="formatNum(bulkingCalories)"></span>
                    <span class="text-[10px] font-bold opacity-80">kkal/hari</span>
                </button>
            </div>
        </div>

        {{-- Rincian Makronutrisi Harian (Eksklusif PRO) --}}
        <div class="sketch-card p-5 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-display font-bold text-base text-[#111111]">Rincian Makronutrisi Harian</h3>
                <span class="text-xs font-bold text-[#C25400]" x-text="macroRatios.label"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3.5 rounded-xl bg-[#FFFBF0] border-2 border-[#111111]">
                    <div class="flex items-center justify-between text-xs font-extrabold">
                        <span>🥩 Protein</span>
                        <span class="text-[#C25400]" x-text="macroRatios.p + '%'"></span>
                    </div>
                    <p class="font-display font-bold text-2xl text-[#111111] mt-1 tabular-nums" x-text="macros.protein + ' g'"></p>
                    <p class="text-[11px] font-semibold text-gray-600" x-text="formatNum(macros.protein * 4) + ' kkal'"></p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#FFFBF0] border-2 border-[#111111]">
                    <div class="flex items-center justify-between text-xs font-extrabold">
                        <span>🍚 Karbohidrat</span>
                        <span class="text-[#C25400]" x-text="macroRatios.c + '%'"></span>
                    </div>
                    <p class="font-display font-bold text-2xl text-[#111111] mt-1 tabular-nums" x-text="macros.carbs + ' g'"></p>
                    <p class="text-[11px] font-semibold text-gray-600" x-text="formatNum(macros.carbs * 4) + ' kkal'"></p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#FFFBF0] border-2 border-[#111111]">
                    <div class="flex items-center justify-between text-xs font-extrabold">
                        <span>🥑 Lemak Sehat</span>
                        <span class="text-[#C25400]" x-text="macroRatios.f + '%'"></span>
                    </div>
                    <p class="font-display font-bold text-2xl text-[#111111] mt-1 tabular-nums" x-text="macros.fat + ' g'"></p>
                    <p class="text-[11px] font-semibold text-gray-600" x-text="formatNum(macros.fat * 9) + ' kkal'"></p>
                </div>
            </div>

            {{-- Rekomendasi Kebutuhan Protein Berbasis Berat Badan (1,6x BB - 2,6x BB) --}}
            <div class="p-3.5 rounded-xl bg-[#FFF4CC] border-2 border-[#111111] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#C25400] block">Rentang Protein Optimal Berdasarkan Berat Badan</span>
                    <p class="font-display font-bold text-base text-[#111111] mt-0.5 tabular-nums">
                        <span x-text="proteinMin"></span> g &ndash; <span x-text="proteinMax"></span> g / hari
                    </p>
                </div>
                <div class="flex items-center gap-2 text-[11px] font-bold shrink-0">
                    <span class="px-2.5 py-1 rounded-lg bg-white border-2 border-[#111111]">Min (1,6×BB): <strong x-text="proteinMin + 'g'"></strong></span>
                    <span class="px-2.5 py-1 rounded-lg bg-[#FFC400] border-2 border-[#111111]">Max (2,6×BB): <strong x-text="proteinMax + 'g'"></strong></span>
                </div>
            </div>
        </div>

        {{-- Analisis BMI, Berat Ideal & Kebutuhan Air Harian --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sketch-card p-4">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-gray-600 block">Indeks BMI</span>
                <p class="font-display font-bold text-2xl text-[#111111] mt-1 tabular-nums" x-text="bmi > 0 ? bmi.toFixed(1) : '0.0'"></p>
                <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full border-2 border-[#111111] text-[11px] font-bold"
                      :class="bmiBadgeClass" x-text="bmiLabel"></span>
            </div>
            <div class="sketch-card p-4">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-gray-600 block">Rentang Berat Ideal</span>
                <p class="font-display font-bold text-xl text-[#111111] mt-1 tabular-nums" x-text="idealWeightRange"></p>
                <p class="text-[11px] font-semibold text-gray-600 mt-1">Acuan BMI sehat 18.5 – 24.9</p>
            </div>
            <div class="sketch-card p-4">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-gray-600 block">Target Air Minum</span>
                <p class="font-display font-bold text-2xl text-[#111111] mt-1 tabular-nums" x-text="waterLiters + ' L'"></p>
                <p class="text-[11px] font-semibold text-gray-600 mt-1">≈ 35 ml × berat badan / hari</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function tdeeProCalculator(cfg) {
        return {
            role: cfg.role,
            clientId: '',
            clientName: cfg.defaultName,
            selectedClient: '',
            gender: cfg.defaultGender || 'L',
            age: '',
            height: '',
            weight: '',
            activity: 1.55,
            goal: 'maintain',
            macroPreset: 'balanced',
            copied: false,

            applyClientPreset() {
                if (!this.selectedClient) {
                    this.clientId = '';
                    this.clientName = cfg.defaultName;
                    this.gender = cfg.defaultGender || 'L';
                    return;
                }
                const [id, name, g] = this.selectedClient.split('|');
                this.clientId = id || '';
                this.clientName = name || cfg.defaultName;
                if (g === 'L' || g === 'P') this.gender = g;
            },

            resetForm() {
                this.age = '';
                this.height = '';
                this.weight = '';
                this.copied = false;
            },

            get bmr() {
                const w = Number(this.weight);
                const h = Number(this.height);
                const a = Number(this.age);
                if (!w || w < 20 || !h || h < 90 || !a || a < 10) return 0;
                const base = (10 * w) + (6.25 * h) - (5 * a);
                return Math.round(this.gender === 'L' ? base + 5 : base - 161);
            },

            get tdee() {
                return this.bmr > 0 ? Math.round(this.bmr * Number(this.activity || 1.55)) : 0;
            },

            get cuttingCalories() {
                return this.tdee > 0 ? Math.max(1200, this.tdee - 450) : 0;
            },

            get bulkingCalories() {
                return this.tdee > 0 ? this.tdee + 350 : 0;
            },

            get targetCalories() {
                if (this.goal === 'cutting') return this.cuttingCalories;
                if (this.goal === 'bulking') return this.bulkingCalories;
                return this.tdee;
            },

            get goalLabel() {
                return this.goal === 'cutting' ? 'Cutting' : (this.goal === 'bulking' ? 'Bulking' : 'Maintain');
            },

            get macroRatios() {
                if (this.macroPreset === 'high_protein') return { p: 35, c: 40, f: 25, label: 'Tinggi Protein (35/40/25)' };
                if (this.macroPreset === 'low_carb') return { p: 35, c: 25, f: 40, label: 'Low-Carb (35/25/40)' };
                return { p: 30, c: 40, f: 30, label: 'Seimbang (30/40/30)' };
            },

            get macros() {
                const cal = this.targetCalories;
                if (!cal) return { protein: 0, carbs: 0, fat: 0 };
                const r = this.macroRatios;
                return {
                    protein: Math.round((cal * (r.p / 100)) / 4),
                    carbs: Math.round((cal * (r.c / 100)) / 4),
                    fat: Math.round((cal * (r.f / 100)) / 9),
                };
            },

            get bmi() {
                const h = Number(this.height) / 100;
                const w = Number(this.weight);
                if (!h || h <= 0.5 || !w || w <= 10) return 0;
                return w / (h * h);
            },

            get bmiLabel() {
                if (!this.bmi) return 'Belum dihitung';
                if (this.bmi < 18.5) return 'Kurus';
                if (this.bmi < 25) return 'Ideal ✓';
                if (this.bmi < 30) return 'Berlebih';
                return 'Obesitas';
            },

            get bmiBadgeClass() {
                if (!this.bmi) return 'bg-gray-100 text-gray-700';
                if (this.bmi < 18.5) return 'bg-sky-200 text-[#111111]';
                if (this.bmi < 25) return 'bg-emerald-300 text-[#111111]';
                if (this.bmi < 30) return 'bg-[#FFC400] text-[#111111]';
                return 'bg-[#FF7A00] text-[#111111]';
            },

            get idealWeightRange() {
                const h = Number(this.height) / 100;
                if (!h || h <= 0.5) return '0 – 0 kg';
                const min = Math.round(18.5 * h * h);
                const max = Math.round(24.9 * h * h);
                return `${min} – ${max} kg`;
            },

            get waterLiters() {
                const w = Number(this.weight);
                if (!w || w <= 0) return '0.0';
                return ((w * 35) / 1000).toFixed(1);
            },

            get proteinMin() {
                const w = Number(this.weight);
                return w > 0 ? Math.round(w * 1.6) : 0;
            },

            get proteinMax() {
                const w = Number(this.weight);
                return w > 0 ? Math.round(w * 2.6) : 0;
            },

            get printUrl() {
                const params = new URLSearchParams({
                    member_id: this.clientId || '',
                    nama: this.clientName || '',
                    gender: this.gender,
                    age: String(this.age || 0),
                    height: String(this.height || 0),
                    weight: String(this.weight || 0),
                    activity: String(this.activity || 1.55),
                    goal: this.goal,
                    macro_preset: this.macroPreset,
                });
                return `${cfg.printBaseUrl}?${params.toString()}`;
            },

            formatNum(n) {
                return new Intl.NumberFormat('id-ID').format(Math.round(n || 0));
            },

            async copySummary() {
                if (!this.tdee) return;
                const text = [
                    `Ringkasan TDEE Pro — Lifeup Fitness`,
                    `Nama: ${this.clientName}`,
                    `Data: ${this.gender === 'L' ? 'Pria' : 'Wanita'}, ${this.age} thn, ${this.height} cm, ${this.weight} kg`,
                    `BMR: ${this.formatNum(this.bmr)} kkal | TDEE: ${this.formatNum(this.tdee)} kkal`,
                    `Target (${this.goalLabel}): ${this.formatNum(this.targetCalories)} kkal/hari`,
                    `Makro (${this.macroRatios.label}): Protein ${this.macros.protein}g • Karbo ${this.macros.carbs}g • Lemak ${this.macros.fat}g`,
                    `Rentang Protein (1,6–2,6x BB): Min ${this.proteinMin}g – Max ${this.proteinMax}g / hari`,
                    `BMI: ${this.bmi.toFixed(1)} (${this.bmiLabel}) | Berat Ideal: ${this.idealWeightRange} | Air: ${this.waterLiters} L/hari`
                ].join('\n');

                let ok = false;
                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(text);
                        ok = true;
                    } catch (e) {
                        ok = false;
                    }
                }

                if (!ok) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.top = '-9999px';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    try {
                        ok = document.execCommand('copy');
                    } catch (e) {
                        ok = false;
                    }
                    document.body.removeChild(ta);
                }

                if (ok) {
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2500);
                }
            }
        };
    }
</script>
@endpush
@endsection
