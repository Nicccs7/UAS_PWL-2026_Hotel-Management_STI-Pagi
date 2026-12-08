@extends('layouts.admin')

@section('title', 'Daftar Kamar')
@section('page_title', 'Daftar Kamar')

@section('content')
    @php
        $statusMeta = [
            'available' => ['label' => 'Tersedia', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'occupied' => ['label' => 'Terisi', 'class' => 'border-palatin/50 bg-palatin/15 text-palatin-dark'],
            'cleaning' => ['label' => 'Dibersihkan', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'maintenance' => ['label' => 'Perawatan', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Manajemen Hotel</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Daftar Unit Kamar</h2>
        </div>

        <a href="{{ route('admin.rooms.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-palatin-button-light px-5 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span>Tambah Kamar</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.rooms.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-4">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nomor kamar, lantai, catatan..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-3">
            <select name="room_type_id" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Tipe Kamar</option>
                @foreach ($roomTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) request('room_type_id') === (string) $type->id)>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <select name="status" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusMeta as $key => $meta)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit" class="flex-1 bg-palatin-bg-elevated px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'room_type_id', 'status']))
                <a href="{{ route('admin.rooms.index') }}" class="border border-neutral-300 px-3 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($rooms->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">No. Kamar</th>
                            <th class="px-6 py-3.5">Lantai</th>
                            <th class="px-6 py-3.5">Tipe Kamar</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Catatan</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($rooms as $room)
                            @php
                                $meta = $statusMeta[$room->status] ?? ['label' => ucfirst($room->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="whitespace-nowrap px-6 py-4 font-mono font-semibold text-palatin-text-dark">
                                    {{ $room->room_number }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-neutral-600">
                                    Lantai {{ $room->floor }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">{{ $room->roomType?->name ?? '-' }}</p>
                                    @if ($room->roomType)
                                        <p class="text-xs text-neutral-500">Rp {{ number_format($room->roomType->base_price, 0, ',', '.') }} / malam</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-neutral-500 max-w-xs">
                                    {{ $room->notes ?: '-' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.rooms.edit', $room) }}"
                                           class="border border-neutral-300 px-3 py-1.5 text-xs font-medium text-palatin-text-dark transition hover:border-palatin hover:text-palatin-dark">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}"
                                              onsubmit="return confirm('Hapus kamar nomor {{ addslashes($room->room_number) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-600 hover:text-white">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rooms->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $rooms->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada unit kamar</p>
                <p class="mt-1 text-xs text-neutral-500">Tambahkan unit kamar fisik (mis. 101, 102, 201) sesuai tipe kamar yang tersedia.</p>
            </div>
        @endif
    </div>
@endsection
