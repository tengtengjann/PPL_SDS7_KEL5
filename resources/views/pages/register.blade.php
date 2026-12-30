@extends('layouts.app')

@section('title', 'Daftar Akun Mahasiswa — EnergiKita')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 py-14 space-y-8">
    <div class="text-center space-y-2.5">
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
            Registrasi Mahasiswa
        </p>
        <h1 class="text-4xl font-serif text-stone-950 tracking-tight">
            Buat Akun Baru<span class="text-[#4E6635]">.</span>
        </h1>
        <p class="text-sm text-stone-500 leading-relaxed">
            Daftar sebagai Mahasiswa untuk memantau progres belajar, nilai kuis, badge, dan tantangan energi.
        </p>
    </div>

    <form method="POST" action="{{ route('register.post') }}"
          class="bg-white rounded-3xl border border-stone-200 p-7 sm:p-8 shadow-xs space-y-5">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FBF4F2] text-[#7D3C2E] text-xs border border-[#EBC9BF] space-y-1">
                <p class="font-semibold">Periksa kembali data pendaftaran Anda:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="space-y-1.5">
            <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Nama Lengkap <span class="text-[#9A4B39]">*</span>
            </label>
            <input type="text"
                   id="name"
                   name="name"
                   value="{{ old('name') }}"
                   required
                   autofocus
                   autocomplete="name"
                   placeholder="Contoh: Budi Santoso"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition @error('name') border-[#C97D69] bg-[#FBF4F2]/40 @enderror">
        </div>

        <div class="space-y-1.5">
            <label for="nim" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                NIM <span class="text-stone-400 font-normal normal-case tracking-normal">(Opsional)</span>
            </label>
            <input type="text"
                   id="nim"
                   name="nim"
                   value="{{ old('nim') }}"
                   placeholder="Contoh: 1202210001"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition @error('nim') border-[#C97D69] bg-[#FBF4F2]/40 @enderror">
        </div>

        <div class="space-y-1.5">
            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Alamat Email <span class="text-[#9A4B39]">*</span>
            </label>
            <input type="email"
                   id="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autocomplete="email"
                   placeholder="nama@mahasiswa.ac.id"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition @error('email') border-[#C97D69] bg-[#FBF4F2]/40 @enderror">
        </div>

        <div class="space-y-1.5">
            <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Kata Sandi <span class="text-[#9A4B39]">*</span>
            </label>
            <input type="password"
                   id="password"
                   name="password"
                   required
                   autocomplete="new-password"
                   placeholder="Minimal 8 karakter"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition @error('password') border-[#C97D69] bg-[#FBF4F2]/40 @enderror">
        </div>

        <div class="space-y-1.5">
            <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Konfirmasi Kata Sandi <span class="text-[#9A4B39]">*</span>
            </label>
            <input type="password"
                   id="password_confirmation"
                   name="password_confirmation"
                   required
                   autocomplete="new-password"
                   placeholder="Ulangi kata sandi"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition">
        </div>

        <p class="text-[11px] text-stone-500 bg-[#F4F7F1] border border-[#CFDEC4] rounded-2xl px-4 py-2.5 leading-relaxed">
            Pendaftaran publik secara otomatis membuat akun dengan peran <strong>Mahasiswa</strong>.
        </p>

        <button type="submit"
                class="w-full py-3 px-5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white font-medium text-sm transition shadow-xs">
            Daftar Sekarang
        </button>

        <div class="pt-4 border-t border-stone-100 text-center text-xs text-stone-500">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#2D3A1E] hover:underline ml-1">
                Masuk di sini
            </a>
        </div>
    </form>
</div>
@endsection
