@extends('layouts.admin')

@section('title', 'Voucher Promo')
@section('page_title', 'Voucher Promo')

@section('content')
    @php
        $today = now()->toDateString();
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Promosi &amp; Diskon</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Daftar Voucher Promo</h2>
        </div>

        <a href="{{ route('admin.vouchers.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-palatin-button-light px-5 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span>Tambah Voucher</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.vouchers.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-4">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari kode atau nama voucher..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-3">
            <select name="discount_type" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Tipe Diskon</option>
                <option value="percentage" @selected(request('discount_type') === 'percentage')>Persentase (%)</option>
                <option value="fixed" @selected(request('discount_type') === 'fixed')>Nominal Tetap (Rp)</option>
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
            @if (request()->hasAny(['search', 'discount_type', 'status']))
                <a href="{{ route('admin.vouchers.index') }}" class="border border-neutral-300 px-3 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($vouchers->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Kode &amp; Nama</th>
                            <th class="px-6 py-3.5">Diskon</th>
                            <th class="px-6 py-3.5">Syarat &amp; Kuota</th>
                            <th class="px-6 py-3.5">Masa Berlaku</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($vouchers as $voucher)
                            @php
                                $validFrom = $voucher->valid_from?->toDateString();
                                $validUntil = $voucher->valid_until?->toDateString();
                                $isExpired = $validUntil && $today > $validUntil;
                                $isUpcoming = $validFrom && $today < $validFrom;
                                $isDepleted = $voucher->quota !== null && $voucher->used_count >= $voucher->quota;
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="px-6 py-4">
                                    <span class="inline-block border border-palatin/50 bg-palatin/10 px-2 py-0.5 font-mono text-xs font-semibold text-palatin-dark">
                                        {{ $voucher->code }}
                                    </span>
                                    <p class="mt-1 font-medium text-palatin-text-dark">{{ $voucher->name }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @if ($voucher->discount_type === 'percentage')
                                        <p class="font-semibold text-palatin-text-dark">{{ rtrim(rtrim(number_format($voucher->discount_value, 2, '.', ''), '0'), '.') }}%</p>
                                        @if ($voucher->max_discount)
                                            <p class="text-xs text-neutral-500">Maks. Rp {{ number_format($voucher->max_discount, 0, ',', '.') }}</p>
                                        @endif
                                    @else
                                        <p class="font-semibold text-palatin-text-dark">Rp {{ number_format($voucher->discount_value, 0, ',', '.') }}</p>
                                        <p class="text-xs text-neutral-500">Potongan langsung</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                    <p>Min. Rp {{ number_format($voucher->min_transaction, 0, ',', '.') }}</p>
                                    <p class="mt-0.5 text-neutral-500">
                                        Terpakai: <strong class="text-palatin-text-dark">{{ $voucher->used_count }}</strong> / {{ $voucher->quota ?? '∞' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-600">
                                    {{ $voucher->valid_from?->format('d M Y') }} &ndash; {{ $voucher->valid_until?->format('d M Y') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @if (! $voucher->is_active)
                                        <span class="inline-block border border-neutral-300 bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-600">
                                            Nonaktif
                                        </span>
                                    @elseif ($isExpired)
                                        <span class="inline-block border border-rose-300 bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700">
                                            Kadaluarsa
                                        </span>
                                    @elseif ($isDepleted)
                                        <span class="inline-block border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                                            Kuota Habis
                                        </span>
                                    @elseif ($isUpcoming)
                                        <span class="inline-block border border-sky-300 bg-sky-50 px-2.5 py-0.5 text-xs font-medium text-sky-800">
                                            Terjadwal
                                        </span>
                                    @else
                                        <span class="inline-block border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.vouchers.edit', $voucher) }}"
                                           class="border border-neutral-300 px-3 py-1.5 text-xs font-medium text-palatin-text-dark transition hover:border-palatin hover:text-palatin-dark">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}"
                                              onsubmit="return confirm('Hapus voucher {{ addslashes($voucher->code) }}?');">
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

            @if ($vouchers->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $vouchers->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada voucher promo</p>
                <p class="mt-1 text-xs text-neutral-500">Buat kode promo untuk menarik tamu melakukan reservasi langsung di Flips Hotel.</p>
            </div>
        @endif
    </div>
@endsection
