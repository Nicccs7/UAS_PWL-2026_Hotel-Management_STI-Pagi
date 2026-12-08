@extends('layouts.admin')

@section('title', 'Edit Layanan')
@section('page_title', 'Edit Layanan')

@section('content')
    @php
        $categoryLabels = [
            'food_beverage' => 'Makanan & Minuman',
            'laundry' => 'Laundry',
            'housekeeping' => 'Housekeeping',
            'extra_amenity' => 'Fasilitas Tambahan',
        ];
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Manajemen Hotel</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Edit Layanan: {{ $service->name }}</h2>
        </div>
        <a href="{{ route('admin.services.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-2xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.services.update', $service) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Nama Layanan <span class="text-rose-600">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $service->name) }}"
                    required
                    maxlength="255"
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                @error('name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div>
                    <label for="category" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Kategori <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="category"
                        name="category"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('category') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                        @foreach ($categoryLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $service->category) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="price" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Harga (Rp) <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="price"
                        name="price"
                        type="number"
                        step="1000"
                        min="0"
                        value="{{ old('price', (int) $service->price) }}"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('price') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('price')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="unit" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Satuan <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="unit"
                        name="unit"
                        type="text"
                        value="{{ old('unit', $service->unit) }}"
                        required
                        maxlength="30"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('unit') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('unit')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Deskripsi <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="1000"
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('description') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >{{ old('description', $service->description) }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-2.5 border-t border-neutral-100 pt-4">
                <span class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Pengaturan Ketersediaan
                </span>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-palatin-text-dark">
                    <input type="checkbox" name="available_at_booking" value="1" @checked(old('available_at_booking', $service->available_at_booking)) class="h-4 w-4 accent-palatin">
                    <span>Tersedia sebagai add-on saat reservasi kamar</span>
                </label>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-palatin-text-dark">
                    <input type="checkbox" name="available_as_room_service" value="1" @checked(old('available_as_room_service', $service->available_as_room_service)) class="h-4 w-4 accent-palatin">
                    <span>Tersedia sebagai Room Service (saat tamu check-in)</span>
                </label>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-palatin-text-dark">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="h-4 w-4 accent-palatin">
                    <span>Layanan aktif</span>
                </label>
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.services.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
