@props([
    'name',
    'value' => '',
    'minHeight' => '140px',
    'placeholder' => 'Ketik teks di sini...',
])

<div x-data="{
        content: @js((string) $value),
        textColor: '#111111',
        bgColor: '#FFC400',
        init() {
            this.$refs.editor.innerHTML = this.content;
        },
        sync() {
            this.content = this.$refs.editor.innerHTML;
        },
        exec(cmd, val = null) {
            this.$refs.editor.focus();
            document.execCommand(cmd, false, val);
            this.sync();
        },
        applyColor(color) {
            this.textColor = color;
            this.exec('foreColor', color);
        },
        applyHighlight(color) {
            this.bgColor = color;
            this.exec('hiliteColor', color);
        },
        clearFormat() {
            this.exec('removeFormat');
        }
     }"
     class="rounded-xl border-2 border-[#111111] bg-white overflow-hidden focus-within:shadow-[3px_3px_0px_#FFC400] transition">

    {{-- Toolbar Styling --}}
    <div class="bg-[#FFF4CC] border-b-2 border-[#111111] px-2.5 py-2 flex flex-wrap items-center gap-1.5">
        {{-- Bold, Italic, Underline, Strike --}}
        <div class="flex items-center gap-1 pr-2 border-r border-[#111111]/25">
            <button type="button" @mousedown.prevent="exec('bold')" title="Tebal (Bold)"
                    class="w-7 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] font-extrabold text-xs cursor-pointer">B</button>
            <button type="button" @mousedown.prevent="exec('italic')" title="Miring (Italic)"
                    class="w-7 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] italic font-serif font-bold text-xs cursor-pointer">I</button>
            <button type="button" @mousedown.prevent="exec('underline')" title="Garis Bawah (Underline)"
                    class="w-7 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] underline font-bold text-xs cursor-pointer">U</button>
            <button type="button" @mousedown.prevent="exec('strikeThrough')" title="Coret (Strikethrough)"
                    class="w-7 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] line-through font-bold text-xs cursor-pointer">S</button>
        </div>

        {{-- Warna Teks --}}
        <div class="flex items-center gap-1 pr-2 border-r border-[#111111]/25">
            <span class="text-[10px] font-extrabold uppercase text-gray-700 mr-0.5">Warna:</span>
            <button type="button" @mousedown.prevent="applyColor('#111111')" title="Hitam" class="w-5 h-5 rounded-full bg-[#111111] border-2 border-white ring-1 ring-[#111111] cursor-pointer"></button>
            <button type="button" @mousedown.prevent="applyColor('#C25400')" title="Oranye Tua" class="w-5 h-5 rounded-full bg-[#C25400] border-2 border-white ring-1 ring-[#111111] cursor-pointer"></button>
            <button type="button" @mousedown.prevent="applyColor('#DC2626')" title="Merah" class="w-5 h-5 rounded-full bg-[#DC2626] border-2 border-white ring-1 ring-[#111111] cursor-pointer"></button>
            <button type="button" @mousedown.prevent="applyColor('#15803D')" title="Hijau" class="w-5 h-5 rounded-full bg-[#15803D] border-2 border-white ring-1 ring-[#111111] cursor-pointer"></button>
            <button type="button" @mousedown.prevent="applyColor('#1D4ED8')" title="Biru" class="w-5 h-5 rounded-full bg-[#1D4ED8] border-2 border-white ring-1 ring-[#111111] cursor-pointer"></button>
            <label title="Pilih warna bebas" class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white border border-[#111111] cursor-pointer overflow-hidden">
                <input type="color" x-model="textColor" @input="applyColor($event.target.value)" class="w-8 h-8 -m-1 cursor-pointer border-0">
            </label>
        </div>

        {{-- Highlight / Stabilo --}}
        <div class="flex items-center gap-1 pr-2 border-r border-[#111111]/25">
            <span class="text-[10px] font-extrabold uppercase text-gray-700 mr-0.5">Stabilo:</span>
            <button type="button" @mousedown.prevent="applyHighlight('#FFC400')" title="Highlight Kuning" class="w-5 h-5 rounded bg-[#FFC400] border border-[#111111] cursor-pointer"></button>
            <button type="button" @mousedown.prevent="applyHighlight('#FFF4CC')" title="Highlight Krem" class="w-5 h-5 rounded bg-[#FFF4CC] border border-[#111111] cursor-pointer"></button>
            <button type="button" @mousedown.prevent="applyHighlight('transparent')" title="Hapus Highlight" class="px-1.5 h-5 rounded bg-white border border-[#111111] text-[10px] font-bold cursor-pointer">Off</button>
        </div>

        {{-- Ukuran Teks --}}
        <div class="flex items-center gap-1 pr-2 border-r border-[#111111]/25">
            <select @change="exec('fontSize', $event.target.value); $event.target.value = ''"
                    class="h-7 px-1.5 rounded-lg bg-white border border-[#111111] text-xs font-bold cursor-pointer">
                <option value="">Ukuran</option>
                <option value="2">Kecil</option>
                <option value="3">Normal</option>
                <option value="4">Sedang</option>
                <option value="5">Besar</option>
                <option value="6">Judul</option>
            </select>
        </div>

        {{-- Perataan & List --}}
        <div class="flex items-center gap-1">
            <button type="button" @mousedown.prevent="exec('justifyLeft')" title="Rata Kiri"
                    class="px-2 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] text-[11px] font-bold cursor-pointer">Kiri</button>
            <button type="button" @mousedown.prevent="exec('justifyCenter')" title="Rata Tengah"
                    class="px-2 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] text-[11px] font-bold cursor-pointer">Tengah</button>
            <button type="button" @mousedown.prevent="exec('insertUnorderedList')" title="Bullet List"
                    class="px-2 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] text-[11px] font-bold cursor-pointer">• List</button>
            <button type="button" @mousedown.prevent="exec('insertOrderedList')" title="Numbered List"
                    class="px-2 h-7 rounded-lg bg-white hover:bg-[#FFC400] border border-[#111111] text-[11px] font-bold cursor-pointer">1. List</button>
            <button type="button" @mousedown.prevent="clearFormat()" title="Hapus Format"
                    class="px-2 h-7 rounded-lg bg-white hover:bg-red-100 border border-[#111111] text-[11px] font-bold text-[#C25400] cursor-pointer">Reset</button>
        </div>
    </div>

    {{-- Editable Rich Text Area --}}
    <div x-ref="editor"
         contenteditable="true"
         @input="sync()"
         @blur="sync()"
         style="min-height: {{ $minHeight }};"
         data-placeholder="{{ $placeholder }}"
         class="p-3.5 text-sm text-[#111111] leading-relaxed outline-none prose prose-sm max-w-none [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5"></div>

    <input type="hidden" name="{{ $name }}" x-model="content">
</div>
