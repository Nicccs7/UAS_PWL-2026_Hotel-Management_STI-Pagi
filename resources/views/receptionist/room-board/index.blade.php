@extends('layouts.receptionist')

@section('title', 'Papan Kamar')
@section('page_title', 'Papan Status Kamar (Room Board)')

@section('content')
    @php
        $statusMeta = [
            'available' => ['label' => 'Tersedia', 'top' => 'border-t-emerald-600', 'badge' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'occupied' => ['label' => 'Terisi', 'top' => 'border-t-[#cb8670]', 'badge' => 'border-[#cb8670]/50 bg-[#cb8670]/15 text-[#9c5b46]'],
            'cleaning' => ['label' => 'Dibersihkan', 'top' => 'border-t-amber-500', 'badge' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'maintenance' => ['label' => 'Perawatan', 'top' => 'border-t-rose-600', 'badge' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#b5705a]">Front Office</p>
            <h2 class="mt-1 text-2xl font-light text-[#141416]">Papan Status Kamar</h2>
        </div>

        <a href="{{ route('receptionist.reservations.create') }}"
           class="inline-flex items-center justify-center bg-[#cb8670] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#b5705a]">
            + Booking Walk-In
        </a>
    </div>

    {{-- Summary Strip --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="border border-neutral-200 border-t-2 border-t-emerald-600 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">Tersedia</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-700">{{ $summary['available'] }}</p>
        </div>
        <div class="border border-neutral-200 border-t-2 border-t-[#cb8670] bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">Terisi</p>
            <p class="mt-1 text-2xl font-semibold text-[#9c5b46]">{{ $summary['occupied'] }}</p>
        </div>
        <div class="border border-neutral-200 border-t-2 border-t-amber-500 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">Dibersihkan</p>
            <p class="mt-1 text-2xl font-semibold text-amber-700">{{ $summary['cleaning'] }}</p>
        </div>
        <div class="border border-neutral-200 border-t-2 border-t-rose-600 bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">Perawatan</p>
            <p class="mt-1 text-2xl font-semibold text-rose-700">{{ $summary['maintenance'] }}</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('receptionist.room-board.index') }}" class="mb-7 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-5">
            <select name="room_type_id" class="w-full border border-neutral-300 bg-[#faf8f5] px-3.5 py-2 text-sm text-[#141416] focus:border-[#cb8670] focus:bg-white focus:outline-none">
                <option value="">Semua Tipe Kamar</option>
                @foreach ($roomTypes as $type)
                    <option value="{{ $type->id }}" @selected((string) request('room_type_id') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-4">
            <select name="status" class="w-full border border-neutral-300 bg-[#faf8f5] px-3.5 py-2 text-sm text-[#141416] focus:border-[#cb8670] focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusMeta as $key => $meta)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-3">
            <button type="submit" class="flex-1 bg-[#141416] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#cb8670]">
                Filter
            </button>
            @if (request()->hasAny(['room_type_id', 'status']))
                <a href="{{ route('receptionist.room-board.index') }}" class="border border-neutral-300 px-3.5 py-2 text-sm text-neutral-600 transition hover:text-[#141416]">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Rooms Grouped by Floor --}}
    @if ($roomsByFloor->isNotEmpty())
        <div class="space-y-8">
            @foreach ($roomsByFloor as $floor => $floorRooms)
                <section>
                    <div class="mb-3 flex items-center gap-3">
                        <span class="h-[2px] w-6 bg-[#cb8670]"></span>
                        <h3 class="text-sm font-semibold uppercase tracking-[0.18em] text-[#141416]">
                            Lantai {{ $floor }} ({{ $floorRooms->count() }} kamar)
                        </h3>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($floorRooms as $room)
                            @php
                                $meta = $statusMeta[$room->status] ?? ['label' => ucfirst($room->status), 'top' => 'border-t-neutral-400', 'badge' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                                $activeGuest = $room->reservations->first();
                            @endphp
                            <div class="flex flex-col justify-between border border-neutral-200 border-t-4 {{ $meta['top'] }} bg-white p-4">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="font-mono text-xl font-semibold text-[#141416]">{{ $room->room_number }}</p>
                                            <p class="text-xs text-neutral-500">{{ $room->roomType?->name ?? '-' }}</p>
                                        </div>
                                        <span class="border px-2 py-0.5 text-[11px] font-medium {{ $meta['badge'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </div>

                                    @if ($activeGuest)
                                        <div class="mt-3 border-l-2 border-[#cb8670] bg-[#faf8f5] px-3 py-2 text-xs">
                                            <p class="font-medium text-[#141416]">{{ $activeGuest->customer_name }}</p>
                                            <p class="text-neutral-500">Out: {{ $activeGuest->check_out_date?->format('d M Y') }}</p>
                                            <a href="{{ route('receptionist.reservations.show', $activeGuest) }}"
                                               class="mt-1 inline-block font-medium text-[#b5705a] hover:underline">
                                                Lihat Reservasi &rarr;
                                            </a>
                                        </div>
                                    @elseif ($room->notes)
                                        <p class="mt-3 text-xs text-neutral-500">{{ $room->notes }}</p>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('receptionist.room-board.update-status', $room) }}"
                                      class="mt-4 flex items-center gap-2 border-t border-neutral-100 pt-3">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="flex-1 border border-neutral-300 bg-[#faf8f5] px-2 py-1.5 text-xs text-[#141416] focus:border-[#cb8670] focus:outline-none">
                                        @foreach ($statusMeta as $key => $opt)
                                            <option value="{{ $key }}" @selected($room->status === $key)>{{ $opt['label'] }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit"
                                            class="bg-[#141416] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-[#cb8670]">
                                        Ubah
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <div class="border border-neutral-200 bg-white px-6 py-12 text-center">
            <p class="text-sm font-medium text-neutral-700">Tidak ada unit kamar ditemukan</p>
            <p class="mt-1 text-xs text-neutral-500">Pastikan admin sudah menambahkan daftar kamar atau ubah filter di atas.</p>
        </div>
    @endif
@endsection
