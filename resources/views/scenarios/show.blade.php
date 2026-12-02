@extends('layouts.app')

@section('title', $scenario->title . ' — Tantangan Skenario Energi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-12 space-y-8">

    {{-- Navigasi Kembali --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('scenarios.index') }}"
           class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-stone-900 transition">
            <span>&larr;</span>
            <span>Kembali ke Daftar Tantangan Energi</span>
        </a>

        @if($latestSubmission)
            <a href="{{ route('scenarios.result', $latestSubmission) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-medium transition">
                <span>Lihat Hasil Terakhir Anda</span>
                <span aria-hidden="true">↗</span>
            </a>
        @endif
    </div>

    {{-- Kartu Studi Kasus (Judul, Kategori, Deskripsi Permasalahan) --}}
    <article class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-10 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-semibold bg-[#E6EFE0] text-[#2D3A1E] border border-[#CFDEC4]">
                {{ $scenario->category }}
            </span>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-stone-100 text-stone-600">
                {{ $options->count() }} Pilihan Solusi
            </span>
        </div>

        <h1 class="text-3xl sm:text-4xl font-serif text-stone-950 leading-tight">
            {{ $scenario->title }}
        </h1>

        <div class="pt-4 border-t border-stone-100 space-y-2">
            <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">
                Deskripsi Permasalahan
            </p>
            <div class="text-sm sm:text-base text-stone-700 leading-relaxed whitespace-pre-line">
                {{ $scenario->description }}
            </div>
        </div>
    </article>

    {{-- Error Validasi --}}
    @if($errors->any())
        <div class="p-5 rounded-2xl bg-[#FBF4F2] border border-[#EBC9BF] text-[#7D3C2E] text-sm space-y-1">
            <p class="font-semibold">Jawaban belum dapat dikirim:</p>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Form Pemilihan Satu Solusi --}}
    <form method="POST" action="{{ route('scenarios.submit', $scenario) }}" class="space-y-6" id="scenario-form">
        @csrf

        <div class="bg-white rounded-3xl border border-stone-200 p-6 sm:p-8 shadow-xs space-y-5">
            <div class="space-y-1 pb-3 border-b border-stone-100">
                <h2 class="text-xl sm:text-2xl font-serif text-stone-950">Pilih Satu Solusi Terbaik</h2>
                <p class="text-xs sm:text-sm text-stone-500">
                    Anda hanya dapat memilih satu pilihan solusi. Pembahasan dan hasil evaluasi akan ditampilkan setelah jawaban dikirim.
                </p>
            </div>

            <div class="space-y-3" role="radiogroup" aria-label="Pilihan solusi studi kasus">
                @foreach($options as $option)
                    @php
                        $isSelected = (string) old('selected_option_id') === (string) $option->id;
                    @endphp
                    <label class="scenario-option-card group flex items-start gap-4 p-4 sm:p-5 rounded-2xl border-2 cursor-pointer transition-all {{ $isSelected ? 'border-[#2D3A1E] bg-[#F4F7F1]' : 'border-stone-200 bg-white hover:border-[#4E6635]/60 hover:bg-stone-50/70' }}">
                        <input type="radio"
                               name="selected_option_id"
                               value="{{ $option->id }}"
                               {{ $isSelected ? 'checked' : '' }}
                               class="mt-1 w-4 h-4 accent-[#2D3A1E] shrink-0 cursor-pointer">
                        <div class="flex items-start gap-3 flex-1 min-w-0">
                            <span class="option-pill w-8 h-8 rounded-full text-xs font-bold flex items-center justify-center shrink-0 transition {{ $isSelected ? 'bg-[#2D3A1E] text-white' : 'bg-stone-100 text-stone-700 group-hover:bg-[#E6EFE0] group-hover:text-[#2D3A1E]' }}">
                                {{ $option->option_label }}
                            </span>
                            <span class="text-sm sm:text-base text-stone-800 leading-relaxed pt-0.5">
                                {{ $option->option_text }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>

            @error('selected_option_id')
                <p class="text-xs font-semibold text-[#9A4B39]">{{ $message }}</p>
            @enderror
        </div>

        {{-- Tombol Kirim Jawaban --}}
        <div class="bg-white rounded-3xl border border-stone-200 p-5 sm:p-6 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xs">
            <p class="text-xs sm:text-sm text-stone-500">
                Pastikan Anda telah membaca skenario dengan cermat dan memilih satu solusi sebelum mengirim.
            </p>
            <button type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white text-sm font-medium shadow-md shadow-[#2D3A1E]/15 transition transform hover:-translate-y-0.5">
                <span>Kirim Jawaban</span>
                <span aria-hidden="true">↗</span>
            </button>
        </div>
    </form>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cards = document.querySelectorAll('.scenario-option-card');
        cards.forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            if (!radio) return;
            radio.addEventListener('change', function () {
                cards.forEach(c => {
                    const r = c.querySelector('input[type="radio"]');
                    const pill = c.querySelector('.option-pill');
                    const active = r && r.checked;
                    c.classList.toggle('border-[#2D3A1E]', active);
                    c.classList.toggle('bg-[#F4F7F1]', active);
                    c.classList.toggle('border-stone-200', !active);
                    c.classList.toggle('bg-white', !active);
                    if (pill) {
                        pill.classList.toggle('bg-[#2D3A1E]', active);
                        pill.classList.toggle('text-white', active);
                        pill.classList.toggle('bg-stone-100', !active);
                        pill.classList.toggle('text-stone-700', !active);
                    }
                });
            });
        });
    });
</script>
@endsection
