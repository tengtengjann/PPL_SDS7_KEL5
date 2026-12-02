@extends('layouts.app')

@section('title', ($isEditing ? 'Edit Studi Kasus Energi' : 'Tambah Studi Kasus Energi') . ' — Admin Organisasi SRE')

@section('content')
@php
    $oldOptions = old('options');
    if (is_array($oldOptions) && count($oldOptions) > 0) {
        $initialOptions = array_values($oldOptions);
        $rawKeys = array_keys($oldOptions);
        $oldCorrectKey = old('correct_option');
        $initialCorrectIndex = 0;
        foreach ($rawKeys as $idx => $key) {
            if ((string) $key === (string) $oldCorrectKey) {
                $initialCorrectIndex = $idx;
                break;
            }
        }
    } elseif ($isEditing && $scenario && $scenario->options->count() > 0) {
        $initialOptions = [];
        $initialCorrectIndex = 0;
        foreach ($scenario->options->values() as $idx => $opt) {
            $initialOptions[] = [
                'id' => $opt->id,
                'option_text' => $opt->option_text,
                'explanation' => $opt->explanation,
            ];
            if ($opt->is_correct) {
                $initialCorrectIndex = $idx;
            }
        }
    } else {
        // Default 3 baris kosong untuk form tambah baru (tanpa data dummy)
        $initialOptions = [
            ['id' => '', 'option_text' => '', 'explanation' => ''],
            ['id' => '', 'option_text' => '', 'explanation' => ''],
            ['id' => '', 'option_text' => '', 'explanation' => ''],
        ];
        $initialCorrectIndex = 0;
    }

    $isPublishedChecked = (bool) old('is_published', $scenario->is_published ?? false);
@endphp

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    {{-- Header --}}
    <div class="space-y-2">
        <a href="{{ route('admin.scenarios.index') }}" class="inline-flex items-center gap-1.5 text-xs text-stone-500 hover:text-stone-900 font-medium transition">
            <span>&larr;</span>
            <span>Kembali ke Daftar Studi Kasus</span>
        </a>
        <div class="pt-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#4E6635] block">
                Panel Organisasi SRE &bull; Fitur F-11 (PBI-031)
            </span>
            <h1 class="text-3xl sm:text-5xl font-normal font-serif text-stone-950 tracking-tight mt-1">
                {{ $isEditing ? 'Edit Studi Kasus Energi.' : 'Tambah Studi Kasus Energi.' }}
            </h1>
            <p class="text-sm text-stone-500 mt-2 font-normal leading-relaxed">
                {{ $isEditing
                    ? 'Perbarui permasalahan studi kasus, pilihan solusi, jawaban benar, penjelasan, atau status publikasinya.'
                    : 'Susun skenario permasalahan energi nyata lengkap dengan pilihan solusi, satu solusi paling tepat, dan penjelasan untuk setiap pilihan.' }}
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
          action="{{ $isEditing ? route('admin.scenarios.update', $scenario) : route('admin.scenarios.store') }}"
          class="space-y-8">
        @csrf
        @if($isEditing)
            @method('PUT')
        @endif

        {{-- Bagian 1: Informasi Studi Kasus --}}
        <div class="bg-white rounded-3xl border border-stone-200 shadow-xs p-6 sm:p-8 space-y-6">
            <div class="pb-4 border-b border-stone-100">
                <h2 class="text-xl font-serif text-stone-950">1. Informasi Studi Kasus</h2>
                <p class="text-xs text-stone-500 mt-0.5">Identitas dan konteks permasalahan skenario energi yang akan dipecahkan mahasiswa.</p>
            </div>

            {{-- Judul --}}
            <div class="space-y-1.5">
                <label for="title" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                    Judul Studi Kasus <span class="text-[#9A4B39]">*</span>
                </label>
                <input type="text" name="title" id="title" required
                       value="{{ old('title', $scenario->title ?? '') }}"
                       placeholder="Contoh: Optimalisasi Energi Bersih di Desa Pesisir Terpencil"
                       class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400">
                @error('title')
                    <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kategori & Status Publikasi --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="space-y-1.5">
                    <label for="category" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                        Kategori Energi <span class="text-[#9A4B39]">*</span>
                    </label>
                    <select name="category" id="category" required
                            class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition cursor-pointer">
                        <option value="">— Pilih Kategori Energi —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category', $scenario->category ?? '') === $cat ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                    </select>
                    @error('category')
                        <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="is_published" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                        Status Publikasi
                    </label>
                    <select name="is_published" id="is_published"
                            class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition cursor-pointer">
                        <option value="0" {{ !$isPublishedChecked ? 'selected' : '' }}>Draft (Belum tampil di mahasiswa)</option>
                        <option value="1" {{ $isPublishedChecked ? 'selected' : '' }}>Dipublikasikan (Tampil di halaman mahasiswa)</option>
                    </select>
                    <p class="text-[11px] text-stone-400">Anda dapat menyimpan sebagai Draft terlebih dahulu atau langsung mempublikasikannya.</p>
                </div>
            </div>

            {{-- Deskripsi Permasalahan --}}
            <div class="space-y-1.5">
                <label for="description" class="block text-xs font-bold uppercase tracking-wider text-stone-700">
                    Deskripsi Permasalahan Studi Kasus <span class="text-[#9A4B39]">*</span>
                </label>
                <textarea name="description" id="description" rows="6" required
                          placeholder="Uraikan kondisi lapangan, tantangan energi yang dihadapi, keterbatasan sumber daya, serta tujuan yang ingin dicapai..."
                          class="w-full px-4 py-3.5 rounded-2xl border border-stone-200 bg-stone-50/40 text-sm text-stone-900 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400 leading-relaxed">{{ old('description', $scenario->description ?? '') }}</textarea>
                @error('description')
                    <p class="text-xs text-[#9A4B39] font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Bagian 2: Pilihan Solusi, Jawaban Benar, dan Penjelasan --}}
        <div class="bg-white rounded-3xl border border-stone-200 shadow-xs p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-stone-100">
                <div>
                    <h2 class="text-xl font-serif text-stone-950">2. Pilihan Solusi &amp; Penjelasan</h2>
                    <p class="text-xs text-stone-500 mt-0.5">
                        Minimal 2 pilihan solusi (maksimal 6). Tandai <strong>satu</strong> solusi yang paling tepat dan isi penjelasan untuk setiap pilihan.
                    </p>
                </div>
                <button type="button" id="add-option-btn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#E6EFE0] hover:bg-[#CFDEC4] text-[#2D3A1E] text-xs font-semibold transition shrink-0">
                    <span>+ Tambah Pilihan Solusi</span>
                </button>
            </div>

            @error('correct_option')
                <p class="text-xs text-[#9A4B39] font-semibold">{{ $message }}</p>
            @enderror

            <div id="options-container" class="space-y-5">
                @foreach($initialOptions as $idx => $opt)
                    <div class="option-card rounded-2xl border border-stone-200 bg-stone-50/40 p-5 space-y-4 transition" data-option-card>
                        <input type="hidden" name="options[{{ $idx }}][id]" value="{{ $opt['id'] ?? '' }}" data-option-id>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-full bg-[#2D3A1E] text-white text-xs font-bold flex items-center justify-center" data-option-badge>
                                    {{ chr(65 + $idx) }}
                                </span>
                                <span class="text-sm font-semibold text-stone-900" data-option-heading>
                                    Pilihan Solusi {{ chr(65 + $idx) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-3">
                                <label class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-stone-200 bg-white cursor-pointer text-xs font-medium text-stone-700 hover:border-[#4E6635] transition">
                                    <input type="radio"
                                           name="correct_option"
                                           value="{{ $idx }}"
                                           data-option-correct
                                           {{ (int) $initialCorrectIndex === (int) $idx ? 'checked' : '' }}
                                           class="w-3.5 h-3.5 accent-[#2D3A1E]">
                                    <span>Solusi Benar</span>
                                </label>

                                <button type="button"
                                        data-remove-option
                                        class="px-3 py-1.5 rounded-full bg-[#FBF4F2] hover:bg-[#F5E4DF] text-[#9A4B39] text-xs font-medium transition">
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                                Teks Pilihan Solusi <span class="text-[#9A4B39]">*</span>
                            </label>
                            <textarea name="options[{{ $idx }}][option_text]" rows="2" required
                                      data-option-text
                                      placeholder="Tuliskan opsi solusi yang dapat dipilih mahasiswa..."
                                      class="w-full px-4 py-2.5 rounded-2xl border border-stone-200 bg-white text-sm text-stone-900 focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400">{{ $opt['option_text'] ?? '' }}</textarea>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                                Penjelasan Solusi (Feedback untuk Mahasiswa) <span class="text-[#9A4B39]">*</span>
                            </label>
                            <textarea name="options[{{ $idx }}][explanation]" rows="3" required
                                      data-option-explanation
                                      placeholder="Jelaskan mengapa solusi ini tepat atau kurang tepat jika dipilih mahasiswa..."
                                      class="w-full px-4 py-2.5 rounded-2xl border border-stone-200 bg-white text-sm text-stone-900 focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400">{{ $opt['explanation'] ?? '' }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('admin.scenarios.index') }}"
               class="px-6 py-2.5 rounded-full border border-stone-300 bg-white text-stone-600 hover:bg-stone-50 text-xs font-medium transition">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center gap-2 px-7 py-3 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs sm:text-sm font-medium shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
                <span>{{ $isEditing ? 'Simpan Perubahan Studi Kasus' : 'Simpan Studi Kasus' }}</span>
                <span aria-hidden="true">↗</span>
            </button>
        </div>
    </form>

</div>

{{-- Template JS untuk menambah pilihan solusi secara dinamis --}}
<template id="option-card-template">
    <div class="option-card rounded-2xl border border-stone-200 bg-stone-50/40 p-5 space-y-4 transition" data-option-card>
        <input type="hidden" name="options[__INDEX__][id]" value="" data-option-id>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-full bg-[#2D3A1E] text-white text-xs font-bold flex items-center justify-center" data-option-badge>
                    __LABEL__
                </span>
                <span class="text-sm font-semibold text-stone-900" data-option-heading>
                    Pilihan Solusi __LABEL__
                </span>
            </div>

            <div class="flex items-center gap-3">
                <label class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-stone-200 bg-white cursor-pointer text-xs font-medium text-stone-700 hover:border-[#4E6635] transition">
                    <input type="radio"
                           name="correct_option"
                           value="__INDEX__"
                           data-option-correct
                           class="w-3.5 h-3.5 accent-[#2D3A1E]">
                    <span>Solusi Benar</span>
                </label>

                <button type="button"
                        data-remove-option
                        class="px-3 py-1.5 rounded-full bg-[#FBF4F2] hover:bg-[#F5E4DF] text-[#9A4B39] text-xs font-medium transition">
                    Hapus
                </button>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Teks Pilihan Solusi <span class="text-[#9A4B39]">*</span>
            </label>
            <textarea name="options[__INDEX__][option_text]" rows="2" required
                      data-option-text
                      placeholder="Tuliskan opsi solusi yang dapat dipilih mahasiswa..."
                      class="w-full px-4 py-2.5 rounded-2xl border border-stone-200 bg-white text-sm text-stone-900 focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400"></textarea>
        </div>

        <div class="space-y-1.5">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Penjelasan Solusi (Feedback untuk Mahasiswa) <span class="text-[#9A4B39]">*</span>
            </label>
            <textarea name="options[__INDEX__][explanation]" rows="3" required
                      data-option-explanation
                      placeholder="Jelaskan mengapa solusi ini tepat atau kurang tepat jika dipilih mahasiswa..."
                      class="w-full px-4 py-2.5 rounded-2xl border border-stone-200 bg-white text-sm text-stone-900 focus:ring-1 focus:ring-stone-400 focus:outline-none transition placeholder-stone-400"></textarea>
        </div>
    </div>
</template>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const container = document.getElementById('options-container');
        const addBtn = document.getElementById('add-option-btn');
        const template = document.getElementById('option-card-template');
        const MAX_OPTIONS = 6;
        const MIN_OPTIONS = 2;

        function reindexCards() {
            const cards = container.querySelectorAll('[data-option-card]');
            let anyChecked = false;

            cards.forEach((card, index) => {
                const label = String.fromCharCode(65 + index);
                const badge = card.querySelector('[data-option-badge]');
                const heading = card.querySelector('[data-option-heading]');
                const idInput = card.querySelector('[data-option-id]');
                const textInput = card.querySelector('[data-option-text]');
                const expInput = card.querySelector('[data-option-explanation]');
                const radio = card.querySelector('[data-option-correct]');
                const removeBtn = card.querySelector('[data-remove-option]');

                if (badge) badge.textContent = label;
                if (heading) heading.textContent = 'Pilihan Solusi ' + label;
                if (idInput) idInput.name = `options[${index}][id]`;
                if (textInput) textInput.name = `options[${index}][option_text]`;
                if (expInput) expInput.name = `options[${index}][explanation]`;
                if (radio) {
                    radio.value = String(index);
                    if (radio.checked) anyChecked = true;
                }
                if (removeBtn) {
                    removeBtn.disabled = cards.length <= MIN_OPTIONS;
                    removeBtn.classList.toggle('opacity-40', cards.length <= MIN_OPTIONS);
                    removeBtn.classList.toggle('cursor-not-allowed', cards.length <= MIN_OPTIONS);
                }
            });

            if (!anyChecked && cards.length > 0) {
                const firstRadio = cards[0].querySelector('[data-option-correct]');
                if (firstRadio) firstRadio.checked = true;
            }

            if (addBtn) {
                addBtn.disabled = cards.length >= MAX_OPTIONS;
                addBtn.classList.toggle('opacity-50', cards.length >= MAX_OPTIONS);
            }
        }

        if (addBtn && template && container) {
            addBtn.addEventListener('click', function () {
                const currentCount = container.querySelectorAll('[data-option-card]').length;
                if (currentCount >= MAX_OPTIONS) return;

                const label = String.fromCharCode(65 + currentCount);
                const html = template.innerHTML
                    .replace(/__INDEX__/g, String(currentCount))
                    .replace(/__LABEL__/g, label);

                const wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                container.appendChild(wrapper.firstElementChild);
                reindexCards();
            });

            container.addEventListener('click', function (e) {
                const btn = e.target.closest('[data-remove-option]');
                if (!btn) return;
                const cards = container.querySelectorAll('[data-option-card]');
                if (cards.length <= MIN_OPTIONS) return;
                btn.closest('[data-option-card]').remove();
                reindexCards();
            });

            reindexCards();
        }
    });
</script>
@endsection
