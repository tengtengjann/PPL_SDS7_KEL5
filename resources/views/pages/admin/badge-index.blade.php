@extends('layouts.app')

@section('title', 'Admin — Kelola Badge & Achievement — EnergiKita')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

    {{-- Header Dashboard Organisasi SRE --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-end justify-between gap-6 pb-6 border-b border-stone-200">
        <div class="space-y-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#4E6635] block">
                Panel Organisasi SRE &bull; Fitur F-09 (PBI-026)
            </span>
            <h1 class="text-3xl sm:text-5xl font-normal font-serif text-stone-950 tracking-tight">
                Kelola Badge &amp; Achievement<span class="text-[#4E6635]">.</span>
            </h1>
            <p class="text-sm text-stone-500 max-w-xl font-normal leading-relaxed">
                Atur katalog badge pencapaian mahasiswa, kategori, ikon, jenis persyaratan otomatis, target pencapaian, dan status aktifnya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('badges.index') }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs font-medium transition shadow-xs">
                <span>Lihat Tampilan Mahasiswa</span>
                <span class="text-xs" aria-hidden="true">↗</span>
            </a>
            <a href="{{ route('admin.badges.create') }}"
               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
                <span>Tambah Badge Baru</span>
                <span class="text-sm" aria-hidden="true">↗</span>
            </a>
        </div>
    </div>

    {{-- Kartu Statistik Ringkas --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Total Badge</p>
                <p class="text-3xl font-light font-serif text-stone-950 mt-1 tabular-nums">{{ $stats['total'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex items-center justify-center">
                @include('pages.partials.badge-icon', ['icon' => 'award', 'class' => 'w-5 h-5'])
            </div>
        </div>
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Badge Aktif</p>
                <p class="text-3xl font-light font-serif text-[#2D3A1E] mt-1 tabular-nums">{{ $stats['active'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex items-center justify-center">
                @include('pages.partials.badge-icon', ['icon' => 'check', 'class' => 'w-5 h-5'])
            </div>
        </div>
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Nonaktif</p>
                <p class="text-3xl font-light font-serif text-stone-700 mt-1 tabular-nums">{{ $stats['inactive'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#EDE7DD] text-stone-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>
        </div>
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Total Diraih</p>
                <p class="text-3xl font-light font-serif text-stone-950 mt-1 tabular-nums">{{ $stats['total_awarded'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex items-center justify-center">
                @include('pages.partials.badge-icon', ['icon' => 'trophy', 'class' => 'w-5 h-5'])
            </div>
        </div>
    </div>

    {{-- Tabel Daftar Badge --}}
    <div class="bg-white rounded-3xl border border-stone-200 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-stone-100 flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-serif font-normal text-stone-950">Daftar Badge Pencapaian</h2>
                <p class="text-xs text-stone-400">Hanya badge berstatus Aktif yang ditampilkan di katalog mahasiswa dan diberikan otomatis.</p>
            </div>

            <form method="GET" action="{{ route('admin.badges.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama badge..."
                       class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-stone-50/50">
                <select name="category" onchange="this.form.submit()"
                        class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-white cursor-pointer">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="criteria_type" onchange="this.form.submit()"
                        class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-white cursor-pointer">
                    <option value="">Semua Persyaratan</option>
                    @foreach($criteriaTypes as $typeKey => $meta)
                        <option value="{{ $typeKey }}" {{ $criteriaType === $typeKey ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()"
                        class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-white cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium rounded-full transition">
                    Cari
                </button>
                @if($search !== '' || $category !== '' || $criteriaType !== '' || $status !== '')
                    <a href="{{ route('admin.badges.index') }}" class="text-xs text-[#9A4B39] hover:underline px-1">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-stone-50/80 border-b border-stone-200 text-stone-500">
                    <tr>
                        <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[11px]">Badge &amp; Kategori</th>
                        <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[11px]">Persyaratan</th>
                        <th class="px-6 py-4 text-center font-bold uppercase tracking-wider text-[11px]">Target</th>
                        <th class="px-6 py-4 text-center font-bold uppercase tracking-wider text-[11px]">Status</th>
                        <th class="px-6 py-4 text-center font-bold uppercase tracking-wider text-[11px]">Peraih</th>
                        <th class="px-6 py-4 text-right font-bold uppercase tracking-wider text-[11px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($badges as $badge)
                        <tr class="hover:bg-stone-50/70 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-start gap-3.5">
                                    <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 border {{ $badge->is_active ? 'bg-[#E6EFE0] text-[#2D3A1E] border-[#CFDEC4]' : 'bg-stone-100 text-stone-400 border-stone-200' }}">
                                        @include('pages.partials.badge-icon', ['icon' => $badge->icon, 'class' => 'w-5 h-5'])
                                    </div>
                                    <div class="space-y-1">
                                        <p class="font-semibold text-stone-900 text-sm leading-snug">{{ $badge->name }}</p>
                                        <p class="text-xs text-stone-500 line-clamp-1 max-w-xs">{{ $badge->description }}</p>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4]">
                                            {{ $badge->category }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-stone-800">{{ $badge->criteria_type_label }}</p>
                                <p class="text-[11px] text-stone-400 mt-0.5">{{ $badge->criteria_label }}</p>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex px-3 py-1 rounded-full bg-stone-100 text-stone-800 font-semibold tabular-nums">
                                    {{ $badge->criteria_value }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($badge->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#4E6635]"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EDE7DD] text-stone-700 border border-[#DCD4C7] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="font-semibold text-stone-800 tabular-nums">{{ $badge->users_count }}</span>
                                <span class="text-stone-400 block text-[10px]">mahasiswa</span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.badges.toggle-active', $badge) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-full text-xs font-medium transition {{ $badge->is_active ? 'bg-[#EDE7DD] hover:bg-[#DCD4C7] text-stone-800' : 'bg-[#E6EFE0] hover:bg-[#CFDEC4] text-[#2D3A1E]' }}">
                                            {{ $badge->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.badges.edit', $badge) }}"
                                       class="px-3 py-1.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.badges.destroy', $badge) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus badge {{ addslashes($badge->name) }}? Data perolehan badge ini pada profil mahasiswa juga akan terhapus.')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-full bg-[#FBF4F2] hover:bg-[#F5E4DF] text-[#9A4B39] border border-[#EBC9BF] text-xs font-medium transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-16 text-center text-stone-400">
                                <div class="max-w-sm mx-auto space-y-3">
                                    <p class="text-4xl font-serif font-light text-stone-300">00</p>
                                    <p class="font-semibold text-stone-700 text-sm">Belum ada badge ditemukan</p>
                                    <p class="text-xs text-stone-500">Tambahkan badge baru atau ubah filter pencarian Anda.</p>
                                    <a href="{{ route('admin.badges.create') }}"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2D3A1E] text-white text-xs font-medium hover:bg-[#1F2915] transition">
                                        <span>Tambah Badge Baru</span>
                                        <span aria-hidden="true">↗</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Navigasi Panel SRE --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="text-xs text-stone-500 hover:text-stone-900 font-medium transition">
            &larr; Kembali ke Beranda
        </a>
        <div class="flex items-center gap-4 text-xs text-stone-500">
            <a href="{{ route('admin.materials.index') }}" class="hover:text-stone-900 transition">Kelola Materi &rarr;</a>
            <a href="{{ route('admin.scenarios.index') }}" class="hover:text-stone-900 transition">Kelola Studi Kasus &rarr;</a>
        </div>
    </div>

</div>
@endsection
