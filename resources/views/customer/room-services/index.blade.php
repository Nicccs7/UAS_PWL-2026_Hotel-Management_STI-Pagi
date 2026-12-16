@extends('layouts.customer')

@section('title', 'Room Service')
@section('page_title', 'Room Service')

@section('content')
    @php
        $categoryLabels = [
            'food_beverage' => 'Makanan & Minuman',
            'laundry' => 'Laundry',
            'housekeeping' => 'Housekeeping',
            'extra_amenity' => 'Fasilitas Tambahan',
        ];

        $statusMeta = [
            'pending' => ['label' => 'Menunggu', 'class' => 'border-amber-300 bg-amber-50 text-amber-800'],
            'in_progress' => ['label' => 'Diproses', 'class' => 'border-sky-300 bg-sky-50 text-sky-800'],
            'completed' => ['label' => 'Selesai', 'class' => 'border-emerald-300 bg-emerald-50 text-emerald-800'],
            'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-rose-300 bg-rose-50 text-rose-700'],
        ];
    @endphp

    {{-- Header --}}
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Portal Tamu</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Layanan Kamar (Room Service)</h2>
            <p class="mt-1 text-xs text-neutral-500">
                Pesan makanan, laundry, atau kebutuhan kamar langsung selama Anda sedang menginap.
            </p>
        </div>
        <a href="{{ route('customer.bookings.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            Lihat Reservasi Saya
        </a>
    </div>

    {{-- Order Section (Only if Checked-In) --}}
    @if ($activeReservations->isNotEmpty())
        <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left: Order Form --}}
            <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 lg:col-span-5">
                <h3 class="text-base font-medium text-palatin-text-dark">Buat Pesanan Baru</h3>
                <p class="mt-0.5 text-xs text-neutral-500">
                    Biaya layanan yang selesai akan ditambahkan ke tagihan reservasi Anda saat check-out.
                </p>

                @if ($availableServices->isNotEmpty())
                    <form method="POST" action="{{ route('customer.room-services.store') }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label for="reservation_id" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Kamar Aktif <span class="text-rose-600">*</span>
                            </label>
                            <select id="reservation_id" name="reservation_id" required
                                    class="mt-1.5 block w-full border bg-palatin-bg-light/50 px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('reservation_id') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                                @foreach ($activeReservations as $res)
                                    <option value="{{ $res->id }}" @selected((string) old('reservation_id') === (string) $res->id)>
                                        Kamar {{ $res->room?->room_number ?? '-' }} &mdash; {{ $res->roomType?->name ?? 'Kamar' }} ({{ $res->booking_code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('reservation_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="service_id" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Pilih Layanan <span class="text-rose-600">*</span>
                            </label>
                            <select id="service_id" name="service_id" required
                                    class="mt-1.5 block w-full border bg-palatin-bg-light/50 px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('service_id') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                                <option value="" data-price="0">-- Pilih Menu / Layanan --</option>
                                @foreach ($servicesByCategory as $category => $items)
                                    <optgroup label="{{ $categoryLabels[$category] ?? ucfirst($category) }}">
                                        @foreach ($items as $svc)
                                            <option value="{{ $svc->id }}"
                                                    data-price="{{ (float) $svc->price }}"
                                                    @selected((string) old('service_id') === (string) $svc->id)>
                                                {{ $svc->name }} &mdash; Rp {{ number_format($svc->price, 0, ',', '.') }} / {{ $svc->unit }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('service_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="quantity" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Jumlah <span class="text-rose-600">*</span>
                                </label>
                                <input id="quantity" name="quantity" type="number" min="1" max="50"
                                       value="{{ old('quantity', 1) }}" required
                                       class="mt-1.5 block w-full border bg-palatin-bg-light/50 px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('quantity') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                                @error('quantity') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <span class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                    Estimasi Subtotal
                                </span>
                                <p id="rs-subtotal" class="mt-1.5 border border-neutral-200 bg-palatin-bg-light/40 px-3.5 py-2.5 text-sm font-semibold text-palatin-dark">
                                    Rp 0
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Catatan Khusus <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                            </label>
                            <textarea id="notes" name="notes" rows="2" maxlength="500"
                                      placeholder="Contoh: Tanpa pedas, antar pukul 19:00, tambah handuk..."
                                      class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light/50 px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">{{ old('notes') }}</textarea>
                            @error('notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit"
                                class="w-full bg-palatin-button-light px-5 py-3 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                            Kirim Pesanan
                        </button>
                    </form>
                @else
                    <p class="mt-4 border border-dashed border-neutral-200 bg-palatin-bg-light/40 p-4 text-center text-xs text-neutral-500">
                        Saat ini belum ada menu layanan kamar yang tersedia.
                    </p>
                @endif
            </section>

            {{-- Right: Quick Catalog Reference --}}
            <section class="border border-neutral-200 bg-white p-6 lg:col-span-7">
                <h3 class="text-base font-medium text-palatin-text-dark">Daftar Layanan Tersedia</h3>
                <p class="mt-0.5 text-xs text-neutral-500">Klik tombol <strong>Pilih</strong> untuk langsung mengisi form pemesanan.</p>

                @if ($servicesByCategory->isNotEmpty())
                    <div class="mt-5 space-y-6">
                        @foreach ($servicesByCategory as $category => $items)
                            <div>
                                <p class="mb-2.5 text-[11px] font-semibold uppercase tracking-[0.18em] text-palatin-dark">
                                    {{ $categoryLabels[$category] ?? ucfirst($category) }}
                                </p>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    @foreach ($items as $svc)
                                        <div class="flex items-start justify-between gap-3 border border-neutral-200 bg-palatin-bg-light/30 p-3.5 transition hover:border-palatin">
                                            <div>
                                                <p class="text-sm font-medium text-palatin-text-dark">{{ $svc->name }}</p>
                                                @if ($svc->description)
                                                    <p class="mt-0.5 line-clamp-2 text-xs text-neutral-500">{{ $svc->description }}</p>
                                                @endif
                                                <p class="mt-1.5 text-xs font-semibold text-palatin-dark">
                                                    Rp {{ number_format($svc->price, 0, ',', '.') }}
                                                    <span class="font-normal text-neutral-500">/ {{ $svc->unit }}</span>
                                                </p>
                                            </div>
                                            <button type="button"
                                                    data-pick-service="{{ $svc->id }}"
                                                    class="shrink-0 border border-palatin-bg-elevated px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-palatin-text-dark transition hover:bg-palatin-bg-elevated hover:text-white">
                                                Pilih
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="mt-6 text-center text-xs text-neutral-500">Belum ada layanan room service aktif.</p>
                @endif
            </section>
        </div>
    @else
        {{-- Not Checked-In Notice --}}
        <div class="mb-8 border-l-4 border-palatin bg-white p-6 border border-neutral-200">
            <h3 class="text-base font-medium text-palatin-text-dark">Room Service Aktif Setelah Check-In</h3>
            <p class="mt-1.5 text-sm text-neutral-600">
                Saat ini Anda belum memiliki reservasi dengan status <strong>Sedang Check-In</strong>. Setelah Anda melakukan check-in di resepsionis, Anda dapat langsung memesan makanan, laundry, maupun layanan kamar lainnya dari halaman ini.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('customer.bookings.create') }}"
                   class="bg-palatin-button-light px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-white transition hover:bg-palatin-button-dark">
                    Buat Reservasi Baru
                </a>
                <a href="{{ route('customer.bookings.index') }}"
                   class="border border-neutral-300 px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-palatin-text-dark transition hover:border-palatin">
                    Cek Status Reservasi
                </a>
            </div>
        </div>
    @endif

    {{-- Order History Table --}}
    <section class="border border-neutral-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-neutral-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-medium text-palatin-text-dark">Riwayat Pesanan Room Service</h3>
                <p class="text-xs text-neutral-500">Pantau status pengerjaan pesanan layanan kamar Anda</p>
            </div>

            <form method="GET" action="{{ route('customer.room-services.index') }}" class="flex items-center gap-2">
                <select name="status" class="border border-neutral-300 bg-palatin-bg-light/50 px-3 py-1.5 text-xs text-palatin-text-dark focus:border-palatin focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($statusMeta as $key => $meta)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
                <button type="submit" class="bg-palatin-bg-elevated px-3.5 py-1.5 text-xs font-medium text-white hover:bg-palatin-button-light">
                    Filter
                </button>
            </form>
        </div>

        @if ($orders->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light/40 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Waktu &amp; Kamar</th>
                            <th class="px-6 py-3.5">Layanan</th>
                            <th class="px-6 py-3.5">Subtotal</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($orders as $order)
                            @php
                                $meta = $statusMeta[$order->status] ?? ['label' => ucfirst($order->status), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/25">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">
                                        Kamar {{ $order->reservation?->room?->room_number ?? '-' }}
                                    </p>
                                    <p class="text-xs text-neutral-400">{{ $order->created_at?->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-palatin-text-dark">
                                        {{ $order->service?->name ?? '-' }} &times; {{ $order->quantity }}
                                    </p>
                                    @if ($order->notes)
                                        <p class="text-xs text-neutral-500">{{ $order->notes }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-palatin-text-dark">
                                    Rp {{ number_format($order->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    @if ($order->status === 'pending')
                                        <form method="POST" action="{{ route('customer.room-services.cancel', $order) }}"
                                              onsubmit="return confirm('Batalkan pesanan {{ addslashes($order->service?->name ?? 'ini') }}?');">
                                            @csrf
                                            <button type="submit"
                                                    class="border border-rose-200 px-3 py-1 text-xs font-medium text-rose-700 transition hover:bg-rose-600 hover:text-white">
                                                Batalkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-neutral-400">-</span>
                                    @endif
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
                <p class="mt-1 text-xs text-neutral-500">Riwayat pesanan makanan, laundry, dan layanan kamar Anda akan tampil di sini.</p>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const serviceSelect = document.getElementById('service_id');
        const qtyInput = document.getElementById('quantity');
        const subtotalEl = document.getElementById('rs-subtotal');

        const formatRupiah = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));

        const updateSubtotal = () => {
            if (!serviceSelect || !qtyInput || !subtotalEl) return;
            const selected = serviceSelect.options[serviceSelect.selectedIndex];
            const price = parseFloat(selected?.getAttribute('data-price') || '0');
            const qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
            subtotalEl.textContent = formatRupiah(price * qty);
        };

        serviceSelect?.addEventListener('change', updateSubtotal);
        qtyInput?.addEventListener('input', updateSubtotal);

        document.querySelectorAll('[data-pick-service]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!serviceSelect) return;
                serviceSelect.value = btn.getAttribute('data-pick-service') || '';
                updateSubtotal();
                serviceSelect.focus();
            });
        });

        updateSubtotal();
    });
</script>
@endpush
