<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#111111">
    <title>@yield('code') — @yield('title') | Lifeup Fitness</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=4">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Space+Grotesk:wght@700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="sketch-bg min-h-screen flex flex-col items-center justify-center p-4 text-[#111111]">
    @php
        $homeUrl = url('/');
        $homeLabel = 'Kembali ke Beranda';
        foreach (['admin', 'trainer', 'member'] as $g) {
            if (\Illuminate\Support\Facades\Auth::guard($g)->check()) {
                $homeUrl = \Illuminate\Support\Facades\Auth::guard($g)->user()->dashboard_route;
                $homeLabel = 'Kembali ke Dashboard';
                break;
            }
        }
    @endphp

    <div class="w-full max-w-md sketch-modal overflow-hidden">
        <div class="bg-[#111111] text-[#FFC400] px-5 py-4 border-b-[3px] border-[#FFC400] flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-[#FFFBF0] border-2 border-[#FF7A00] overflow-hidden shrink-0">
                    <img src="{{ asset('images/logo-lifeup-fitness.png') }}" alt="Lifeup Fitness" class="w-full h-full object-cover">
                </div>
                <span class="font-display font-bold text-base tracking-tight">LIFEUP FITNESS</span>
            </div>
            <span class="px-3 py-0.5 rounded-full bg-[#FF7A00] text-[#111111] font-display font-bold text-xs">
                ERROR @yield('code')
            </span>
        </div>

        <div class="p-6 sm:p-8 text-center space-y-4">
            <div class="inline-flex items-center justify-center px-6 py-2 rounded-2xl bg-[#FFC400] border-[3px] border-[#111111] shadow-[4px_4px_0px_#111111]">
                <span class="font-display font-bold text-5xl text-[#111111] tracking-tight">@yield('code')</span>
            </div>

            <div class="space-y-1.5">
                <h1 class="font-display font-bold text-xl sm:text-2xl text-[#111111]">@yield('title')</h1>
                <p class="text-sm font-semibold text-gray-700 leading-relaxed">@yield('message')</p>
            </div>

            <div class="pt-2 flex flex-wrap items-center justify-center gap-2.5">
                <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ $homeUrl }}'"
                        class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">
                    ← Kembali
                </button>
                <a href="{{ $homeUrl }}" class="sketch-btn sketch-btn-orange px-5 py-2 text-xs sm:text-sm">
                    {{ $homeLabel }}
                </a>
            </div>
        </div>
    </div>

    <p class="mt-5 text-xs font-bold text-gray-600">&copy; {{ date('Y') }} Lifeup Fitness × Steel Fitness</p>
</body>
</html>
