@extends('layouts.dashboard')
@section('title', 'Data Trainer')
@section('page-title', 'Data Trainer')
@section('page-subtitle', 'Kelola data personal trainer, tarif sesi, dan kartu identitas.')
@section('page-actions')
    <a href="{{ route('admin.trainer.cetak') }}" target="_blank" class="sketch-btn sketch-btn-white px-4 py-2 text-xs sm:text-sm">
        Cetak Data Trainer (PDF)
    </a>
    <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
        + Tambah Trainer
    </button>
@endsection

@section('content')
<div class="space-y-5"
     x-data="{
         modalOpen: false,
         editItem: null,
         q: @js($search),
         sort: '{{ $sort }}',
         dir: '{{ $dir }}',
         applyFilter() { window.applyLiveTable(this.$root, this.q, this.sort, this.dir); }
     }"
     x-init="$nextTick(() => applyFilter())"
     @open-create-modal.window="editItem = null; modalOpen = true">

    {{-- Pencarian Otomatis & Pengurutan (Tanpa Tombol Terapkan) --}}
    <div class="sketch-card p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end">
        <div class="lg:col-span-6">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Cari Trainer (ID / Nama / No HP / Spesialisasi)</label>
            <div class="relative">
                <input type="text" x-model="q" @input="applyFilter()" placeholder="Ketik ID Trainer (TR001), Nama, No HP, atau Spesialisasi..." class="sketch-input py-2 pr-8 text-xs">
                <button type="button" x-show="q !== ''" x-cloak @click="q = ''; applyFilter()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-500 hover:text-[#111111] font-extrabold text-sm cursor-pointer" title="Bersihkan">&times;</button>
            </div>
        </div>
        <div class="lg:col-span-3">
            <label class="block text-[11px] font-extrabold uppercase text-gray-700 mb-1">Urutkan Berdasarkan</label>
            <select x-model="sort" @change="applyFilter()" class="sketch-input py-2 text-xs">
                <option value="username">ID Trainer</option>
                <option value="nama_lengkap">Nama Lengkap</option>
                <option value="tarif_sesi">Tarif Sesi</option>
                <option value="created_at">Tanggal Dibuat</option>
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
                        <th class="py-2.5 px-3 font-extrabold">JK</th>
                        <th class="py-2.5 px-3 font-extrabold">No HP</th>
                        <th class="py-2.5 px-3 font-extrabold">Spesialisasi</th>
                        <th class="py-2.5 px-3 font-extrabold">Tarif Sesi</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-live-tbody="trainers" class="divide-y divide-gray-200">
                    @forelse ($trainers as $t)
                        <tr class="hover:bg-[#FFFBF0]"
                            data-search="{{ strtolower($t->username.' '.$t->nama_lengkap.' '.$t->no_hp.' '.($t->spesialisasi ?? '')) }}"
                            data-username="{{ strtolower($t->username) }}"
                            data-nama_lengkap="{{ strtolower($t->nama_lengkap) }}"
                            data-tarif_sesi="{{ (float) $t->tarif_sesi }}"
                            data-created_at="{{ $t->created_at?->timestamp ?? 0 }}">
                            <td class="py-2.5 px-3 font-display font-bold">{{ $t->username }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $t->nama_lengkap }}</td>
                            <td class="py-2.5 px-3">{{ $t->jenis_kelamin_label }}</td>
                            <td class="py-2.5 px-3">
                                <a href="{{ $t->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs" title="Chat WhatsApp">
                                    {{ $t->no_hp }} ↗
                                </a>
                            </td>
                            <td class="py-2.5 px-3">{{ $t->spesialisasi ?: '-' }}</td>
                            <td class="py-2.5 px-3 font-bold">Rp {{ number_format((float) $t->tarif_sesi, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        @click="$dispatch('open-id-card', {{ Js::from([
                                            'username' => $t->username,
                                            'nama_lengkap' => $t->nama_lengkap,
                                            'role' => 'TRAINER',
                                            'jenis_kelamin' => $t->jenis_kelamin_label,
                                            'no_hp' => $t->no_hp,
                                            'foto' => $t->foto_profil_url,
                                            'info_1' => 'Spesialisasi: '.($t->spesialisasi ?: 'Personal Trainer'),
                                            'info_2' => 'Tarif Sesi: Rp '.number_format((float) $t->tarif_sesi, 0, ',', '.'),
                                            'print_url' => route('admin.kartu-identitas.show', ['role' => 'trainer', 'id' => $t->id]),
                                        ]) }})"
                                        class="sketch-btn sketch-btn-dark px-2.5 py-1 text-xs">Kartu</button>
                                <button type="button"
                                        @click="editItem = {{ Js::from([
                                            'username' => $t->username,
                                            'nama_lengkap' => $t->nama_lengkap,
                                            'jenis_kelamin' => $t->jenis_kelamin,
                                            'no_hp' => $t->no_hp,
                                            'email' => $t->email,
                                            'spesialisasi' => $t->spesialisasi,
                                            'tarif_sesi' => (float) $t->tarif_sesi,
                                            'url' => route('admin.trainer.update', $t),
                                        ]) }}; modalOpen = true"
                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Edit</button>
                                <form method="POST" action="{{ route('admin.trainer.destroy', $t) }}" class="inline" data-confirm="Hapus trainer {{ $t->username }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-gray-500">Belum ada data trainer.</td></tr>
                    @endforelse
                    <tr data-empty-row style="display:none;"><td colspan="7" class="py-6 text-center text-gray-500">Tidak ada trainer yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Trainer --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-lg max-h-[82dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg text-[#111111]" x-text="editItem ? 'Edit Trainer (' + editItem.username + ')' : 'Tambah Trainer Baru'"></h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editItem ? editItem.url : '{{ route('admin.trainer.store') }}'" class="flex flex-col flex-1 min-h-0">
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
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Email (Opsional — untuk OTP Reset Password)</label>
                        <input type="email" name="email" :value="editItem?.email ?? ''" placeholder="trainer@email.com" class="sketch-input py-1.5 text-sm">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Spesialisasi</label>
                            <input type="text" name="spesialisasi" :value="editItem?.spesialisasi ?? ''" placeholder="Strength & Hypertrophy" class="sketch-input py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Tarif per Sesi (Rp)</label>
                            <input type="number" name="tarif_sesi" min="0" step="5000" :value="editItem?.tarif_sesi ?? 150000" required class="sketch-input py-1.5 text-sm">
                        </div>
                    </div>
                    <template x-if="!editItem">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase mb-1">Password Awal (min. 8 karakter)</label>
                            <x-password-input name="password" minlength="8" :required="true" placeholder="Minimal 8 karakter" />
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
