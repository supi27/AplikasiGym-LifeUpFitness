@extends('layouts.dashboard')
@section('title', 'Data Member')
@section('page-title', 'Data Member')
@section('page-subtitle', 'Seluruh data member Lifeup Fitness beserta aksi cetak kartu identitas.')
@section('page-actions')
    <a href="{{ route('admin.member.cetak') }}" target="_blank" class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">
        Cetak Data Member (PDF)
    </a>
    <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        + Tambah Member
    </button>
@endsection

@section('content')
<div class="space-y-5"
     x-data="{
         modalOpen: false,
         editItem: null,
         tab: '{{ $initialTab }}',
         q: @js($search),
         sort: '{{ $sort }}',
         dir: '{{ $dir }}',
         counts: { aktif: {{ $aktifMembers->count() }}, hampir_habis: {{ $hampirHabisMembers->count() }}, expired: {{ $expiredMembers->count() }} },
         applyFilter() { this.counts = window.applyLiveTable(this.$root, this.q, this.sort, this.dir); }
     }"
     x-init="$nextTick(() => applyFilter())"
     @open-create-modal.window="editItem = null; modalOpen = true">

    {{-- 3 Menu Tab Berjejer: Member Aktif | Hampir Habis | Member Expired --}}
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="tab = 'aktif'"
                :class="tab === 'aktif' ? 'sketch-btn-dark' : 'sketch-btn-white'"
                class="sketch-btn px-4 py-2 text-xs sm:text-sm">
            Member Aktif (<span x-text="counts.aktif">{{ $aktifMembers->count() }}</span>)
        </button>
        <button type="button" @click="tab = 'hampir_habis'"
                :class="tab === 'hampir_habis' ? 'bg-[#FFC400] text-[#111111] border-[#111111]' : 'sketch-btn-white text-[#C25400]'"
                class="sketch-btn px-4 py-2 text-xs sm:text-sm">
            ⚠️ Hampir Habis (<span x-text="counts.hampir_habis">{{ $hampirHabisMembers->count() }}</span>)
        </button>
        <button type="button" @click="tab = 'expired'"
                :class="tab === 'expired' ? 'bg-red-600 text-white border-[#111111]' : 'sketch-btn-white text-red-700'"
                class="sketch-btn px-4 py-2 text-xs sm:text-sm">
            🔴 Member Expired (<span x-text="counts.expired">{{ $expiredMembers->count() }}</span>)
        </button>
    </div>

    {{-- Pencarian Otomatis & Pengurutan (Tanpa Tombol Terapkan) --}}
    <div class="sketch-card p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
        <div class="lg:col-span-6">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Cari Member (ID / Nama / No HP)</label>
            <div class="relative">
                <input type="text" x-model="q" @input="applyFilter()" placeholder="Ketik ID Member (MR001), Nama, atau No HP..." class="sketch-input py-2 pr-8 text-xs">
                <button type="button" x-show="q !== ''" x-cloak @click="q = ''; applyFilter()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-[#111111] font-extrabold text-sm cursor-pointer" title="Bersihkan">&times;</button>
            </div>
        </div>
        <div class="lg:col-span-3">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Urutkan Berdasarkan</label>
            <select x-model="sort" @change="applyFilter()" class="sketch-input py-2 text-xs">
                <option value="tanggal_berakhir">Masa Aktif</option>
                <option value="username">ID Member</option>
                <option value="nama_lengkap">Nama Lengkap</option>
                <option value="created_at">Tanggal Daftar</option>
            </select>
        </div>
        <div class="lg:col-span-3">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Urutan</label>
            <select x-model="dir" @change="applyFilter()" class="sketch-input py-2 text-xs">
                <option value="asc">↑ Ascending (A-Z / Terkecil)</option>
                <option value="desc">↓ Descending (Z-A / Terbesar)</option>
            </select>
        </div>
    </div>

    {{-- TAB 1: DAFTAR MEMBER AKTIF (HIJAU/NORMAL + KUNING WARNING UNTUK H-3) --}}
    <div x-show="tab === 'aktif'" x-transition.opacity.duration.150ms class="sketch-card p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="font-display font-bold text-base text-[#111111]">Daftar Member Aktif</h2>
            <div class="flex items-center gap-3 text-[11px] font-bold">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-white border border-[#111111]"></span> Aktif Normal</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#FFF3BF] border border-[#FF7A00]"></span> Hampir Habis (≤ 3 Hari)</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">ID</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Lengkap</th>
                        <th class="py-2.5 px-3 font-extrabold">JK</th>
                        <th class="py-2.5 px-3 font-extrabold">No HP</th>
                        <th class="py-2.5 px-3 font-extrabold">Paket</th>
                        <th class="py-2.5 px-3 font-extrabold">Sisa Aktif</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-live-tbody="aktif" class="divide-y divide-gray-200">
                    @forelse ($aktifMembers as $m)
                        @php $isWarning = $m->isHampirHabis(); @endphp
                        <tr class="{{ $isWarning ? 'bg-[#FFF3BF] hover:bg-[#FFE699] border-l-4 border-l-[#FF7A00]' : 'hover:bg-[#FFFBF0]' }}"
                            data-search="{{ strtolower($m->username.' '.$m->nama_lengkap.' '.$m->no_hp) }}"
                            data-username="{{ strtolower($m->username) }}"
                            data-nama_lengkap="{{ strtolower($m->nama_lengkap) }}"
                            data-tanggal_berakhir="{{ $m->tanggal_berakhir?->timestamp ?? 0 }}"
                            data-created_at="{{ $m->created_at?->timestamp ?? 0 }}">
                            <td class="py-2.5 px-3 font-display font-bold">{{ $m->username }}</td>
                            <td class="py-2.5 px-3 font-bold">
                                {{ $m->nama_lengkap }}
                                @if ($isWarning)
                                    <span class="block text-[10px] font-extrabold text-[#C25400]">⚠️ Segera berakhir!</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">{{ $m->jenis_kelamin_label }}</td>
                            <td class="py-2.5 px-3">
                                <a href="{{ $m->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs" title="Chat WhatsApp">
                                    {{ $m->no_hp }} ↗
                                </a>
                            </td>
                            @php $loy = $m->loyaltyProgress(); @endphp
                            <td class="py-2.5 px-3">
                                <span class="block font-semibold">{{ $m->paket?->nama_paket ?? '-' }}</span>
                                <span class="inline-flex items-center mt-0.5 px-1.5 py-0.5 rounded-md border border-[#111111] text-[10px] font-extrabold {{ $loy['terisi'] >= 12 ? 'bg-[#111111] text-[#FFC400]' : (in_array($loy['terisi'], [3, 6], true) ? 'bg-[#FFC400] text-[#111111]' : 'bg-[#FFFBF0] text-gray-700') }}">
                                    @if ($loy['terisi'] >= 12)
                                        🏆 {{ $loy['terisi'] }}/12 • Merch
                                    @elseif ($loy['terisi'] >= 6)
                                        ★ {{ $loy['terisi'] }}/12 • Kelas
                                    @elseif ($loy['terisi'] >= 3)
                                        ★ {{ $loy['terisi'] }}/12 • Air
                                    @else
                                        Loyalitas {{ $loy['terisi'] }}/12
                                    @endif
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-bold {{ $isWarning ? 'text-[#C25400]' : '' }}">
                                {{ $m->sisa_hari }} hari <span class="text-xs font-normal text-gray-600">({{ $m->tanggal_berakhir->format('d/m/Y') }})</span>
                            </td>
                            <td class="py-2.5 px-3">
                                @if ($isWarning)
                                    <span class="sketch-badge bg-[#FF7A00] text-[#111111]">⚠️ Hampir Habis</span>
                                @else
                                    <span class="sketch-badge bg-[#FFC400] text-[#111111]">Aktif</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        @click="$dispatch('open-id-card', {{ Js::from([
                                            'username' => $m->username,
                                            'nama_lengkap' => $m->nama_lengkap,
                                            'role' => 'MEMBER',
                                            'jenis_kelamin' => $m->jenis_kelamin_label,
                                            'no_hp' => $m->no_hp,
                                            'foto' => $m->foto_profil_url,
                                            'info_1' => 'Paket: '.($m->paket?->nama_paket ?? '-'),
                                            'info_2' => 'Berlaku s.d.: '.$m->tanggal_berakhir->translatedFormat('d M Y').' ('.ucfirst($m->status).')',
                                            'print_url' => route('admin.kartu-identitas.show', ['role' => 'member', 'id' => $m->id]),
                                        ]) }})"
                                        class="sketch-btn sketch-btn-dark px-2.5 py-1 text-xs">Kartu</button>
                                <button type="button"
                                        @click="editItem = {{ Js::from([
                                            'username' => $m->username,
                                            'nama_lengkap' => $m->nama_lengkap,
                                            'jenis_kelamin' => $m->jenis_kelamin,
                                            'no_hp' => $m->no_hp,
                                            'email' => $m->email,
                                            'paket_id' => $m->paket_id,
                                            'tanggal_berakhir' => $m->tanggal_berakhir->format('Y-m-d'),
                                            'status' => $m->status,
                                            'url' => route('admin.member.update', $m),
                                        ]) }}; modalOpen = true"
                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.member.destroy', $m) }}" class="inline" data-confirm="Hapus member {{ $m->username }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-gray-500">Belum ada member aktif.</td></tr>
                    @endforelse
                    <tr data-empty-row style="display:none;"><td colspan="8" class="py-6 text-center text-gray-500">Tidak ada member aktif yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 2: DAFTAR MEMBER HAMPIR HABIS (KUNING WARNING ≤ 3 HARI) --}}
    <div x-show="tab === 'hampir_habis'" x-cloak x-transition.opacity.duration.150ms class="sketch-card p-5 border-[#FF7A00]">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="font-display font-bold text-base text-[#C25400]">Daftar Member Hampir Habis (≤ 3 Hari)</h2>
                <p class="text-xs text-gray-600">Member di bawah ini akan segera habis masa aktifnya dan telah dikirimkan notifikasi pengingat H-3.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFE699] text-[#111111]">
                        <th class="py-2.5 px-3 font-extrabold">ID</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Lengkap</th>
                        <th class="py-2.5 px-3 font-extrabold">JK</th>
                        <th class="py-2.5 px-3 font-extrabold">No HP</th>
                        <th class="py-2.5 px-3 font-extrabold">Paket</th>
                        <th class="py-2.5 px-3 font-extrabold">Sisa Aktif</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-live-tbody="hampir_habis" class="divide-y divide-amber-200">
                    @forelse ($hampirHabisMembers as $m)
                        <tr class="bg-[#FFF3BF] hover:bg-[#FFE699] border-l-4 border-l-[#FF7A00]"
                            data-search="{{ strtolower($m->username.' '.$m->nama_lengkap.' '.$m->no_hp) }}"
                            data-username="{{ strtolower($m->username) }}"
                            data-nama_lengkap="{{ strtolower($m->nama_lengkap) }}"
                            data-tanggal_berakhir="{{ $m->tanggal_berakhir?->timestamp ?? 0 }}"
                            data-created_at="{{ $m->created_at?->timestamp ?? 0 }}">
                            <td class="py-2.5 px-3 font-display font-bold">{{ $m->username }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $m->nama_lengkap }}</td>
                            <td class="py-2.5 px-3">{{ $m->jenis_kelamin_label }}</td>
                            <td class="py-2.5 px-3">
                                <a href="{{ $m->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs" title="Ingatkan via WhatsApp">
                                    {{ $m->no_hp }} ↗
                                </a>
                            </td>
                            @php $loy = $m->loyaltyProgress(); @endphp
                            <td class="py-2.5 px-3">
                                <span class="block font-semibold">{{ $m->paket?->nama_paket ?? '-' }}</span>
                                <span class="inline-flex items-center mt-0.5 px-1.5 py-0.5 rounded-md border border-[#111111] text-[10px] font-extrabold {{ $loy['terisi'] >= 12 ? 'bg-[#111111] text-[#FFC400]' : (in_array($loy['terisi'], [3, 6], true) ? 'bg-[#FFC400] text-[#111111]' : 'bg-[#FFFBF0] text-gray-700') }}">
                                    @if ($loy['terisi'] >= 12)
                                        🏆 {{ $loy['terisi'] }}/12 • Merch
                                    @elseif ($loy['terisi'] >= 6)
                                        ★ {{ $loy['terisi'] }}/12 • Kelas
                                    @elseif ($loy['terisi'] >= 3)
                                        ★ {{ $loy['terisi'] }}/12 • Air
                                    @else
                                        Loyalitas {{ $loy['terisi'] }}/12
                                    @endif
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-bold text-[#C25400]">
                                {{ $m->sisa_hari }} hari <span class="text-xs font-normal text-gray-700">({{ $m->tanggal_berakhir->format('d/m/Y') }})</span>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="sketch-badge bg-[#FF7A00] text-[#111111]">⚠️ Hampir Habis</span>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        @click="editItem = {{ Js::from([
                                            'username' => $m->username,
                                            'nama_lengkap' => $m->nama_lengkap,
                                            'jenis_kelamin' => $m->jenis_kelamin,
                                            'no_hp' => $m->no_hp,
                                            'email' => $m->email,
                                            'paket_id' => $m->paket_id,
                                            'tanggal_berakhir' => $m->tanggal_berakhir->format('Y-m-d'),
                                            'status' => $m->status,
                                            'url' => route('admin.member.update', $m),
                                        ]) }}; modalOpen = true"
                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.member.destroy', $m) }}" class="inline" data-confirm="Hapus member {{ $m->username }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-gray-500">Tidak ada member yang hampir habis masa aktifnya.</td></tr>
                    @endforelse
                    <tr data-empty-row style="display:none;"><td colspan="8" class="py-6 text-center text-gray-500">Tidak ada member hampir habis yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- TAB 3: DAFTAR MEMBER EXPIRED (MERAH) --}}
    <div x-show="tab === 'expired'" x-cloak x-transition.opacity.duration.150ms class="sketch-card p-5 border-red-600">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h2 class="font-display font-bold text-base text-red-700">Daftar Member Expired (Masa Aktif Habis)</h2>
                <p class="text-xs text-gray-600">Jika member memperpanjang paket melalui QRIS, data otomatis kembali ke tab <strong>Member Aktif</strong>.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-red-100 text-red-900">
                        <th class="py-2.5 px-3 font-extrabold">ID</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Lengkap</th>
                        <th class="py-2.5 px-3 font-extrabold">JK</th>
                        <th class="py-2.5 px-3 font-extrabold">No HP</th>
                        <th class="py-2.5 px-3 font-extrabold">Paket Terakhir</th>
                        <th class="py-2.5 px-3 font-extrabold">Berakhir Pada</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-live-tbody="expired" class="divide-y divide-red-200">
                    @forelse ($expiredMembers as $m)
                        <tr class="bg-red-50 hover:bg-red-100/90 border-l-4 border-l-red-600"
                            data-search="{{ strtolower($m->username.' '.$m->nama_lengkap.' '.$m->no_hp) }}"
                            data-username="{{ strtolower($m->username) }}"
                            data-nama_lengkap="{{ strtolower($m->nama_lengkap) }}"
                            data-tanggal_berakhir="{{ $m->tanggal_berakhir?->timestamp ?? 0 }}"
                            data-created_at="{{ $m->created_at?->timestamp ?? 0 }}">
                            <td class="py-2.5 px-3 font-display font-bold text-red-900">{{ $m->username }}</td>
                            <td class="py-2.5 px-3 font-bold text-red-950">{{ $m->nama_lengkap }}</td>
                            <td class="py-2.5 px-3">{{ $m->jenis_kelamin_label }}</td>
                            <td class="py-2.5 px-3">
                                <a href="{{ $m->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs" title="Hubungi via WhatsApp">
                                    {{ $m->no_hp }} ↗
                                </a>
                            </td>
                            @php $loy = $m->loyaltyProgress(); @endphp
                            <td class="py-2.5 px-3">
                                <span class="block font-semibold">{{ $m->paket?->nama_paket ?? '-' }}</span>
                                <span class="inline-flex items-center mt-0.5 px-1.5 py-0.5 rounded-md border border-[#111111] text-[10px] font-extrabold {{ $loy['terisi'] >= 12 ? 'bg-[#111111] text-[#FFC400]' : (in_array($loy['terisi'], [3, 6], true) ? 'bg-[#FFC400] text-[#111111]' : 'bg-[#FFFBF0] text-gray-700') }}">
                                    @if ($loy['terisi'] >= 12)
                                        🏆 {{ $loy['terisi'] }}/12 • Merch
                                    @elseif ($loy['terisi'] >= 6)
                                        ★ {{ $loy['terisi'] }}/12 • Kelas
                                    @elseif ($loy['terisi'] >= 3)
                                        ★ {{ $loy['terisi'] }}/12 • Air
                                    @else
                                        Loyalitas {{ $loy['terisi'] }}/12
                                    @endif
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-bold text-red-700">{{ $m->tanggal_berakhir->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="sketch-badge bg-red-600 text-white border-[#111111]">Expired</span>
                            </td>
                            <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        @click="editItem = {{ Js::from([
                                            'username' => $m->username,
                                            'nama_lengkap' => $m->nama_lengkap,
                                            'jenis_kelamin' => $m->jenis_kelamin,
                                            'no_hp' => $m->no_hp,
                                            'email' => $m->email,
                                            'paket_id' => $m->paket_id,
                                            'tanggal_berakhir' => $m->tanggal_berakhir->format('Y-m-d'),
                                            'status' => $m->status,
                                            'url' => route('admin.member.update', $m),
                                        ]) }}; modalOpen = true"
                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.member.destroy', $m) }}" class="inline" data-confirm="Hapus member {{ $m->username }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-red-700">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-gray-500">Tidak ada member yang expired.</td></tr>
                    @endforelse
                    <tr data-empty-row style="display:none;"><td colspan="8" class="py-6 text-center text-gray-500">Tidak ada member expired yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Member --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-lg max-h-[82dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]" x-text="editItem ? 'Edit Member (' + editItem.username + ')' : 'Tambah Member Baru'"></h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editItem ? editItem.url : '{{ route('admin.member.store') }}'" class="flex flex-col flex-1 min-h-0">
                @csrf
                <template x-if="editItem"><input type="hidden" name="_method" value="PUT"></template>

                <div class="p-4 space-y-2.5 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" :value="editItem?.nama_lengkap ?? ''" required class="sketch-input py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Jenis Kelamin</label>
                            <select name="jenis_kelamin" required class="sketch-input py-1.5 text-sm">
                                <option value="L" :selected="editItem?.jenis_kelamin === 'L'">Laki-laki</option>
                                <option value="P" :selected="editItem?.jenis_kelamin === 'P'">Perempuan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">No HP</label>
                            <input type="text" name="no_hp" :value="editItem?.no_hp ?? ''" required class="sketch-input py-1.5 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Email (Opsional)</label>
                            <input type="email" name="email" :value="editItem?.email ?? ''" placeholder="nama@email.com" class="sketch-input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Paket</label>
                            <select name="paket_id" required class="sketch-input py-1.5 text-sm">
                                @foreach ($pakets as $p)
                                    <option value="{{ $p->id }}" :selected="editItem?.paket_id == {{ $p->id }}">{{ $p->nama_paket }} ({{ $p->durasi_hari }} hari)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <template x-if="!editItem">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Password Awal (min. 8 karakter)</label>
                            <x-password-input name="password" minlength="8" :required="true" placeholder="Minimal 8 karakter" />
                        </div>
                    </template>
                    <template x-if="editItem">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-extrabold uppercase mb-1">Berlaku Hingga</label>
                                <input type="date" name="tanggal_berakhir" :value="editItem.tanggal_berakhir" required class="sketch-input py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold uppercase mb-1">Status</label>
                                <select name="status" required class="sketch-input py-1.5 text-sm">
                                    <option value="aktif" :selected="editItem.status === 'aktif'">Aktif</option>
                                    <option value="kedaluwarsa" :selected="editItem.status === 'kedaluwarsa'">Kedaluwarsa</option>
                                </select>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-4 py-3 border-t-2 border-[#111111] bg-[#FFFBF0] flex items-center justify-end gap-2 shrink-0">
                    <button type="button" @click="modalOpen = false" class="sketch-btn sketch-btn-white px-4 py-1.5 text-xs sm:text-sm">Batal</button>
                    <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-1.5 text-xs sm:text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
