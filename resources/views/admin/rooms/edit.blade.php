@extends('layouts.admin')

@section('title', 'Edit Kamar')
@section('page_title', 'Edit Unit Kamar')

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
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Edit Kamar No. {{ $room->room_number }}</h2>
        </div>
        <a href="{{ route('admin.rooms.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-2xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.rooms.update', $room) }}" class="space-y-5">
            @csrf
            @method('PUT')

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
                    @foreach ($roomTypes as $type)
                        <option value="{{ $type->id }}" @selected((string) old('room_type_id', $room->room_type_id) === (string) $type->id)>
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
                        value="{{ old('room_number', $room->room_number) }}"
                        required
                        maxlength="20"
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
                        value="{{ old('floor', $room->floor) }}"
                        required
                        maxlength="10"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('floor') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('floor')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                    Status <span class="text-rose-600">*</span>
                </label>
                <select
                    id="status"
                    name="status"
                    required
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('status') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $room->status) === $value)>{{ $label }}</option>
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
                    class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('notes') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                >{{ old('notes', $room->notes) }}</textarea>
                @error('notes')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.rooms.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
