@extends('layouts.receptionist')

@section('title', 'Booking Walk-In')
@section('page_title', 'Buat Reservasi Walk-In')

@section('content')
    @php
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
    @endphp

    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Front Office</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Input Reservasi Walk-In</h2>
        </div>
        <a href="{{ route('receptionist.reservations.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <form method="POST" action="{{ route('receptionist.reservations.store') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        @csrf

        {{-- Left Form Fields --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Data Tamu --}}
            <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Data Tamu</h3>
                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="customer_name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Nama Lengkap <span class="text-rose-600">*</span>
                        </label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required
                               placeholder="Nama sesuai KTP"
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('customer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="customer_phone" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            No. Telepon / WA <span class="text-rose-600">*</span>
                        </label>
                        <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" required
                               placeholder="081234567890"
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_phone') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('customer_phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="customer_email" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Email <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                        </label>
                        <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}"
                               placeholder="tamu@email.com"
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_email') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('customer_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="customer_id_number" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            No. KTP / Paspor <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                        </label>
                        <input id="customer_id_number" name="customer_id_number" type="text" value="{{ old('customer_id_number') }}"
                               placeholder="317xxxxxxxxxxxxx"
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_id_number') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('customer_id_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Detail Menginap --}}
            <section class="border border-neutral-200 bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Detail Menginap</h3>
                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="room_type_id" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Tipe Kamar <span class="text-rose-600">*</span>
                        </label>
                        <select id="room_type_id" name="room_type_id" required
                                class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('room_type_id') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            <option value="">-- Pilih Tipe Kamar --</option>
                            @foreach ($roomTypes as $type)
                                <option value="{{ $type->id }}"
                                        data-price="{{ (float) $type->base_price }}"
                                        data-capacity="{{ $type->capacity }}"
                                        @selected((string) old('room_type_id') === (string) $type->id)>
                                    {{ $type->name }} &mdash; Rp {{ number_format($type->base_price, 0, ',', '.') }}/mlm (Maks. {{ $type->capacity }} tamu)
                                </option>
                            @endforeach
                        </select>
                        @error('room_type_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="check_in_date" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Tanggal Check-In <span class="text-rose-600">*</span>
                        </label>
                        <input id="check_in_date" name="check_in_date" type="date" min="{{ $today }}"
                               value="{{ old('check_in_date', $today) }}" required
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('check_in_date') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('check_in_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="check_out_date" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Tanggal Check-Out <span class="text-rose-600">*</span>
                        </label>
                        <input id="check_out_date" name="check_out_date" type="date" min="{{ $tomorrow }}"
                               value="{{ old('check_out_date', $tomorrow) }}" required
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('check_out_date') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('check_out_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="total_guests" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Jumlah Tamu <span class="text-rose-600">*</span>
                        </label>
                        <input id="total_guests" name="total_guests" type="number" min="1" max="20"
                               value="{{ old('total_guests', 1) }}" required
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('total_guests') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('total_guests') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="voucher_code" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Kode Voucher <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                        </label>
                        <input id="voucher_code" name="voucher_code" type="text" value="{{ old('voucher_code') }}"
                               placeholder="Contoh: FLIPS15"
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 font-mono text-sm uppercase focus:bg-white focus:outline-none {{ $errors->has('voucher_code') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('voucher_code') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="special_requests" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Permintaan Khusus <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                        </label>
                        <textarea id="special_requests" name="special_requests" rows="2"
                                  placeholder="Contoh: Lantai atas, non-smoking, extra bantal..."
                                  class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">{{ old('special_requests') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Optional Add-on Services --}}
            @if ($addonServices->isNotEmpty())
                <section class="border border-neutral-200 bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Layanan Tambahan (Add-On)</h3>
                    <p class="mt-0.5 text-xs text-neutral-500">Isi jumlah jika tamu memesan layanan tambahan sejak awal.</p>
                    <div class="mt-4 divide-y divide-neutral-100">
                        @foreach ($addonServices as $service)
                            <div class="flex items-center justify-between gap-4 py-3">
                                <div>
                                    <p class="text-sm font-medium text-palatin-text-dark">{{ $service->name }}</p>
                                    <p class="text-xs text-neutral-500">
                                        Rp {{ number_format($service->price, 0, ',', '.') }} / {{ $service->unit }}
                                    </p>
                                </div>
                                <input
                                    type="number"
                                    name="addon_quantities[{{ $service->id }}]"
                                    value="{{ old('addon_quantities.'.$service->id, 0) }}"
                                    min="0"
                                    max="50"
                                    data-addon-qty
                                    data-addon-price="{{ (float) $service->price }}"
                                    class="w-20 border border-neutral-300 bg-palatin-bg-light px-2.5 py-1.5 text-center text-sm focus:border-palatin focus:bg-white focus:outline-none"
                                >
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        {{-- Right Summary & Initial Payment --}}
        <div class="space-y-6 lg:col-span-4">
            <section class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-6 sticky top-24">
                <h3 class="text-base font-medium text-palatin-text-dark">Estimasi &amp; Pembayaran Awal</h3>

                <dl class="mt-4 space-y-2.5 border-b border-neutral-200 pb-4 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">Durasi</dt>
                        <dd id="summary-nights" class="font-medium text-palatin-text-dark">1 malam</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">Subtotal Kamar</dt>
                        <dd id="summary-room" class="font-medium text-palatin-text-dark">Rp 0</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">Layanan Add-On</dt>
                        <dd id="summary-addon" class="font-medium text-palatin-text-dark">Rp 0</dd>
                    </div>
                    <div class="flex justify-between border-t border-neutral-100 pt-2.5 text-base font-semibold">
                        <dt class="text-palatin-text-dark">Estimasi Total</dt>
                        <dd id="summary-total" class="text-palatin-dark">Rp 0</dd>
                    </div>
                </dl>
                <p class="mt-2 text-[11px] text-neutral-400">
                    * Diskon voucher dihitung otomatis saat reservasi disimpan.
                </p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="initial_payment_amount" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Pembayaran Awal / DP (Rp)
                        </label>
                        <input id="initial_payment_amount" name="initial_payment_amount" type="number" step="1000" min="0"
                               value="{{ old('initial_payment_amount', 0) }}"
                               placeholder="0 jika belum bayar"
                               class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('initial_payment_amount') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                        @error('initial_payment_amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="initial_payment_method" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                            Metode Pembayaran
                        </label>
                        <select id="initial_payment_method" name="initial_payment_method"
                                class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                            <option value="cash" @selected(old('initial_payment_method', 'cash') === 'cash')>Tunai (Cash)</option>
                            <option value="qris" @selected(old('initial_payment_method') === 'qris')>QRIS</option>
                            <option value="bank_transfer" @selected(old('initial_payment_method') === 'bank_transfer')>Transfer Bank</option>
                        </select>
                    </div>

                    <button type="submit"
                            class="w-full bg-palatin-button-light px-5 py-3 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Simpan Reservasi Walk-In
                    </button>
                </div>
            </section>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const roomSelect = document.getElementById('room_type_id');
        const checkIn = document.getElementById('check_in_date');
        const checkOut = document.getElementById('check_out_date');
        const addonInputs = document.querySelectorAll('[data-addon-qty]');
        const nightsEl = document.getElementById('summary-nights');
        const roomEl = document.getElementById('summary-room');
        const addonEl = document.getElementById('summary-addon');
        const totalEl = document.getElementById('summary-total');

        const rp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));

        const recalculate = () => {
            const d1 = new Date(checkIn?.value || '');
            const d2 = new Date(checkOut?.value || '');
            const nights = (!isNaN(d1) && !isNaN(d2) && d2 > d1)
                ? Math.round((d2 - d1) / (1000 * 60 * 60 * 24))
                : 1;

            const selected = roomSelect?.options[roomSelect.selectedIndex];
            const roomPrice = parseFloat(selected?.getAttribute('data-price') || '0');
            const roomSub = roomPrice * nights;

            let addonSub = 0;
            addonInputs.forEach((input) => {
                const qty = Math.max(0, parseInt(input.value || '0', 10));
                const price = parseFloat(input.getAttribute('data-addon-price') || '0');
                addonSub += qty * price;
            });

            if (nightsEl) nightsEl.textContent = `${nights} malam`;
            if (roomEl) roomEl.textContent = rp(roomSub);
            if (addonEl) addonEl.textContent = rp(addonSub);
            if (totalEl) totalEl.textContent = rp(roomSub + addonSub);
        };

        roomSelect?.addEventListener('change', recalculate);
        checkIn?.addEventListener('change', recalculate);
        checkOut?.addEventListener('change', recalculate);
        addonInputs.forEach((i) => i.addEventListener('input', recalculate));
        recalculate();
    });
</script>
@endpush
