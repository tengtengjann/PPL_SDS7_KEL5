@extends('layouts.app')

@section('title', 'Admin — Kelola Studi Kasus Energi — EnergiKita')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">

    {{-- Header Dashboard Organisasi SRE --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-end justify-between gap-6 pb-6 border-b border-stone-200">
        <div class="space-y-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-[#4E6635] block">
                Panel Organisasi SRE &bull; Fitur F-11 (PBI-031)
            </span>
            <h1 class="text-3xl sm:text-5xl font-normal font-serif text-stone-950 tracking-tight">
                Kelola Studi Kasus Energi<span class="text-[#4E6635]">.</span>
            </h1>
            <p class="text-sm text-stone-500 max-w-xl font-normal leading-relaxed">
                Buat studi kasus tantangan skenario energi, atur pilihan solusi, tentukan satu jawaban benar, lengkapi penjelasan tiap pilihan, dan kelola status publikasinya.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('scenarios.index') }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-xs font-medium transition shadow-xs">
                <span>Lihat Tampilan Mahasiswa</span>
                <span class="text-xs" aria-hidden="true">↗</span>
            </a>
            <a href="{{ route('admin.scenarios.create') }}"
               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-xs font-medium shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
                <span>Tambah Studi Kasus</span>
                <span class="text-sm" aria-hidden="true">↗</span>
            </a>
        </div>
    </div>

    {{-- Statistik Ringkas --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Total Studi Kasus</p>
                <p class="text-3xl font-light font-serif text-stone-950 mt-1">{{ $stats['total'] }} Kasus</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
        </div>
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Dipublikasikan</p>
                <p class="text-3xl font-light font-serif text-[#2D3A1E] mt-1">{{ $stats['published'] }} Aktif</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-[#E6EFE0] text-[#2D3A1E] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
        </div>
        <div class="bg-white rounded-3xl border border-stone-200 p-6 flex items-center justify-between shadow-xs">
            <div>
                <p class="text-xs text-stone-400 uppercase tracking-wider font-semibold">Draft (Belum Tayang)</p>
                <p class="text-3xl font-light font-serif text-stone-700 mt-1">{{ $stats['draft'] }} Draft</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-[#EDE7DD] text-stone-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </div>
        </div>
    </div>

    {{-- Tabel Daftar Studi Kasus --}}
    <div class="bg-white rounded-3xl border border-stone-200 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-stone-100 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-serif font-normal text-stone-950">Daftar Studi Kasus Energi</h2>
                <p class="text-xs text-stone-400">Hanya studi kasus berstatus Dipublikasikan yang muncul di halaman mahasiswa.</p>
            </div>

            <form method="GET" action="{{ route('admin.scenarios.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari judul studi kasus..."
                       class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-stone-50/50">
                <select name="category" onchange="this.form.submit()"
                        class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-white cursor-pointer">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()"
                        class="px-4 py-2 text-xs rounded-full border border-stone-200 focus:ring-1 focus:ring-stone-400 focus:outline-none bg-white cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="published" {{ $status === 'published' ? 'selected' : '' }}>Dipublikasikan</option>
                    <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium rounded-full transition">
                    Cari
                </button>
                @if($search !== '' || $category !== '' || $status !== '')
                    <a href="{{ route('admin.scenarios.index') }}" class="text-xs text-[#9A4B39] hover:underline px-1">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-stone-50/80 border-b border-stone-200 text-stone-500">
                    <tr>
                        <th class="px-6 py-4 text-left font-bold uppercase tracking-wider text-[11px]">Studi Kasus &amp; Kategori</th>
                        <th class="px-6 py-4 text-center font-bold uppercase tracking-wider text-[11px]">Pilihan Solusi</th>
                        <th class="px-6 py-4 text-center font-bold uppercase tracking-wider text-[11px]">Status Publikasi</th>
                        <th class="px-6 py-4 text-center font-bold uppercase tracking-wider text-[11px]">Pengerjaan</th>
                        <th class="px-6 py-4 text-right font-bold uppercase tracking-wider text-[11px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($scenarios as $item)
                        <tr class="hover:bg-stone-50/70 transition">
                            <td class="px-6 py-4 max-w-md">
                                <div class="space-y-1.5">
                                    <p class="font-semibold text-stone-900 text-sm leading-snug">{{ $item->title }}</p>
                                    <p class="text-xs text-stone-500 line-clamp-2 leading-relaxed">{{ $item->description }}</p>
                                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4]">
                                            {{ $item->category }}
                                        </span>
                                        @if($item->correctOption)
                                            <span class="text-[11px] text-stone-500">
                                                Kunci: <strong class="text-stone-800">Pilihan {{ $item->correctOption->option_label }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex px-3 py-1 rounded-full bg-stone-100 text-stone-700 font-semibold tabular-nums">
                                    {{ $item->options_count }} Pilihan
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                @if($item->is_published)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#4E6635]"></span>
                                        Dipublikasikan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EDE7DD] text-stone-700 border border-[#DCD4C7] font-semibold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="font-semibold text-stone-700 tabular-nums">{{ $item->submissions_count }}</span>
                                <span class="text-stone-400 block text-[10px]">jawaban</span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.scenarios.toggle-publish', $item) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-full text-xs font-medium transition {{ $item->is_published ? 'bg-[#EDE7DD] hover:bg-[#DCD4C7] text-stone-800' : 'bg-[#E6EFE0] hover:bg-[#CFDEC4] text-[#2D3A1E]' }}">
                                            {{ $item->is_published ? 'Jadikan Draft' : 'Publikasikan' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.scenarios.edit', $item) }}"
                                       class="px-3 py-1.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-800 text-xs font-medium transition">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.scenarios.destroy', $item) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus studi kasus &quot;{{ addslashes($item->title) }}&quot;? Semua pilihan solusi dan riwayat pengerjaan terkait akan ikut terhapus.')"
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
                            <td colspan="5" class="px-6 py-16 text-center text-stone-400">
                                <div class="max-w-sm mx-auto space-y-3">
                                    <span class="text-4xl block font-serif font-light text-stone-300">00</span>
                                    <p class="font-semibold text-stone-700 text-sm">Belum ada studi kasus energi</p>
                                    <p class="text-xs text-stone-500">
                                        Tambahkan studi kasus pertama untuk mulai menyajikan tantangan skenario energi bagi mahasiswa.
                                    </p>
                                    <a href="{{ route('admin.scenarios.create') }}"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#2D3A1E] text-white text-xs font-medium hover:bg-[#1F2915] transition">
                                        <span>Tambah Studi Kasus Baru</span>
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

    {{-- Navigasi Kembali --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="text-xs text-stone-500 hover:text-stone-900 font-medium transition">
            &larr; Kembali ke Beranda
        </a>
        <div class="flex items-center gap-4 text-xs text-stone-500">
            <a href="{{ route('admin.materials.index') }}" class="hover:text-stone-900 transition">Kelola Materi &rarr;</a>
            <a href="{{ route('admin.badges.index') }}" class="hover:text-stone-900 transition">Kelola Badge &rarr;</a>
        </div>
    </div>

</div>
@endsection
