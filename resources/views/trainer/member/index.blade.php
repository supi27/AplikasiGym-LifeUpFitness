@extends('layouts.dashboard')
@section('title', 'Daftar Member')
@section('page-title', 'Daftar Member')
@section('page-subtitle', 'Lihat daftar member Lifeup Fitness dan klik tombol Detail untuk biodata lengkap.')

@section('content')
<div class="space-y-5"
     x-data="{
         detailMember: null,
         q: @js($search),
         sort: '{{ $sort }}',
         dir: '{{ $dir }}',
         applyFilter() { window.applyLiveTable(this.$root, this.q, this.sort, this.dir); }
     }"
     x-init="$nextTick(() => applyFilter())">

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
                <option value="username">ID Member</option>
                <option value="nama_lengkap">Nama Lengkap</option>
                <option value="tanggal_berakhir">Masa Aktif</option>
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

    <div class="sketch-card p-5 gsap-reveal">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">ID</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Lengkap</th>
                        <th class="py-2.5 px-3 font-extrabold">Jenis Kelamin</th>
                        <th class="py-2.5 px-3 font-extrabold">Paket</th>
                        <th class="py-2.5 px-3 font-extrabold">Status</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-live-tbody="members" class="divide-y divide-gray-200">
                    @forelse ($members as $m)
                        <tr class="hover:bg-[#FFFBF0]"
                            data-search="{{ strtolower($m->username.' '.$m->nama_lengkap.' '.$m->no_hp) }}"
                            data-username="{{ strtolower($m->username) }}"
                            data-nama_lengkap="{{ strtolower($m->nama_lengkap) }}"
                            data-tanggal_berakhir="{{ $m->tanggal_berakhir?->timestamp ?? 0 }}"
                            data-created_at="{{ $m->created_at?->timestamp ?? 0 }}">
                            <td class="py-2.5 px-3 font-display font-bold">{{ $m->username }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $m->nama_lengkap }}</td>
                            <td class="py-2.5 px-3">{{ $m->jenis_kelamin_label }}</td>
                            <td class="py-2.5 px-3">{{ $m->paket?->nama_paket ?? '-' }}</td>
                            <td class="py-2.5 px-3">
                                <span class="sketch-badge {{ $m->isAktif() ? 'bg-[#FFC400]' : 'bg-gray-200' }}">{{ ucfirst($m->status) }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-right">
                                <button type="button"
                                        @click="detailMember = {{ Js::from([
                                            'username' => $m->username,
                                            'nama_lengkap' => $m->nama_lengkap,
                                            'jenis_kelamin' => $m->jenis_kelamin_label,
                                            'no_hp' => $m->no_hp,
                                            'wa_url' => $m->whatsapp_url,
                                            'foto' => $m->foto_profil_url,
                                            'paket' => $m->paket?->nama_paket ?? '-',
                                            'tanggal_mulai' => $m->tanggal_mulai->translatedFormat('d M Y'),
                                            'tanggal_berakhir' => $m->tanggal_berakhir->translatedFormat('d M Y'),
                                            'sisa_hari' => $m->sisa_hari,
                                            'status' => ucfirst($m->status),
                                        ]) }}"
                                        class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-gray-500">Belum ada data member.</td></tr>
                    @endforelse
                    <tr data-empty-row style="display:none;"><td colspan="6" class="py-8 text-center text-gray-500">Tidak ada member yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Detail Biodata Member (tanpa password) --}}
    <div x-show="detailMember" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
        <div class="sketch-modal w-full max-w-md overflow-hidden" @click.away="detailMember = null">
            <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between">
                <h3 class="font-display font-bold text-lg">Detail Biodata Member</h3>
                <button type="button" @click="detailMember = null" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-6 space-y-4" x-show="detailMember">
                <div class="flex items-center gap-4">
                    <template x-if="detailMember?.foto">
                        <img :src="detailMember.foto" class="w-16 h-16 rounded-full object-cover border-[2.5px] border-[#111111]">
                    </template>
                    <template x-if="!detailMember?.foto">
                        <div class="w-16 h-16 rounded-full bg-[#FFC400] border-[2.5px] border-[#111111] flex items-center justify-center font-display font-bold text-2xl" x-text="(detailMember?.nama_lengkap || 'M').charAt(0)"></div>
                    </template>
                    <div>
                        <p class="font-display font-bold text-xl" x-text="detailMember?.nama_lengkap"></p>
                        <span class="sketch-badge bg-[#111111] text-[#FFC400]" x-text="detailMember?.username"></span>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm bg-[#FFFBF0] p-4 rounded-xl border-2 border-[#111111]">
                    <div><span class="text-xs text-gray-500 block font-bold">Jenis Kelamin</span><strong x-text="detailMember?.jenis_kelamin"></strong></div>
                    <div>
                        <span class="text-xs text-gray-500 block font-bold">No HP / WhatsApp</span>
                        <a :href="detailMember?.wa_url" target="_blank" rel="noopener noreferrer"
                           class="mt-1 sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs"
                           title="Chat langsung via WhatsApp">
                            <span x-text="detailMember?.no_hp"></span>
                            <span>WA ↗</span>
                        </a>
                    </div>
                    <div><span class="text-xs text-gray-500 block font-bold">Paket Aktif</span><strong x-text="detailMember?.paket"></strong></div>
                    <div><span class="text-xs text-gray-500 block font-bold">Status</span><strong x-text="detailMember?.status"></strong></div>
                    <div><span class="text-xs text-gray-500 block font-bold">Mulai</span><strong x-text="detailMember?.tanggal_mulai"></strong></div>
                    <div><span class="text-xs text-gray-500 block font-bold">Berakhir</span><strong x-text="detailMember?.tanggal_berakhir + ' (' + detailMember?.sisa_hari + ' hari)'"></strong></div>
                </div>
                <div class="text-right">
                    <button type="button" @click="detailMember = null" class="sketch-btn sketch-btn-yellow px-5 py-2 text-sm">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
