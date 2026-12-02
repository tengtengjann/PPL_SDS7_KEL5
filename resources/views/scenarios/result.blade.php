@extends('layouts.app')

@section('title', 'Hasil Tantangan: ' . $scenario->title . ' — EnergiKita')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-12 space-y-8">

    {{-- Navigasi Atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('scenarios.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-stone-900 transition">
            <span>&larr;</span>
            <span>Kembali ke Daftar Tantangan Energi</span>
        </a>
        <span class="text-xs text-stone-400">
            Dikerjakan pada {{ $submission->created_at ? $submission->created_at->translatedFormat('d M Y, H:i') : '-' }}
        </span>
    </div>

    {{-- Kartu Status Hasil (Benar / Kurang Tepat) --}}
    <div class="rounded-3xl border overflow-hidden shadow-xs {{ $submission->is_correct ? 'bg-[#F4F7F1] border-[#CFDEC4]' : 'bg-[#FBF4F2] border-[#EBC9BF]' }}">
        <div class="p-8 sm:p-10 text-center space-y-4">
            <div class="w-16 h-16 mx-auto rounded-full flex items-center justify-center {{ $submission->is_correct ? 'bg-[#2D3A1E] text-white' : 'bg-[#9A4B39] text-white' }}">
                @if($submission->is_correct)
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                @else
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                @endif
            </div>

            <div class="space-y-1.5">
                <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $submission->is_correct ? 'bg-[#E6EFE0] text-[#2D3A1E]' : 'bg-[#F5E4DF] text-[#9A4B39]' }}">
                    Status Jawaban
                </span>
                <h1 class="text-3xl sm:text-5xl font-serif {{ $submission->is_correct ? 'text-[#1F2915]' : 'text-[#5F2E24]' }}">
                    {{ $submission->is_correct ? 'Benar' : 'Kurang Tepat' }}
                </h1>
                <p class="text-sm sm:text-base max-w-xl mx-auto {{ $submission->is_correct ? 'text-[#3D5229]' : 'text-[#7D3C2E]' }}">
                    @if($submission->is_correct)
                        Pilihan solusi Anda tepat untuk menyelesaikan permasalahan pada skenario energi ini.
                    @else
                        Pilihan solusi Anda belum paling optimal. Pelajari penjelasan di bawah serta solusi yang disarankan oleh Organisasi SRE.
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- Ringkasan Studi Kasus --}}
    <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4]">
                {{ $scenario->category }}
            </span>
            <span class="text-xs text-stone-400">Studi Kasus Skenario Energi</span>
        </div>
        <h2 class="text-2xl font-serif text-stone-950">{{ $scenario->title }}</h2>
        <p class="text-sm text-stone-600 leading-relaxed whitespace-pre-line">{{ $scenario->description }}</p>
    </div>

    {{-- Kartu 1: Pilihan Solusi yang Dipilih Mahasiswa & Penjelasannya --}}
    <div class="bg-white rounded-3xl border-2 p-6 sm:p-8 shadow-xs space-y-5 {{ $submission->is_correct ? 'border-[#CFDEC4]' : 'border-[#EBC9BF]' }}">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-stone-100">
            <h2 class="text-xl font-serif text-stone-950">Pilihan Solusi Anda</h2>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $submission->is_correct ? 'bg-[#E6EFE0] text-[#2D3A1E]' : 'bg-[#FBF4F2] text-[#9A4B39]' }}">
                {{ $submission->is_correct ? '✓ Benar' : '✕ Kurang Tepat' }}
            </span>
        </div>

        <div class="flex items-start gap-4 p-4 sm:p-5 rounded-2xl {{ $submission->is_correct ? 'bg-[#F4F7F1] border border-[#CFDEC4]' : 'bg-[#FBF4F2] border border-[#EBC9BF]' }}">
            <span class="w-9 h-9 rounded-full text-xs font-bold flex items-center justify-center shrink-0 {{ $submission->is_correct ? 'bg-[#2D3A1E] text-white' : 'bg-[#9A4B39] text-white' }}">
                {{ $selectedOption->option_label }}
            </span>
            <p class="text-sm sm:text-base font-medium text-stone-900 leading-relaxed pt-1">
                {{ $selectedOption->option_text }}
            </p>
        </div>

        <div class="space-y-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">
                Penjelasan untuk Pilihan {{ $selectedOption->option_label }}
            </p>
            <div class="p-4 sm:p-5 rounded-2xl bg-stone-50 border border-stone-200/80 text-sm text-stone-700 leading-relaxed whitespace-pre-line">
                {{ $selectedOption->explanation }}
            </div>
        </div>
    </div>

    {{-- Kartu 2: Jika Jawaban Salah, Tampilkan Solusi yang Benar Beserta Penjelasannya --}}
    @if(!$submission->is_correct && $correctOption)
        <div class="bg-white rounded-3xl border-2 border-[#CFDEC4] p-6 sm:p-8 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-stone-100">
                <h2 class="text-xl font-serif text-stone-950">Solusi yang Benar</h2>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#E6EFE0] text-[#2D3A1E]">
                    ✓ Rekomendasi Organisasi SRE
                </span>
            </div>

            <div class="flex items-start gap-4 p-4 sm:p-5 rounded-2xl bg-[#F4F7F1] border border-[#CFDEC4]">
                <span class="w-9 h-9 rounded-full bg-[#2D3A1E] text-white text-xs font-bold flex items-center justify-center shrink-0">
                    {{ $correctOption->option_label }}
                </span>
                <p class="text-sm sm:text-base font-medium text-stone-900 leading-relaxed pt-1">
                    {{ $correctOption->option_text }}
                </p>
            </div>

            <div class="space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#4E6635]">
                    Penjelasan Solusi Benar (Pilihan {{ $correctOption->option_label }})
                </p>
                <div class="p-4 sm:p-5 rounded-2xl bg-[#F4F7F1]/70 border border-[#CFDEC4]/80 text-sm text-stone-800 leading-relaxed whitespace-pre-line">
                    {{ $correctOption->explanation }}
                </div>
            </div>
        </div>
    @endif

    {{-- Navigasi Aksi Lanjutan --}}
    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
        <a href="{{ route('scenarios.show', $scenario) }}"
           class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs sm:text-sm font-medium transition">
            <span>Coba Lagi Skenario Ini</span>
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('scenarios.index') }}"
               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs sm:text-sm font-medium transition">
                <span>Jelajahi Tantangan Lainnya</span>
                <span aria-hidden="true">↗</span>
            </a>
            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs sm:text-sm font-medium transition">
                Beranda
            </a>
        </div>
    </div>

</div>
@endsection
