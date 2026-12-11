@extends('layouts.dashboard')
@section('title', 'Kelola Admin')
@section('page-title', 'Kelola Admin')
@section('page-subtitle', 'Kelola akun administrator sistem, title jabatan (Owner, Admin 1–3), dan kartu identitas.')
@section('page-actions')
    @if (! empty($availableTitles))
        <button type="button" @click="$dispatch('open-create-modal')" class="sketch-btn sketch-btn-orange px-4 py-2 text-xs sm:text-sm">
            + Tambah Admin
        </button>
    @else
        <span class="sketch-badge bg-[#FFF4CC] px-3 py-1.5 text-xs">Slot Admin 1–3 Penuh</span>
    @endif
@endsection

@section('content')
<div class="space-y-6"
     x-data="{
        modalOpen: false,
        editItem: null,
        titleInput: {{ Js::from($availableTitles[0] ?? 'Admin 1') }},
        assignableTitles: {{ Js::from($assignableTitles) }},
        usedTitleOwners: {{ Js::from($usedTitleOwners) }},
        availableTitles: {{ Js::from($availableTitles) }},
        isTitleTaken(t) {
            const ownerId = this.usedTitleOwners[t];
            if (!ownerId) return false;
            return !this.editItem || Number(ownerId) !== Number(this.editItem.id);
        },
        openCreate() {
            this.editItem = null;
            this.titleInput = this.availableTitles[0] || '';
            this.modalOpen = true;
        },
        openEdit(item) {
            this.editItem = item;
            this.titleInput = item.title || '';
            this.modalOpen = true;
        }
     }"
     @open-create-modal.window="openCreate()">

    <div class="sketch-card p-5 gsap-reveal">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b-2 border-[#111111] bg-[#FFF4CC]">
                        <th class="py-2.5 px-3 font-extrabold">ID</th>
                        <th class="py-2.5 px-3 font-extrabold">Nama Lengkap</th>
                        <th class="py-2.5 px-3 font-extrabold">Title</th>
                        <th class="py-2.5 px-3 font-extrabold">JK</th>
                        <th class="py-2.5 px-3 font-extrabold">No HP</th>
                        <th class="py-2.5 px-3 font-extrabold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($admins as $adm)
                        <tr class="hover:bg-[#FFFBF0]">
                            <td class="py-2.5 px-3 font-display font-bold">{{ $adm->username }}</td>
                            <td class="py-2.5 px-3 font-bold">
                                {{ $adm->nama_lengkap }}
                                @if($adm->id === auth()->id())
                                    <span class="sketch-badge bg-[#FFC400] ml-1">Anda</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">
                                @if ($adm->isOwner())
                                    <span class="sketch-badge bg-[#111111] text-[#FFC400]">👑 {{ $adm->title_label }}</span>
                                @else
                                    <span class="sketch-badge bg-[#FFF4CC] text-[#111111]">{{ $adm->title_label }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3">{{ $adm->jenis_kelamin_label }}</td>
                            <td class="py-2.5 px-3">{{ $adm->no_hp }}</td>
                            <td class="py-2.5 px-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        @click="$dispatch('open-id-card', {{ Js::from([
                                            'username' => $adm->username,
                                            'nama_lengkap' => $adm->nama_lengkap,
                                            'role' => 'ADMIN',
                                            'jenis_kelamin' => $adm->jenis_kelamin_label,
                                            'no_hp' => $adm->no_hp,
                                            'foto' => $adm->foto_profil_url,
                                            'info_1' => 'Jabatan: '.$adm->title_label,
                                            'info_2' => 'Status: Aktif',
                                            'print_url' => route('admin.kartu-identitas.show', ['role' => 'admin', 'id' => $adm->id]),
                                        ]) }})"
                                        class="sketch-btn sketch-btn-dark px-2.5 py-1 text-xs">Kartu</button>
                                <button type="button"
                                        @click="openEdit({{ Js::from([
                                            'id' => $adm->id,
                                            'username' => $adm->username,
                                            'nama_lengkap' => $adm->nama_lengkap,
                                            'title' => $adm->title_label,
                                            'is_owner' => $adm->isOwner(),
                                            'jenis_kelamin' => $adm->jenis_kelamin,
                                            'no_hp' => $adm->no_hp,
                                            'url' => route('admin.kelola-admin.update', $adm),
                                        ]) }})"
                                        class="sketch-btn sketch-btn-yellow px-2.5 py-1 text-xs">Edit</button>
                                @if ($adm->id !== auth()->id() && ! $adm->isOwner())
                                    <form method="POST" action="{{ route('admin.kelola-admin.destroy', $adm) }}" class="inline" data-confirm="Hapus admin {{ $adm->username }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="sketch-btn sketch-btn-white px-2.5 py-1 text-xs text-[#C25400]">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Admin --}}
    <div x-show="modalOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="modalOpen = false"
         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4">
        <div class="sketch-modal w-full max-w-md max-h-[82dvh] flex flex-col overflow-hidden" @click.away="modalOpen = false">
            <div class="bg-[#FFC400] px-4 py-3 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
                <h3 class="font-display font-bold text-base sm:text-lg" x-text="editItem ? 'Edit Admin (' + editItem.username + ')' : 'Tambah Admin Baru'"></h3>
                <button type="button"
                        @click="modalOpen = false"
                        title="Tutup"
                        class="w-8 h-8 rounded-xl bg-white/85 hover:bg-[#111111] hover:text-[#FFC400] text-[#111111] border-2 border-[#111111] flex items-center justify-center transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form method="POST" :action="editItem ? editItem.url : '{{ route('admin.kelola-admin.store') }}'" class="flex flex-col flex-1 min-h-0">
                @csrf
                <template x-if="editItem"><input type="hidden" name="_method" value="PUT"></template>

                <div class="p-4 space-y-3 overflow-y-auto flex-1 min-h-0" data-lenis-prevent>
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" :value="editItem?.nama_lengkap ?? ''" required class="sketch-input py-1.5 text-sm">
                    </div>

                    {{-- Title / Jabatan Admin: Hanya Pilihan Admin 1–3 (1 Title = 1 Orang, Khusus Owner) --}}
                    <div>
                        <label class="block text-[11px] font-extrabold uppercase mb-1">Title / Jabatan</label>
                        <template x-if="editItem && editItem.is_owner">
                            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border-2 border-[#111111] bg-[#111111] text-[#FFC400]">
                                <span class="font-bold text-sm">👑 Owner</span>
                                <span class="text-[11px] font-bold">Permanen (1 Orang)</span>
                            </div>
                        </template>

                        <template x-if="!(editItem && editItem.is_owner)">
                            <div>
                                @if ($isOwner)
                                    <select name="title" x-model="titleInput" required class="sketch-input py-1.5 text-sm font-bold">
                                        <template x-for="t in assignableTitles" :key="t">
                                            <option :value="t" :disabled="isTitleTaken(t)" x-text="isTitleTaken(t) ? t + ' (Sudah dipakai)' : t"></option>
                                        </template>
                                    </select>
                                    <p class="text-[11px] text-gray-600 mt-1">1 title hanya untuk 1 orang (tersedia Admin 1 s/d Admin 3).</p>
                                @else
                                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border-2 border-[#111111]/40 bg-gray-100">
                                        <span class="font-bold text-sm text-[#111111]" x-text="titleInput"></span>
                                        <span class="text-[11px] font-bold text-gray-600">🔒 Khusus Owner</span>
                                    </div>
                                    <p class="text-[11px] text-gray-600 mt-1">Hanya akun <strong>Owner</strong> yang dapat memilih/mengubah title admin.</p>
                                @endif
                            </div>
                        </template>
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
