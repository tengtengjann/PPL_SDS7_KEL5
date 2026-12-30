@extends('layouts.app')

@section('title', 'Masuk Akun — EnergiKita')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 py-16 space-y-8">
    <div class="text-center space-y-2.5">
        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#4E6635]">
            Akses Akun
        </p>
        <h1 class="text-4xl font-serif text-stone-950 tracking-tight">
            Masuk ke EnergiKita<span class="text-[#4E6635]">.</span>
        </h1>
        <p class="text-sm text-stone-500 leading-relaxed">
            Gunakan email dan kata sandi akun Anda untuk melanjutkan pembelajaran.
        </p>
    </div>

    <form method="POST" action="{{ route('login.post') }}"
          class="bg-white rounded-3xl border border-stone-200 p-7 sm:p-8 shadow-xs space-y-5">
        @csrf

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FBF4F2] text-[#7D3C2E] text-xs border border-[#EBC9BF] space-y-1">
                @foreach($errors->all() as $error)
                    <p class="font-medium">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="space-y-1.5">
            <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Alamat Email
            </label>
            <input type="email"
                   id="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="email"
                   placeholder="nama@email.com"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition @error('email') border-[#C97D69] bg-[#FBF4F2]/40 @enderror">
        </div>

        <div class="space-y-1.5">
            <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-stone-600">
                Kata Sandi
            </label>
            <input type="password"
                   id="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="Masukkan kata sandi"
                   class="w-full px-4 py-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-sm text-stone-900 placeholder-stone-400 focus:bg-white focus:ring-2 focus:ring-[#4E6635]/30 focus:border-[#4E6635] focus:outline-none transition @error('password') border-[#C97D69] bg-[#FBF4F2]/40 @enderror">
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-xs text-stone-600 cursor-pointer select-none">
                <input type="checkbox" name="remember" value="1"
                       class="w-3.5 h-3.5 rounded border-stone-300 accent-[#2D3A1E]">
                <span>Ingat saya</span>
            </label>
        </div>

        <button type="submit"
                class="w-full py-3 px-5 rounded-full bg-[#2D3A1E] hover:bg-[#1F2915] text-white font-medium text-sm transition shadow-xs">
            Masuk
        </button>

        <div class="pt-4 border-t border-stone-100 text-center text-xs text-stone-500">
            Belum punya akun Mahasiswa?
            <a href="{{ route('register') }}" class="font-semibold text-[#2D3A1E] hover:underline ml-1">
                Daftar sekarang
            </a>
        </div>
    </form>
</div>
@endsection
