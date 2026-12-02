@extends('layouts.app')

@section('title', 'Tantangan Skenario Energi — EnergiKita')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 space-y-10">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-6 pb-8 border-b border-stone-200">
        <div class="space-y-2 max-w-2xl">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
                Fitur F-11 &middot; Studi Kasus SDG 7
            </p>
            <h1 class="text-3xl sm:text-5xl font-serif text-stone-950 tracking-tight">
                Tantangan Skenario Energi<span class="text-[#4E6635]">.</span>
            </h1>
            <p class="text-sm sm:text-base text-stone-500 leading-relaxed">
                Analisis permasalahan energi nyata dari Organisasi SRE, pilih satu solusi paling tepat, dan pelajari penjelasan mendalam untuk setiap keputusan Anda.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if(Auth::check() && Auth::user()->isSreAdmin())
                <a href="{{ route('admin.scenarios.index') }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium transition">
                    <span>Kelola Studi Kasus (SRE)</span>
                    <span aria-hidden="true">↗</span>
                </a>
            @endif
            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full border border-stone-200 bg-white hover:bg-stone-50 text-stone-700 text-xs font-medium transition">
                &larr; Beranda
            </a>
        </div>
    </div>

    {{-- Pencarian & Filter Kategori --}}
    <form method="GET" action="{{ route('scenarios.index') }}"
          class="bg-white rounded-3xl border border-stone-200 p-4 sm:p-5 flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shadow-xs">
        <div class="flex-1">
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari tantangan berdasarkan judul atau deskripsi masalah..."
                   class="w-full px-4 py-2.5 rounded-full border border-stone-200 bg-stone-50/60 text-sm text-stone-800 focus:bg-white focus:ring-1 focus:ring-stone-400 focus:outline-none">
        </div>
        <select name="category" onchange="this.form.submit()"
                class="px-4 py-2.5 rounded-full border border-stone-200 bg-white text-sm text-stone-700 focus:ring-1 focus:ring-stone-400 focus:outline-none cursor-pointer">
            <option value="">Semua Kategori Energi</option>
            @foreach($categories as $cat)
                <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
        </select>
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="px-5 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium transition">
                Terapkan
            </button>
            @if($search !== '' || $category !== '')
                <a href="{{ route('scenarios.index') }}"
                   class="px-4 py-2.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-medium transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Daftar Kartu Studi Kasus Terpublikasi --}}
    @if($scenarios->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($scenarios as $scenario)
                @php
                    $submission = $latestSubmissions->get($scenario->id);
                @endphp
                <div class="bg-white rounded-3xl border border-stone-200 p-6 flex flex-col justify-between gap-6 hover:border-[#4E6635]/60 hover:shadow-md transition">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4]">
                                {{ $scenario->category }}
                            </span>

                            @if($submission)
                                @if($submission->is_correct)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E6EFE0] text-[#2D3A1E]">
                                        ✓ Benar
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FBF4F2] text-[#9A4B39] border border-[#EBC9BF]">
                                        Kurang Tepat
                                    </span>
                                @endif
                            @else
                                <span class="text-[11px] font-medium text-stone-400">
                                    Belum dikerjakan
                                </span>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <h2 class="text-xl font-serif text-stone-950 leading-snug">
                                {{ $scenario->title }}
                            </h2>
                            <p class="text-sm text-stone-500 leading-relaxed line-clamp-3">
                                {{ $scenario->description }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-stone-100 space-y-3">
                        <div class="flex items-center justify-between text-xs text-stone-400">
                            <span>{{ $scenario->options_count }} Pilihan Solusi</span>
                            <span>1 Jawaban Tepat</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('scenarios.show', $scenario) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium transition">
                                <span>{{ $submission ? 'Kerjakan Ulang' : 'Mulai Tantangan' }}</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                            @if($submission)
                                <a href="{{ route('scenarios.result', $submission) }}"
                                   class="inline-flex items-center justify-center px-4 py-2.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                                    Hasil Terakhir
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- Empty State --}}
        <div class="bg-white rounded-3xl border border-stone-200 px-6 py-16 text-center space-y-3">
            <p class="text-4xl font-serif text-stone-300">00</p>
            <h2 class="text-xl font-serif text-stone-900">Belum Ada Tantangan Skenario Energi</h2>
            <p class="text-sm text-stone-500 max-w-md mx-auto leading-relaxed">
                @if($search !== '' || $category !== '')
                    Tidak ditemukan studi kasus yang sesuai dengan pencarian atau kategori yang dipilih.
                @else
                    Saat ini belum ada studi kasus yang dipublikasikan oleh Organisasi SRE. Silakan cek kembali beberapa saat lagi.
                @endif
            </p>
            @if($search !== '' || $category !== '')
                <div class="pt-2">
                    <a href="{{ route('scenarios.index') }}"
                       class="inline-flex items-center px-5 py-2.5 rounded-full bg-[#2D3A1E] text-white text-xs font-medium hover:bg-[#1F2915] transition">
                        Tampilkan Semua Tantangan
                    </a>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection
