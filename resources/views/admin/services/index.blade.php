@extends('layouts.admin')

@section('title', 'Layanan Hotel')
@section('page_title', 'Layanan Hotel')

@section('content')
    @php
        $categoryLabels = [
            'food_beverage' => 'Makanan & Minuman',
            'laundry' => 'Laundry',
            'housekeeping' => 'Housekeeping',
            'extra_amenity' => 'Fasilitas Tambahan',
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Manajemen Hotel</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Daftar Layanan</h2>
        </div>

        <a href="{{ route('admin.services.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-palatin-button-light px-5 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span>Tambah Layanan</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.services.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-4">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama atau deskripsi layanan..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-3">
            <select name="category" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categoryLabels as $key => $label)
                    <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-3">
            <select name="status" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-2">
            <button type="submit" class="flex-1 bg-palatin-bg-elevated px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'category', 'status']))
                <a href="{{ route('admin.services.index') }}" class="border border-neutral-300 px-3 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($services->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Layanan</th>
                            <th class="px-6 py-3.5">Kategori</th>
                            <th class="px-6 py-3.5">Harga</th>
                            <th class="px-6 py-3.5">Ketersediaan</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($services as $service)
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">{{ $service->name }}</p>
                                    @if ($service->description)
                                        <p class="line-clamp-1 max-w-xs text-xs text-neutral-500">{{ $service->description }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="border border-neutral-200 bg-palatin-bg-light px-2.5 py-0.5 text-xs font-medium text-neutral-700">
                                        {{ $categoryLabels[$service->category] ?? ucfirst($service->category) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-palatin-text-dark">
                                    Rp {{ number_format($service->price, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-neutral-500">/ {{ $service->unit }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($service->available_at_booking)
                                            <span class="border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-800">
                                                Add-on Booking
                                            </span>
                                        @endif
                                        @if ($service->available_as_room_service)
                                            <span class="border border-palatin/40 bg-palatin/10 px-2 py-0.5 text-[11px] font-medium text-palatin-dark">
                                                Room Service
                                            </span>
                                        @endif
                                        @if (! $service->available_at_booking && ! $service->available_as_room_service)
                                            <span class="text-xs text-neutral-400">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @if ($service->is_active)
                                        <span class="inline-block border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-block border border-neutral-300 bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-600">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.services.edit', $service) }}"
                                           class="border border-neutral-300 px-3 py-1.5 text-xs font-medium text-palatin-text-dark transition hover:border-palatin hover:text-palatin-dark">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.services.destroy', $service) }}"
                                              onsubmit="return confirm('Hapus layanan {{ addslashes($service->name) }}?');">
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

            @if ($services->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $services->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada data layanan</p>
                <p class="mt-1 text-xs text-neutral-500">Tambahkan layanan seperti Extra Bed, Sarapan, Laundry Express, atau Room Service.</p>
            </div>
        @endif
    </div>
@endsection
