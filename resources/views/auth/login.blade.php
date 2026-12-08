@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="mb-8 text-center">
        <h1 class="text-3xl font-light tracking-wide text-white">
            Masuk ke Akun Anda
        </h1>
        <p class="mt-2 text-sm text-neutral-400">
            Masukkan email dan kata sandi untuk melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" data-auth-form novalidate>
        @csrf

        {{-- Email --}}
        <div>
            <label for="email" class="block text-xs font-medium uppercase tracking-wider text-neutral-300">
                Email
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@email.com"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                @error('email') aria-describedby="email-error" @enderror
                class="mt-2 block w-full border bg-white/[0.04] px-3.5 py-2.5 text-sm text-white placeholder:text-neutral-500 transition focus:bg-white/[0.07] focus:outline-none {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-400' : 'border-white/15 hover:border-white/30 focus:border-palatin' }}"
            >
            @error('email')
                <p id="email-error" class="mt-1.5 text-xs text-rose-300" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="block text-xs font-medium uppercase tracking-wider text-neutral-300">
                Kata Sandi
            </label>
            <div class="relative mt-2">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @error('password') aria-describedby="password-error" @enderror
                    class="block w-full border bg-white/[0.04] py-2.5 pl-3.5 pr-11 text-sm text-white placeholder:text-neutral-500 transition focus:bg-white/[0.07] focus:outline-none {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-400' : 'border-white/15 hover:border-white/30 focus:border-palatin' }}"
                >
                <button
                    type="button"
                    data-password-toggle="password"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                    aria-pressed="false"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-400 transition hover:text-white focus:outline-none"
                >
                    <svg data-eye-open class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg data-eye-closed class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p id="password-error" class="mt-1.5 text-xs text-rose-300" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Submit --}}
        <button
            type="submit"
            class="mt-2 flex w-full items-center justify-center bg-palatin-button-light px-5 py-3 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark focus:outline-none focus:ring-2 focus:ring-palatin/60 focus:ring-offset-2 focus:ring-offset-palatin-bg-elevated disabled:cursor-not-allowed disabled:opacity-70"
        >
            <span data-submit-label>Masuk</span>
            <span data-submit-loading class="hidden items-center gap-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                </svg>
                <span>Memproses...</span>
            </span>
        </button>
    </form>

    <div class="mt-7 border-t border-white/10 pt-6 text-center text-sm text-neutral-400">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-medium text-palatin transition hover:text-white">
            Daftar sekarang
        </a>
    </div>
@endsection
