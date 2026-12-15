@extends('layouts.app')

@section('title', 'Hasil Mini Game: Mencocokkan Sumber Energi — EnergiKita')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8 sm:space-y-10">

    {{-- Navigasi Atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('games.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-stone-900 transition">
            <span>&larr;</span>
            <span>Kembali ke Halaman Mini Game</span>
        </a>
        <a href="{{ route('missions.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#4E6635] hover:text-[#2D3A1E] transition">
            <span>Lihat Misi Harian</span>
            <span aria-hidden="true">↗</span>
        </a>
    </div>

    {{-- ========================================================
         1. KARTU SKOR AKHIR MINI GAME (PBI-024)
         ======================================================== --}}
    @php
        $isGreat = $percentage >= 80;
        $isGood  = $percentage >= 60 && $percentage < 80;
    @endphp

    <section class="bg-white rounded-3xl border border-stone-200 shadow-xs overflow-hidden">
        <div class="p-8 sm:p-10 text-center space-y-5 {{ $isGreat ? 'bg-[#F4F7F1]' : ($isGood ? 'bg-[#FAF7F2]' : 'bg-[#FBF4F2]') }}">

            {{-- Ikon Status --}}
            <div class="w-16 h-16 mx-auto rounded-full flex items-center justify-center text-white shadow-xs
                {{ $isGreat ? 'bg-[#2D3A1E]' : ($isGood ? 'bg-[#8A7352]' : 'bg-[#9A4B39]') }}">
                @if($isGreat)
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                @elseif($isGood)
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                    </svg>
                @else
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                @endif
            </div>

            <div class="space-y-1">
                <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider
                    {{ $isGreat ? 'bg-[#E6EFE0] text-[#2D3A1E]' : ($isGood ? 'bg-[#EDE7DD] text-[#6E5A40]' : 'bg-[#F5E4DF] text-[#9A4B39]') }}">
                    Skor Akhir Mini Game
                </span>

                {{-- Nilai Akhir dalam Poin & Persentase --}}
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-5">
                    <div>
                        <span class="text-5xl sm:text-6xl font-serif tabular-nums
                            {{ $isGreat ? 'text-[#1F2915]' : ($isGood ? 'text-[#54452F]' : 'text-[#5F2E24]') }}">
                            {{ $percentage }}%
                        </span>
                    </div>
                    <span class="hidden sm:inline text-stone-300 text-3xl font-light">|</span>
                    <div class="px-4 py-1.5 rounded-full bg-white/80 border border-stone-200/80 text-sm font-bold text-stone-800 tabular-nums">
                        {{ $totalScore }} / {{ $maxScore }} Poin
                    </div>
                </div>

                <h1 class="text-2xl sm:text-3xl font-serif text-stone-950 pt-2">
                    @if($isGreat)
                        Hebat! Anda Menguasai Sumber Energi.
                    @elseif($isGood)
                        Cukup Baik! Pemahaman Anda Terus Berkembang.
                    @else
                        Terus Berlatih Mengenali Sumber Energi!
                    @endif
                </h1>

                <p class="text-sm text-stone-600 max-w-xl mx-auto leading-relaxed">
                    @if($isGreat)
                        Anda berhasil mencocokkan sebagian besar sumber energi dengan deskripsi dan karakteristiknya secara tepat.
                    @elseif($isGood)
                        Pelajari kembali penjelasan pada kartu yang masih keliru di bawah ini, lalu coba lagi untuk skor sempurna!
                    @else
                        Simak umpan balik dan penjelasan singkat di bawah ini untuk memahami perbedaan tiap sumber energi, lalu klik Main Lagi.
                    @endif
                </p>
            </div>

            {{-- Info Progres Misi Harian jika relevan --}}
            @if(!empty($missionResult['ready_to_claim']))
                <div class="max-w-lg mx-auto p-3.5 rounded-2xl bg-white border border-[#CFDEC4] text-xs text-[#2D3A1E] font-medium">
                    Syarat misi harian bermain game telah terpenuhi! Kunjungi
                    <a href="{{ route('missions.index') }}" class="font-bold underline">Misi Harian</a> untuk mengklaim XP Anda.
                </div>
            @elseif(($missionResult['updated_count'] ?? 0) > 0)
                <div class="max-w-lg mx-auto p-3.5 rounded-2xl bg-white border border-[#CFDEC4] text-xs text-[#2D3A1E] font-medium">
                    Progres misi harian terkait mini game telah diperbarui.
                </div>
            @endif

            {{-- Tombol Aksi Utama: Main Lagi --}}
            <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('games.index') }}"
                   class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-sm font-semibold shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182M2.985 19.644l3.181-3.182"/>
                    </svg>
                    <span>Main Lagi</span>
                </a>
                <a href="{{ route('materials.index') }}"
                   class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-white border border-stone-200 hover:bg-stone-50 text-stone-700 text-sm font-medium transition">
                    Pelajari Materi Energi
                </a>
            </div>
        </div>

        {{-- Ringkasan Jumlah Benar, Salah, dan Total --}}
        <div class="grid grid-cols-3 divide-x divide-stone-100 border-t border-stone-100 bg-white">
            <div class="p-5 text-center">
                <p class="text-2xl sm:text-3xl font-bold text-stone-900 tabular-nums">{{ $totalCount }}</p>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wider mt-1">Total Pasangan</p>
            </div>
            <div class="p-5 text-center bg-[#F4F7F1]/40">
                <p class="text-2xl sm:text-3xl font-bold text-[#2D3A1E] tabular-nums">{{ $correctCount }}</p>
                <p class="text-[11px] font-semibold text-[#4E6635] uppercase tracking-wider mt-1">Jawaban Benar</p>
            </div>
            <div class="p-5 text-center bg-[#FBF4F2]/40">
                <p class="text-2xl sm:text-3xl font-bold text-[#9A4B39] tabular-nums">{{ $wrongCount }}</p>
                <p class="text-[11px] font-semibold text-[#9A4B39] uppercase tracking-wider mt-1">Jawaban Salah</p>
            </div>
        </div>
    </section>

    {{-- ========================================================
         2. UMPAN BALIK & PENJELASAN PER PASANGAN (PBI-023)
         ======================================================== --}}
    <section class="space-y-5">
        <div class="space-y-1">
            <h2 class="text-2xl sm:text-3xl font-serif text-stone-950">Umpan Balik &amp; Pembahasan Jawaban</h2>
            <p class="text-sm text-stone-500">
                Periksa kecocokan setiap jawaban Anda dan pelajari penjelasan singkat untuk masing-masing sumber energi.
            </p>
        </div>

        <div class="space-y-4">
            @foreach ($feedbacks as $index => $item)
                @php
                    $isCorrect = $item['is_correct'];
                    $selected = $item['selected_source'];
                    $correct  = $item['correct_source'];
                @endphp

                <article class="bg-white rounded-3xl border-2 overflow-hidden shadow-xs {{ $isCorrect ? 'border-[#CFDEC4]' : 'border-[#EBC9BF]' }}">

                    {{-- Header Umpan Balik (Hijau "Benar!" atau Merah "Salah!") --}}
                    <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 border-b
                        {{ $isCorrect ? 'bg-[#F4F7F1] border-[#CFDEC4]' : 'bg-[#FBF4F2] border-[#EBC9BF]' }}">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-full text-xs font-bold flex items-center justify-center text-white shrink-0
                                {{ $isCorrect ? 'bg-[#2D3A1E]' : 'bg-[#9A4B39]' }}">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <h3 class="text-sm sm:text-base font-bold text-stone-900">
                                {{ $item['clue_title'] }}
                            </h3>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold tabular-nums {{ $isCorrect ? 'text-[#3D5229]' : 'text-[#7D3C2E]' }}">
                                +{{ $item['points'] }} Poin
                            </span>
                            @if($isCorrect)
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-[#2D3A1E] text-white">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Benar!
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-[#9A4B39] text-white">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                    </svg>
                                    Salah!
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Isi Kartu: Deskripsi + Perbandingan Jawaban + Penjelasan --}}
                    <div class="p-6 space-y-4">
                        <p class="text-sm text-stone-600 leading-relaxed">
                            {{ $item['description'] }}
                        </p>

                        <div class="grid grid-cols-1 {{ $isCorrect ? '' : 'sm:grid-cols-2' }} gap-3">
                            {{-- Jawaban Mahasiswa --}}
                            <div class="p-4 rounded-2xl border {{ $isCorrect ? 'bg-[#F4F7F1] border-[#CFDEC4]' : 'bg-[#FBF4F2] border-[#EBC9BF]' }}">
                                <p class="text-[10px] font-bold uppercase tracking-wider {{ $isCorrect ? 'text-[#4E6635]' : 'text-[#9A4B39]' }}">
                                    Jawaban Anda
                                </p>
                                <div class="mt-2 flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 {{ $isCorrect ? 'bg-[#2D3A1E] text-white' : 'bg-[#9A4B39] text-white' }}">
                                        @include('pages.partials.energy-icon', ['icon' => $selected['icon'], 'class' => 'w-4 h-4'])
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold {{ $isCorrect ? 'text-[#1F2915]' : 'text-[#5F2E24]' }}">
                                            {{ $selected['name'] }}
                                        </p>
                                        <p class="text-[11px] {{ $isCorrect ? 'text-[#4E6635]' : 'text-[#7D3C2E]' }}">
                                            {{ $selected['category'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {{-- Jawaban Benar (ditampilkan berdampingan jika jawaban mahasiswa salah) --}}
                            @if(!$isCorrect)
                                <div class="p-4 rounded-2xl border bg-[#F4F7F1] border-[#CFDEC4]">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#4E6635]">
                                        Jawaban yang Benar
                                    </p>
                                    <div class="mt-2 flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-xl bg-[#2D3A1E] text-white flex items-center justify-center shrink-0">
                                            @include('pages.partials.energy-icon', ['icon' => $correct['icon'], 'class' => 'w-4 h-4'])
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-[#1F2915]">
                                                {{ $correct['name'] }}
                                            </p>
                                            <p class="text-[11px] text-[#4E6635]">
                                                {{ $correct['category'] }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- Penjelasan Singkat Sumber Energi --}}
                        <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#EDE7DD]">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#6E5A40] mb-1">
                                Penjelasan Sumber Energi ({{ $correct['name'] }})
                            </p>
                            <p class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                                {{ $item['explanation'] }}
                            </p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Tombol Main Lagi di Bawah Halaman --}}
    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
        <a href="{{ route('games.index') }}"
           class="inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-sm font-semibold shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
            <span>Main Lagi</span>
            <span aria-hidden="true">↻</span>
        </a>
        <a href="{{ route('home') }}"
           class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white border border-stone-200 hover:bg-stone-50 text-stone-700 text-sm font-medium transition">
            &larr; Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
