@extends('layouts.app')

@section('title', 'Daftar Badge & Achievement — EnergiKita')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 space-y-10">

    {{-- Header Section --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 pb-8 border-b border-stone-200">
        <div class="max-w-2xl space-y-3">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
                Sistem Badge &amp; Achievement &bull; F-09 (PBI-025)
            </p>
            <h1 class="text-4xl sm:text-5xl text-stone-950">
                Daftar Badge Pencapaian<span class="text-[#4E6635]">.</span>
            </h1>
            <p class="text-sm sm:text-base text-stone-500 leading-relaxed">
                Kumpulkan badge dengan menyelesaikan materi energi bersih, lulus kuis, menuntaskan tantangan skenario energi, dan menyelesaikan misi harian.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @auth
                <a href="{{ route('profile.index') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-stone-300 bg-white hover:bg-stone-50 text-stone-800 text-xs font-medium transition">
                    <span>Koleksi di Profil</span>
                    <span aria-hidden="true">↗</span>
                </a>
                @if(Auth::user()->isSreAdmin())
                    <a href="{{ route('admin.badges.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium transition">
                        <span>Kelola Badge SRE</span>
                        <span aria-hidden="true">↗</span>
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium transition">
                    <span>Masuk untuk Menyimpan Badge</span>
                    <span aria-hidden="true">↗</span>
                </a>
            @endauth
        </div>
    </div>

    {{-- Notifikasi Badge Baru (jika disinkronkan saat membuka halaman) --}}
    @if(!empty($newBadges))
        <div class="rounded-2xl bg-[#E6EFE0] border border-[#CFDEC4] p-5 text-sm text-[#243118]">
            <p class="font-semibold">Selamat! Badge baru berhasil ditambahkan ke akun Anda:</p>
            <p class="mt-1 text-xs text-[#3D5229]">
                {{ collect($newBadges)->pluck('name')->implode(', ') }}
            </p>
        </div>
    @endif

    {{-- Ringkasan Statistik Mahasiswa --}}
    @auth
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="col-span-2 md:col-span-1 bg-[#2D3A1E] text-white rounded-[24px] p-5">
                <p class="text-[10px] uppercase tracking-wider text-stone-300 font-semibold">Badge Diperoleh</p>
                <p class="mt-2 text-3xl font-serif tabular-nums">
                    {{ $earnedActiveCount }} <span class="text-base text-stone-300">/ {{ $totalActiveCount }}</span>
                </p>
            </div>
            <div class="bg-white rounded-[24px] border border-stone-200 p-5">
                <p class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Materi Selesai</p>
                <p class="mt-2 text-3xl font-serif text-stone-950 tabular-nums">{{ $userStats['modules_completed'] }}</p>
            </div>
            <div class="bg-white rounded-[24px] border border-stone-200 p-5">
                <p class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Kuis Lulus</p>
                <p class="mt-2 text-3xl font-serif text-stone-950 tabular-nums">{{ $userStats['quizzes_passed'] }}</p>
                <p class="text-[11px] text-stone-400 mt-0.5">Skor tertinggi: {{ $userStats['quiz_min_score'] }}</p>
            </div>
            <div class="bg-white rounded-[24px] border border-stone-200 p-5">
                <p class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Tantangan Energi</p>
                <p class="mt-2 text-3xl font-serif text-stone-950 tabular-nums">{{ $userStats['scenarios_completed'] }}</p>
                <p class="text-[11px] text-stone-400 mt-0.5">Benar: {{ $userStats['scenarios_correct'] }}</p>
            </div>
            <div class="bg-white rounded-[24px] border border-stone-200 p-5">
                <p class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Total XP</p>
                <p class="mt-2 text-3xl font-serif text-[#2D3A1E] tabular-nums">{{ number_format($userStats['xp_reached'], 0, ',', '.') }}</p>
                <p class="text-[11px] text-stone-400 mt-0.5">Misi selesai: {{ $userStats['missions_completed'] }}</p>
            </div>
        </div>
    @else
        <div class="rounded-2xl bg-[#F3EDE3] border border-[#DCD4C7] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-stone-900">Mode Pengunjung</p>
                <p class="text-xs text-stone-600 mt-0.5">
                    Anda dapat melihat seluruh katalog badge di bawah ini. Masuk dengan akun mahasiswa agar progres dan badge tersimpan permanen.
                </p>
            </div>
            <a href="{{ route('login') }}" class="px-5 py-2 rounded-full bg-[#2D3A1E] text-white text-xs font-medium shrink-0 text-center hover:bg-[#1F2915] transition">
                Masuk Sekarang ↗
            </a>
        </div>
    @endauth

    {{-- Filter Status & Kategori --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white rounded-3xl border border-stone-200 p-4 sm:p-5">
        {{-- Filter Status --}}
        <div class="flex flex-wrap items-center gap-2">
            @php
                $statusTabs = [
                    ''       => 'Semua Status',
                    'earned' => 'Sudah Diperoleh',
                    'locked' => 'Belum Diperoleh',
                ];
            @endphp
            @foreach($statusTabs as $tabKey => $tabLabel)
                @php
                    $isActiveTab = $status === $tabKey;
                    $tabParams = array_filter(['category' => $category, 'status' => $tabKey], fn ($v) => $v !== '');
                @endphp
                <a href="{{ route('badges.index', $tabParams) }}"
                   class="px-4 py-1.5 rounded-full text-xs font-medium transition {{ $isActiveTab ? 'bg-[#2D3A1E] text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        {{-- Filter Kategori --}}
        <form method="GET" action="{{ route('badges.index') }}" class="flex items-center gap-2">
            @if($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <label for="category-filter" class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Kategori</label>
            <select name="category" id="category-filter" onchange="this.form.submit()"
                    class="px-4 py-1.5 rounded-full border border-stone-200 bg-stone-50 text-xs font-medium text-stone-700 focus:outline-none focus:ring-1 focus:ring-stone-400 cursor-pointer">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
            @if($category !== '' || $status !== '')
                <a href="{{ route('badges.index') }}" class="text-xs text-[#9A4B39] hover:underline px-1">Reset</a>
            @endif
        </form>
    </div>

    {{-- Grid Card Badge --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($badges as $badge)
            @php
                $isEarned = in_array((int) $badge->id, $earnedBadgeIds, true);
                $earnedRecord = $isEarned ? ($earnedBadges[$badge->id] ?? null) : null;
                $earnedAt = $earnedRecord?->earned_at;
                $progressData = $badge->progressFromStats($userStats);
            @endphp

            <div class="relative rounded-[24px] border transition-all duration-200 p-6 sm:p-7 flex flex-col justify-between
                        {{ $isEarned
                            ? 'bg-gradient-to-br from-[#F4F7F1] via-white to-[#E6EFE0]/40 border-[#8EA873] shadow-sm'
                            : 'bg-white border-stone-200 opacity-90 hover:opacity-100 hover:border-stone-300' }}">
                <div>
                    {{-- Baris Atas: Ikon Badge & Status --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center shrink-0 border
                                    {{ $isEarned
                                        ? 'bg-[#2D3A1E] text-[#E6EFE0] border-[#2D3A1E] shadow-sm'
                                        : 'bg-stone-100 text-stone-400 border-stone-200 grayscale' }}">
                            @include('pages.partials.badge-icon', ['icon' => $badge->icon, 'class' => 'w-7 h-7'])
                        </div>

                        <div class="flex flex-col items-end gap-1.5">
                            @if($isEarned)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4] text-[11px] font-semibold">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Sudah Diperoleh
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-stone-100 text-stone-500 border border-stone-200 text-[11px] font-medium">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    Belum Diperoleh
                                </span>
                            @endif

                            <span class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">
                                {{ $badge->category }}
                            </span>
                        </div>
                    </div>

                    {{-- Nama & Deskripsi --}}
                    <h3 class="mt-5 text-xl font-serif {{ $isEarned ? 'text-stone-950' : 'text-stone-600' }}">
                        {{ $badge->name }}
                    </h3>
                    <p class="mt-2 text-sm text-stone-500 leading-relaxed">
                        {{ $badge->description ?: 'Raih pencapaian ini dengan menyelesaikan persyaratan yang ditentukan.' }}
                    </p>
                </div>

                {{-- Persyaratan, Progres & Detail --}}
                <div class="mt-6 pt-5 border-t border-stone-100 space-y-3">
                    <div class="flex items-start justify-between gap-2 text-xs">
                        <span class="font-semibold text-stone-700 leading-snug">{{ $badge->criteria_label }}</span>
                        @auth
                            <span class="tabular-nums text-stone-500 shrink-0 font-medium">
                                {{ $progressData['current'] }} / {{ $progressData['target'] }}
                            </span>
                        @endauth
                    </div>

                    @auth
                        <div class="space-y-1">
                            <div class="w-full bg-stone-100 rounded-full h-2 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $isEarned ? 'bg-[#2D3A1E]' : 'bg-[#8EA873]' }}"
                                     style="width: {{ $isEarned ? 100 : $progressData['percent'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                @if($isEarned && $earnedAt)
                                    <span class="text-[#4E6635] font-medium">
                                        Diperoleh {{ $earnedAt->translatedFormat('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-stone-400">
                                        Progres {{ $progressData['percent'] }}%
                                    </span>
                                @endif
                                @if(!$isEarned)
                                    <span class="text-stone-500 tabular-nums">
                                        Kurang {{ max(0, $progressData['target'] - $progressData['current']) }} {{ $progressData['unit'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endauth

                    {{-- Detail Persyaratan (native <details>, tidak butuh JS eksternal) --}}
                    <details class="pt-1 text-xs text-stone-600">
                        <summary class="cursor-pointer font-semibold text-[#2D3A1E] hover:underline select-none">
                            Lihat Detail Persyaratan
                        </summary>
                        <div class="mt-3 p-3.5 rounded-2xl bg-stone-50 border border-stone-200/80 space-y-1.5">
                            <p><span class="text-stone-400">Kategori:</span> <strong class="text-stone-800">{{ $badge->category }}</strong></p>
                            <p><span class="text-stone-400">Jenis:</span> <strong class="text-stone-800">{{ $badge->criteria_type_label }}</strong></p>
                            <p><span class="text-stone-400">Target:</span> <strong class="text-stone-800">{{ $badge->criteria_value }} {{ $progressData['unit'] }}</strong></p>
                            @auth
                                <p><span class="text-stone-400">Capaian Anda:</span> <strong class="text-stone-800">{{ $progressData['current'] }} {{ $progressData['unit'] }}</strong></p>
                            @endauth
                        </div>
                    </details>
                </div>
            </div>
        @empty
            <div class="col-span-full text-center py-16 bg-white rounded-[24px] border border-dashed border-stone-300 text-stone-500 space-y-2">
                <p class="text-3xl text-stone-300 font-serif">00</p>
                <p class="text-lg font-serif text-stone-800">Tidak Ada Badge yang Sesuai</p>
                <p class="text-xs">Ubah filter kategori atau status untuk melihat badge lainnya.</p>
                @if($category !== '' || $status !== '')
                    <div class="pt-2">
                        <a href="{{ route('badges.index') }}" class="inline-flex px-5 py-2 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                            Tampilkan Semua Badge
                        </a>
                    </div>
                @endif
            </div>
        @endforelse
    </div>

    {{-- CTA Section --}}
    <div class="bg-[#2D3A1E] rounded-[28px] p-8 sm:p-12 text-center text-white space-y-4">
        <h2 class="text-3xl sm:text-4xl font-serif">Lanjutkan perjalanan belajar Anda.</h2>
        <p class="text-stone-300 max-w-xl mx-auto text-sm leading-relaxed">
            Setiap materi yang selesai, kuis yang lulus, dan tantangan skenario energi yang Anda kerjakan akan otomatis membuka badge pencapaian baru.
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('materials.index') }}" class="px-6 py-3 rounded-full bg-[#E6EFE0] hover:bg-white text-[#2D3A1E] font-medium text-xs transition">
                Belajar Materi ↗
            </a>
            <a href="{{ route('quiz.index') }}" class="px-6 py-3 rounded-full bg-white/10 text-white font-medium text-xs border border-white/20 hover:bg-white/20 transition">
                Kerjakan Kuis ↗
            </a>
            <a href="{{ route('scenarios.index') }}" class="px-6 py-3 rounded-full bg-white/10 text-white font-medium text-xs border border-white/20 hover:bg-white/20 transition">
                Tantangan Energi ↗
            </a>
        </div>
    </div>

</div>
@endsection
