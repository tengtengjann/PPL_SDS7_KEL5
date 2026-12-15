@extends('layouts.app')

@section('title', 'Mini Game: Mencocokkan Sumber Energi — EnergiKita')

@section('content')
<style>
    @keyframes slotPop {
        0% { transform: scale(0.97); opacity: 0.7; }
        60% { transform: scale(1.015); }
        100% { transform: scale(1); opacity: 1; }
    }
    .animate-slot-pop {
        animation: slotPop 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }
    .source-card-selected {
        border-color: #2D3A1E !important;
        background-color: #F4F7F1 !important;
        transform: translateY(-2px) scale(1.015);
        box-shadow: 0 10px 24px -10px rgba(45, 58, 30, 0.25);
    }
    .drop-zone-hover {
        border-color: #4E6635 !important;
        background-color: #E6EFE0 !important;
        transform: scale(1.01);
    }
</style>

@php
    $totalPairs = count($challenges);
    $sourcesByKey = collect($energySources)->keyBy('key');
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8 sm:space-y-10">

    {{-- ========================================================
         1. HEADER HALAMAN & PANDUAN SINGKAT
         ======================================================== --}}
    <section class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500 mb-3">
                    <a href="{{ route('home') }}" class="hover:text-stone-900 transition">Beranda</a>
                    <span>/</span>
                    <span class="text-stone-900 font-medium">Mini Game</span>
                </div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
                    F-08 &middot; Mini Game Interaktif &middot; SDG 7
                </p>
                <h1 class="mt-3 text-4xl sm:text-5xl text-stone-950 leading-tight">
                    Mencocokkan Sumber Energi<span class="text-[#4E6635]">.</span>
                </h1>
                <p class="mt-3 text-sm sm:text-base text-stone-500 leading-relaxed">
                    Pasangkan setiap deskripsi karakteristik energi dengan sumber energi yang tepat. Raih {{ $pointsPerCorrect }} poin untuk setiap pasangan yang benar!
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 self-start lg:self-end">
                <a href="{{ route('missions.index') }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#E6EFE0] hover:bg-[#D5E1CA] text-[#2D3A1E] text-xs font-semibold transition">
                    Lihat Misi Harian <span aria-hidden="true">↗</span>
                </a>
                <a href="{{ route('materials.index') }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-xs font-medium transition">
                    Pelajari Materi
                </a>
            </div>
        </div>

        {{-- Bar Progres & Instruksi Permainan --}}
        <div class="rounded-[24px] bg-[#1F2915] text-white p-5 sm:p-7 shadow-xs">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="space-y-2 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-3 py-1 rounded-full bg-white/10 text-[#CFDEC4] font-semibold">
                            {{ $totalPairs }} Pasangan Sumber Energi
                        </span>
                        <span class="px-3 py-1 rounded-full border border-white/15 text-white/80">
                            +{{ $pointsPerCorrect }} Poin / Jawaban Benar
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-stone-300 leading-relaxed">
                        <strong class="text-white">Cara Bermain:</strong> Ketuk kartu sumber energi (atau seret ke kotak deskripsi), lalu ketuk slot tujuan untuk memasangkan. Anda juga dapat memilih langsung melalui menu pilihan pada setiap kartu.
                    </p>
                </div>

                <div class="md:w-72 space-y-2 shrink-0 bg-white/5 rounded-2xl p-4 border border-white/10">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-stone-300 font-medium">Pasangan Terpasang</span>
                        <span class="font-bold text-white tabular-nums">
                            <span id="matched-count">0</span> / {{ $totalPairs }}
                        </span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-white/10 overflow-hidden">
                        <div id="matched-progress-bar"
                             class="h-full rounded-full bg-[#8EA873] transition-all duration-300 ease-out"
                             style="width: 0%"></div>
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <span id="selection-hint" class="text-[11px] text-[#CFDEC4]">Siap mencocokkan</span>
                        <button type="button"
                                id="reset-game-btn"
                                class="text-[11px] font-semibold text-stone-300 hover:text-white underline underline-offset-2 transition cursor-pointer">
                            Reset Pilihan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Pesan Error Validasi (jika mahasiswa submit sebelum seluruh soal terjawab) --}}
    @if ($errors->any())
        <div class="p-5 rounded-2xl bg-[#FBF4F2] border border-[#EBC9BF] text-[#7D3C2E] text-sm space-y-1.5">
            <div class="flex items-center gap-2 font-semibold">
                <svg class="w-5 h-5 text-[#9A4B39] shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <span>Masih ada pasangan sumber energi yang belum lengkap:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 pl-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ========================================================
         2. FORM PAPAN PERMAINAN MENCOCOKKAN (2 KOLOM RESPONSIF)
         ======================================================== --}}
    <form method="POST" action="{{ route('games.submit') }}" id="matching-game-form" class="space-y-8">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            {{-- KOLOM KANAN (TAMPIL DI ATAS PADA MOBILE VIA ORDER): BANK SUMBER ENERGI --}}
            <aside class="lg:col-span-5 lg:order-2 lg:sticky lg:top-24 space-y-4">
                <div class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-100">
                        <div>
                            <h2 class="text-xl font-serif text-stone-950">Pilihan Sumber Energi</h2>
                            <p class="text-xs text-stone-500 mt-0.5">
                                Ketuk kartu lalu ketuk kotak deskripsi, atau seret ke kiri.
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] text-[11px] font-semibold shrink-0">
                            {{ count($energySources) }} Kartu
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3" id="energy-source-bank">
                        @foreach ($energySources as $source)
                            <div class="source-card group relative flex items-center justify-between gap-3 p-3.5 sm:p-4 rounded-2xl border-2 border-stone-200 bg-white hover:border-[#4E6635] hover:-translate-y-0.5 cursor-pointer select-none transition-all duration-200"
                                 draggable="true"
                                 role="button"
                                 tabindex="0"
                                 data-source-key="{{ $source['key'] }}"
                                 data-source-name="{{ $source['name'] }}"
                                 data-source-category="{{ $source['category'] }}"
                                 data-source-tag="{{ $source['tag'] }}"
                                 aria-label="Pilih {{ $source['name'] }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="source-icon-wrap w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors {{ $source['key'] === 'fosil' ? 'bg-[#F3EDE3] text-[#6E5A40]' : 'bg-[#E6EFE0] text-[#2D3A1E]' }}">
                                        @include('pages.partials.energy-icon', ['icon' => $source['icon'], 'class' => 'w-5 h-5'])
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-stone-900 truncate">{{ $source['name'] }}</p>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $source['key'] === 'fosil' ? 'bg-[#F3EDE3] text-[#6E5A40]' : 'bg-[#F4F7F1] text-[#3D5229]' }}">
                                                {{ $source['category'] }}
                                            </span>
                                            <span class="text-[11px] text-stone-400 truncate">{{ $source['tag'] }}</span>
                                        </div>
                                    </div>
                                </div>

                                <span class="source-status-badge shrink-0 text-[10px] font-semibold px-2.5 py-1 rounded-full bg-stone-100 text-stone-500 transition">
                                    Pilih
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>

            {{-- KOLOM KIRI: DAFTAR DESKRIPSI / KARAKTERISTIK UNTUK DICOCOKKAN --}}
            <div class="lg:col-span-7 lg:order-1 space-y-4">
                @foreach ($challenges as $index => $challenge)
                    @php
                        $clueId = $challenge['id'];
                        $oldValue = old("matches.{$clueId}");
                        $hasError = $errors->has("matches.{$clueId}");
                    @endphp
                    <div class="challenge-card bg-white rounded-3xl border-2 p-5 sm:p-6 shadow-xs transition-all duration-200 {{ $hasError ? 'border-[#DCA595]' : 'border-stone-200 hover:border-stone-300' }}"
                         data-clue-id="{{ $clueId }}"
                         data-clue-number="{{ $index + 1 }}">

                        {{-- Header Nomor & Status Kartu --}}
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-full bg-[#2D3A1E] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <h3 class="text-sm sm:text-base font-bold text-stone-900">
                                    {{ $challenge['clue_title'] }}
                                </h3>
                            </div>

                            <span class="slot-badge text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $hasError ? 'bg-[#FBF4F2] text-[#9A4B39]' : 'bg-stone-100 text-stone-500' }}">
                                Belum Diisi
                            </span>
                        </div>

                        {{-- Deskripsi Sumber Energi --}}
                        <p class="text-sm text-stone-600 leading-relaxed mb-4">
                            {{ $challenge['description'] }}
                        </p>

                        {{-- Drop Zone / Slot Pasangan Interaktif --}}
                        <div class="match-slot rounded-2xl border-2 border-dashed border-stone-300 bg-[#FAF9F5] p-3.5 sm:p-4 cursor-pointer transition-all duration-200 hover:border-[#4E6635]"
                             data-slot-clue="{{ $clueId }}"
                             tabindex="0"
                             role="button"
                             aria-label="Slot pasangan untuk {{ $challenge['clue_title'] }}">
                            <div class="slot-empty flex items-center justify-between gap-3 text-stone-500">
                                <div class="flex items-center gap-2.5 text-xs sm:text-sm">
                                    <span class="w-7 h-7 rounded-full border border-dashed border-stone-300 flex items-center justify-center text-stone-400 shrink-0">+</span>
                                    <span>Ketuk atau seret kartu sumber energi ke sini</span>
                                </div>
                            </div>

                            <div class="slot-filled hidden items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-8 h-8 rounded-xl bg-[#2D3A1E] text-white flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="slot-filled-name text-sm font-bold text-[#1F2915] truncate"></p>
                                        <p class="slot-filled-meta text-[11px] text-[#4E6635] truncate"></p>
                                    </div>
                                </div>
                                <button type="button"
                                        class="clear-slot-btn shrink-0 px-3 py-1 rounded-full bg-white border border-[#CFDEC4] hover:border-[#9A4B39] hover:text-[#9A4B39] text-xs font-semibold text-stone-600 transition cursor-pointer"
                                        data-clear-clue="{{ $clueId }}">
                                    Lepas &times;
                                </button>
                            </div>
                        </div>

                        {{-- Dropdown Sinkron Aksesibel (memudahkan pemilihan langsung di mobile maupun pengujian) --}}
                        <div class="mt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-3 border-t border-stone-100">
                            <label for="select-{{ $clueId }}" class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">
                                Atau pilih sumber energi:
                            </label>
                            <select name="matches[{{ $clueId }}]"
                                    id="select-{{ $clueId }}"
                                    data-clue-select="{{ $clueId }}"
                                    class="match-select w-full sm:w-64 rounded-full border border-stone-200 bg-white px-4 py-2 text-xs font-medium text-stone-800 focus:border-[#2D3A1E] focus:outline-none transition">
                                <option value="">— Pilih Sumber Energi —</option>
                                @foreach ($energySources as $source)
                                    <option value="{{ $source['key'] }}" {{ $oldValue === $source['key'] ? 'selected' : '' }}>
                                        {{ $source['name'] }} ({{ $source['category'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @error("matches.{$clueId}")
                            <p class="mt-2 text-xs font-semibold text-[#9A4B39]">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ========================================================
             3. TOMBOL KIRIM / SELESAI PERMAINAN
             ======================================================== --}}
        <div class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xs">
            <div class="space-y-0.5 text-center sm:text-left">
                <p class="text-sm font-semibold text-stone-900" id="submit-status-text">
                    Cocokkan seluruh {{ $totalPairs }} deskripsi sebelum mengirimkan jawaban.
                </p>
                <p class="text-xs text-stone-500">
                    Umpan balik warna hijau/merah, penjelasan materi, dan skor akhir langsung ditampilkan setelah selesai.
                </p>
            </div>
            <button type="submit"
                    id="submit-game-btn"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-sm font-semibold shadow-md shadow-[#2D3A1E]/15 transition-all transform hover:-translate-y-0.5 active:translate-y-0 cursor-pointer shrink-0">
                <span>Selesai &amp; Periksa Jawaban</span>
                <span aria-hidden="true">↗</span>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const totalPairs = {{ $totalPairs }};
    const sourceCards = Array.from(document.querySelectorAll('.source-card'));
    const challengeCards = Array.from(document.querySelectorAll('.challenge-card'));
    const selects = Array.from(document.querySelectorAll('.match-select'));
    const matchedCountEl = document.getElementById('matched-count');
    const progressBarEl = document.getElementById('matched-progress-bar');
    const selectionHintEl = document.getElementById('selection-hint');
    const submitStatusEl = document.getElementById('submit-status-text');
    const resetBtn = document.getElementById('reset-game-btn');

    let selectedSourceKey = null;

    // Metadata sumber energi dari bank kartu
    const sourceMeta = {};
    sourceCards.forEach(card => {
        sourceMeta[card.dataset.sourceKey] = {
            name: card.dataset.sourceName,
            category: card.dataset.sourceCategory,
            tag: card.dataset.sourceTag,
        };
    });

    function setSelectedSource(key) {
        selectedSourceKey = (selectedSourceKey === key) ? null : key;

        sourceCards.forEach(card => {
            const isSelected = card.dataset.sourceKey === selectedSourceKey;
            card.classList.toggle('source-card-selected', isSelected);
        });

        if (selectedSourceKey && sourceMeta[selectedSourceKey]) {
            selectionHintEl.textContent = 'Dipilih: ' + sourceMeta[selectedSourceKey].name + ' — ketuk slot tujuan';
        } else {
            selectionHintEl.textContent = 'Ketuk sumber energi untuk memasangkan';
        }
    }

    function assignSourceToClue(clueId, sourceKey, animate = true) {
        const targetSelect = document.querySelector(`.match-select[data-clue-select="${clueId}"]`);
        if (!targetSelect) return;

        // Pastikan 1 sumber energi tidak terpasang ganda secara tidak sengaja saat mode klik/drag
        if (sourceKey) {
            selects.forEach(sel => {
                if (sel !== targetSelect && sel.value === sourceKey) {
                    sel.value = '';
                }
            });
        }

        targetSelect.value = sourceKey || '';
        syncUI(animate ? clueId : null);
    }

    function syncUI(animatedClueId = null) {
        let filledCount = 0;
        const usedByClue = {};

        // 1. Perbarui setiap kartu deskripsi & slotnya
        challengeCards.forEach(card => {
            const clueId = card.dataset.clueId;
            const clueNumber = card.dataset.clueNumber;
            const select = card.querySelector('.match-select');
            const slot = card.querySelector('.match-slot');
            const emptyBox = slot.querySelector('.slot-empty');
            const filledBox = slot.querySelector('.slot-filled');
            const badge = card.querySelector('.slot-badge');

            const val = select ? select.value : '';

            if (val && sourceMeta[val]) {
                filledCount++;
                usedByClue[val] = clueNumber;

                emptyBox.classList.add('hidden');
                filledBox.classList.remove('hidden');
                filledBox.classList.add('flex');

                filledBox.querySelector('.slot-filled-name').textContent = sourceMeta[val].name;
                filledBox.querySelector('.slot-filled-meta').textContent = sourceMeta[val].category + ' · ' + sourceMeta[val].tag;

                slot.classList.remove('border-dashed', 'border-stone-300', 'bg-[#FAF9F5]');
                slot.classList.add('border-solid', 'border-[#CFDEC4]', 'bg-[#F4F7F1]');

                badge.textContent = 'Terpasang';
                badge.className = 'slot-badge text-[11px] font-semibold px-2.5 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E]';

                card.classList.remove('border-[#DCA595]', 'border-stone-200');
                card.classList.add('border-[#CFDEC4]');

                if (animatedClueId === clueId) {
                    slot.classList.remove('animate-slot-pop');
                    void slot.offsetWidth;
                    slot.classList.add('animate-slot-pop');
                }
            } else {
                emptyBox.classList.remove('hidden');
                filledBox.classList.add('hidden');
                filledBox.classList.remove('flex');

                slot.classList.add('border-dashed', 'border-stone-300', 'bg-[#FAF9F5]');
                slot.classList.remove('border-solid', 'border-[#CFDEC4]', 'bg-[#F4F7F1]');

                badge.textContent = 'Belum Diisi';
                badge.className = 'slot-badge text-[11px] font-semibold px-2.5 py-1 rounded-full bg-stone-100 text-stone-500';

                card.classList.remove('border-[#CFDEC4]');
                card.classList.add('border-stone-200');
            }
        });

        // 2. Perbarui status kartu di bank sumber energi
        sourceCards.forEach(card => {
            const key = card.dataset.sourceKey;
            const statusBadge = card.querySelector('.source-status-badge');
            if (usedByClue[key]) {
                card.classList.add('bg-stone-50', 'opacity-75');
                statusBadge.textContent = '✓ No. ' + usedByClue[key];
                statusBadge.className = 'source-status-badge shrink-0 text-[10px] font-semibold px-2.5 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] transition';
            } else {
                card.classList.remove('bg-stone-50', 'opacity-75');
                statusBadge.textContent = 'Pilih';
                statusBadge.className = 'source-status-badge shrink-0 text-[10px] font-semibold px-2.5 py-1 rounded-full bg-stone-100 text-stone-500 transition';
            }
        });

        // 3. Perbarui progres bar & status tombol submit
        matchedCountEl.textContent = filledCount;
        const pct = Math.round((filledCount / totalPairs) * 100);
        progressBarEl.style.width = pct + '%';

        if (filledCount === totalPairs) {
            submitStatusEl.textContent = 'Semua pasangan telah terisi! Klik "Selesai & Periksa Jawaban" untuk melihat skor.';
            selectionHintEl.textContent = 'Semua ' + totalPairs + ' pasangan siap diperiksa!';
        } else {
            const remaining = totalPairs - filledCount;
            submitStatusEl.textContent = 'Masih ada ' + remaining + ' deskripsi yang belum dipasangkan.';
            if (!selectedSourceKey) {
                selectionHintEl.textContent = 'Tersisa ' + remaining + ' pasangan lagi';
            }
        }
    }

    // Event klik / keyboard pada kartu sumber energi
    sourceCards.forEach(card => {
        card.addEventListener('click', () => {
            setSelectedSource(card.dataset.sourceKey);
        });
        card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setSelectedSource(card.dataset.sourceKey);
            }
        });
        // Drag & Drop start
        card.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', card.dataset.sourceKey);
            e.dataTransfer.effectAllowed = 'move';
            selectedSourceKey = card.dataset.sourceKey;
            card.classList.add('source-card-selected');
        });
        card.addEventListener('dragend', () => {
            card.classList.remove('source-card-selected');
        });
    });

    // Event klik, keyboard, dan drag-drop pada slot deskripsi
    document.querySelectorAll('.match-slot').forEach(slot => {
        const clueId = slot.dataset.slotClue;

        slot.addEventListener('click', (e) => {
            if (e.target.closest('.clear-slot-btn')) return;
            if (selectedSourceKey) {
                const keyToAssign = selectedSourceKey;
                setSelectedSource(null);
                assignSourceToClue(clueId, keyToAssign, true);
            } else {
                // Fokuskan ke dropdown jika user mengetuk slot tanpa memilih sumber lebih dulu
                const select = document.querySelector(`.match-select[data-clue-select="${clueId}"]`);
                if (select) select.focus();
            }
        });

        slot.addEventListener('keydown', (e) => {
            if ((e.key === 'Enter' || e.key === ' ') && selectedSourceKey) {
                e.preventDefault();
                const keyToAssign = selectedSourceKey;
                setSelectedSource(null);
                assignSourceToClue(clueId, keyToAssign, true);
            }
        });

        slot.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            slot.classList.add('drop-zone-hover');
        });

        slot.addEventListener('dragleave', () => {
            slot.classList.remove('drop-zone-hover');
        });

        slot.addEventListener('drop', (e) => {
            e.preventDefault();
            slot.classList.remove('drop-zone-hover');
            const draggedKey = e.dataTransfer.getData('text/plain');
            if (draggedKey && sourceMeta[draggedKey]) {
                setSelectedSource(null);
                assignSourceToClue(clueId, draggedKey, true);
            }
        });
    });

    // Tombol lepas pasangan pada masing-masing slot
    document.querySelectorAll('.clear-slot-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            assignSourceToClue(btn.dataset.clearClue, '', false);
        });
    });

    // Sinkronisasi dua arah ketika pengguna memilih langsung lewat dropdown
    selects.forEach(select => {
        select.addEventListener('change', () => {
            const clueId = select.dataset.clueSelect;
            const chosenKey = select.value;
            if (chosenKey) {
                assignSourceToClue(clueId, chosenKey, true);
            } else {
                syncUI(null);
            }
        });
    });

    // Tombol Reset seluruh pilihan
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            selects.forEach(s => { s.value = ''; });
            setSelectedSource(null);
            syncUI(null);
        });
    }

    // Inisialisasi awal (termasuk saat ada nilai old() setelah validasi error)
    syncUI(null);
});
</script>
@endsection
