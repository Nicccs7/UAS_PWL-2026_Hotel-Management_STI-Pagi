@extends('layouts.admin')

@section('title', 'Tambah Kamar')
@section('page_title', 'Tambah Unit Kamar')

@section('content')
    @php
        $statusOptions = [
            'available' => 'Tersedia (Available)',
            'occupied' => 'Terisi (Occupied)',
            'cleaning' => 'Dibersihkan (Cleaning)',
            'maintenance' => 'Perawatan (Maintenance)',
        ];
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Manajemen Hotel</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Tambah Unit Kamar Baru</h2>
        </div>
        <a href="{{ route('admin.rooms.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-2xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        @if ($roomTypes->isEmpty())
            <div class="mb-6 border-l-4 border-amber-500 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Belum ada tipe kamar yang terdaftar. Silakan buat
                <a href="{{ route('admin.room-types.create') }}" class="font-semibold underline">Tipe Kamar</a> terlebih dahulu.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.rooms.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="room_type_id" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Tipe Kamar <span class="text-rose-600">*</span>
                </label>
                <select
                    id="room_type_id"
                    name="room_type_id"
                    required
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('room_type_id') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                    <option value="">-- Pilih Tipe Kamar --</option>
                    @foreach ($roomTypes as $type)
                        <option value="{{ $type->id }}" @selected((string) old('room_type_id') === (string) $type->id)>
                            {{ $type->name }} (Rp {{ number_format($type->base_price, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
                @error('room_type_id')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="room_number" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Nomor Kamar <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="room_number"
                        name="room_number"
                        type="text"
                        value="{{ old('room_number') }}"
                        required
                        maxlength="20"
                        placeholder="Contoh: 101"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('room_number') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('room_number')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="floor" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Lantai <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="floor"
                        name="floor"
                        type="text"
                        value="{{ old('floor', '1') }}"
                        required
                        maxlength="10"
                        placeholder="Contoh: 1"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('floor') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('floor')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Status Awal <span class="text-rose-600">*</span>
                </label>
                <select
                    id="status"
                    name="status"
                    required
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('status') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', 'available') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('status')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Catatan <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                </label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    maxlength="1000"
                    placeholder="Contoh: Pemandangan menghadap kolam renang, kamar non-smoking..."
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('notes') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Kamar
                </button>
                <a href="{{ route('admin.rooms.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
