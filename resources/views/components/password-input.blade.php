@props([
    'name' => 'password',
    'id' => null,
    'placeholder' => 'Masukkan password',
    'required' => false,
    'minlength' => null,
    'xModel' => null,
])

<div x-data="{ show: false }" class="relative">
    <input
        :type="show ? 'text' : 'password'"
        name="{{ $name }}"
        @if ($id) id="{{ $id }}" @endif
        @if ($xModel) x-model="{{ $xModel }}" @endif
        @if ($required) required @endif
        @if ($minlength) minlength="{{ $minlength }}" @endif
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'sketch-input pr-11']) }}
    >
    <button type="button"
            @click="show = !show"
            :title="show ? 'Sembunyikan password' : 'Tampilkan password'"
            :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-700 hover:text-[#111111] cursor-pointer">
        {{-- Eye Open --}}
        <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        </svg>
        {{-- Eye Off --}}
        <svg x-show="show" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
        </svg>
    </button>
</div>
