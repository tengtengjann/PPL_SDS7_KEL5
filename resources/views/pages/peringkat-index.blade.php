@extends('layouts.app')

@section('title', 'Papan Peringkat Mahasiswa — EnergiKita')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-14 space-y-10">

    {{-- Header Editorial --}}
    <div class="text-center max-w-2xl mx-auto space-y-3">
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
            Leaderboard &middot; SDG 7
        </p>
        <h1 class="text-4xl sm:text-5xl text-stone-950">
            Papan Peringkat Mahasiswa<span class="text-[#4E6635]">.</span>
        </h1>
        <p class="text-stone-500 text-sm sm:text-base leading-relaxed">
            Daftar mahasiswa berdasarkan akumulasi total XP tertinggi dari penyelesaian materi, kuis energi bersih, dan misi harian.
        </p>
    </div>

    {{-- Kartu Ringkasan Peringkat Pengguna Aktif (PBI-030) --}}
    <div id="current-user-card" data-leaderboard-url="{{ route('leaderboard.index') }}">
        @if($currentUserSummary && ($currentUserSummary['in_leaderboard'] ?? false))
            <div class="rounded-[28px] bg-[#2D3A1E] text-white p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-start sm:items-center gap-4 sm:gap-5">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex flex-col items-center justify-center shrink-0">
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-[#4E6635]">Posisi</span>
                            <span class="font-serif text-2xl sm:text-3xl leading-none tabular-nums">#{{ $currentUserSummary['rank'] }}</span>
                        </div>
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#CFDEC4]">
                                    Posisi Anda Saat Ini
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-white/15 text-[#E6EFE0] text-[10px] font-semibold">
                                    Anda
                                </span>
                            </div>
                            <h2 class="text-2xl sm:text-3xl text-white leading-tight tabular-nums">
                                {{ $currentUserSummary['summary_text'] }}
                            </h2>
                            <p class="text-xs sm:text-sm text-stone-300">
                                {{ $currentUserSummary['name'] }} &middot; Badge: <span class="text-[#E6EFE0] font-medium">{{ $currentUserSummary['badge'] }}</span>
                                &middot; dari <span class="tabular-nums">{{ $meta['total_participants'] }}</span> mahasiswa
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap md:flex-nowrap items-center gap-3 shrink-0">
                        <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/10 text-center min-w-[78px]">
                            <p class="text-[10px] uppercase tracking-wider text-stone-300">Materi</p>
                            <p class="font-serif text-xl text-white tabular-nums">{{ $currentUserSummary['activity']['completed_materials_count'] ?? 0 }}</p>
                        </div>
                        <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/10 text-center min-w-[78px]">
                            <p class="text-[10px] uppercase tracking-wider text-stone-300">Kuis</p>
                            <p class="font-serif text-xl text-white tabular-nums">{{ $currentUserSummary['activity']['passed_quizzes_count'] ?? 0 }}</p>
                        </div>
                        <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/10 text-center min-w-[78px]">
                            <p class="text-[10px] uppercase tracking-wider text-stone-300">Misi</p>
                            <p class="font-serif text-xl text-white tabular-nums">{{ $currentUserSummary['activity']['completed_missions_count'] ?? 0 }}</p>
                        </div>
                    </div>
                </div>

                @if(!($currentUserSummary['visible_in_table'] ?? true))
                    <div class="mt-5 pt-4 border-t border-white/15 flex flex-wrap items-center justify-between gap-3 text-xs text-[#E6EFE0]">
                        <span>Menampilkan {{ $meta['displayed_count'] }} peringkat teratas. Posisi Anda saat ini berada di peringkat #{{ $currentUserSummary['rank'] }}.</span>
                        <button type="button" data-action="show-all" class="px-3.5 py-1.5 rounded-full bg-[#E6EFE0] text-[#2D3A1E] font-semibold hover:bg-white transition">
                            Tampilkan Semua
                        </button>
                    </div>
                @endif
            </div>
        @elseif($currentUserSummary && !($currentUserSummary['in_leaderboard'] ?? false))
            <div class="rounded-[24px] bg-[#FAF7F2] border border-[#DCD4C7] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#EDE7DD] text-stone-800 text-[10px] font-semibold uppercase tracking-wider">
                        Akun {{ strtoupper($currentUserSummary['role']) }}
                    </span>
                    <h2 class="text-xl sm:text-2xl text-stone-950">
                        {{ $currentUserSummary['name'] }} &mdash; {{ $currentUserSummary['formatted_xp'] }} XP
                    </h2>
                    <p class="text-xs sm:text-sm text-stone-600">
                        {{ $currentUserSummary['note'] }}
                    </p>
                </div>
                <span class="px-4 py-2 rounded-full bg-white border border-[#DCD4C7] text-xs font-semibold text-stone-700 shrink-0 self-start sm:self-center">
                    Badge: {{ $currentUserSummary['badge'] }}
                </span>
            </div>
        @else
            <div class="rounded-[24px] bg-white border border-dashed border-stone-300 p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#4E6635]">
                        Posisi Anda
                    </p>
                    <h2 class="text-xl sm:text-2xl text-stone-950">
                        Masuk untuk melihat peringkat akun Anda.
                    </h2>
                    <p class="text-xs sm:text-sm text-stone-500">
                        Login dengan akun mahasiswa agar posisi dan baris Anda ditandai otomatis di papan peringkat.
                    </p>
                </div>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-semibold whitespace-nowrap transition shrink-0">
                    Masuk ke Akun <span aria-hidden="true">↗</span>
                </a>
            </div>
        @endif
    </div>

    {{-- Ringkasan Statistik Leaderboard --}}
    <div id="leaderboard-stats" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-[24px] border border-stone-200 p-5 sm:p-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Total Mahasiswa</p>
            <p id="stat-total-participants" class="mt-2 font-serif text-3xl text-stone-950 tabular-nums">
                {{ number_format($meta['total_participants'], 0, ',', '.') }}
            </p>
        </div>
        <div class="bg-white rounded-[24px] border border-stone-200 p-5 sm:p-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">XP Tertinggi</p>
            <p id="stat-highest-xp" class="mt-2 font-serif text-3xl text-[#2D3A1E] tabular-nums">
                {{ number_format($meta['highest_xp'], 0, ',', '.') }} <span class="font-sans text-sm font-semibold text-stone-400">XP</span>
            </p>
        </div>
        <div class="bg-white rounded-[24px] border border-stone-200 p-5 sm:p-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-400">Rata-rata XP</p>
            <p id="stat-average-xp" class="mt-2 font-serif text-3xl text-stone-800 tabular-nums">
                {{ number_format($meta['average_xp'], 0, ',', '.') }} <span class="font-sans text-sm font-semibold text-stone-400">XP</span>
            </p>
        </div>
    </div>

    {{-- Podium 3 Besar (jika tersedia minimal 3 mahasiswa) --}}
    <div id="leaderboard-podium" class="{{ $topThree->count() >= 3 ? '' : 'hidden' }}">
        @if($topThree->count() >= 3)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @foreach([1, 0, 2] as $podiumIndex)
                    @if(isset($topThree[$podiumIndex]))
                        @php
                            $p = $topThree[$podiumIndex];
                            $isFirst = $podiumIndex === 0;
                            $isSelf = $p['is_current_user'];
                        @endphp
                        <div class="rounded-[24px] border p-5 sm:p-6 transition {{ $isSelf ? 'bg-[#E6EFE0]/80 border-[#2D3A1E] ring-1 ring-[#2D3A1E]/20' : ($isFirst ? 'bg-[#FAF7F2] border-[#C4B59D]' : 'bg-white border-stone-200') }} {{ $isFirst ? 'md:order-2 md:py-8' : ($podiumIndex === 1 ? 'md:order-1' : 'md:order-3') }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full text-xs font-semibold tabular-nums {{ $p['rank'] === 1 ? 'bg-[#2D3A1E] text-white' : ($p['rank'] === 2 ? 'bg-[#EDE7DD] text-stone-900' : 'bg-stone-200 text-stone-800') }}">
                                    #{{ $p['rank'] }}
                                </span>
                                @if($isSelf)
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#2D3A1E] text-white text-[10px] font-semibold">Anda</span>
                                @else
                                    <span class="text-[11px] font-medium text-stone-400">
                                        {{ $p['rank'] === 1 ? 'Teratas' : 'Podium' }}
                                    </span>
                                @endif
                            </div>
                            <p class="mt-4 font-serif text-xl text-stone-950 truncate">{{ $p['name'] }}</p>
                            <p class="text-xs text-stone-500 mt-0.5 truncate">{{ $p['badge'] }}</p>
                            <div class="mt-4 pt-3 border-t border-stone-200/70 flex items-center justify-between">
                                <span class="text-[11px] uppercase tracking-wider text-stone-400 font-semibold">Total XP</span>
                                <span class="px-3 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] text-xs font-semibold tabular-nums">
                                    {{ $p['formatted_xp'] }} XP
                                </span>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    {{-- Tabel Peringkat Utama (PBI-028, PBI-029, PBI-030) --}}
    <section class="bg-white rounded-[28px] border border-stone-200 overflow-hidden shadow-xs">
        <div class="px-5 sm:px-7 py-5 border-b border-stone-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl sm:text-2xl text-stone-950">Daftar Peringkat Mahasiswa</h2>
                <p class="text-xs text-stone-500 mt-0.5">
                    Diurutkan berdasarkan akumulasi total XP tertinggi (<code class="text-[11px] text-stone-600">ORDER BY xp DESC</code>).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label for="leaderboard-limit" class="sr-only">Jumlah Tampilan</label>
                <select id="leaderboard-limit"
                        class="appearance-none px-4 py-2 pr-8 rounded-full border border-stone-200 bg-stone-50 text-xs font-semibold text-stone-700 hover:bg-stone-100 focus:outline-none focus:ring-1 focus:ring-[#4E6635] cursor-pointer transition">
                    <option value="" {{ $meta['limit'] === null ? 'selected' : '' }}>Semua Mahasiswa</option>
                    <option value="10" {{ $meta['limit'] === 10 ? 'selected' : '' }}>Top 10</option>
                    <option value="25" {{ $meta['limit'] === 25 ? 'selected' : '' }}>Top 25</option>
                </select>
                <button type="button"
                        id="leaderboard-refresh-btn"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#F4F7F1] hover:bg-[#E6EFE0] border border-[#CFDEC4] text-[#2D3A1E] text-xs font-semibold transition">
                    <svg id="leaderboard-refresh-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Perbarui</span>
                </button>
            </div>
        </div>

        {{-- Status Loading / Error --}}
        <div id="leaderboard-error" class="hidden px-6 py-3 bg-[#FBF4F2] border-b border-[#EBC9BF] text-xs text-[#7D3C2E] flex items-center justify-between gap-3">
            <span>Gagal memuat data terbaru dari server. Menampilkan data sebelumnya.</span>
            <button type="button" id="leaderboard-retry-btn" class="font-semibold underline hover:no-underline">Coba Lagi</button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-stone-50/80 border-b border-stone-200/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                        <th scope="col" class="py-3.5 pl-5 sm:pl-7 pr-3 w-24">Peringkat</th>
                        <th scope="col" class="py-3.5 px-3">Mahasiswa</th>
                        <th scope="col" class="py-3.5 px-3 hidden md:table-cell">Badge Pencapaian</th>
                        <th scope="col" class="py-3.5 pl-3 pr-5 sm:pr-7 text-right w-40">Total XP</th>
                    </tr>
                </thead>
                <tbody id="leaderboard-tbody" class="divide-y divide-stone-100">
                    @forelse($leaderboard as $entry)
                        @php
                            $isSelf = (bool) ($entry['is_current_user'] ?? false);
                            $rank = (int) $entry['rank'];
                            $rankClass = match ($rank) {
                                1 => 'bg-[#2D3A1E] text-white shadow-xs',
                                2 => 'bg-[#EDE7DD] text-stone-900',
                                3 => 'bg-[#DCD4C7] text-stone-900',
                                default => 'bg-stone-100 text-stone-600',
                            };
                        @endphp
                        <tr data-user-id="{{ $entry['id'] }}"
                            data-current-user="{{ $isSelf ? 'true' : 'false' }}"
                            class="transition {{ $isSelf ? 'bg-[#E6EFE0]/70 hover:bg-[#E6EFE0] border-l-4 border-l-[#2D3A1E]' : 'hover:bg-stone-50/70' }}">
                            <td class="py-4 pl-5 sm:pl-7 pr-3 whitespace-nowrap">
                                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full text-xs font-semibold tabular-nums {{ $rankClass }}">
                                    {{ $rank }}
                                </span>
                            </td>
                            <td class="py-4 px-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 {{ $isSelf ? 'bg-[#2D3A1E] text-white' : 'bg-[#F4F7F1] text-[#2D3A1E] border border-[#CFDEC4]' }}">
                                        {{ strtoupper(mb_substr($entry['name'], 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-stone-950 truncate">
                                                {{ $entry['name'] }}
                                            </span>
                                            @if($isSelf)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#2D3A1E] text-white text-[10px] font-semibold">
                                                    Anda
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-stone-500 mt-0.5">
                                            <span class="md:hidden">{{ $entry['badge'] }} &middot; </span>
                                            {{ $entry['activity']['completed_materials_count'] ?? 0 }} materi
                                            &middot; {{ $entry['activity']['passed_quizzes_count'] ?? 0 }} kuis
                                            &middot; {{ $entry['activity']['completed_missions_count'] ?? 0 }} misi
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-3 hidden md:table-cell whitespace-nowrap">
                                <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#F4F7F1] border border-[#CFDEC4] text-[#2D3A1E] text-xs font-medium">
                                    {{ $entry['badge'] }}
                                </span>
                            </td>
                            <td class="py-4 pl-3 pr-5 sm:pr-7 text-right whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold tabular-nums {{ $isSelf ? 'bg-[#2D3A1E] text-white' : 'bg-[#EDE7DD] text-stone-900' }}">
                                    <span>{{ $entry['formatted_xp'] }} XP</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-stone-500 text-sm">
                                Belum ada data peringkat mahasiswa.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 sm:px-7 py-4 bg-stone-50/60 border-t border-stone-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-stone-500">
            <span id="leaderboard-footer-info">
                Menampilkan {{ $meta['displayed_count'] }} dari {{ $meta['total_participants'] }} mahasiswa.
            </span>
            <span>Total XP dihitung dari akumulasi riwayat aktivitas belajar &amp; klaim misi.</span>
        </div>
    </section>

    {{-- CTA Aksi Tambah XP --}}
    <div class="bg-[#2D3A1E] rounded-[28px] p-8 sm:p-10 text-center text-white space-y-4">
        <h2 class="text-3xl sm:text-4xl font-serif">Tingkatkan peringkat Anda.</h2>
        <p class="text-stone-300 max-w-lg mx-auto text-sm leading-relaxed">
            Selesaikan kuis energi bersih dan klaim misi harian untuk menambah akumulasi XP dan naik posisi di papan peringkat.
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('quizzes.index') }}" class="px-6 py-2.5 rounded-full bg-[#E6EFE0] hover:bg-white text-[#2D3A1E] font-semibold text-xs transition">
                Kerjakan Kuis ↗
            </a>
            <a href="{{ route('missions.index') }}" class="px-6 py-2.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-semibold text-xs border border-white/20 transition">
                Lihat Misi Harian ↗
            </a>
        </div>
    </div>
</div>

{{-- Integrasi Frontend dengan API GET /leaderboard (PBI-028, PBI-029, PBI-030) --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cardContainer = document.getElementById('current-user-card');
    const apiBaseUrl = cardContainer ? cardContainer.getAttribute('data-leaderboard-url') : '/leaderboard';
    const tbody = document.getElementById('leaderboard-tbody');
    const podiumContainer = document.getElementById('leaderboard-podium');
    const limitSelect = document.getElementById('leaderboard-limit');
    const refreshBtn = document.getElementById('leaderboard-refresh-btn');
    const refreshIcon = document.getElementById('leaderboard-refresh-icon');
    const retryBtn = document.getElementById('leaderboard-retry-btn');
    const errorBanner = document.getElementById('leaderboard-error');
    const footerInfo = document.getElementById('leaderboard-footer-info');
    const statTotal = document.getElementById('stat-total-participants');
    const statHighest = document.getElementById('stat-highest-xp');
    const statAverage = document.getElementById('stat-average-xp');
    const loginUrl = @json(route('login'));

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value).replace(/[&<>"']/g, function (ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            }[ch];
        });
    }

    function formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(Number(num) || 0);
    }

    function getRankBadgeClass(rank) {
        if (rank === 1) return 'bg-[#2D3A1E] text-white shadow-xs';
        if (rank === 2) return 'bg-[#EDE7DD] text-stone-900';
        if (rank === 3) return 'bg-[#DCD4C7] text-stone-900';
        return 'bg-stone-100 text-stone-600';
    }

    function renderCurrentUserCard(currentUser, meta) {
        if (!cardContainer) return;

        if (currentUser && currentUser.in_leaderboard) {
            const activity = currentUser.activity || {};
            const outOfRangeNotice = currentUser.visible_in_table === false
                ? `<div class="mt-5 pt-4 border-t border-white/15 flex flex-wrap items-center justify-between gap-3 text-xs text-[#E6EFE0]">
                        <span>Menampilkan ${escapeHtml(meta.displayed_count)} peringkat teratas. Posisi Anda saat ini berada di peringkat #${escapeHtml(currentUser.rank)}.</span>
                        <button type="button" data-action="show-all" class="px-3.5 py-1.5 rounded-full bg-[#E6EFE0] text-[#2D3A1E] font-semibold hover:bg-white transition">
                            Tampilkan Semua
                        </button>
                   </div>`
                : '';

            cardContainer.innerHTML = `
                <div class="rounded-[28px] bg-[#2D3A1E] text-white p-6 sm:p-8 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="flex items-start sm:items-center gap-4 sm:gap-5">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex flex-col items-center justify-center shrink-0">
                                <span class="text-[10px] font-semibold uppercase tracking-wider text-[#4E6635]">Posisi</span>
                                <span class="font-serif text-2xl sm:text-3xl leading-none tabular-nums">#${escapeHtml(currentUser.rank)}</span>
                            </div>
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#CFDEC4]">Posisi Anda Saat Ini</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white/15 text-[#E6EFE0] text-[10px] font-semibold">Anda</span>
                                </div>
                                <h2 class="text-2xl sm:text-3xl text-white leading-tight tabular-nums">${escapeHtml(currentUser.summary_text)}</h2>
                                <p class="text-xs sm:text-sm text-stone-300">
                                    ${escapeHtml(currentUser.name)} &middot; Badge: <span class="text-[#E6EFE0] font-medium">${escapeHtml(currentUser.badge)}</span>
                                    &middot; dari <span class="tabular-nums">${escapeHtml(meta.total_participants)}</span> mahasiswa
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap md:flex-nowrap items-center gap-3 shrink-0">
                            <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/10 text-center min-w-[78px]">
                                <p class="text-[10px] uppercase tracking-wider text-stone-300">Materi</p>
                                <p class="font-serif text-xl text-white tabular-nums">${escapeHtml(activity.completed_materials_count || 0)}</p>
                            </div>
                            <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/10 text-center min-w-[78px]">
                                <p class="text-[10px] uppercase tracking-wider text-stone-300">Kuis</p>
                                <p class="font-serif text-xl text-white tabular-nums">${escapeHtml(activity.passed_quizzes_count || 0)}</p>
                            </div>
                            <div class="px-4 py-2.5 rounded-2xl bg-white/10 border border-white/10 text-center min-w-[78px]">
                                <p class="text-[10px] uppercase tracking-wider text-stone-300">Misi</p>
                                <p class="font-serif text-xl text-white tabular-nums">${escapeHtml(activity.completed_missions_count || 0)}</p>
                            </div>
                        </div>
                    </div>
                    ${outOfRangeNotice}
                </div>
            `;
            return;
        }

        if (currentUser && !currentUser.in_leaderboard) {
            cardContainer.innerHTML = `
                <div class="rounded-[24px] bg-[#FAF7F2] border border-[#DCD4C7] p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#EDE7DD] text-stone-800 text-[10px] font-semibold uppercase tracking-wider">
                            Akun ${escapeHtml((currentUser.role || '').toUpperCase())}
                        </span>
                        <h2 class="text-xl sm:text-2xl text-stone-950">${escapeHtml(currentUser.name)} &mdash; ${escapeHtml(currentUser.formatted_xp)} XP</h2>
                        <p class="text-xs sm:text-sm text-stone-600">${escapeHtml(currentUser.note || 'Papan peringkat ini menampilkan khusus pengguna dengan role Mahasiswa.')}</p>
                    </div>
                    <span class="px-4 py-2 rounded-full bg-white border border-[#DCD4C7] text-xs font-semibold text-stone-700 shrink-0 self-start sm:self-center">
                        Badge: ${escapeHtml(currentUser.badge)}
                    </span>
                </div>
            `;
            return;
        }

        cardContainer.innerHTML = `
            <div class="rounded-[24px] bg-white border border-dashed border-stone-300 p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#4E6635]">Posisi Anda</p>
                    <h2 class="text-xl sm:text-2xl text-stone-950">Masuk untuk melihat peringkat akun Anda.</h2>
                    <p class="text-xs sm:text-sm text-stone-500">Login dengan akun mahasiswa agar posisi dan baris Anda ditandai otomatis di papan peringkat.</p>
                </div>
                <a href="${escapeHtml(loginUrl)}" class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-semibold whitespace-nowrap transition shrink-0">
                    Masuk ke Akun <span aria-hidden="true">↗</span>
                </a>
            </div>
        `;
    }

    function renderStats(meta) {
        if (statTotal) statTotal.textContent = formatNumber(meta.total_participants);
        if (statHighest) statHighest.innerHTML = `${formatNumber(meta.highest_xp)} <span class="font-sans text-sm font-semibold text-stone-400">XP</span>`;
        if (statAverage) statAverage.innerHTML = `${formatNumber(meta.average_xp)} <span class="font-sans text-sm font-semibold text-stone-400">XP</span>`;
        if (footerInfo) {
            footerInfo.textContent = `Menampilkan ${meta.displayed_count} dari ${meta.total_participants} mahasiswa.`;
        }
    }

    function renderPodium(items) {
        if (!podiumContainer) return;
        const top = (items || []).slice(0, 3);
        if (top.length < 3) {
            podiumContainer.classList.add('hidden');
            podiumContainer.innerHTML = '';
            return;
        }

        const order = [1, 0, 2];
        const cards = order.map(function (idx) {
            const p = top[idx];
            const isFirst = idx === 0;
            const isSelf = Boolean(p.is_current_user);
            const cardStyle = isSelf
                ? 'bg-[#E6EFE0]/80 border-[#2D3A1E] ring-1 ring-[#2D3A1E]/20'
                : (isFirst ? 'bg-[#FAF7F2] border-[#C4B59D]' : 'bg-white border-stone-200');
            const orderStyle = isFirst ? 'md:order-2 md:py-8' : (idx === 1 ? 'md:order-1' : 'md:order-3');
            const badgeRankClass = p.rank === 1
                ? 'bg-[#2D3A1E] text-white'
                : (p.rank === 2 ? 'bg-[#EDE7DD] text-stone-900' : 'bg-stone-200 text-stone-800');
            const rightPill = isSelf
                ? '<span class="px-2.5 py-0.5 rounded-full bg-[#2D3A1E] text-white text-[10px] font-semibold">Anda</span>'
                : `<span class="text-[11px] font-medium text-stone-400">${p.rank === 1 ? 'Teratas' : 'Podium'}</span>`;

            return `
                <div class="rounded-[24px] border p-5 sm:p-6 transition ${cardStyle} ${orderStyle}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-full text-xs font-semibold tabular-nums ${badgeRankClass}">#${escapeHtml(p.rank)}</span>
                        ${rightPill}
                    </div>
                    <p class="mt-4 font-serif text-xl text-stone-950 truncate">${escapeHtml(p.name)}</p>
                    <p class="text-xs text-stone-500 mt-0.5 truncate">${escapeHtml(p.badge)}</p>
                    <div class="mt-4 pt-3 border-t border-stone-200/70 flex items-center justify-between">
                        <span class="text-[11px] uppercase tracking-wider text-stone-400 font-semibold">Total XP</span>
                        <span class="px-3 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] text-xs font-semibold tabular-nums">${escapeHtml(p.formatted_xp)} XP</span>
                    </div>
                </div>
            `;
        }).join('');

        podiumContainer.classList.remove('hidden');
        podiumContainer.innerHTML = `<div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">${cards}</div>`;
    }

    function renderTable(items) {
        if (!tbody) return;
        if (!items || items.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="4" class="py-12 px-6 text-center text-stone-500 text-sm">
                        Belum ada data peringkat mahasiswa.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = items.map(function (entry) {
            const isSelf = Boolean(entry.is_current_user);
            const activity = entry.activity || {};
            const rowClass = isSelf
                ? 'bg-[#E6EFE0]/70 hover:bg-[#E6EFE0] border-l-4 border-l-[#2D3A1E]'
                : 'hover:bg-stone-50/70';
            const avatarClass = isSelf
                ? 'bg-[#2D3A1E] text-white'
                : 'bg-[#F4F7F1] text-[#2D3A1E] border border-[#CFDEC4]';
            const xpBadgeClass = isSelf
                ? 'bg-[#2D3A1E] text-white'
                : 'bg-[#EDE7DD] text-stone-900';
            const initial = escapeHtml((entry.name || '?').trim().charAt(0).toUpperCase());
            const selfBadge = isSelf
                ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#2D3A1E] text-white text-[10px] font-semibold">Anda</span>'
                : '';

            return `
                <tr data-user-id="${escapeHtml(entry.id)}" data-current-user="${isSelf ? 'true' : 'false'}" class="transition ${rowClass}">
                    <td class="py-4 pl-5 sm:pl-7 pr-3 whitespace-nowrap">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-full text-xs font-semibold tabular-nums ${getRankBadgeClass(Number(entry.rank))}">
                            ${escapeHtml(entry.rank)}
                        </span>
                    </td>
                    <td class="py-4 px-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 ${avatarClass}">
                                ${initial}
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-stone-950 truncate">${escapeHtml(entry.name)}</span>
                                    ${selfBadge}
                                </div>
                                <p class="text-[11px] text-stone-500 mt-0.5">
                                    <span class="md:hidden">${escapeHtml(entry.badge)} &middot; </span>
                                    ${escapeHtml(activity.completed_materials_count || 0)} materi
                                    &middot; ${escapeHtml(activity.passed_quizzes_count || 0)} kuis
                                    &middot; ${escapeHtml(activity.completed_missions_count || 0)} misi
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="py-4 px-3 hidden md:table-cell whitespace-nowrap">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#F4F7F1] border border-[#CFDEC4] text-[#2D3A1E] text-xs font-medium">
                            ${escapeHtml(entry.badge)}
                        </span>
                    </td>
                    <td class="py-4 pl-3 pr-5 sm:pr-7 text-right whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold tabular-nums ${xpBadgeClass}">
                            <span>${escapeHtml(entry.formatted_xp)} XP</span>
                        </span>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function fetchLeaderboard(updateHistory) {
        if (errorBanner) errorBanner.classList.add('hidden');
        if (refreshIcon) refreshIcon.classList.add('animate-spin');
        if (refreshBtn) refreshBtn.disabled = true;

        const params = new URLSearchParams();
        const limitVal = limitSelect ? limitSelect.value : '';
        if (limitVal) {
            params.set('limit', limitVal);
        }

        if (updateHistory) {
            const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState({}, '', newUrl);
        }

        const requestUrl = apiBaseUrl + (params.toString() ? '?' + params.toString() : '');

        try {
            const response = await fetch(requestUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const payload = await response.json();
            if (!payload || !payload.success) {
                throw new Error('Respons API leaderboard tidak valid.');
            }

            renderCurrentUserCard(payload.current_user, payload.meta);
            renderStats(payload.meta);
            renderPodium(payload.data);
            renderTable(payload.data);
        } catch (err) {
            console.error('Gagal mengambil data leaderboard:', err);
            if (errorBanner) errorBanner.classList.remove('hidden');
        } finally {
            if (refreshIcon) refreshIcon.classList.remove('animate-spin');
            if (refreshBtn) refreshBtn.disabled = false;
        }
    }

    if (limitSelect) {
        limitSelect.addEventListener('change', function () {
            fetchLeaderboard(true);
        });
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            fetchLeaderboard(false);
        });
    }

    if (retryBtn) {
        retryBtn.addEventListener('click', function () {
            fetchLeaderboard(false);
        });
    }

    if (cardContainer) {
        cardContainer.addEventListener('click', function (e) {
            const showAllBtn = e.target.closest('[data-action="show-all"]');
            if (showAllBtn && limitSelect) {
                limitSelect.value = '';
                fetchLeaderboard(true);
            }
        });
    }

    // Sinkronisasi data terbaru dari API GET /leaderboard saat halaman dimuat
    fetchLeaderboard(false);
});
</script>
@endsection
