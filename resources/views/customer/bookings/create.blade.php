@extends('layouts.customer')

@section('title', 'Buat Reservasi Baru')
@section('page_title', 'Buat Reservasi')

@section('content')
    @php
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();
        $user = auth()->user();

        $selectedRoomTypeId = (string) old('room_type_id', $prefill['room_type_id'] ?? '');
        $defaultCheckIn = old('check_in_date', $prefill['check_in_date'] ?: $today);
        $defaultCheckOut = old('check_out_date', $prefill['check_out_date'] ?: $tomorrow);
        $defaultGuests = old('total_guests', $prefill['total_guests'] ?: 1);

        $roomTypePreviewData = $roomTypes->mapWithKeys(fn ($type) => [
            $type->id => [
                'name' => $type->name,
                'description' => $type->description,
                'price' => (float) $type->base_price,
                'capacity' => (int) $type->capacity,
                'operational_rooms' => (int) $type->operational_rooms_count,
                'image' => $type->imageUrl(),
                'facilities' => $type->facilities->pluck('name')->values()->all(),
            ],
        ]);
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Portal Tamu</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Buat Reservasi Kamar</h2>
        </div>
        <a href="{{ route('customer.bookings.index') }}"
           class="inline-flex items-center border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali ke Reservasi Saya
        </a>
    </div>

    @if ($roomTypes->isEmpty())
        <div class="border border-amber-300 bg-amber-50 p-6 text-sm text-amber-900">
            <p class="font-medium">Belum ada tipe kamar yang tersedia untuk dipesan saat ini.</p>
            <p class="mt-1 text-xs text-amber-800">
                Silakan hubungi resepsionis hotel atau coba kembali beberapa saat lagi.
            </p>
        </div>
    @else
        <form method="POST" action="{{ route('customer.bookings.store') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            @csrf

            {{-- Left Column: Booking Form --}}
            <div class="space-y-6 lg:col-span-8">
                {{-- Detail Menginap --}}
                <section class="border border-neutral-200 border-t-2 border-t-palatin bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Pilihan Kamar &amp; Jadwal</h3>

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
                                            @selected($selectedRoomTypeId === (string) $type->id)>
                                        {{ $type->name }} &mdash; Rp {{ number_format($type->base_price, 0, ',', '.') }}/malam (Maks. {{ $type->capacity }} tamu)
                                    </option>
                                @endforeach
                            </select>
                            @error('room_type_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                            {{-- Dynamic Room Type Preview --}}
                            <div id="room-preview" class="mt-3 hidden border border-neutral-200 bg-palatin-bg-light p-4">
                                <div class="flex flex-col gap-4 sm:flex-row">
                                    <img id="room-preview-img" src="" alt="" class="hidden h-24 w-full shrink-0 object-cover sm:w-36">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                                            <p id="room-preview-name" class="font-medium text-palatin-text-dark"></p>
                                            <p id="room-preview-meta" class="text-xs font-medium text-palatin-dark"></p>
                                        </div>
                                        <p id="room-preview-desc" class="mt-1 text-xs leading-relaxed text-neutral-600"></p>
                                        <div id="room-preview-facilities" class="mt-2.5 flex flex-wrap gap-1.5"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="check_in_date" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Tanggal Check-In <span class="text-rose-600">*</span>
                            </label>
                            <input id="check_in_date" name="check_in_date" type="date" min="{{ $today }}"
                                   value="{{ $defaultCheckIn }}" required
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('check_in_date') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            @error('check_in_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="check_out_date" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Tanggal Check-Out <span class="text-rose-600">*</span>
                            </label>
                            <input id="check_out_date" name="check_out_date" type="date" min="{{ $tomorrow }}"
                                   value="{{ $defaultCheckOut }}" required
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('check_out_date') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            @error('check_out_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="total_guests" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Jumlah Tamu <span class="text-rose-600">*</span>
                            </label>
                            <input id="total_guests" name="total_guests" type="number" min="1" max="20"
                                   value="{{ $defaultGuests }}" required
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('total_guests') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            <p id="capacity-hint" class="mt-1 text-[11px] text-neutral-500">Sesuaikan dengan kapasitas tipe kamar.</p>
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
                                      placeholder="Contoh: Kamar bebas asap rokok, lantai atas, extra bantal..."
                                      class="mt-1.5 block w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm focus:border-palatin focus:bg-white focus:outline-none">{{ old('special_requests') }}</textarea>
                            @error('special_requests') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                {{-- Data Tamu --}}
                <section class="border border-neutral-200 bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Data Tamu</h3>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Otomatis diisi dari akun Anda. Ubah jika diperlukan untuk keperluan check-in.
                    </p>

                    <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="customer_name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Nama Lengkap <span class="text-rose-600">*</span>
                            </label>
                            <input id="customer_name" name="customer_name" type="text"
                                   value="{{ old('customer_name', $user->name) }}" required
                                   placeholder="Nama sesuai KTP"
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            @error('customer_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="customer_phone" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                No. Telepon / WA <span class="text-rose-600">*</span>
                            </label>
                            <input id="customer_phone" name="customer_phone" type="tel"
                                   value="{{ old('customer_phone', $user->phone) }}" required
                                   placeholder="081234567890"
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_phone') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            @error('customer_phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="customer_email" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                Email <span class="text-rose-600">*</span>
                            </label>
                            <input id="customer_email" name="customer_email" type="email"
                                   value="{{ old('customer_email', $user->email) }}" required
                                   placeholder="tamu@email.com"
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_email') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            @error('customer_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="customer_id_number" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                                No. KTP / Paspor <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                            </label>
                            <input id="customer_id_number" name="customer_id_number" type="text"
                                   value="{{ old('customer_id_number') }}"
                                   placeholder="317xxxxxxxxxxxxx"
                                   class="mt-1.5 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none {{ $errors->has('customer_id_number') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}">
                            @error('customer_id_number') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                {{-- Optional Add-On Services --}}
                @if ($addonServices->isNotEmpty())
                    <section class="border border-neutral-200 bg-white p-6">
                        <h3 class="text-base font-medium text-palatin-text-dark">Layanan Tambahan (Add-On)</h3>
                        <p class="mt-0.5 text-xs text-neutral-500">
                            Tambahkan layanan ekstra seperti sarapan tambahan, antar-jemput, atau extra bed sejak awal pemesanan.
                        </p>

                        <div class="mt-4 divide-y divide-neutral-100">
                            @foreach ($addonServices as $service)
                                <div class="flex items-center justify-between gap-4 py-3">
                                    <div>
                                        <p class="text-sm font-medium text-palatin-text-dark">{{ $service->name }}</p>
                                        @if ($service->description)
                                            <p class="text-xs text-neutral-500">{{ $service->description }}</p>
                                        @endif
                                        <p class="mt-0.5 text-xs font-medium text-palatin-dark">
                                            Rp {{ number_format($service->price, 0, ',', '.') }} / {{ $service->unit }}
                                        </p>
                                    </div>
                                    <input type="number"
                                           name="addon_quantities[{{ $service->id }}]"
                                           value="{{ old('addon_quantities.'.$service->id, 0) }}"
                                           min="0"
                                           max="50"
                                           data-addon-qty
                                           data-addon-price="{{ (float) $service->price }}"
                                           class="w-20 shrink-0 border border-neutral-300 bg-palatin-bg-light px-2.5 py-1.5 text-center text-sm focus:border-palatin focus:bg-white focus:outline-none">
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>

            {{-- Right Column: Sticky Cost Summary --}}
            <div class="space-y-6 lg:col-span-4">
                <section class="sticky top-24 border border-neutral-200 border-t-2 border-t-palatin-bg-elevated bg-white p-6">
                    <h3 class="text-base font-medium text-palatin-text-dark">Ringkasan Biaya</h3>

                    <dl class="mt-4 space-y-2.5 border-b border-neutral-200 pb-4 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-neutral-500">Durasi Menginap</dt>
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

                    <ul class="mt-4 space-y-1.5 text-[11px] text-neutral-500">
                        <li>&bull; Diskon voucher dihitung otomatis saat reservasi dibuat.</li>
                        <li>&bull; Setelah reservasi tersimpan, Anda dapat mengunggah bukti transfer DP atau pelunasan di halaman detail.</li>
                        <li>&bull; Check-in mulai pukul 14:00 &middot; Check-out maksimal pukul 12:00.</li>
                    </ul>

                    <button type="submit"
                            class="mt-6 w-full bg-palatin-button-light px-5 py-3 text-sm font-medium tracking-wide text-white transition hover:bg-palatin-button-dark">
                        Buat Reservasi Sekarang
                    </button>
                </section>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const roomData = @json($roomTypePreviewData);
        const roomSelect = document.getElementById('room_type_id');
        const checkIn = document.getElementById('check_in_date');
        const checkOut = document.getElementById('check_out_date');
        const guestsInput = document.getElementById('total_guests');
        const capacityHint = document.getElementById('capacity-hint');
        const addonInputs = document.querySelectorAll('[data-addon-qty]');

        const previewBox = document.getElementById('room-preview');
        const previewImg = document.getElementById('room-preview-img');
        const previewName = document.getElementById('room-preview-name');
        const previewMeta = document.getElementById('room-preview-meta');
        const previewDesc = document.getElementById('room-preview-desc');
        const previewFacilities = document.getElementById('room-preview-facilities');

        const nightsEl = document.getElementById('summary-nights');
        const roomEl = document.getElementById('summary-room');
        const addonEl = document.getElementById('summary-addon');
        const totalEl = document.getElementById('summary-total');

        if (!roomSelect || !checkIn || !checkOut) return;

        const formatRp = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));

        const updatePreview = () => {
            const selected = roomData[roomSelect.value];
            if (!selected) {
                previewBox?.classList.add('hidden');
                if (capacityHint) capacityHint.textContent = 'Sesuaikan dengan kapasitas tipe kamar.';
                return;
            }

            previewBox?.classList.remove('hidden');
            if (previewName) previewName.textContent = selected.name;
            if (previewMeta) previewMeta.textContent = `Maks. ${selected.capacity} tamu · ${selected.operational_rooms} unit operasional`;
            if (previewDesc) previewDesc.textContent = selected.description || '';

            if (previewImg) {
                if (selected.image) {
                    previewImg.src = selected.image;
                    previewImg.alt = selected.name;
                    previewImg.classList.remove('hidden');
                } else {
                    previewImg.classList.add('hidden');
                }
            }

            if (previewFacilities) {
                previewFacilities.innerHTML = '';
                (selected.facilities || []).forEach((name) => {
                    const badge = document.createElement('span');
                    badge.className = 'border border-neutral-300 bg-white px-2 py-0.5 text-[11px] text-neutral-600';
                    badge.textContent = name;
                    previewFacilities.appendChild(badge);
                });
            }

            if (guestsInput) {
                guestsInput.max = String(selected.capacity);
            }
            if (capacityHint) {
                capacityHint.textContent = `Kapasitas maksimal untuk ${selected.name} adalah ${selected.capacity} tamu.`;
            }
        };

        const recalculate = () => {
            const selectedOption = roomSelect.options[roomSelect.selectedIndex];
            const roomPrice = parseFloat(selectedOption?.dataset?.price || '0') || 0;

            const d1 = new Date(checkIn.value);
            const d2 = new Date(checkOut.value);
            let nights = 1;
            if (!isNaN(d1.getTime()) && !isNaN(d2.getTime()) && d2 > d1) {
                nights = Math.max(1, Math.round((d2 - d1) / (1000 * 60 * 60 * 24)));
            }

            const roomSubtotal = roomPrice * nights;
            let addonSubtotal = 0;
            addonInputs.forEach((input) => {
                const qty = Math.max(0, parseInt(input.value || '0', 10) || 0);
                const price = parseFloat(input.dataset.addonPrice || '0') || 0;
                addonSubtotal += qty * price;
            });

            if (nightsEl) nightsEl.textContent = `${nights} malam`;
            if (roomEl) roomEl.textContent = formatRp(roomSubtotal);
            if (addonEl) addonEl.textContent = formatRp(addonSubtotal);
            if (totalEl) totalEl.textContent = formatRp(roomSubtotal + addonSubtotal);
        };

        checkIn.addEventListener('change', () => {
            if (!checkIn.value) return;
            const nextDay = new Date(checkIn.value);
            nextDay.setDate(nextDay.getDate() + 1);
            const minOut = nextDay.toISOString().split('T')[0];
            checkOut.min = minOut;
            if (!checkOut.value || checkOut.value <= checkIn.value) {
                checkOut.value = minOut;
            }
            recalculate();
        });

        roomSelect.addEventListener('change', () => {
            updatePreview();
            recalculate();
        });
        checkOut.addEventListener('change', recalculate);
        addonInputs.forEach((input) => input.addEventListener('input', recalculate));

        updatePreview();
        recalculate();
    });
</script>
@endpush
