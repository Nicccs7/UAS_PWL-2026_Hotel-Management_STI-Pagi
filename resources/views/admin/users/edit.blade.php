@extends('layouts.admin')

@section('title', 'Edit Pengguna')
@section('page_title', 'Edit Pengguna')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Sistem &amp; Akses</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Edit Pengguna: {{ $user->name }}</h2>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-2xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5">
            @csrf
            @method('PUT')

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
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Email <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        maxlength="255"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('email') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Nomor Telepon <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                    </label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone', $user->phone) }}"
                        maxlength="30"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('phone') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('phone')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Role <span class="text-rose-600">*</span>
                </label>
                <select
                    id="role"
                    name="role"
                    required
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('role') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                    <option value="receptionist" @selected(old('role', $user->role) === 'receptionist')>Resepsionis</option>
                    <option value="customer" @selected(old('role', $user->role) === 'customer')>Customer</option>
                </select>
                @error('role')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="border-t border-neutral-100 pt-5">
                <p class="mb-3 text-xs text-neutral-500">
                    Kosongkan kolom kata sandi jika tidak ingin mengganti password pengguna.
                </p>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Kata Sandi Baru
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('password') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Konfirmasi Kata Sandi
                        </label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            minlength="8"
                            placeholder="Ulangi kata sandi baru"
                            class="mt-2 block w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none"
                        >
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.users.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
