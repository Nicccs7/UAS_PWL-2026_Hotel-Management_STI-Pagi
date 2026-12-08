@extends('layouts.admin')

@section('title', 'Edit Tipe Kamar')
@section('page_title', 'Edit Tipe Kamar')

@section('content')
    @php
        $selectedFacilities = old('facilities', $roomType->facilities->pluck('id')->all());
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Manajemen Hotel</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Edit Tipe Kamar: {{ $roomType->name }}</h2>
        </div>
        <a href="{{ route('admin.room-types.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-3xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.room-types.update', $roomType) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Nama Tipe Kamar <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $roomType->name) }}"
                        required
                        maxlength="255"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="base_price" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Harga Dasar per Malam (Rp) <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="base_price"
                        name="base_price"
                        type="number"
                        step="1000"
                        min="0"
                        value="{{ old('base_price', (int) $roomType->base_price) }}"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('base_price') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('base_price')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="capacity" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Kapasitas Maksimal (Tamu) <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="capacity"
                        name="capacity"
                        type="number"
                        min="1"
                        max="20"
                        value="{{ old('capacity', $roomType->capacity) }}"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('capacity') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('capacity')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Deskripsi <span class="text-rose-600">*</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    required
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('description') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >{{ old('description', $roomType->description) }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="image" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Foto Tipe Kamar <span class="font-normal normal-case text-neutral-400">(opsional, ganti gambar baru maks. 2MB)</span>
                </label>

                @if ($roomType->imageUrl())
                    <div class="mt-2.5 flex items-center gap-4 border border-neutral-200 bg-palatin-bg-light p-3">
                        <img src="{{ $roomType->imageUrl() }}" alt="{{ $roomType->name }}" class="h-16 w-24 object-cover border border-neutral-200">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-rose-700">
                            <input type="checkbox" name="remove_image" value="1" class="h-4 w-4 accent-rose-600">
                            <span>Hapus foto saat ini</span>
                        </label>
                    </div>
                @endif

                <input
                    id="image"
                    name="image"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp"
                    class="mt-2 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm text-neutral-700 file:mr-4 file:border-0 file:bg-palatin-bg-elevated file:px-4 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-palatin-button-light"
                >
                @error('image')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Facilities Checklist --}}
            <div>
                <span class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Fasilitas Tersedia
                </span>
                @if ($facilities->isNotEmpty())
                    <div class="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        @foreach ($facilities as $facility)
                            <label class="flex cursor-pointer items-center gap-2.5 border border-neutral-200 bg-palatin-bg-light px-3 py-2.5 text-sm text-palatin-text-dark transition hover:border-palatin">
                                <input
                                    type="checkbox"
                                    name="facilities[]"
                                    value="{{ $facility->id }}"
                                    @checked(in_array($facility->id, $selectedFacilities))
                                    class="h-4 w-4 accent-palatin"
                                >
                                <span>{{ $facility->name }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="mt-2 border border-dashed border-neutral-200 bg-palatin-bg-light p-3 text-xs text-neutral-500">
                        Belum ada data fasilitas.
                    </p>
                @endif
            </div>

            <div>
                <label class="inline-flex cursor-pointer items-center gap-2.5">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $roomType->is_active))
                        class="h-4 w-4 accent-palatin"
                    >
                    <span class="text-sm text-palatin-text-dark">Aktifkan tipe kamar ini agar tampil di halaman publik</span>
                </label>
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.room-types.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
