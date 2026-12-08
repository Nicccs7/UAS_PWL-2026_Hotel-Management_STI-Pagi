@extends('layouts.admin')

@section('title', 'Tambah Fasilitas')
@section('page_title', 'Tambah Fasilitas')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Master Data</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Tambah Fasilitas Baru</h2>
        </div>
        <a href="{{ route('admin.facilities.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.facilities.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Nama Fasilitas <span class="text-rose-600">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    maxlength="255"
                    autofocus
                    placeholder="Contoh: Wi-Fi Berkecepatan Tinggi"
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="icon" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Kode / Nama Ikon <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                </label>
                <input
                    id="icon"
                    name="icon"
                    type="text"
                    value="{{ old('icon') }}"
                    maxlength="50"
                    placeholder="Contoh: wifi, tv, coffee, pool"
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('icon') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                @error('icon')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Fasilitas
                </button>
                <a href="{{ route('admin.facilities.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
