<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lifeup Fitness — Sistem Informasi Manajemen Gym</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=4">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=4">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-lifeup-fitness-192.png') }}?v=4">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#111111">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Lifeup Fitness">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $initialModal = request('modal', '');
    if ($initialModal === '' && ($errors->has('login') || session('inactivity_logout') || session('single_session_logout') || request('reason') === 'logged_in_elsewhere')) {
        $initialModal = 'login';
    }
@endphp
<body class="sketch-bg text-[#111111] min-h-screen lg:h-screen lg:overflow-hidden flex flex-col"
      x-data="authPortal({
          initialModal: '{{ $initialModal }}',
          prefillUsername: '{{ request('username', old('username', '')) }}',
          registerUrl: '{{ route('registrasi.store') }}',
          otpRequestUrl: '{{ route('password.otp.request') }}',
          otpResetUrl: '{{ route('password.otp.reset') }}',
          csrf: '{{ csrf_token() }}'
      })">

    {{-- Top Navbar --}}
    <header class="fixed top-0 left-0 right-0 z-30 h-16 bg-[#111111] text-[#FFC400] border-b-[3px] border-[#FFC400] px-3 sm:px-8 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#FFFBF0] border-2 border-[#FF7A00] overflow-hidden flex items-center justify-center shadow-[2px_2px_0px_#FF7A00] shrink-0">
                <img src="{{ asset('images/logo-lifeup-fitness.png') }}" alt="Lifeup Fitness" class="w-full h-full object-cover rounded-xl">
            </div>
            <span class="font-display font-bold text-base sm:text-xl tracking-tight whitespace-nowrap truncate">Lifeup Fitness</span>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
            <button type="button" @click="activeModal = 'login'" class="sketch-btn sketch-btn-yellow px-3 sm:px-4 py-1.5 text-xs sm:text-sm whitespace-nowrap">Sign In</button>
            <button type="button" @click="activeModal = 'register'" class="sketch-btn sketch-btn-orange px-3 sm:px-4 py-1.5 text-xs sm:text-sm whitespace-nowrap">Daftar</button>
        </div>
    </header>

    {{-- Illustrated Hero Background (Compact 1-Screen Desktop, Scrollable Mobile) --}}
    <main class="flex-1 pt-20 pb-14 lg:pt-16 lg:pb-11 px-4 sm:px-8 flex items-center justify-center relative overflow-hidden">
        {{-- Decorative Sketch SVGs --}}
        <svg class="motion-float hidden md:block absolute top-20 left-8 w-20 h-20 text-[#111111]/15 pointer-events-none" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="4">
            <rect x="12" y="32" width="14" height="36" rx="4"/>
            <rect x="74" y="32" width="14" height="36" rx="4"/>
            <line x1="26" y1="50" x2="74" y2="50"/>
        </svg>
        <svg class="motion-float hidden md:block absolute bottom-16 right-10 w-24 h-24 text-[#FF7A00]/25 pointer-events-none" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="4">
            <circle cx="50" cy="56" r="28"/>
            <path d="M36 30 C36 14, 64 14, 64 30"/>
        </svg>

        <div class="landing-hero max-w-6xl w-full grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7 items-center">
            {{-- KOLOM KIRI: GAMBARAN UMUM GYM, ALUR 3 LANGKAH & KONTAK WA --}}
            <div class="lg:col-span-6 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="landing-badge sketch-badge bg-[#FFC400] text-[#111111] shadow-[2px_2px_0px_#111111]">⚡ SMART GYM ECOSYSTEM • QRIS REALTIME</span>
                    <div x-data="gymStatusIndicator({{ Js::from(\App\Models\TentangKami::operatingSchedule($tentangKami)) }})"
                         x-init="init()"
                         :title="tooltip"
                         :class="status === 'buka' ? 'bg-emerald-100 text-emerald-950' : (status === 'istirahat' ? 'bg-amber-100 text-amber-950' : 'bg-red-100 text-red-950')"
                         class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-[#111111] shadow-[2px_2px_0px_#111111] text-[11px] font-extrabold uppercase tracking-wide select-none">
                        <span class="w-2 h-2 rounded-full"
                              :class="status === 'buka' ? 'bg-emerald-500 animate-pulse' : (status === 'istirahat' ? 'bg-amber-500 animate-pulse' : 'bg-red-500')"></span>
                        <span x-text="label"></span>
                        <span class="font-bold normal-case opacity-85" x-show="detail" x-text="'• ' + detail"></span>
                    </div>
                </div>
                <h1 class="landing-title font-display font-bold text-3xl sm:text-4xl lg:text-[42px] leading-[1.12] text-[#111111]">
                    Level Up Tubuhmu di <span class="landing-highlight bg-[#FFC400] px-2 rounded-lg border-2 border-[#111111] shadow-[3px_3px_0px_#111111] inline-block">Lifeup Fitness</span>
                </h1>
                <div class="landing-desc text-sm sm:text-[15px] text-gray-800 font-medium leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5">
                    {!! $tentangKami->deskripsi ?? 'Pusat kebugaran modern dengan peralatan lengkap, kelas latihan dinamis, serta personal trainer bersertifikat untuk mendampingi transformasi kesehatan Anda.' !!}
                </div>

                {{-- Panduan Cara Daftar 3 Langkah + Info Operasional + Tombol Tanya Admin via WA --}}
                <div class="landing-info sketch-card p-3.5 bg-[#FFF4CC] space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-display font-bold text-xs sm:text-sm text-[#111111]">Cara Bergabung (3 Langkah Mudah)</p>
                        <span class="px-2 py-0.5 rounded-full bg-[#111111] text-[#FFC400] text-[10px] font-extrabold uppercase tracking-wider shrink-0">Aktif Instan</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-[11px] font-bold">
                        <div class="bg-white border-2 border-[#111111] rounded-xl p-2 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-[#FFC400] border border-[#111111] flex items-center justify-center shrink-0 text-[10px] font-extrabold">1</span>
                            <span class="leading-tight">Isi Data &amp; Paket</span>
                        </div>
                        <div class="bg-white border-2 border-[#111111] rounded-xl p-2 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-[#FF7A00] text-white border border-[#111111] flex items-center justify-center shrink-0 text-[10px] font-extrabold">2</span>
                            <span class="leading-tight">Scan QRIS</span>
                        </div>
                        <div class="bg-white border-2 border-[#111111] rounded-xl p-2 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-[#111111] text-[#FFC400] border border-[#111111] flex items-center justify-center shrink-0 text-[10px] font-extrabold">3</span>
                            <span class="leading-tight">Akun &amp; ID Aktif</span>
                        </div>
                    </div>

                    @php
                        $jamRaw = $tentangKami?->jam_operasional;
                        $jamItems = [];
                        if (is_array($jamRaw)) {
                            if (isset($jamRaw['html']) && is_string($jamRaw['html'])) {
                                $clean = preg_replace('/<\/(li|p|div|br)\s*>/i', "\n", $jamRaw['html']);
                                $clean = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES, 'UTF-8');
                                foreach (preg_split('/\r?\n|•/', $clean) as $line) {
                                    $line = trim(preg_replace('/\s+/', ' ', $line));
                                    if ($line !== '') {
                                        $jamItems[] = $line;
                                    }
                                }
                            } else {
                                foreach ($jamRaw as $hari => $jam) {
                                    if (is_string($jam) && trim($jam) !== '') {
                                        $val = trim(strip_tags($jam));
                                        $jamItems[] = is_string($hari) ? "{$hari}: {$val}" : $val;
                                    }
                                }
                            }
                        } elseif (is_string($jamRaw) && trim($jamRaw) !== '') {
                            $clean = preg_replace('/<\/(li|p|div|br)\s*>/i', "\n", $jamRaw);
                            $clean = html_entity_decode(strip_tags((string) $clean), ENT_QUOTES, 'UTF-8');
                            foreach (preg_split('/\r?\n|•/', $clean) as $line) {
                                $line = trim(preg_replace('/\s+/', ' ', $line));
                                if ($line !== '') {
                                    $jamItems[] = $line;
                                }
                            }
                        }
                        $alamatRingkas = is_string($tentangKami?->alamat) ? trim(html_entity_decode(strip_tags($tentangKami->alamat), ENT_QUOTES, 'UTF-8')) : '';
                    @endphp

                    <div class="pt-2.5 border-t border-[#111111]/15 space-y-2">
                        @if (count($jamItems) > 0)
                            <div class="flex items-start gap-1.5 text-[11px] font-semibold text-gray-800 leading-snug">
                                <span class="shrink-0 mt-0.5">🕒</span>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    @foreach ($jamItems as $idx => $item)
                                        <span class="whitespace-nowrap">{{ $item }}</span>@if (!$loop->last)<span class="text-gray-400">•</span>@endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            @if ($alamatRingkas !== '')
                                <p class="text-[11px] font-semibold text-gray-700 leading-snug flex items-start gap-1.5 min-w-0">
                                    <span class="shrink-0">📍</span>
                                    <span>{{ $alamatRingkas }}</span>
                                </p>
                            @endif
                            @if ($waAdminUrl)
                                <a href="{{ $waAdminUrl }}" target="_blank" rel="noopener"
                                   class="sketch-btn bg-[#25D366] hover:bg-[#20BD5A] text-[#111111] px-3 py-1.5 text-[11px] whitespace-nowrap shrink-0 self-start sm:self-auto">
                                    <span>💬 Tanya Admin (WA)</span>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: PANEL INTERAKTIF (PRIORITAS UTAMA: KALKULATOR TDEE + PAKET + FAQ) --}}
            <div class="lg:col-span-6 space-y-2.5" x-data="landingShowcase()">
                {{-- Tab Switcher (3 Menu: Cek TDEE, Paket, FAQ) --}}
                <div class="landing-pkg-head grid grid-cols-3 gap-1.5 bg-white p-1.5 rounded-2xl border-[2.5px] border-[#111111] shadow-[4px_4px_0px_#111111]">
                    <button type="button" @click="switchTab('tdee')"
                            :class="tab === 'tdee' ? 'bg-[#FFC400] text-[#111111] border-[#111111] shadow-[2px_2px_0px_#111111]' : 'bg-transparent text-gray-700 border-transparent hover:bg-[#FFF8E1]'"
                            class="py-2 px-2 rounded-xl border-2 font-display font-bold text-xs sm:text-sm transition-all duration-200 cursor-pointer">
                        🔥 Cek TDEE
                    </button>
                    <button type="button" @click="switchTab('paket')"
                            :class="tab === 'paket' ? 'bg-[#FFC400] text-[#111111] border-[#111111] shadow-[2px_2px_0px_#111111]' : 'bg-transparent text-gray-700 border-transparent hover:bg-[#FFF8E1]'"
                            class="py-2 px-2 rounded-xl border-2 font-display font-bold text-xs sm:text-sm transition-all duration-200 cursor-pointer">
                        📦 Paket
                    </button>
                    <button type="button" @click="switchTab('faq')"
                            :class="tab === 'faq' ? 'bg-[#FFC400] text-[#111111] border-[#111111] shadow-[2px_2px_0px_#111111]' : 'bg-transparent text-gray-700 border-transparent hover:bg-[#FFF8E1]'"
                            class="py-2 px-2 rounded-xl border-2 font-display font-bold text-xs sm:text-sm transition-all duration-200 cursor-pointer">
                        ❓ FAQ
                    </button>
                </div>

                {{-- CONTAINER PANEL DENGAN ANIMASI SOFT FADE DROPDOWN DARI HEADER KE BAWAH --}}
                <div class="min-h-[360px]">
                    <div x-show="tabVisible"
                         x-transition:enter="transition ease-out duration-300 origin-top"
                         x-transition:enter-start="opacity-0 -translate-y-3 scale-[0.99]"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100 origin-top"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2">

                        {{-- TAB 1 (PRIORITAS): KALKULATOR TDEE GRATIS (VERSI DASAR) --}}
                        <div x-show="tab === 'tdee'" class="landing-pkg-card sketch-card p-4 sm:p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h2 class="font-display font-bold text-lg text-[#111111] leading-tight">Kalkulator TDEE Gratis</h2>
                                    <p class="text-xs text-gray-600 mt-0.5">Hitung estimasi kebutuhan kalori harian (TDEE &amp; BMR) dasar Anda.</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-[#FFF4CC] border-2 border-[#111111] text-[10px] font-extrabold text-[#111111] shrink-0">VERSI GRATIS</span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-gray-700 mb-1">Gender</label>
                                    <select x-model="gender" class="sketch-input py-1.5 px-2 text-xs font-bold">
                                        <option value="L">Pria</option>
                                        <option value="P">Wanita</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-gray-700 mb-1">Usia (thn)</label>
                                    <input type="number" min="10" max="85" x-model="age" placeholder="24" class="sketch-input py-1.5 px-2 text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-gray-700 mb-1">Tinggi (cm)</label>
                                    <input type="number" min="90" max="240" x-model="height" placeholder="170" class="sketch-input py-1.5 px-2 text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-gray-700 mb-1">Berat (kg)</label>
                                    <input type="number" min="20" max="250" x-model="weight" placeholder="65" class="sketch-input py-1.5 px-2 text-xs font-bold">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-extrabold uppercase tracking-wider text-gray-700 mb-1">Tingkat Aktivitas Harian</label>
                                <select x-model.number="activity" class="sketch-input py-1.5 px-2.5 text-xs font-bold">
                                    <option value="1.2">Sedentari — Jarang olahraga / kerja duduk</option>
                                    <option value="1.375">Ringan — Olahraga ringan 1–3x / minggu</option>
                                    <option value="1.55">Sedang — Olahraga rutin 3–5x / minggu</option>
                                    <option value="1.725">Aktif — Latihan intens 6–7x / minggu</option>
                                    <option value="1.9">Sangat Aktif — Atlet / latihan 2x sehari</option>
                                </select>
                            </div>

                            {{-- Hasil TDEE, BMI & 3 Target Kalori (Versi Gratis) --}}
                            <div class="p-3 rounded-2xl border-2 border-[#111111] bg-[#FFFBF0] space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-gray-600 block">Estimasi TDEE Harian</span>
                                        <span class="font-display font-bold text-2xl sm:text-3xl text-[#111111] tabular-nums" x-text="formatNum(tdee) + ' kkal'"></span>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <span class="px-2.5 py-1 rounded-full bg-[#111111] text-[#FFC400] font-display font-bold text-[11px]"
                                              x-text="'BMR: ' + formatNum(bmr)"></span>
                                        <span class="px-2.5 py-1 rounded-full border-2 border-[#111111] font-display font-bold text-[11px]"
                                              :class="bmiBadgeClass"
                                              x-text="'BMI: ' + (bmi > 0 ? bmi.toFixed(1) : '0.0') + ' (' + bmiLabel + ')'"></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 text-center">
                                    <div class="p-2 rounded-xl bg-sky-100 border-2 border-[#111111]">
                                        <span class="text-[10px] font-extrabold uppercase text-gray-700 block">Cutting</span>
                                        <span class="font-display font-bold text-sm text-[#111111] tabular-nums block" x-text="formatNum(cuttingCalories)"></span>
                                        <span class="text-[9px] font-bold text-gray-600">kkal/hari</span>
                                    </div>
                                    <div class="p-2 rounded-xl bg-[#FFC400] border-2 border-[#111111]">
                                        <span class="text-[10px] font-extrabold uppercase text-[#111111] block">Maintenance</span>
                                        <span class="font-display font-bold text-sm text-[#111111] tabular-nums block" x-text="formatNum(tdee)"></span>
                                        <span class="text-[9px] font-bold text-[#111111]">kkal/hari</span>
                                    </div>
                                    <div class="p-2 rounded-xl bg-[#FF7A00]/25 border-2 border-[#111111]">
                                        <span class="text-[10px] font-extrabold uppercase text-[#111111] block">Bulking</span>
                                        <span class="font-display font-bold text-sm text-[#111111] tabular-nums block" x-text="formatNum(bulkingCalories)"></span>
                                        <span class="text-[9px] font-bold text-gray-700">kkal/hari</span>
                                    </div>
                                </div>

                                {{-- Teaser Pembeda Fitur Member PRO --}}
                                <p class="text-[10.5px] font-semibold text-gray-700 pt-1.5 border-t border-dashed border-gray-300 leading-snug">
                                    🔒 <strong>TDEE Pro (Member &amp; Trainer):</strong> Rincian <strong>Makro (Protein, Karbo, Lemak)</strong>, Rentang Berat Ideal, Target Air Minum &amp; Salin Ringkasan.
                                </p>
                            </div>
                        </div>

                        {{-- TAB 2: INFORMASI PAKET KEANGGOTAAN & TIKET HARIAN (PER DATANG) --}}
                        <div x-show="tab === 'paket'" x-cloak class="space-y-2.5 max-h-[340px] overflow-y-auto pr-1" data-lenis-prevent>
                            {{-- Info Biaya Per Datang (Harian / Insidental) --}}
                            <div class="sketch-card p-3.5 bg-[#FFF4CC] flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="font-display font-bold text-base text-[#111111]">Tiket Harian (Per Datang)</h3>
                                        <span class="px-2 py-0.5 rounded-full bg-[#111111] text-[#FFC400] text-[10px] font-extrabold">1× Kunjungan</span>
                                    </div>
                                    <p class="text-xs text-gray-800 mt-1 leading-snug">Latihan harian bebas akses alat beban &amp; kardio tanpa daftar member — bayar langsung di kasir.</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="font-display font-bold text-lg text-[#111111] block whitespace-nowrap">Rp 25.000</span>
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#C25400] block mt-0.5">Per Datang</span>
                                </div>
                            </div>

                            @foreach ($pakets as $paket)
                                <div class="sketch-card sketch-card-hover p-3.5 flex items-center justify-between gap-4">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="font-display font-bold text-base text-[#111111]">{{ $paket->nama_paket }}</h3>
                                            <span class="px-2 py-0.5 rounded-full bg-[#FFF4CC] border border-[#111111] text-[10px] font-extrabold text-[#111111]">{{ $paket->durasi_hari }} Hari</span>
                                        </div>
                                        <p class="text-xs text-gray-700 mt-1 leading-snug">{{ Str::limit($paket->deskripsi, 85) }}</p>
                                        @if ($paket->jadwalKelas->isNotEmpty())
                                            <div class="flex flex-wrap gap-1 mt-1.5">
                                                @foreach ($paket->jadwalKelas as $k)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-[#FFF4CC] border border-[#111111] text-[10px] font-bold text-[#111111]">
                                                        ✓ {{ $k->nama_kelas }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-display font-bold text-lg text-[#111111] block whitespace-nowrap">Rp {{ number_format((float) $paket->harga, 0, ',', '.') }}</span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#C25400] block mt-0.5">Akses Penuh</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- TAB 3: FAQ RINGKAS (ACCORDION) --}}
                        <div x-show="tab === 'faq'" x-cloak class="sketch-card p-4 space-y-2 max-h-[340px] overflow-y-auto" data-lenis-prevent>
                            <h2 class="font-display font-bold text-base text-[#111111] mb-1">Pertanyaan Umum (FAQ)</h2>
                            <template x-for="(item, idx) in faqs" :key="idx">
                                <div class="rounded-xl border-2 border-[#111111] bg-[#FFFBF0] overflow-hidden">
                                    <button type="button" @click="openFaq = openFaq === idx ? null : idx"
                                            class="w-full px-3.5 py-2.5 text-left flex items-center justify-between gap-2 font-bold text-xs sm:text-sm text-[#111111] cursor-pointer">
                                        <span x-text="item.q"></span>
                                        <span class="text-base font-extrabold shrink-0" x-text="openFaq === idx ? '−' : '+'"></span>
                                    </button>
                                    <div x-show="openFaq === idx" x-cloak x-transition.opacity.duration.200ms class="px-3.5 pb-3 text-xs text-gray-700 leading-relaxed border-t border-[#111111]/15 pt-2" x-text="item.a"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    {{-- Fixed Footer --}}
    <footer class="fixed bottom-0 left-0 right-0 z-20 h-11 bg-[#111111] text-[#FFC400] border-t-[2.5px] border-[#FFC400] flex items-center justify-center px-4 text-xs font-bold">
        <p class="text-center">&copy; {{ date('Y') }} Lifeup Fitness. All rights reserved.</p>
    </footer>

    {{-- ================= MODAL LOGIN ================= --}}
    <div x-show="activeModal === 'login'"
         x-cloak
         x-transition.opacity.duration.200ms
         data-lenis-prevent
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="activeModal = null">
            <div class="bg-[#FFC400] px-5 py-4 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <svg class="w-6 h-6 text-[#111111]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M6.5 6.5v11M17.5 6.5v11M3 9.5v5M21 9.5v5M6.5 12h11"/>
                    </svg>
                    <h2 class="font-display font-bold text-xl text-[#111111]">Login Lifeup Fitness</h2>
                </div>
                <button type="button" @click="activeModal = null" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('login') }}" class="p-6 space-y-4">
                @csrf

                @if (session('inactivity_logout'))
                    <div class="p-3 rounded-xl bg-[#FFF4CC] border-2 border-[#C25400] text-xs font-bold text-[#C25400]">
                        {{ session('inactivity_logout') }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="p-3 rounded-xl bg-[#FFF4CC] border-2 border-[#111111] text-xs font-bold text-[#111111]">
                        {{ session('success') }}
                    </div>
                @endif

                <template x-if="forgotSuccessNotice">
                    <div class="p-3 rounded-xl bg-emerald-100 border-2 border-[#111111] text-xs font-bold text-emerald-950" x-text="forgotSuccessNotice"></div>
                </template>

                <div>
                    <label for="login-username" class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">1. Username</label>
                    <input id="login-username" type="text" name="username" x-model="loginUsername" required autofocus placeholder="Contoh: MR001 / TR001 / ADM001" class="sketch-input uppercase">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="login-password" class="block text-xs font-extrabold uppercase tracking-wider text-gray-800">2. Password</label>
                        <button type="button" @click="openForgotModal()" class="text-[11px] font-extrabold text-[#C25400] hover:underline cursor-pointer">
                            Lupa Password?
                        </button>
                    </div>
                    <x-password-input id="login-password" name="password" :required="true" placeholder="Masukkan password Anda" />
                </div>

                @if (session('single_session_logout') || request('reason') === 'logged_in_elsewhere')
                    <div class="p-3 rounded-xl bg-[#FFF4CC] border-2 border-[#C25400] text-xs font-extrabold text-[#C25400]">
                        {{ session('single_session_logout', 'Akun Anda telah login di perangkat lain. Sesi di perangkat ini otomatis diakhiri.') }}
                    </div>
                @endif

                @if ($errors->has('login'))
                    <div class="p-3 rounded-xl bg-white border-2 border-[#C25400] text-sm font-extrabold text-[#C25400]">
                        {{ $errors->first('login') }}
                    </div>
                @endif

                <button type="submit" class="w-full sketch-btn sketch-btn-yellow py-3 text-base">
                    Sign In
                </button>

                <div class="pt-3 border-t-2 border-dashed border-gray-300 text-center space-y-2">
                    <p class="text-sm font-semibold text-gray-700">Belum terdaftar?</p>
                    <button type="button" @click="activeModal = 'register'" class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">
                        Daftar Member
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= MODAL REGISTRASI ================= --}}
    <div x-show="activeModal === 'register'"
         x-cloak
         x-transition.opacity.duration.200ms
         data-lenis-prevent
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-md max-h-[84dvh] flex flex-col overflow-hidden" @click.away="activeModal = null">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h2 class="font-display font-bold text-lg text-[#111111]">Daftar Member Baru</h2>
                <button type="button" @click="activeModal = null" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <form @submit.prevent="submitRegistration()" class="p-4 sm:p-5 space-y-2.5 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                <template x-if="regError">
                    <div class="p-3 rounded-xl bg-white border-2 border-[#C25400] text-xs font-bold text-[#C25400]" x-text="regError"></div>
                </template>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">1. Nama Lengkap</label>
                    <input type="text" x-model="regForm.nama_lengkap" required placeholder="Contoh: Budi Santoso" class="sketch-input">
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">2. No HP / WhatsApp</label>
                    <input type="text" x-model="regForm.no_hp" required placeholder="08xxxxxxxxxx" class="sketch-input">
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">3. Email (Untuk OTP Lupa Password &amp; Pengingat H-3)</label>
                    <input type="email" x-model="regForm.email" placeholder="nama@email.com" class="sketch-input">
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">4. Jenis Kelamin</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border-2 border-[#111111] font-bold text-sm cursor-pointer transition"
                               :class="regForm.jenis_kelamin === 'L' ? 'bg-[#FFC400]' : 'bg-white'">
                            <input type="radio" value="L" x-model="regForm.jenis_kelamin" class="accent-[#111111]">
                            <span>Laki-laki</span>
                        </label>
                        <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border-2 border-[#111111] font-bold text-sm cursor-pointer transition"
                               :class="regForm.jenis_kelamin === 'P' ? 'bg-[#FFC400]' : 'bg-white'">
                            <input type="radio" value="P" x-model="regForm.jenis_kelamin" class="accent-[#111111]">
                            <span>Perempuan</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">5. Paket Member</label>
                    <select x-model="regForm.paket_id" required class="sketch-input">
                        <option value="">-- Pilih Paket --</option>
                        @foreach ($pakets as $paket)
                            <option value="{{ $paket->id }}">{{ $paket->nama_paket }} — Rp {{ number_format((float) $paket->harga, 0, ',', '.') }} ({{ $paket->durasi_hari }} hari)</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">6. Password (min. 8 karakter)</label>
                    <x-password-input name="password" x-model="regForm.password" :required="true" minlength="8" placeholder="Minimal 8 karakter" />
                </div>

                <div class="pt-1">
                    <button type="submit" :disabled="regBusy" class="w-full sketch-btn sketch-btn-orange py-3 text-sm">
                        <span x-show="!regBusy">Daftar dan Bayar (QRIS)</span>
                        <span x-show="regBusy" x-cloak>Menyiapkan Kode QR...</span>
                    </button>
                    <p class="text-[11px] text-center font-semibold text-gray-600 mt-2">
                        ID/Username dibuat otomatis oleh sistem setelah pembayaran berhasil.
                    </p>
                </div>

                <div class="pt-3 border-t-2 border-dashed border-gray-300 text-center">
                    <button type="button" @click="activeModal = 'login'" class="w-full sketch-btn sketch-btn-white py-2 text-xs">
                        Sudah punya akun? Kembali ke Login
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= MODAL PEMBAYARAN QR REGISTRASI ================= --}}
    <div x-show="activeModal === 'qr'"
         x-cloak
         data-lenis-prevent
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden">
            <div class="bg-[#FFC400] px-5 py-4 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h2 class="font-display font-bold text-xl text-[#111111]">Bayar Registrasi via QR</h2>
                <button type="button" @click="cancelQr()" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <div class="p-6 text-center space-y-4">
                <div>
                    <p class="text-sm font-bold text-gray-700" x-text="'Paket: ' + qrData.paket_nama"></p>
                    <p class="font-display font-bold text-2xl text-[#111111]" x-text="qrData.nominal_formatted"></p>
                </div>

                <div class="inline-block p-3 bg-white border-[2.5px] border-[#111111] rounded-2xl shadow-[4px_4px_0px_#FFC400]">
                    <canvas id="reg-qr-canvas" class="mx-auto"></canvas>
                </div>

                <div>
                    <button type="button"
                            @click="window.downloadQrCanvas('reg-qr-canvas', { label: 'Paket: ' + qrData.paket_nama, nominal: qrData.nominal_formatted, orderId: qrData.order_id })"
                            class="sketch-btn sketch-btn-white px-4 py-1.5 text-xs inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
                        </svg>
                        Unduh QRIS (PNG)
                    </button>
                </div>

                <p class="text-xs font-semibold text-gray-600">
                    Selesaikan pembayaran QRIS dalam <strong>30 menit</strong>. Jika melewati batas waktu, pembayaran &amp; pendaftaran otomatis <strong>gagal</strong> dan harus mendaftar ulang.
                </p>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FFF4CC] border-2 border-[#111111] text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-[#FF7A00] animate-ping"></span>
                        Menunggu pembayaran...
                    </div>
                    <div x-show="qrCountdownText" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#111111] text-[#FFC400] border-2 border-[#111111] text-xs font-display font-bold tabular-nums">
                        <span>⏱</span>
                        <span x-text="qrCountdownText"></span>
                    </div>
                </div>

                {{-- Sandbox Simulator --}}
                <div class="pt-3 border-t-2 border-dashed border-gray-300 space-y-2">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-500">Mode Sandbox Payment Gateway</p>
                    <div class="flex gap-2 justify-center">
                        <button type="button" @click="simulateRegPayment('settlement')" :disabled="regBusy" class="sketch-btn sketch-btn-yellow px-3.5 py-2 text-xs">
                            Simulasi Bayar Berhasil
                        </button>
                        <button type="button" @click="simulateRegPayment('failed')" :disabled="regBusy" class="sketch-btn sketch-btn-white px-3.5 py-2 text-xs text-[#C25400]">
                            Simulasi Gagal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= MODAL LUPA PASSWORD (OTP EMAIL / WA) ================= --}}
    <div x-show="activeModal === 'forgot'"
         x-cloak
         x-transition.opacity.duration.200ms
         data-lenis-prevent
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="activeModal = null">
            <div class="bg-[#FFC400] px-5 py-4 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h2 class="font-display font-bold text-xl text-[#111111]">Reset Password (OTP)</h2>
                <button type="button" @click="activeModal = null" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>

            <div class="p-6 space-y-4">
                <template x-if="forgotError">
                    <div class="p-3 rounded-xl bg-white border-2 border-[#C25400] text-xs font-bold text-[#C25400]" x-text="forgotError"></div>
                </template>
                <template x-if="forgotInfo">
                    <div class="p-3 rounded-xl bg-[#FFF4CC] border-2 border-[#111111] text-xs font-bold text-[#111111] space-y-1">
                        <p x-text="forgotInfo"></p>
                        <template x-if="forgotDemoOtp">
                            <p class="pt-1 text-[#C25400]">Mode Sandbox (SMTP Log): Kode OTP Anda = <strong class="font-display text-sm tracking-widest bg-white px-2 py-0.5 rounded border border-[#111111]" x-text="forgotDemoOtp"></strong></p>
                        </template>
                    </div>
                </template>

                {{-- Step 1: Request OTP --}}
                <form x-show="forgotStep === 1" @submit.prevent="requestForgotOtp()" class="space-y-3.5">
                    <p class="text-xs text-gray-700 leading-relaxed">
                        Masukkan <strong>Username (ID)</strong> atau <strong>Email</strong> akun Anda. Sistem akan mengirim kode OTP 6 digit ke Email &amp; WhatsApp terdaftar.
                    </p>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">Username / Email</label>
                        <input type="text" x-model="forgotForm.identifier" required placeholder="Contoh: MR001 atau nama@email.com" class="sketch-input">
                    </div>
                    <button type="submit" :disabled="forgotBusy" class="w-full sketch-btn sketch-btn-orange py-2.5 text-sm">
                        <span x-show="!forgotBusy">Kirim Kode OTP</span>
                        <span x-show="forgotBusy" x-cloak>Mengirim OTP...</span>
                    </button>
                </form>

                {{-- Step 2: Verify OTP & New Password --}}
                <form x-show="forgotStep === 2" x-cloak @submit.prevent="submitForgotReset()" class="space-y-3">
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">1. Kode OTP (6 Digit)</label>
                        <input type="text" x-model="forgotForm.otp" required maxlength="6" inputmode="numeric" placeholder="000000" class="sketch-input font-display font-bold tracking-[0.3em] text-center text-lg">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">2. Password Baru (min. 8 karakter)</label>
                        <x-password-input name="forgot_password" x-model="forgotForm.password" :required="true" minlength="8" placeholder="Password baru" />
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-800 mb-1">3. Konfirmasi Password Baru</label>
                        <x-password-input name="forgot_password_confirmation" x-model="forgotForm.password_confirmation" :required="true" minlength="8" placeholder="Ulangi password baru" />
                    </div>
                    <button type="submit" :disabled="forgotBusy" class="w-full sketch-btn sketch-btn-yellow py-2.5 text-sm">
                        <span x-show="!forgotBusy">Verifikasi OTP &amp; Simpan Password</span>
                        <span x-show="forgotBusy" x-cloak>Memproses...</span>
                    </button>
                    <button type="button" @click="forgotStep = 1; forgotError = ''" class="w-full text-xs font-bold text-gray-600 hover:underline cursor-pointer">
                        ← Minta ulang kode OTP
                    </button>
                </form>

                <div class="pt-3 border-t-2 border-dashed border-gray-300 text-center">
                    <button type="button" @click="activeModal = 'login'" class="w-full sketch-btn sketch-btn-white py-2 text-xs">
                        Kembali ke Sign In
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= MODAL PENDAFTARAN BERHASIL (USERNAME + CETAK KARTU) ================= --}}
    <div x-show="activeModal === 'success'"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden">
            <div class="bg-[#FFC400] px-5 py-4 border-b-[2.5px] border-[#111111] text-center">
                <h2 class="font-display font-bold text-xl text-[#111111]">Pendaftaran Berhasil!</h2>
            </div>

            <div class="p-6 text-center space-y-4">
                <div class="w-16 h-16 mx-auto rounded-full bg-[#FFC400] border-[3px] border-[#111111] flex items-center justify-center">
                    <svg class="w-9 h-9 text-[#111111]" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>

                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider text-gray-600">Username / ID Member Anda</p>
                    <p class="font-display font-bold text-4xl text-[#111111] mt-1 tracking-wider bg-[#FFF4CC] py-2 px-4 rounded-xl border-2 border-[#111111] inline-block" x-text="successData.username"></p>
                    <p class="text-xs text-gray-700 mt-2">Simpan ID ini untuk login ke dashboard member Lifeup Fitness.</p>
                </div>

                {{-- Ringkasan Struk Pembayaran --}}
                <div class="text-left p-3.5 rounded-2xl bg-[#FFFBF0] border-2 border-dashed border-[#111111] space-y-1.5 text-xs">
                    <div class="flex items-center justify-between pb-1.5 border-b border-dashed border-gray-300">
                        <span class="font-display font-bold text-[#111111]">🧾 Struk Pembayaran</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-300 border border-[#111111] text-[10px] font-extrabold">LUNAS</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-600">Kode Transaksi</span>
                        <span class="font-bold text-[#111111]" x-text="successData.kode_transaksi || '-'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-600">Paket</span>
                        <span class="font-bold text-[#111111]" x-text="successData.paket_nama || qrData.paket_nama"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-600">Metode &amp; Waktu</span>
                        <span class="font-semibold text-[#111111]" x-text="(successData.metode || 'QRIS') + ' • ' + (successData.dibayar_pada || '')"></span>
                    </div>
                    <div class="flex justify-between gap-2 pt-1 border-t border-dashed border-gray-300">
                        <span class="font-extrabold text-[#111111]">Total Dibayar</span>
                        <span class="font-display font-bold text-sm text-[#FF7A00]" x-text="successData.nominal_formatted || qrData.nominal_formatted"></span>
                    </div>
                </div>

                <div class="space-y-2.5 pt-1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <a :href="successData.struk_url" target="_blank" class="sketch-btn sketch-btn-dark py-2.5 text-xs sm:text-sm">
                            🧾 Cetak Struk (PDF)
                        </a>
                        <a :href="successData.kartu_url" target="_blank" class="sketch-btn sketch-btn-orange py-2.5 text-xs sm:text-sm">
                            🪪 Kartu Member (PDF)
                        </a>
                    </div>
                    <button type="button" @click="goToLoginAfterSuccess()" class="w-full sketch-btn sketch-btn-yellow py-2.5 text-sm">
                        Lanjut ke Halaman Login
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function landingShowcase() {
            return {
                tab: 'tdee',
                tabVisible: true,
                tabTimer: null,
                gender: 'L',
                age: '',
                height: '',
                weight: '',
                activity: 1.55,
                openFaq: 0,

                switchTab(next) {
                    if (this.tab === next) return;
                    if (this.tabTimer) clearTimeout(this.tabTimer);
                    this.tabVisible = false;
                    this.tabTimer = setTimeout(() => {
                        this.tab = next;
                        this.tabVisible = true;
                    }, 115);
                },

                faqs: [
                    {
                        q: 'Apakah akun langsung aktif setelah bayar QRIS?',
                        a: 'Ya! Begitu pembayaran QRIS terverifikasi otomatis, ID Member (MR###) dan Kartu ID digital langsung terbit dan bisa dipakai login saat itu juga.'
                    },
                    {
                        q: 'Bagaimana jika saya belum membayar saat mendaftar?',
                        a: 'Data pendaftaran sementara tidak akan masuk menjadi akun member aktif sebelum pembayaran QRIS berhasil diselesaikan.'
                    },
                    {
                        q: 'Apakah saya bisa memesan Personal Trainer?',
                        a: 'Bisa! Setelah menjadi member aktif, Anda dapat mengajukan jadwal sesi Personal Trainer langsung dari dashboard member dan membayarnya via QRIS.'
                    },
                    {
                        q: 'Apakah ada pengingat jika masa aktif paket mau habis?',
                        a: 'Ya, sistem otomatis mengirimkan notifikasi pengingat pada H-3 sebelum masa aktif keanggotaan Anda berakhir.'
                    }
                ],

                get bmr() {
                    const w = Number(this.weight);
                    const h = Number(this.height);
                    const a = Number(this.age);
                    if (!w || w < 20 || !h || h < 90 || !a || a < 10) return 0;
                    const base = (10 * w) + (6.25 * h) - (5 * a);
                    return Math.round(this.gender === 'L' ? base + 5 : base - 161);
                },

                get tdee() {
                    if (!this.bmr) return 0;
                    return Math.round(this.bmr * Number(this.activity || 1.55));
                },

                get cuttingCalories() {
                    return this.tdee > 0 ? Math.max(1200, this.tdee - 450) : 0;
                },

                get bulkingCalories() {
                    return this.tdee > 0 ? this.tdee + 350 : 0;
                },

                get bmi() {
                    const h = Number(this.height) / 100;
                    const w = Number(this.weight);
                    if (!h || h <= 0.5 || !w || w <= 10) return 0;
                    return w / (h * h);
                },

                get bmiLabel() {
                    if (!this.bmi) return '—';
                    if (this.bmi < 18.5) return 'Kurus';
                    if (this.bmi < 25) return 'Ideal';
                    if (this.bmi < 30) return 'Berlebih';
                    return 'Obesitas';
                },

                get bmiBadgeClass() {
                    if (!this.bmi) return 'bg-white text-[#111111]';
                    if (this.bmi < 18.5) return 'bg-sky-200 text-[#111111]';
                    if (this.bmi < 25) return 'bg-emerald-300 text-[#111111]';
                    if (this.bmi < 30) return 'bg-[#FFC400] text-[#111111]';
                    return 'bg-[#FF7A00] text-[#111111]';
                },

                formatNum(n) {
                    return new Intl.NumberFormat('id-ID').format(Math.round(n || 0));
                }
            };
        }

        function authPortal(config) {
            return {
                activeModal: config.initialModal || null,
                loginUsername: config.prefillUsername || '',
                regBusy: false,
                regError: '',
                regForm: {
                    nama_lengkap: '',
                    no_hp: '',
                    email: '',
                    jenis_kelamin: 'L',
                    paket_id: '',
                    password: '',
                },
                forgotStep: 1,
                forgotBusy: false,
                forgotError: '',
                forgotInfo: '',
                forgotDemoOtp: '',
                forgotSuccessNotice: '',
                forgotForm: {
                    identifier: '',
                    otp: '',
                    password: '',
                    password_confirmation: '',
                },
                qrData: {},
                successData: {},
                pollTimer: null,
                qrCountdownTimer: null,
                qrCountdownText: '',

                openForgotModal() {
                    this.forgotStep = 1;
                    this.forgotError = '';
                    this.forgotInfo = '';
                    this.forgotDemoOtp = '';
                    this.forgotForm = {
                        identifier: this.loginUsername || '',
                        otp: '',
                        password: '',
                        password_confirmation: '',
                    };
                    this.activeModal = 'forgot';
                },

                async requestForgotOtp() {
                    this.forgotBusy = true;
                    this.forgotError = '';
                    this.forgotInfo = '';
                    this.forgotDemoOtp = '';
                    try {
                        const res = await fetch(config.otpRequestUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrf,
                            },
                            body: JSON.stringify({ identifier: this.forgotForm.identifier }),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.forgotError = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal mengirim OTP.');
                            return;
                        }
                        this.forgotInfo = data.message || 'Kode OTP terkirim.';
                        this.forgotDemoOtp = data.demo_otp || '';
                        this.forgotStep = 2;
                    } catch (e) {
                        this.forgotError = 'Koneksi terputus saat meminta OTP.';
                    } finally {
                        this.forgotBusy = false;
                    }
                },

                async submitForgotReset() {
                    this.forgotBusy = true;
                    this.forgotError = '';
                    try {
                        const res = await fetch(config.otpResetUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrf,
                            },
                            body: JSON.stringify(this.forgotForm),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            this.forgotError = data.message || (data.errors ? Object.values(data.errors).flat()[0] : 'Gagal mereset password.');
                            return;
                        }
                        this.loginUsername = data.username || this.loginUsername;
                        this.forgotSuccessNotice = data.message || 'Password berhasil diubah. Silakan login.';
                        this.activeModal = 'login';
                    } catch (e) {
                        this.forgotError = 'Koneksi terputus saat mereset password.';
                    } finally {
                        this.forgotBusy = false;
                    }
                },

                selectPaketAndRegister(paketId) {
                    this.regForm.paket_id = String(paketId);
                    this.activeModal = 'register';
                },

                async submitRegistration() {
                    this.regBusy = true;
                    this.regError = '';
                    try {
                        const res = await fetch(config.registerUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrf,
                            },
                            body: JSON.stringify(this.regForm),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            const firstErr = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Gagal memproses pendaftaran.');
                            this.regError = firstErr;
                            return;
                        }
                        this.qrData = data;
                        this.activeModal = 'qr';
                        this.$nextTick(() => {
                            window.renderQrCanvas('reg-qr-canvas', data.qr_payload);
                        });
                        clearInterval(this.pollTimer);
                        clearInterval(this.qrCountdownTimer);
                        const expiresMs = data.expires_at ? Date.parse(data.expires_at) : (Date.now() + 30 * 60 * 1000);
                        const tickCountdown = () => {
                            const sec = Math.max(0, Math.floor((expiresMs - Date.now()) / 1000));
                            this.qrCountdownText = `${String(Math.floor(sec / 60)).padStart(2, '0')}:${String(sec % 60).padStart(2, '0')}`;
                            if (sec <= 0) {
                                clearInterval(this.qrCountdownTimer);
                                this.pollRegStatus();
                            }
                        };
                        tickCountdown();
                        this.qrCountdownTimer = setInterval(tickCountdown, 1000);
                        this.pollTimer = setInterval(() => this.pollRegStatus(), 2000);
                    } catch (e) {
                        this.regError = 'Terjadi gangguan koneksi. Silakan coba lagi.';
                    } finally {
                        this.regBusy = false;
                    }
                },

                async pollRegStatus() {
                    if (!this.qrData.status_url) return;
                    try {
                        const url = `${this.qrData.status_url}?token=${encodeURIComponent(this.qrData.session_token)}`;
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.status === 'berhasil') {
                            clearInterval(this.pollTimer);
                            clearInterval(this.qrCountdownTimer);
                            this.successData = data;
                            this.activeModal = 'success';
                        } else if (data.status === 'gagal' || data.status === 'kedaluwarsa') {
                            clearInterval(this.pollTimer);
                            clearInterval(this.qrCountdownTimer);
                            this.regError = 'Batas waktu pembayaran QRIS (30 menit) habis atau gagal. Pendaftaran dibatalkan otomatis, silakan daftar ulang.';
                            this.activeModal = 'register';
                        }
                    } catch (e) {}
                },

                async simulateRegPayment(status) {
                    this.regBusy = true;
                    try {
                        await fetch(this.qrData.simulate_url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrf,
                            },
                            body: JSON.stringify({ order_id: this.qrData.order_id, status }),
                        });
                        await this.pollRegStatus();
                    } finally {
                        this.regBusy = false;
                    }
                },

                cancelQr() {
                    clearInterval(this.pollTimer);
                    clearInterval(this.qrCountdownTimer);
                    this.activeModal = 'register';
                },

                goToLoginAfterSuccess() {
                    this.loginUsername = this.successData.username || '';
                    this.activeModal = 'login';
                }
            };
        }

        function gymStatusIndicator(config) {
            return {
                status: 'tutup',
                label: 'GYM TUTUP',
                detail: '',
                tooltip: '',
                init() {
                    this.refresh();
                    setInterval(() => this.refresh(), 1000);
                },
                refresh() {
                    const cfg = config || {};
                    const override = cfg.override || 'otomatis';
                    const note = (cfg.override_note || '').trim();
                    const days = cfg.days || cfg;

                    if (override === 'tutup') {
                        this.status = 'tutup';
                        this.label = 'GYM TUTUP';
                        this.detail = note || 'Tutup sementara';
                        this.tooltip = note ? `Gym Tutup Mendadak: ${note}` : 'Gym Tutup Mendadak oleh Admin';
                        return;
                    }
                    if (override === 'buka') {
                        this.status = 'buka';
                        this.label = 'GYM BUKA';
                        this.detail = note || 'Buka khusus';
                        this.tooltip = note ? `Gym Buka Khusus: ${note}` : 'Gym Dibuka oleh Admin';
                        return;
                    }

                    const now = new Date();
                    const day = now.getDay();
                    const curMin = now.getHours() * 60 + now.getMinutes();
                    const today = days && days[day] ? days[day] : null;
                    const fmt = (m) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;

                    if (today && today.break_start !== null && today.break_end !== null && curMin >= today.break_start && curMin <= today.break_end) {
                        this.status = 'istirahat';
                        this.label = 'ISTIRAHAT (TUTUP SEMENTARA)';
                        this.detail = `Buka kembali ${fmt(today.break_end + 1)}`;
                        this.tooltip = `Istirahat / Tutup Sementara (${fmt(today.break_start)} - ${fmt(today.break_end)}), buka kembali pukul ${fmt(today.break_end + 1)}`;
                    } else if (today && curMin >= today.open && curMin < today.close) {
                        this.status = 'buka';
                        this.label = 'GYM BUKA';
                        if (today.break_start !== null && curMin < today.break_start) {
                            this.detail = `Istirahat ${fmt(today.break_start)}`;
                        } else {
                            this.detail = `Tutup ${fmt(today.close)}`;
                        }
                        this.tooltip = `Gym Sedang Buka (${today.label})`;
                    } else {
                        this.status = 'tutup';
                        this.label = 'GYM TUTUP';
                        if (today && curMin < today.open) {
                            this.detail = `Buka ${fmt(today.open)}`;
                            this.tooltip = `Gym Sedang Tutup (Buka hari ini ${today.label})`;
                        } else {
                            const nextDay = days && days[(day + 1) % 7] ? days[(day + 1) % 7] : null;
                            this.detail = nextDay ? `Buka besok ${fmt(nextDay.open)}` : 'Libur';
                            this.tooltip = today ? `Gym Sedang Tutup (Jam hari ini: ${today.label})` : 'Gym Sedang Tutup';
                        }
                    }
                },
            };
        }
    </script>
</body>
</html>
