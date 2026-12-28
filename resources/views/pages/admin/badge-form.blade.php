@extends('layouts.app')

@section('title', ($isEditing ? 'Edit Badge' : 'Tambah Badge Baru') . ' — Admin Organisasi SRE')

@section('content')
@php
    $selectedIcon = old('icon', $badge->icon ?? 'award');
    $selectedCategory = old('category', $badge->category ?? '');
    $selectedCriteriaType = old('criteria_type', $badge->criteria_type ?? '');
    $isActiveChecked = (bool) old('is_active', $badge->is_active ?? true);
    $criteriaHints = collect($criteriaTypes)->mapWithKeys(fn ($meta, $key) => [$key => [
        'hint' => $meta['hint'],
        'max'  => $meta['max'],
        'unit' => $meta['unit'],
    ]]);
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    {{-- Header --}}
    <div class="space-y-2">
        <a href="{{ route('admin.badges.index') }}" class="inline-flex items-center gap-1.5 text-xs text-stone-500 hover:text-stone-900 font-medium transition">
            <span>&larr;</span>
            <span>Kembali ke Daftar Badge</span>
        </a>
        <div class="pt-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#4E6635] block">
                Panel Organisasi SRE &bull; Fitur F-09 (PBI-026)
            </span>
            <h1 class="text-3xl sm:text-5xl font-normal font-serif text-stone-950 tracking-tight mt-1">
                {{ $isEditing ? 'Edit Badge.' : 'Tambah Badge Baru.' }}
            </h1>
            <p class="text-sm text-stone-500 mt-2 font-normal leading-relaxed">
                {{ $isEditing
                    ? 'Perbarui informasi, kategori, ikon, atau persyaratan pencapaian badge.'
                    : 'Buat badge pencapaian baru beserta aturan validasi otomatis bagi mahasiswa.' }}
            </p>
        </div>
    </div>

    {{-- Ringkasan Error Validasi --}}
    @if($errors->any())
        <div class="p-5 rounded-2xl bg-[#FBF4F2] border border-[#EBC9BF] text-[#7D3C2E] text-sm space-y-1.5">
            <p class="font-semibold">Periksa kembali isian formulir:</p>
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form --}}
    <form method="POST"
          action="{{ $isEditing ? route('admin.badges.update', $badge) : route('admin.badges.store') }}"
          class="space-y-8">
        @csrf
        @if($isEditing)
            @method('PUT')
        @endif

        {{-- Bagian 1: Informasi Badge --}}
        <div class="bg-white rounded-3xl border border-stone-200 shadow-xs p-6 sm:p-8 space-y-6">
            <div class="pb-4 border-b border-stone-100">
                <h2 class="text-xl font-serif text-stone-950">1. Informasi Badge</h2>
                <p class="text-xs text-stone-500 mt-0.5">Identitas badge yang akan tampil di katalog mahasiswa dan halaman profil.</p>
            </div>

            {{-- Nama Badge --}}
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                    Nama Badge <span class="text-[#9A4B39]">*</span>
                </label>
                <input type="text" name="name" id="name" required
                       value="{{ old('name', $badge->name ?? '') }}"
                       placeholder="Contoh: Ahli Energi Surya"
                       class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400">
                @error('name')
                    <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kategori & Status Aktif --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="space-y-1.5">
                    <label for="category" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                        Kategori Badge <span class="text-[#9A4B39]">*</span>
                    </label>
                    <select name="category" id="category" required
                            class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition cursor-pointer">
                        <option value="">— Pilih Kategori —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                    @error('category')
                        <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="is_active" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                        Status Badge
                    </label>
                    <select name="is_active" id="is_active"
                            class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition cursor-pointer">
                        <option value="1" {{ $isActiveChecked ? 'selected' : '' }}>Aktif (Tampil &amp; Diberikan Otomatis)</option>
                        <option value="0" {{ !$isActiveChecked ? 'selected' : '' }}>Nonaktif (Disembunyikan dari Katalog)</option>
                    </select>
                </div>
            </div>

            {{-- Deskripsi --}}
            <div class="space-y-1.5">
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                    Deskripsi Badge
                </label>
                <textarea name="description" id="description" rows="3"
                          placeholder="Jelaskan makna pencapaian badge ini bagi mahasiswa..."
                          class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400 resize-none">{{ old('description', $badge->description ?? '') }}</textarea>
                @error('description')
                    <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Pemilih Ikon Visual --}}
            <div class="space-y-3">
                <label class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                    Pilih Ikon Badge <span class="text-[#9A4B39]">*</span>
                </label>
                <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                    @foreach($iconOptions as $iconKey => $iconLabel)
                        <label class="cursor-pointer group">
                            <input type="radio" name="icon" value="{{ $iconKey }}"
                                   class="peer sr-only"
                                   {{ $selectedIcon === $iconKey ? 'checked' : '' }}
                                   required>
                            <div class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-stone-500 transition peer-checked:border-[#2D3A1E] peer-checked:bg-[#E6EFE0] peer-checked:text-[#2D3A1E] group-hover:border-stone-300">
                                @include('pages.partials.badge-icon', ['icon' => $iconKey, 'class' => 'w-6 h-6'])
                                <span class="text-[10px] font-medium text-center leading-tight">{{ $iconLabel }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
                @if(!array_key_exists($selectedIcon, $iconOptions) && $selectedIcon !== '')
                    <p class="text-[11px] text-stone-500">
                        Ikon saat ini: <strong>{{ $selectedIcon }}</strong>. Pilih salah satu ikon di atas untuk memperbaruinya.
                    </p>
                @endif
                @error('icon')
                    <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Bagian 2: Persyaratan Otomatis --}}
        <div class="bg-white rounded-3xl border border-stone-200 shadow-xs p-6 sm:p-8 space-y-6">
            <div class="pb-4 border-b border-stone-100">
                <h2 class="text-xl font-serif text-stone-950">2. Persyaratan &amp; Target Pencapaian</h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Sistem akan memeriksa aktivitas riil mahasiswa secara otomatis dan memberikan badge sekali saat target terpenuhi.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                {{-- Jenis Persyaratan --}}
                <div class="space-y-1.5">
                    <label for="criteria_type" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                        Jenis Persyaratan <span class="text-[#9A4B39]">*</span>
                    </label>
                    <select name="criteria_type" id="criteria_type" required
                            class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition cursor-pointer">
                        <option value="">— Pilih Jenis Persyaratan —</option>
                        @foreach($criteriaTypes as $typeKey => $meta)
                            <option value="{{ $typeKey }}" {{ $selectedCriteriaType === $typeKey ? 'selected' : '' }}>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('criteria_type')
                        <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Target Pencapaian --}}
                <div class="space-y-1.5">
                    <label for="criteria_value" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                        Target Pencapaian <span class="text-[#9A4B39]">*</span>
                    </label>
                    <input type="number" name="criteria_value" id="criteria_value" required min="1"
                           value="{{ old('criteria_value', $badge->criteria_value ?? '') }}"
                           placeholder="Contoh: 1, 5, 90"
                           class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400 tabular-nums">
                    @error('criteria_value')
                        <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div id="criteria-hint-box" class="p-4 rounded-2xl bg-[#F4F7F1] border border-[#CFDEC4] text-xs text-[#2D3A1E]">
                <span class="font-semibold">Panduan Persyaratan:</span>
                <span id="criteria-hint-text">Pilih jenis persyaratan untuk melihat panduan nilai target.</span>
            </div>

            {{-- Contoh Cepat Persyaratan --}}
            <div class="text-[11px] text-stone-500 space-y-1">
                <p class="font-semibold text-stone-700">Contoh aturan yang dapat dibuat:</p>
                <p>Menyelesaikan 1 atau 5 materi &bull; Mendapatkan nilai kuis minimal 90 &bull; Menyelesaikan 1 atau 10 tantangan energi &bull; Menyelesaikan 1 misi harian.</p>
            </div>
        </div>

        {{-- Preview Langsung --}}
        <div class="bg-white rounded-3xl border border-stone-200 p-6 space-y-3">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Preview Tampilan Badge</p>
            <div class="flex items-start gap-4">
                <div id="preview-icon-box" class="w-14 h-14 rounded-2xl bg-[#2D3A1E] text-[#E6EFE0] flex items-center justify-center shrink-0">
                    @include('pages.partials.badge-icon', ['icon' => $selectedIcon, 'class' => 'w-7 h-7'])
                </div>
                <div class="min-w-0">
                    <span id="preview-category" class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#E6EFE0] text-[#2D3A1E]">
                        {{ $selectedCategory ?: 'Kategori' }}
                    </span>
                    <p id="preview-name" class="mt-1 text-xl font-serif text-stone-950">{{ old('name', $badge->name ?? 'Nama Badge') }}</p>
                    <p id="preview-desc" class="text-xs text-stone-500 mt-0.5">{{ old('description', $badge->description ?? 'Deskripsi badge akan tampil di sini.') }}</p>
                </div>
            </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('admin.badges.index') }}"
               class="px-6 py-2.5 rounded-full border border-stone-300 bg-white text-stone-600 hover:bg-stone-50 text-xs font-medium transition">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-7 py-3 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs sm:text-sm font-medium shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
                <span>{{ $isEditing ? 'Simpan Perubahan Badge' : 'Simpan Badge Baru' }}</span>
                <span aria-hidden="true">↗</span>
            </button>
        </div>
    </form>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const criteriaMeta = @json($criteriaHints);
        const typeSelect = document.getElementById('criteria_type');
        const valueInput = document.getElementById('criteria_value');
        const hintText = document.getElementById('criteria-hint-text');

        const nameInput = document.getElementById('name');
        const categorySelect = document.getElementById('category');
        const descInput = document.getElementById('description');
        const previewName = document.getElementById('preview-name');
        const previewCategory = document.getElementById('preview-category');
        const previewDesc = document.getElementById('preview-desc');
        const previewIconBox = document.getElementById('preview-icon-box');

        function syncCriteriaHint() {
            const key = typeSelect.value;
            if (criteriaMeta[key]) {
                hintText.textContent = criteriaMeta[key].hint;
                if (criteriaMeta[key].max) {
                    valueInput.setAttribute('max', criteriaMeta[key].max);
                } else {
                    valueInput.removeAttribute('max');
                }
            } else {
                hintText.textContent = 'Pilih jenis persyaratan untuk melihat panduan nilai target.';
                valueInput.removeAttribute('max');
            }
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', syncCriteriaHint);
            syncCriteriaHint();
        }
        if (nameInput && previewName) {
            nameInput.addEventListener('input', () => previewName.textContent = nameInput.value || 'Nama Badge');
        }
        if (categorySelect && previewCategory) {
            categorySelect.addEventListener('change', () => previewCategory.textContent = categorySelect.value || 'Kategori');
        }
        if (descInput && previewDesc) {
            descInput.addEventListener('input', () => previewDesc.textContent = descInput.value || 'Deskripsi badge akan tampil di sini.');
        }

        document.querySelectorAll('input[name="icon"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const svg = radio.parentElement.querySelector('svg');
                if (svg && previewIconBox) {
                    const clone = svg.cloneNode(true);
                    clone.setAttribute('class', 'w-7 h-7');
                    previewIconBox.innerHTML = '';
                    previewIconBox.appendChild(clone);
                }
            });
        });
    });
</script>
@endsection
