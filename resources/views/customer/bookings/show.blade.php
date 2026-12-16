@extends('layouts.customer')

@section('title', 'Detail Reservasi '.$reservation->booking_code)
@section('page_title', 'Detail Reservasi')

@section('content')
    @php
        $statusLabels = [
            'pending' => ['label' => 'Menunggu Pembayaran', 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'],
            'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-amber-50 text-amber-800 border-amber-300'],
            'confirmed' => ['label' => 'Terkonfirmasi', 'class' => 'bg-sky-50 text-sky-800 border-sky-300'],
            'checked_in' => ['label' => 'Sedang Check-In', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
            'checked_out' => ['label' => 'Selesai', 'class' => 'bg-neutral-100 text-neutral-600 border-neutral-300'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-50 text-rose-700 border-rose-300'],
        ];
        $paymentStatusLabels = [
            'pending' => ['label' => 'Menunggu Verifikasi', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'verified' => ['label' => 'Terverifikasi', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
        $methodLabels = [
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'bank_transfer' => 'Transfer Bank',
        ];
        $typeLabels = [
            'dp' => 'DP (Uang Muka)',
            'full' => 'Lunas',
            'settlement' => 'Pelunasan',
        ];
        $serviceStatusLabels = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'in_progress' => ['label' => 'Diproses', 'class' => 'border-sky-300 bg-sky-50 text-sky-800'],
            'completed' => ['label' => 'Selesai', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];

        $meta = $statusLabels[$reservation->status] ?? ['label' => ucfirst($reservation->status), 'class' => 'bg-neutral-100 text-neutral-700 border-neutral-300'];
        $canPay = ! in_array($reservation->status, ['cancelled', 'checked_out'], true) && $payableRemaining > 0.01;
        $defaultPaymentType = old('payment_type', $verifiedPaid > 0 ? 'settlement' : 'full');
        $halfAmount = $payableRemaining >= 2000 ? (int) ceil($payableRemaining / 2) : (int) $payableRemaining;
    @endphp

    {{-- Top Header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="font-mono text-2xl font-semibold text-palatin-text-dark">{{ $reservation->booking_code }}</h2>
                <span class="border px-3 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                    {{ $meta['label'] }}
                </span>
            </div>
            <p class="mt-1 text-xs text-neutral-500">
                Dibuat pada {{ $reservation->created_at?->format('d M Y, H:i') }}
            </p>
        </div>

        <a href="{{ route('customer.bookings.index') }}"
           class="inline-flex items-center border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Daftar Reservasi
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Left Main Column --}}
        <div class="space-y-6 lg:col-span-8">
            {{-- Guest & Room Details --}}
            <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Informasi Reservasi &amp; Kamar</h3>

                <div class="mt-5 grid grid-cols-1 gap-5 text-sm sm:grid-cols-2">
                    <div class="space-y-3">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Nama Tamu</p>
                            <p class="font-medium text-palatin-text-dark">{{ $reservation->customer_name }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Kontak</p>
                            <p class="text-neutral-700">{{ $reservation->customer_phone }}</p>
                            @if ($reservation->customer_email)
                                <p class="text-xs text-neutral-500">{{ $reservation->customer_email }}</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">No. Identitas (KTP/Paspor)</p>
                            <p class="text-neutral-700">{{ $reservation->customer_id_number ?: '-' }}</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Tipe &amp; Unit Kamar</p>
                            <p class="font-medium text-palatin-text-dark">{{ $reservation->roomType?->name ?? '-' }}</p>
                            <p class="text-xs text-neutral-500">
                                {{ $reservation->room ? 'Kamar No. '.$reservation->room->room_number.' (Lantai '.$reservation->room->floor.')' : 'Nomor kamar diberikan saat check-in' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Jadwal Menginap</p>
                            <p class="text-neutral-700">
                                {{ $reservation->check_in_date?->format('d M Y') }} &ndash; {{ $reservation->check_out_date?->format('d M Y') }}
                            </p>
                            <p class="text-xs text-neutral-500">{{ $reservation->total_nights }} malam &middot; {{ $reservation->total_guests }} tamu</p>
                        </div>
                        @if ($reservation->actual_check_in_at || $reservation->actual_check_out_at)
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Waktu Aktual</p>
                                @if ($reservation->actual_check_in_at)
                                    <p class="text-xs text-emerald-700">Check-In: {{ $reservation->actual_check_in_at->format('d M Y, H:i') }}</p>
                                @endif
                                @if ($reservation->actual_check_out_at)
                                    <p class="text-xs text-neutral-600">Check-Out: {{ $reservation->actual_check_out_at->format('d M Y, H:i') }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                @if ($reservation->roomType && $reservation->roomType->facilities->isNotEmpty())
                    <div class="mt-5 border-t border-neutral-100 pt-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Fasilitas Kamar</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($reservation->roomType->facilities as $facility)
                                <span class="border border-neutral-200 bg-palatin-bg-light px-2.5 py-1 text-xs text-neutral-600">
                                    {{ $facility->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($reservation->special_requests)
                    <div class="mt-5 border-t border-neutral-100 pt-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">Permintaan Khusus</p>
                        <p class="mt-1 text-sm text-neutral-700">{{ $reservation->special_requests }}</p>
                    </div>
                @endif
            </section>

            {{-- Payment History --}}
            <section class="border border-neutral-200 bg-white">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h3 class="text-base font-medium text-palatin-text-dark">Riwayat Pembayaran</h3>
                </div>

                @if ($reservation->payments->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                            <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                <tr>
                                    <th class="px-5 py-3">Kode</th>
                                    <th class="px-5 py-3">Metode / Tipe</th>
                                    <th class="px-5 py-3">Nominal</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Bukti</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach ($reservation->payments as $payment)
                                    @php
                                        $pmMeta = $paymentStatusLabels[$payment->status] ?? ['label' => ucfirst($payment->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3.5">
                                            <p class="font-mono text-xs font-semibold text-palatin-text-dark">{{ $payment->payment_code }}</p>
                                            <p class="text-[11px] text-neutral-400">{{ $payment->paid_at?->format('d M Y, H:i') }}</p>
                                            @if ($payment->notes)
                                                <p class="mt-1 text-[11px] text-neutral-500">{{ $payment->notes }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-xs text-neutral-600">
                                            <p class="font-medium text-palatin-text-dark">{{ $methodLabels[$payment->payment_method] ?? $payment->payment_method }}</p>
                                            <p class="text-neutral-400">{{ $typeLabels[$payment->payment_type] ?? strtoupper($payment->payment_type) }}</p>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-palatin-text-dark">
                                            Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span class="inline-block border px-2 py-0.5 text-[11px] font-medium {{ $pmMeta['class'] }}">
                                                {{ $pmMeta['label'] }}
                                            </span>
                                            @if ($payment->verified_at)
                                                <p class="mt-0.5 text-[10px] text-neutral-400">
                                                    {{ $payment->verified_at->format('d M Y, H:i') }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-xs">
                                            @if ($payment->proofImageUrl())
                                                <a href="{{ $payment->proofImageUrl() }}" target="_blank" rel="noopener"
                                                   class="font-medium text-palatin-dark underline hover:text-palatin">
                                                    Lihat Bukti
                                                </a>
                                            @else
                                                <span class="text-neutral-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-8 text-center text-xs text-neutral-500">
                        Belum ada transaksi pembayaran pada reservasi ini.
                    </div>
                @endif
            </section>

            {{-- Add-On & Room Service Orders --}}
            <section class="border border-neutral-200 bg-white">
                <div class="border-b border-neutral-200 px-6 py-4">
                    <h3 class="text-base font-medium text-palatin-text-dark">Layanan Tambahan &amp; Room Service</h3>
                </div>

                @if ($reservation->serviceOrders->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                            <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                                <tr>
                                    <th class="px-5 py-3">Layanan</th>
                                    <th class="px-5 py-3">Jenis</th>
                                    <th class="px-5 py-3">Qty</th>
                                    <th class="px-5 py-3">Subtotal</th>
                                    <th class="px-5 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                @foreach ($reservation->serviceOrders as $order)
                                    @php
                                        $soMeta = $serviceStatusLabels[$order->status] ?? ['label' => ucfirst($order->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                                    @endphp
                                    <tr>
                                        <td class="px-5 py-3.5">
                                            <p class="font-medium text-palatin-text-dark">{{ $order->service?->name ?? 'Layanan' }}</p>
                                            @if ($order->notes)
                                                <p class="text-xs text-neutral-500">{{ $order->notes }}</p>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-neutral-600">
                                            {{ $order->order_type === 'room_service' ? 'Room Service' : 'Add-On Booking' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-xs text-neutral-700">
                                            {{ $order->quantity }} &times; Rp {{ number_format($order->unit_price, 0, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 font-medium text-palatin-text-dark">
                                            Rp {{ number_format($order->subtotal, 0, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span class="inline-block border px-2 py-0.5 text-[11px] font-medium {{ $soMeta['class'] }}">
                                                {{ $soMeta['label'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-8 text-center text-xs text-neutral-500">
                        Belum ada layanan tambahan pada reservasi ini.
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Billing Summary & Actions --}}
        <div class="space-y-6 lg:col-span-4">
            {{-- Billing Summary --}}
            <section class="border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-6">
                <h3 class="text-base font-medium text-palatin-text-dark">Ringkasan Tagihan</h3>

                <dl class="mt-4 space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">
                            Kamar ({{ $reservation->total_nights }} mlm &times; Rp {{ number_format($reservation->room_price_per_night, 0, ',', '.') }})
                        </dt>
                        <dd class="font-medium text-palatin-text-dark">Rp {{ number_format($reservation->room_subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-neutral-500">Layanan Tambahan</dt>
                        <dd class="font-medium text-palatin-text-dark">Rp {{ number_format($reservation->service_subtotal, 0, ',', '.') }}</dd>
                    </div>
                    @if ((float) $reservation->discount_amount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <dt>
                                Diskon
                                @if ($reservation->voucher)
                                    <span class="font-mono text-xs">({{ $reservation->voucher->code }})</span>
                                @endif
                            </dt>
                            <dd class="font-medium">- Rp {{ number_format($reservation->discount_amount, 0, ',', '.') }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between border-t border-neutral-200 pt-2.5 text-base font-semibold">
                        <dt class="text-palatin-text-dark">Total Tagihan</dt>
                        <dd class="text-palatin-text-dark">Rp {{ number_format($reservation->grand_total, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between text-emerald-700">
                        <dt>Terverifikasi</dt>
                        <dd class="font-medium">Rp {{ number_format($verifiedPaid, 0, ',', '.') }}</dd>
                    </div>
                    @if ($pendingPaymentAmount > 0)
                        <div class="flex justify-between text-amber-700">
                            <dt>Menunggu Verifikasi</dt>
                            <dd class="font-medium">Rp {{ number_format($pendingPaymentAmount, 0, ',', '.') }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between border-t border-neutral-100 pt-2.5 font-semibold">
                        <dt class="text-neutral-700">Sisa Tagihan</dt>
                        <dd class="{{ $remaining > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            {{ $remaining > 0 ? 'Rp '.number_format($remaining, 0, ',', '.') : 'Lunas' }}
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Upload Payment Proof Form --}}
            @if ($canPay)
                <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Upload Bukti Pembayaran</h3>
                    <p class="mt-1 text-xs text-neutral-500">
                        Lakukan transfer ke rekening resmi hotel, lalu unggah bukti transfer agar resepsionis dapat memverifikasi.
                    </p>

                    <div class="mt-4 border border-palatin/35 bg-palatin-bg-light p-3.5 text-xs text-neutral-700 space-y-1">
                        <p class="font-semibold text-palatin-dark uppercase tracking-wider text-[10px]">Rekening Tujuan</p>
                        <p><strong>BCA</strong>: 1234-5678-90 a.n. {{ config('app.name', 'Flips Hotel') }}</p>
                        <p><strong>Mandiri</strong>: 987-00-1234567-8 a.n. {{ config('app.name', 'Flips Hotel') }}</p>
                        <p class="text-[11px] text-neutral-500">Atau scan QRIS resmi hotel di meja informasi / konfirmasi WA.</p>
                    </div>

                    <form method="POST" action="{{ route('customer.bookings.payments.store', $reservation) }}"
                          enctype="multipart/form-data" class="mt-4 space-y-3.5">
                        @csrf

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="amount" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Nominal (Rp) <span class="text-rose-600">*</span>
                                </label>
                                <div class="flex gap-1.5 text-[11px]">
                                    <button type="button"
                                            data-fill-amount="{{ (int) $payableRemaining }}"
                                            data-fill-type="{{ $verifiedPaid > 0 ? 'settlement' : 'full' }}"
                                            class="border border-palatin/50 px-2 py-0.5 text-palatin-dark hover:bg-palatin hover:text-white">
                                        Lunas
                                    </button>
                                    @if ($verifiedPaid <= 0 && $payableRemaining >= 2000)
                                        <button type="button"
                                                data-fill-amount="{{ $halfAmount }}"
                                                data-fill-type="dp"
                                                class="border border-neutral-300 px-2 py-0.5 text-neutral-600 hover:border-palatin hover:text-palatin-dark">
                                            DP 50%
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <input id="amount" name="amount" type="number" step="1"
                                   min="{{ $payableRemaining < 1000 ? 1 : 1000 }}"
                                   max="{{ $payableRemaining }}"
                                   value="{{ old('amount', (int) $payableRemaining) }}" required
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2 text-sm focus:bg-white focus:outline-none {{ $errors->has('amount') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            <p class="mt-1 text-[11px] text-neutral-400">
                                Maksimal Rp {{ number_format($payableRemaining, 0, ',', '.') }}
                            </p>
                            @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="payment_type" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Tipe <span class="text-rose-600">*</span>
                                </label>
                                <select id="payment_type" name="payment_type" required
                                        class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                                    <option value="full" @selected($defaultPaymentType === 'full')>Lunas</option>
                                    <option value="dp" @selected($defaultPaymentType === 'dp')>DP</option>
                                    <option value="settlement" @selected($defaultPaymentType === 'settlement')>Pelunasan</option>
                                </select>
                                @error('payment_type') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="payment_method" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Metode <span class="text-rose-600">*</span>
                                </label>
                                <select id="payment_method" name="payment_method" required
                                        class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                                    <option value="bank_transfer" @selected(old('payment_method', 'bank_transfer') === 'bank_transfer')>Transfer Bank</option>
                                    <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                </select>
                                @error('payment_method') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="proof_image" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Bukti Pembayaran <span class="text-rose-600">*</span>
                            </label>
                            <input id="proof_image" name="proof_image" type="file"
                                   accept="image/jpeg,image/png,image/webp" required
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3 py-2 text-xs text-neutral-700 file:mr-3 file:border-0 file:bg-palatin-bg-elevated file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-white hover:file:bg-palatin-button-light {{ $errors->has('proof_image') ? 'border-rose-400' : 'border-neutral-300' }}">
                            <p class="mt-1 text-[11px] text-neutral-400">Format JPG, PNG, atau WEBP (maks. 2 MB).</p>
                            @error('proof_image') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Catatan <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                            </label>
                            <input id="notes" name="notes" type="text" value="{{ old('notes') }}"
                                   placeholder="Contoh: Transfer a.n. Budi Santoso"
                                   class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">
                            @error('notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                class="w-full bg-palatin-button-light px-4 py-2.5 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                            Kirim Bukti Pembayaran
                        </button>
                    </form>
                </section>
            @elseif ($pendingPaymentAmount > 0 && ! in_array($reservation->status, ['cancelled', 'checked_out'], true))
                <section class="border border-amber-300 bg-amber-50 p-5 text-xs text-amber-900">
                    <p class="font-semibold">Menunggu Verifikasi Resepsionis</p>
                    <p class="mt-1 leading-relaxed">
                        Bukti pembayaran sebesar <strong>Rp {{ number_format($pendingPaymentAmount, 0, ',', '.') }}</strong> sudah kami terima dan sedang diperiksa oleh tim Front Office.
                    </p>
                </section>
            @elseif ($remaining <= 0.01 && ! in_array($reservation->status, ['cancelled'], true))
                <section class="border border-emerald-300 bg-emerald-50 p-5 text-xs text-emerald-900">
                    <p class="font-semibold">Pembayaran Lunas</p>
                    <p class="mt-1 leading-relaxed">
                        Seluruh tagihan reservasi ini telah terverifikasi lunas. Tunjukkan kode booking <span class="font-mono font-semibold">{{ $reservation->booking_code }}</span> saat tiba di resepsionis.
                    </p>
                </section>
            @endif

            {{-- Cancel Reservation --}}
            @if ($reservation->canBeCancelled())
                <section class="border border-rose-200 bg-white p-5">
                    <h3 class="text-sm font-medium text-rose-800">Batalkan Reservasi</h3>
                    <p class="mt-1 text-xs text-neutral-500">
                        @if ($verifiedPaid > 0)
                            Reservasi ini sudah memiliki pembayaran terverifikasi. Pembatalan akan menghentikan reservasi dan pengembalian dana diproses melalui resepsionis.
                        @else
                            Anda dapat membatalkan reservasi selama belum melakukan check-in.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('customer.bookings.cancel', $reservation) }}" class="mt-4"
                          onsubmit="return confirm('Yakin ingin membatalkan reservasi {{ $reservation->booking_code }}? Tindakan ini tidak dapat dibatalkan.');">
                        @csrf
                        <button type="submit"
                                class="w-full border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-rose-700 transition hover:bg-rose-600 hover:text-white">
                            Batalkan Reservasi
                        </button>
                    </form>
                </section>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const amountInput = document.getElementById('amount');
        const typeSelect = document.getElementById('payment_type');
        document.querySelectorAll('[data-fill-amount]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (amountInput) amountInput.value = btn.getAttribute('data-fill-amount');
                if (typeSelect && btn.getAttribute('data-fill-type')) {
                    typeSelect.value = btn.getAttribute('data-fill-type');
                }
            });
        });
    });
</script>
@endpush
