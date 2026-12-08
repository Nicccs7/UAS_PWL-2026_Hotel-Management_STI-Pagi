@extends('layouts.receptionist')

@section('title', 'Pesanan Room Service')
@section('page_title', 'Pesanan Room Service')

@section('content')
    @php
        $statusMeta = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'in_progress' => ['label' => 'Diproses', 'class' => 'border-sky-300 bg-sky-50 text-sky-800'],
            'completed' => ['label' => 'Selesai', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
    @endphp

    <div class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Front Office</p>
        <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Kelola Pesanan Room Service</h2>
    </div>

    {{-- Quick Create Order Form --}}
    <section class="mb-6 border border-neutral-200 border-t-2 border-t-palatin bg-white p-5">
        <h3 class="text-sm font-semibold uppercase tracking-wider text-palatin-text-dark">Catat Pesanan Room Service Baru</h3>

        @if ($activeReservations->isNotEmpty() && $availableServices->isNotEmpty())
            <form method="POST" action="{{ route('receptionist.room-services.store') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-3">
                    <select name="reservation_id" required class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                        <option value="">-- Pilih Kamar Aktif --</option>
                        @foreach ($activeReservations as $res)
                            <option value="{{ $res->id }}">
                                Kamar {{ $res->room?->room_number ?? '-' }} &mdash; {{ $res->customer_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <select name="service_id" required class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                        <option value="">-- Pilih Layanan --</option>
                        @foreach ($availableServices as $svc)
                            <option value="{{ $svc->id }}">
                                {{ $svc->name }} (Rp {{ number_format($svc->price, 0, ',', '.') }}/{{ $svc->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-1">
                    <input type="number" name="quantity" value="1" min="1" max="50" required
                           class="w-full border border-neutral-300 bg-palatin-bg-light px-2.5 py-2 text-center text-sm focus:border-palatin focus:bg-white focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <input type="text" name="notes" placeholder="Catatan..."
                           class="w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full bg-palatin-button-light px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                        + Catat
                    </button>
                </div>
            </form>
        @else
            <p class="mt-2 text-xs text-neutral-500">
                @if ($activeReservations->isEmpty())
                    Belum ada tamu yang sedang Check-In saat ini.
                @else
                    Belum ada layanan Room Service aktif yang terdaftar di panel Admin.
                @endif
            </p>
        @endif
    </section>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('receptionist.room-services.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-6">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nomor kamar, nama tamu, atau nama layanan..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-3">
            <select name="status" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($statusMeta as $key => $meta)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-3">
            <button type="submit" class="flex-1 bg-palatin-bg-elevated px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status']))
                <a href="{{ route('receptionist.room-services.index') }}" class="border border-neutral-300 px-3.5 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Orders Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($orders->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kamar / Tamu</th>
                            <th class="px-6 py-3.5">Layanan</th>
                            <th class="px-6 py-3.5">Subtotal</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Ubah Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($orders as $order)
                            @php
                                $meta = $statusMeta[$order->status] ?? ['label' => ucfirst($order->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-palatin-text-dark">
                                        Kamar {{ $order->reservation?->room?->room_number ?? '-' }}
                                    </p>
                                    @if ($order->reservation)
                                        <a href="{{ route('receptionist.reservations.show', $order->reservation) }}"
                                           class="text-xs text-palatin-dark hover:underline">
                                            {{ $order->reservation->customer_name }} ({{ $order->reservation->booking_code }})
                                        </a>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">
                                        {{ $order->service?->name ?? '-' }} &times; {{ $order->quantity }}
                                    </p>
                                    @if ($order->notes)
                                        <p class="text-xs text-neutral-500">{{ $order->notes }}</p>
                                    @endif
                                    <p class="text-[11px] text-neutral-400">{{ $order->created_at?->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-palatin-text-dark">
                                    Rp {{ number_format($order->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                    @if ($order->handler)
                                        <p class="mt-0.5 text-[11px] text-neutral-400">{{ $order->handler->name }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <form method="POST" action="{{ route('receptionist.room-services.update-status', $order) }}"
                                          class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="border border-neutral-300 bg-palatin-bg-light px-2.5 py-1.5 text-xs focus:border-palatin focus:outline-none">
                                            @foreach ($statusMeta as $key => $opt)
                                                <option value="{{ $key }}" @selected($order->status === $key)>{{ $opt['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="bg-palatin-bg-elevated px-3 py-1.5 text-xs font-medium text-white transition hover:bg-palatin-button-light">
                                            Simpan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $orders->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada pesanan room service</p>
                <p class="mt-1 text-xs text-neutral-500">Pesanan layanan kamar dari tamu maupun front office akan muncul di sini.</p>
            </div>
        @endif
    </div>
@endsection
