@php $profileUser = auth()->user(); @endphp
<div x-show="profileModalOpen"
     x-cloak
     data-lenis-prevent
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
     @keydown.escape.window="profileModalOpen = false">
    <div class="sketch-modal w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden"
         @click.away="profileModalOpen = false"
         x-data="profileCropper('{{ $profileUser->foto_profil_url ?? '' }}')">
        <div class="bg-[#FFC400] px-5 py-3.5 border-b-[2.5px] border-[#111111] flex items-center justify-between shrink-0">
            <h3 class="font-display font-bold text-lg text-[#111111]">Profil Saya</h3>
            <button type="button" @click="profileModalOpen = false" class="font-bold text-2xl leading-none cursor-pointer">&times;</button>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="p-5 space-y-4 overflow-y-auto">
            @csrf
            @method('PUT')
            <input type="hidden" name="cropped_photo" x-model="croppedPhoto">
            <input type="hidden" name="hapus_foto" :value="deletePhoto ? '1' : '0'">

            {{-- Foto Profil + Cropper --}}
            <div class="flex flex-col sm:flex-row items-center gap-4 p-3.5 rounded-2xl bg-[#FFFBF0] border-2 border-[#111111]">
                <div class="w-24 h-24 rounded-full overflow-hidden border-[3px] border-[#111111] bg-[#FFC400] flex items-center justify-center shrink-0">
                    <template x-if="previewUrl && !deletePhoto">
                        <img :src="previewUrl" alt="Foto Profil" class="w-full h-full object-cover">
                    </template>
                    <template x-if="!previewUrl || deletePhoto">
                        <span class="font-display font-bold text-3xl text-[#111111]">{{ strtoupper(substr($profileUser->nama_lengkap, 0, 1)) }}</span>
                    </template>
                </div>
                <div class="flex-1 text-center sm:text-left space-y-2">
                    <p class="font-bold text-sm text-[#111111]">Foto Profil (Path otomatis di-hash)</p>
                    <div class="flex flex-wrap justify-center sm:justify-start gap-2">
                        <label class="sketch-btn sketch-btn-yellow px-3 py-1.5 text-xs cursor-pointer">
                            Tambah / Ganti Foto
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFileSelected($event)">
                        </label>
                        <button type="button" @click="markDelete()" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs">
                            Hapus Foto
                        </button>
                    </div>
                </div>
            </div>

            {{-- Area Crop Interaktif (Gaya Instagram) --}}
            <div x-show="cropping" x-cloak class="rounded-2xl bg-[#111111] border-2 border-[#111111] overflow-hidden select-none">
                <div class="px-3.5 py-2.5 flex items-center justify-between border-b border-white/10">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#FFC400]"></span>
                        <p class="text-xs font-bold text-[#FFC400]">Geser &amp; perbesar foto (Gaya Instagram)</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="rotate90()" title="Putar 90°"
                                class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold transition cursor-pointer">
                            ↻ Putar
                        </button>
                        <button type="button" @click="resetView()" title="Reset posisi"
                                class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold transition cursor-pointer">
                            Reset
                        </button>
                    </div>
                </div>

                {{-- Viewport Persegi dengan Masking Lingkaran --}}
                <div class="flex items-center justify-center bg-black py-3 px-3">
                    <div x-ref="viewport"
                         class="relative w-[260px] h-[260px] sm:w-[280px] sm:h-[280px] overflow-hidden rounded-xl bg-[#0a0a0a] touch-none"
                         :class="isDragging ? 'cursor-grabbing' : 'cursor-grab'"
                         @pointerdown="startDrag($event)"
                         @pointermove="onDrag($event)"
                         @pointerup="endDrag($event)"
                         @pointercancel="endDrag($event)"
                         @wheel.prevent="onWheel($event)">
                        {{-- Gambar yang bisa digeser & di-zoom --}}
                        <img x-ref="cropImg"
                             :src="sourceUrl"
                             alt="Crop Preview"
                             draggable="false"
                             class="absolute top-1/2 left-1/2 max-w-none pointer-events-none select-none will-change-transform"
                             :style="imageStyle()">

                        {{-- Masking Lingkaran Instagram (Gelap di luar lingkaran) --}}
                        <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div class="w-[224px] h-[224px] sm:w-[244px] sm:h-[244px] rounded-full border-2 border-[#FFC400]/90 transition-opacity"
                                 style="box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.68);">
                                {{-- Grid 3x3 tipis muncul saat digeser (khas Instagram) --}}
                                <div class="w-full h-full rounded-full overflow-hidden grid grid-cols-3 grid-rows-3 transition-opacity duration-150"
                                     :class="isDragging ? 'opacity-70' : 'opacity-0'">
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-b border-white/40"></div>
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-b border-white/40"></div>
                                    <div class="border-r border-white/40"></div>
                                    <div class="border-r border-white/40"></div>
                                    <div></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kontrol Zoom Slider + Aksi --}}
                <div class="px-4 py-3 bg-[#181818] border-t border-white/10 space-y-3">
                    <div class="flex items-center gap-3">
                        <button type="button" @click="stepZoom(-0.15)"
                                class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-sm flex items-center justify-center cursor-pointer shrink-0">−</button>
                        <input type="range" min="1" max="3.5" step="0.01"
                               :value="zoom"
                               @input="setZoom(parseFloat($event.target.value))"
                               class="w-full accent-[#FFC400] cursor-pointer h-1.5 bg-white/20 rounded-lg">
                        <button type="button" @click="stepZoom(0.15)"
                                class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-sm flex items-center justify-center cursor-pointer shrink-0">+</button>
                        <span class="text-[11px] font-bold text-gray-300 w-10 text-right tabular-nums" x-text="zoom.toFixed(1) + '×'"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-gray-400">Tarik foto untuk memposisikan</span>
                        <div class="flex gap-2">
                            <button type="button" @click="cancelCrop()" class="sketch-btn sketch-btn-white px-3 py-1.5 text-xs">Batal</button>
                            <button type="button" @click="applyCrop()" class="sketch-btn sketch-btn-orange px-3.5 py-1.5 text-xs">Terapkan Crop</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ID Readonly --}}
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">ID / Username (Tidak dapat diubah)</label>
                <input type="text" value="{{ $profileUser->username }}" readonly class="sketch-input bg-gray-100 font-display font-bold text-gray-700 cursor-not-allowed">
            </div>

            {{-- Nama Lengkap --}}
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $profileUser->nama_lengkap) }}" required class="sketch-input">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {{-- Jenis Kelamin --}}
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" required class="sketch-input">
                        <option value="L" @selected(old('jenis_kelamin', $profileUser->jenis_kelamin) === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $profileUser->jenis_kelamin) === 'P')>Perempuan</option>
                    </select>
                </div>
                {{-- No HP / WhatsApp --}}
                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">No HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $profileUser->no_hp) }}" required class="sketch-input">
                </div>
            </div>

            {{-- Email (untuk OTP Lupa Password & Pengingat Masa Aktif H-3) --}}
            <div>
                <label class="block text-xs font-extrabold uppercase tracking-wider text-gray-700 mb-1">Email (OTP Reset Password &amp; Pengingat H-3)</label>
                <input type="email" name="email" value="{{ old('email', $profileUser->email) }}" placeholder="contoh@email.com" class="sketch-input">
            </div>

            {{-- Ganti Password (Accordion) --}}
            <div x-data="{ openPass: false }" class="rounded-xl border-2 border-[#111111] bg-[#FFFBF0] overflow-hidden">
                <button type="button" @click="openPass = !openPass" class="w-full px-3.5 py-2.5 flex items-center justify-between font-bold text-sm cursor-pointer">
                    <span>Ganti Password (Opsional)</span>
                    <span x-text="openPass ? '−' : '+'"></span>
                </button>
                <div x-show="openPass" x-cloak class="p-3.5 pt-0 space-y-3 border-t border-[#111111]/20">
                    <div>
                        <label class="block text-xs font-bold mb-1">Password Lama</label>
                        <x-password-input name="current_password" placeholder="Masukkan password lama" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Password Baru (min. 8 karakter)</label>
                        <x-password-input name="new_password" placeholder="Password baru" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Konfirmasi Password Baru</label>
                        <x-password-input name="new_password_confirmation" placeholder="Ulangi password baru" />
                    </div>
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" @click="profileModalOpen = false" class="sketch-btn sketch-btn-white px-4 py-2 text-sm">Batal</button>
                <button type="submit" class="sketch-btn sketch-btn-orange px-5 py-2 text-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function profileCropper(initialUrl) {
        return {
            previewUrl: initialUrl,
            sourceUrl: '',
            croppedPhoto: '',
            deletePhoto: false,
            cropping: false,
            naturalWidth: 0,
            naturalHeight: 0,
            cropSize: 244,
            zoom: 1,
            rotation: 0,
            offsetX: 0,
            offsetY: 0,
            isDragging: false,
            dragStartX: 0,
            dragStartY: 0,
            originOffsetX: 0,
            originOffsetY: 0,
            pointers: {},
            pinchStartDist: 0,
            pinchStartZoom: 1,
            fileInputEl: null,

            onFileSelected(event) {
                const file = event.target.files[0];
                this.fileInputEl = event.target;
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = new Image();
                    img.onload = () => {
                        this.naturalWidth = img.naturalWidth;
                        this.naturalHeight = img.naturalHeight;
                        this.sourceUrl = e.target.result;
                        this.cropping = true;
                        this.deletePhoto = false;
                        this.$nextTick(() => {
                            this.measureViewport();
                            this.resetView();
                        });
                    };
                    img.src = e.target.result;
                };
                reader.readAsDataURL(file);
            },

            measureViewport() {
                const vp = this.$refs.viewport;
                if (!vp) return;
                const w = vp.clientWidth || 280;
                this.cropSize = Math.max(180, w - 36);
            },

            effectiveDims() {
                const swapped = Math.abs(this.rotation) % 180 === 90;
                return {
                    w: swapped ? this.naturalHeight : this.naturalWidth,
                    h: swapped ? this.naturalWidth : this.naturalHeight,
                };
            },

            baseScale() {
                const { w, h } = this.effectiveDims();
                if (!w || !h) return 1;
                return Math.max(this.cropSize / w, this.cropSize / h);
            },

            totalScale() {
                return this.baseScale() * this.zoom;
            },

            clampOffsets() {
                const { w, h } = this.effectiveDims();
                const scale = this.totalScale();
                const maxX = Math.max(0, (w * scale - this.cropSize) / 2);
                const maxY = Math.max(0, (h * scale - this.cropSize) / 2);
                this.offsetX = Math.max(-maxX, Math.min(maxX, this.offsetX));
                this.offsetY = Math.max(-maxY, Math.min(maxY, this.offsetY));
            },

            imageStyle() {
                if (!this.naturalWidth) return '';
                const scale = this.totalScale();
                return `width: ${this.naturalWidth}px; height: ${this.naturalHeight}px; transform: translate(calc(-50% + ${this.offsetX}px), calc(-50% + ${this.offsetY}px)) scale(${scale}) rotate(${this.rotation}deg);`;
            },

            resetView() {
                this.zoom = 1;
                this.rotation = 0;
                this.offsetX = 0;
                this.offsetY = 0;
                this.clampOffsets();
            },

            rotate90() {
                this.rotation = (this.rotation + 90) % 360;
                this.clampOffsets();
            },

            setZoom(val) {
                const next = Math.max(1, Math.min(3.5, Number.isFinite(val) ? val : 1));
                const ratio = next / this.zoom;
                this.zoom = next;
                this.offsetX *= ratio;
                this.offsetY *= ratio;
                this.clampOffsets();
            },

            stepZoom(delta) {
                this.setZoom(this.zoom + delta);
            },

            onWheel(event) {
                const delta = event.deltaY < 0 ? 0.12 : -0.12;
                this.setZoom(this.zoom + delta);
            },

            startDrag(event) {
                event.currentTarget.setPointerCapture(event.pointerId);
                this.pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
                const ids = Object.keys(this.pointers);
                if (ids.length === 1) {
                    this.isDragging = true;
                    this.dragStartX = event.clientX;
                    this.dragStartY = event.clientY;
                    this.originOffsetX = this.offsetX;
                    this.originOffsetY = this.offsetY;
                } else if (ids.length === 2) {
                    const p1 = this.pointers[ids[0]];
                    const p2 = this.pointers[ids[1]];
                    this.pinchStartDist = Math.hypot(p2.x - p1.x, p2.y - p1.y) || 1;
                    this.pinchStartZoom = this.zoom;
                }
            },

            onDrag(event) {
                if (!(event.pointerId in this.pointers)) return;
                this.pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
                const ids = Object.keys(this.pointers);
                if (ids.length === 2) {
                    const p1 = this.pointers[ids[0]];
                    const p2 = this.pointers[ids[1]];
                    const dist = Math.hypot(p2.x - p1.x, p2.y - p1.y);
                    this.setZoom(this.pinchStartZoom * (dist / this.pinchStartDist));
                    return;
                }
                if (!this.isDragging) return;
                this.offsetX = this.originOffsetX + (event.clientX - this.dragStartX);
                this.offsetY = this.originOffsetY + (event.clientY - this.dragStartY);
                this.clampOffsets();
            },

            endDrag(event) {
                delete this.pointers[event.pointerId];
                const ids = Object.keys(this.pointers);
                if (ids.length === 0) {
                    this.isDragging = false;
                } else if (ids.length === 1) {
                    const p = this.pointers[ids[0]];
                    this.dragStartX = p.x;
                    this.dragStartY = p.y;
                    this.originOffsetX = this.offsetX;
                    this.originOffsetY = this.offsetY;
                }
            },

            applyCrop() {
                const imgEl = this.$refs.cropImg;
                if (!imgEl || !this.naturalWidth) return;
                const outSize = 500;
                const ratio = outSize / this.cropSize;
                const canvas = document.createElement('canvas');
                canvas.width = outSize;
                canvas.height = outSize;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#111111';
                ctx.fillRect(0, 0, outSize, outSize);
                ctx.save();
                ctx.translate(outSize / 2 + this.offsetX * ratio, outSize / 2 + this.offsetY * ratio);
                ctx.rotate((this.rotation * Math.PI) / 180);
                const scale = this.totalScale() * ratio;
                ctx.scale(scale, scale);
                ctx.drawImage(imgEl, -this.naturalWidth / 2, -this.naturalHeight / 2);
                ctx.restore();

                const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
                this.croppedPhoto = dataUrl;
                this.previewUrl = dataUrl;
                this.deletePhoto = false;
                this.cancelCrop();
            },

            cancelCrop() {
                this.cropping = false;
                this.sourceUrl = '';
                this.pointers = {};
                this.isDragging = false;
                if (this.fileInputEl) {
                    this.fileInputEl.value = '';
                }
            },

            markDelete() {
                this.deletePhoto = true;
                this.croppedPhoto = '';
                this.cancelCrop();
            }
        };
    }
</script>
@endpush
