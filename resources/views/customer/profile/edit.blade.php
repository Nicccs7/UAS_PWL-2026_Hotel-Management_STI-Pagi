@extends('layouts.customer')

@section('title', 'Edit Profile')
@section('page_title', 'Edit Profile')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Pengaturan Akun</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Profile Saya</h2>
        </div>
        <a href="{{ route('customer.dashboard') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Dashboard
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Form Column --}}
        <div class="lg:col-span-8">
            <div class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
                <form method="POST" action="{{ route('customer.profile.update') }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <h3 class="text-base font-medium text-palatin-text-dark">Informasi Pribadi</h3>
                        <p class="mt-0.5 text-xs text-neutral-500">Data ini akan digunakan sebagai kontak utama saat Anda melakukan reservasi.</p>

                        <div class="mt-5 space-y-4">
                            <div>
                                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Nama Lengkap <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name', $user->name) }}"
                                    required
                                    maxlength="255"
                                    autocomplete="name"
                                    class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                                >
                                @error('name')
                                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                        Alamat Email <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email', $user->email) }}"
                                        required
                                        maxlength="255"
                                        autocomplete="email"
                                        class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('email') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                                    >
                                    @error('email')
                                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                        Nomor Telepon / WA <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        id="phone"
                                        name="phone"
                                        type="tel"
                                        value="{{ old('phone', $user->phone) }}"
                                        required
                                        maxlength="30"
                                        autocomplete="tel"
                                        placeholder="081234567890"
                                        class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('phone') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                                    >
                                    @error('phone')
                                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Optional Password Change --}}
                    <div class="border-t border-neutral-100 pt-6">
                        <h3 class="text-base font-medium text-palatin-text-dark">Ubah Kata Sandi</h3>
                        <p class="mt-0.5 text-xs text-neutral-500">Kosongkan kolom di bawah jika Anda tidak ingin mengubah kata sandi saat ini.</p>

                        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Kata Sandi Baru
                                </label>
                                <div class="relative mt-1.5">
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="block w-full border bg-palatin-bg-light py-2.5 pl-3.5 pr-11 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('password') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                                    >
                                    <button
                                        type="button"
                                        data-password-toggle="password"
                                        aria-label="Tampilkan atau sembunyikan kata sandi"
                                        aria-pressed="false"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-neutral-400 hover:text-palatin-text-dark"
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
                                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Konfirmasi Kata Sandi
                                </label>
                                <div class="relative mt-1.5">
                                    <input
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Ulangi kata sandi baru"
                                        class="block w-full border border-neutral-300 bg-palatin-bg-light py-2.5 pl-3.5 pr-11 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none"
                                    >
                                    <button
                                        type="button"
                                        data-password-toggle="password_confirmation"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                        aria-pressed="false"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-neutral-400 hover:text-palatin-text-dark"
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
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                        <button type="submit"
                                class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                            Simpan Perubahan
                        </button>
                        <a href="{{ route('customer.dashboard') }}"
                           class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Account Info Summary Card --}}
        <div class="lg:col-span-4">
            <div class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Ringkasan Akun</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="border-b border-neutral-100 pb-3">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Nama</dt>
                        <dd class="mt-0.5 font-medium text-palatin-text-dark">{{ $user->name }}</dd>
                    </div>
                    <div class="border-b border-neutral-100 pb-3">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Email</dt>
                        <dd class="mt-0.5 text-neutral-700">{{ $user->email }}</dd>
                    </div>
                    <div class="border-b border-neutral-100 pb-3">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Status Keanggotaan</dt>
                        <dd class="mt-1">
                            <span class="border border-palatin/40 bg-palatin/10 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wider text-palatin-dark">
                                Tamu Terdaftar
                            </span>
                        </dd>
                    </div>
                    @if ($user->created_at)
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Bergabung Sejak</dt>
                            <dd class="mt-0.5 text-neutral-600">{{ $user->created_at->translatedFormat('d F Y') }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
@endsection
