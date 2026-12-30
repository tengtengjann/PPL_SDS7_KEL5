@extends('layouts.app')

@section('title', 'Profil Saya — EnergiKita')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

    {{-- ============================================================
         KARTU PROFIL UTAMA
         ============================================================ --}}
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">

        {{-- Header Gradient --}}
        <div class="relative h-32 bg-gradient-to-r from-emerald-600 via-teal-500 to-amber-400">
            <div class="absolute -bottom-12 left-8">
                <div class="w-24 h-24 rounded-2xl bg-white shadow-lg flex items-center justify-center border-4 border-white">
                    <span class="text-4xl font-black text-emerald-600">
                        {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Profile Info --}}
        <div class="pt-16 pb-8 px-8 space-y-6">
            <div class="flex flex-col sm:flex-row items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-extrabold text-slate-900">{{ $user->name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase
                            {{ $user->role === 'sre' || $user->role === 'admin' ? 'bg-purple-100 text-purple-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $user->role === 'sre' || $user->role === 'admin' ? 'Admin SRE' : 'Mahasiswa' }}
                        </span>
                    </div>
                    <p class="text-sm text-slate-500">{{ $user->email }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold px-3 py-1.5 rounded-lg bg-stone-100 text-stone-800 border border-stone-200">
                        {{ $user->xp ?? 0 }} XP
                    </span>
                    <span class="text-xs font-bold px-3 py-1.5 rounded-lg bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4]">
                        Badge: {{ $user->current_badge ? $user->current_badge->name : 'Energy Beginner' }}
                    </span>
                </div>
            </div>

            {{-- Detail Informasi Akun --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Nama Lengkap</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $user->name }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Email</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $user->email }}</p>
                </div>
                @if(!empty($user->nim))
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">NIM</p>
                        <p class="text-sm font-semibold text-slate-800">{{ $user->nim }}</p>
                    </div>
                @endif
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Role / Peran</p>
                    <p class="text-sm font-semibold text-slate-800">
                        {{ $user->role === 'sre' || $user->role === 'admin' ? 'Organisasi SRE (Admin)' : 'Mahasiswa' }}
                    </p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Total XP</p>
                    <p class="text-sm font-semibold text-stone-800">{{ $user->xp ?? 0 }} Poin Pengalaman</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Bergabung Sejak</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $user->created_at ? $user->created_at->translatedFormat('d F Y') : '-' }}</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Badge Diraih</p>
                    <p class="text-sm font-semibold text-[#2D3A1E]">{{ $earnedBadges->count() }} Badge</p>
                </div>
            </div>

            {{-- Navigasi Cepat --}}
            <div class="pt-6 border-t border-slate-100 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-medium transition">
                    &larr; Kembali ke Beranda
                </a>
                <a href="{{ route('learning-progress.index') }}" class="px-5 py-2.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                    Progres Belajar
                </a>
                <a href="{{ route('quiz-history.index') }}" class="px-5 py-2.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                    Riwayat Kuis
                </a>
                <a href="{{ route('badges.index') }}" class="px-5 py-2.5 rounded-full bg-[#E6EFE0] hover:bg-[#D5E1CA] text-[#2D3A1E] text-xs font-medium transition">
                    Katalog Badge
                </a>
            </div>
        </div>
    </div>

    {{-- ============================================================
         ACHIEVEMENT & BADGES MAHASISWA (F-09 / PBI-027)
         Hanya menampilkan badge yang SUDAH diperoleh oleh mahasiswa ini.
         ============================================================ --}}
    <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-xs space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-stone-100">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
                    Pencapaian Belajar &bull; F-09 (PBI-027)
                </p>
                <h2 class="mt-1 text-2xl font-serif text-stone-950">
                    Achievement &amp; Badges
                </h2>
                <p class="text-sm text-stone-500 mt-1">
                    Koleksi badge yang sudah berhasil Anda peroleh dari aktivitas belajar.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <div class="px-4 py-2 rounded-2xl bg-[#E6EFE0] border border-[#CFDEC4] text-center">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-[#4E6635]">Terkumpul</p>
                    <p class="text-lg font-serif text-[#2D3A1E] tabular-nums leading-tight">
                        {{ $earnedBadges->count() }} <span class="text-xs text-[#4E6635]">/ {{ $totalBadges }}</span>
                    </p>
                </div>
                <a href="{{ route('badges.index') }}" class="px-4 py-2 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition hidden sm:inline-flex items-center gap-1">
                    <span>Daftar Badge</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>

        @if($earnedBadges->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($earnedBadges as $userBadge)
                    @php
                        $badge = $userBadge->badge;
                    @endphp
                    <div class="p-5 rounded-2xl bg-gradient-to-br from-[#F4F7F1] via-white to-[#E6EFE0]/40 border border-[#8EA873]/70 hover:shadow-sm transition-all duration-200 flex flex-col justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            {{-- Ikon Badge --}}
                            <div class="shrink-0 w-12 h-12 rounded-2xl bg-[#2D3A1E] text-[#E6EFE0] flex items-center justify-center shadow-xs">
                                @include('pages.partials.badge-icon', ['icon' => $badge->icon, 'class' => 'w-6 h-6'])
                            </div>

                            {{-- Nama & Kategori --}}
                            <div class="flex-1 min-w-0">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#E6EFE0] text-[#2D3A1E]">
                                    {{ $badge->category }}
                                </span>
                                <h3 class="mt-1 text-base font-serif text-stone-950 leading-snug">{{ $badge->name }}</h3>
                            </div>
                        </div>

                        @if($badge->description)
                            <p class="text-xs text-stone-500 leading-relaxed line-clamp-2">{{ $badge->description }}</p>
                        @endif

                        {{-- Tanggal Diperoleh --}}
                        <div class="pt-3 border-t border-[#CFDEC4]/60 flex items-center gap-1.5 text-[11px] text-[#3D5229] font-medium">
                            <svg class="w-3.5 h-3.5 text-[#4E6635] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>Diperoleh {{ $userBadge->earned_at ? $userBadge->earned_at->translatedFormat('d F Y') : '-' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Ringkasan --}}
            <div class="pt-4 border-t border-stone-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <p class="text-stone-500">
                    Total badge yang sudah dikumpulkan: <strong class="text-[#2D3A1E]">{{ $earnedBadges->count() }} badge</strong> (dari {{ $totalBadges }} badge aktif yang tersedia).
                </p>
                <a href="{{ route('badges.index') }}" class="font-semibold text-[#2D3A1E] hover:underline transition">
                    Lihat semua syarat badge &rarr;
                </a>
            </div>
        @else
            {{-- Empty State (tanpa menampilkan badge yang belum diperoleh) --}}
            <div class="text-center py-12 space-y-3">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-stone-100 text-stone-400 flex items-center justify-center">
                    @include('pages.partials.badge-icon', ['icon' => 'award', 'class' => 'w-7 h-7'])
                </div>
                <h3 class="text-lg font-serif text-stone-800">Belum Ada Badge yang Diperoleh</h3>
                <p class="text-sm text-stone-500 max-w-sm mx-auto">
                    Selesaikan materi, kuis, atau tantangan skenario energi untuk mulai mengumpulkan badge pencapaian Anda.
                </p>
                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ route('materials.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium transition">
                        Mulai Belajar ↗
                    </a>
                    <a href="{{ route('badges.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                        Lihat Daftar Badge
                    </a>
                </div>
            </div>
        @endif
    </div>

</div>
@endsection
