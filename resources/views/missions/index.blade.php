@extends('layouts.app')

@section('title', 'Misi Harian EnergiKita — SDG 7')

@section('content')
@php
    $completionPercent = $totalMissions > 0
        ? (int) round(($completedCount / $totalMissions) * 100)
        : 0;
    $remainingXp = $missions->where('is_completed', false)->sum('xp_reward');
@endphp

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10 sm:space-y-12">

    {{-- ========================================================
         1. HEADER HALAMAN & RINGKASAN TOTAL XP / PROGRES MISI
         ======================================================== --}}
    <section class="space-y-8">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 text-xs text-stone-500 mb-3">
                    <a href="{{ route('home') }}" class="hover:text-stone-900 transition">Beranda</a>
                    <span>/</span>
                    <span class="text-stone-900 font-medium">Misi Harian</span>
                </div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
                    Gamifikasi Belajar &middot; SDG 7
                </p>
                <h1 class="mt-3 text-4xl sm:text-5xl text-stone-950 leading-tight">
                    Misi Harian EnergiKita<span class="text-[#4E6635]">.</span>
                </h1>
                <p class="mt-3 text-sm sm:text-base text-stone-500 leading-relaxed">
                    Penuhi syarat tugas energi bersih dan aksi hemat energi setiap hari terlebih dahulu sebelum mengklaim hadiah XP Anda.
                </p>
            </div>

            <div class="flex items-center gap-2.5 self-start lg:self-end">
                <a href="{{ route('badges.index') }}"
                   class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#E6EFE0] hover:bg-[#D5E1CA] text-[#2D3A1E] text-xs font-semibold transition">
                    Lihat Badge Pencapaian <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>

        {{-- Kartu Ringkasan Total XP & Progres Misi (Tema Eco-Minimalism Moss) --}}
        <div class="relative rounded-[28px] bg-[#1F2915] text-white p-6 sm:p-10 overflow-hidden">
            <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[#8EA873]/15 blur-3xl"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <div class="flex flex-wrap items-center gap-2.5 text-xs">
                        <span class="px-3 py-1 rounded-full bg-white/10 text-white/90 font-medium">
                            Ringkasan Misi Harian
                        </span>
                        <span class="px-3 py-1 rounded-full border border-white/15 text-white/75">
                            @if(!$isGuest && $user)
                                {{ $user->name }} ({{ $user->isSreAdmin() ? 'Admin SRE' : 'Mahasiswa' }})
                            @else
                                Mode Pengunjung (Session)
                            @endif
                        </span>
                    </div>

                    <div>
                        <p class="text-xs uppercase tracking-wider text-white/55">Total XP Pengguna Saat Ini</p>
                        <div class="mt-1 flex flex-wrap items-baseline gap-3">
                            <span class="text-4xl sm:text-5xl font-serif tracking-tight text-white tabular-nums">
                                {{ number_format($totalXp) }} XP
                            </span>
                            @if($remainingXp > 0)
                                <span class="text-xs text-[#CFDEC4]">
                                    (+{{ $remainingXp }} XP tersedia dari misi tersisa)
                                </span>
                            @else
                                <span class="text-xs text-[#CFDEC4]">
                                    Semua misi hari ini telah diselesaikan!
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Progress Bar Penyelesaian Misi --}}
                    <div class="space-y-2.5 pt-1">
                        <div class="flex items-center justify-between text-xs sm:text-sm">
                            <span class="text-white/75">Progres Penyelesaian Misi</span>
                            <span class="font-semibold tabular-nums text-[#CFDEC4]">
                                {{ $completedCount }} / {{ $totalMissions }} Misi Selesai ({{ $completionPercent }}%)
                            </span>
                        </div>
                        <div class="h-2 bg-white/10 rounded-full overflow-hidden">
                            <div class="h-full bg-[#B0C79F] rounded-full transition-all duration-500"
                                 style="width: {{ $completionPercent > 0 ? $completionPercent : 0 }}%;"></div>
                        </div>
                    </div>
                </div>

                {{-- Statistik Ringkas 2 Kotak --}}
                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-white/5 border border-white/10 p-5">
                        <p class="text-[11px] uppercase tracking-wider text-white/55">Misi Selesai</p>
                        <p class="mt-2 text-3xl font-serif text-white tabular-nums">{{ $completedCount }}</p>
                        <p class="mt-1 text-xs text-white/60">dari {{ $totalMissions }} misi aktif</p>
                    </div>
                    <div class="rounded-2xl bg-white/5 border border-white/10 p-5">
                        <p class="text-[11px] uppercase tracking-wider text-white/55">Belum Selesai</p>
                        <p class="mt-2 text-3xl font-serif text-[#CFDEC4] tabular-nums">{{ max(0, $totalMissions - $completedCount) }}</p>
                        <p class="mt-1 text-xs text-white/60">menunggu diselesaikan</p>
                    </div>
                </div>
            </div>

            @if($isGuest)
                <div class="relative mt-6 pt-5 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-white/75">
                    <span>
                        Anda sedang mencoba dalam mode pengunjung. Progres misi tersimpan sementara di sesi browser ini.
                    </span>
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1 font-semibold text-[#CFDEC4] hover:text-white shrink-0">
                        Masuk untuk simpan permanen &rarr;
                    </a>
                </div>
            @endif
        </div>
    </section>


    {{-- ========================================================
         2. DAFTAR KARTU MISI HARIAN (PBI-019, PBI-020, PBI-021)
         ======================================================== --}}
    <section class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
            <div>
                <h2 class="text-2xl sm:text-3xl text-stone-950">Daftar Misi Aktif</h2>
                <p class="text-sm text-stone-500 mt-1">
                    Penuhi target progres tugas hingga 100%, lalu tekan tombol Klaim XP untuk mendapatkan poin pengalaman.
                </p>
            </div>
            <span class="text-xs font-medium text-stone-500">
                Total {{ $totalMissions }} misi tersedia
            </span>
        </div>

        <div class="grid grid-cols-1 gap-5">
            @forelse($missions as $index => $mission)
                <article class="rounded-[24px] border p-6 sm:p-7 transition-all {{ $mission->xp_claimed ? 'bg-[#F4F7F1] border-[#CFDEC4]' : 'bg-white border-stone-200 hover:border-stone-300 shadow-xs' }}">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">

                        {{-- Kiri: Nomor, Status, Judul, Deskripsi & Indikator Progres Syarat --}}
                        <div class="space-y-3.5 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-serif text-stone-400">
                                    0{{ $index + 1 }}
                                </span>

                                {{-- Indikator Status Penyelesaian (PBI-020) --}}
                                @if($mission->xp_claimed || $mission->is_completed)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4] text-xs font-semibold">
                                        <svg class="w-3.5 h-3.5 text-[#4E6635]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Selesai</span>
                                    </span>
                                @elseif($mission->is_eligible)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E6EFE0] text-[#3D5229] border border-[#B0C79F] text-xs font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#4E6635]"></span>
                                        <span>Syarat Terpenuhi</span>
                                    </span>
                                @elseif($mission->current_progress > 0)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FAF7F2] text-[#6E5A40] border border-[#C4B59D] text-xs font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#A8916E]"></span>
                                        <span>Sedang Berjalan</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-stone-50 text-stone-600 border border-stone-200 text-xs font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                                        <span>Belum Dimulai</span>
                                    </span>
                                @endif

                                {{-- Badge Reward XP (PBI-019) --}}
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-[#EDE7DD] text-[#54452F] text-xs font-bold tabular-nums">
                                    +{{ $mission->xp_reward }} XP
                                </span>
                            </div>

                            <div>
                                <h3 class="text-lg sm:text-xl font-semibold text-stone-950 leading-snug">
                                    {{ $mission->title }}
                                </h3>
                                @if(!empty($mission->description))
                                    <p class="mt-1.5 text-sm text-stone-600 leading-relaxed">
                                        {{ $mission->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-start gap-2 text-xs text-stone-500">
                                <span class="font-semibold text-stone-700 shrink-0">Target Tugas:</span>
                                <span>{{ $mission->criteria }}</span>
                            </div>

                            {{-- Indikator Progres Syarat Misi (Progress Bar + Teks Progres: x/y) --}}
                            <div class="pt-1 max-w-md space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-stone-700">
                                        Progres: {{ $mission->current_progress }}/{{ $mission->target_count }}
                                    </span>
                                    <span class="text-stone-500 tabular-nums">
                                        {{ $mission->progress_percent }}%
                                    </span>
                                </div>
                                <div class="h-2 w-full rounded-full bg-stone-100 border border-stone-200/70 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-300 {{ $mission->is_eligible ? 'bg-[#4E6635]' : 'bg-[#A8916E]' }}"
                                         style="width: {{ $mission->progress_percent > 0 ? $mission->progress_percent : 0 }}%;"></div>
                                </div>
                            </div>
                        </div>

                        {{-- Kanan: 3 State Kondisi Tombol Aksi (PBI-020 & PBI-021) --}}
                        <div class="shrink-0 flex flex-col items-stretch lg:items-end justify-center gap-2.5 pt-4 lg:pt-0 border-t lg:border-t-0 border-stone-200/70 lg:min-w-[260px]">
                            @if($mission->xp_claimed || $mission->is_completed)
                                {{-- State C: Sudah diklaim --}}
                                <span class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4] text-xs font-semibold">
                                    <svg class="w-4 h-4 text-[#4E6635]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>XP Telah Diklaim</span>
                                </span>
                                @if(!empty($mission->completed_at))
                                    <span class="text-[11px] text-stone-400 text-center lg:text-right">
                                        Diselesaikan {{ \Carbon\Carbon::parse($mission->completed_at)->diffForHumans() }}
                                    </span>
                                @endif
                            @elseif($mission->is_eligible)
                                {{-- State B: Syarat SUDAH terpenuhi, belum diklaim -> Tombol Klaim +XP aktif --}}
                                <form method="POST" action="{{ route('missions.complete', $mission->id) }}" class="w-full sm:w-auto">
                                    @csrf
                                    <button type="submit"
                                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs sm:text-sm font-semibold transition cursor-pointer shadow-xs active:scale-[0.99]">
                                        <span>Klaim +{{ $mission->xp_reward }} XP</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </button>
                                </form>
                            @else
                                {{-- State A: Syarat BELUM terpenuhi --}}
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ $mission->task_url ?? $mission->task_route }}"
                                       class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#E6EFE0] hover:bg-[#D5E1CA] text-[#2D3A1E] text-xs font-semibold transition">
                                        <span>Kerjakan Tugas</span>
                                        <span aria-hidden="true">↗</span>
                                    </a>

                                    <button type="button"
                                            disabled
                                            title="Penuhi syarat progres {{ $mission->target_count }}/{{ $mission->target_count }} terlebih dahulu"
                                            class="flex-1 sm:flex-none inline-flex items-center justify-center px-4 py-2.5 rounded-full bg-stone-100 text-stone-400 border border-stone-200 text-xs font-semibold opacity-65 cursor-not-allowed">
                                        Klaim +{{ $mission->xp_reward }} XP
                                    </button>
                                </div>
                            @endif
                        </div>

                    </div>
                </article>
            @empty
                <div class="rounded-[24px] bg-white border border-stone-200 p-12 text-center space-y-3">
                    <p class="text-base font-semibold text-stone-800">Belum ada misi harian yang aktif saat ini.</p>
                    <p class="text-sm text-stone-500">Silakan cek kembali nanti atau lanjutkan membaca materi pembelajaran energi bersih.</p>
                    <div class="pt-2">
                        <a href="{{ route('materials.index') }}"
                           class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2D3A1E] text-white text-xs font-semibold hover:bg-[#1F2915] transition">
                            Jelajahi Materi Belajar ↗
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </section>

    {{-- Navigasi Bawah --}}
    <div class="pt-4 flex flex-wrap items-center justify-between gap-4 border-t border-stone-200/80 text-xs text-stone-500">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 font-semibold text-stone-700 hover:text-stone-950 transition">
            &larr; Kembali ke Beranda
        </a>
        <div class="flex items-center gap-4">
            <a href="{{ route('materials.index') }}" class="hover:text-stone-900 transition">Materi Energi</a>
            <span>&bull;</span>
            <a href="{{ route('quizzes.index') }}" class="hover:text-stone-900 transition">Kuis Cepat</a>
            <span>&bull;</span>
            <a href="{{ route('leaderboard.index') }}" class="hover:text-stone-900 transition">Papan Peringkat</a>
        </div>
    </div>

</div>
@endsection
