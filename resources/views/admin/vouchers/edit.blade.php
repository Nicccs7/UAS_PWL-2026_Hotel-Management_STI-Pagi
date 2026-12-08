@extends('layouts.admin')

@section('title', 'Edit Voucher')
@section('page_title', 'Edit Voucher Promo')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Promosi &amp; Diskon</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Edit Voucher: {{ $voucher->code }}</h2>
        </div>
        <a href="{{ route('admin.vouchers.index') }}"
           class="border border-neutral-300 bg-white px-4 py-2 text-sm text-neutral-700 transition hover:border-palatin hover:text-palatin-text-dark">
            &larr; Kembali
        </a>
    </div>

    <div class="max-w-3xl border border-neutral-200 border-t-2 border-t-palatin bg-white p-6 sm:p-8">
        <form method="POST" action="{{ route('admin.vouchers.update', $voucher) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Kode Voucher <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code', $voucher->code) }}"
                        required
                        maxlength="40"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 font-mono text-sm uppercase text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('code') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('code')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Nama Promo <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $voucher->name) }}"
                        required
                        maxlength="255"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('name') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div>
                    <label for="discount_type" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Tipe Diskon <span class="text-rose-600">*</span>
                    </label>
                    <select
                        id="discount_type"
                        name="discount_type"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('discount_type') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                        <option value="percentage" @selected(old('discount_type', $voucher->discount_type) === 'percentage')>Persentase (%)</option>
                        <option value="fixed" @selected(old('discount_type', $voucher->discount_type) === 'fixed')>Nominal Tetap (Rp)</option>
                    </select>
                    @error('discount_type')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="discount_value" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Nilai Diskon <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="discount_value"
                        name="discount_value"
                        type="number"
                        step="any"
                        min="0.01"
                        value="{{ old('discount_value', (float) $voucher->discount_value) }}"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('discount_value') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('discount_value')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div id="max-discount-wrapper">
                    <label for="max_discount" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Maks. Diskon (Rp) <span class="font-normal normal-case text-neutral-400">(opsional)</span>
                    </label>
                    <input
                        id="max_discount"
                        name="max_discount"
                        type="number"
                        step="1000"
                        min="0"
                        value="{{ old('max_discount', $voucher->max_discount !== null ? (int) $voucher->max_discount : '') }}"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('max_discount') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('max_discount')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="min_transaction" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Minimal Transaksi (Rp)
                    </label>
                    <input
                        id="min_transaction"
                        name="min_transaction"
                        type="number"
                        step="1000"
                        min="0"
                        value="{{ old('min_transaction', (int) $voucher->min_transaction) }}"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('min_transaction') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('min_transaction')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="quota" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Kuota Pemakaian <span class="font-normal normal-case text-neutral-400">(sudah terpakai: {{ $voucher->used_count }})</span>
                    </label>
                    <input
                        id="quota"
                        name="quota"
                        type="number"
                        min="{{ max(1, (int) $voucher->used_count) }}"
                        value="{{ old('quota', $voucher->quota) }}"
                        placeholder="Kosongkan jika tanpa batas"
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('quota') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('quota')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="valid_from" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Berlaku Dari <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="valid_from"
                        name="valid_from"
                        type="date"
                        value="{{ old('valid_from', $voucher->valid_from?->toDateString()) }}"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('valid_from') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('valid_from')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="valid_until" class="block text-xs font-semibold uppercase tracking-wider text-neutral-600">
                        Berlaku Sampai <span class="text-rose-600">*</span>
                    </label>
                    <input
                        id="valid_until"
                        name="valid_until"
                        type="date"
                        value="{{ old('valid_until', $voucher->valid_until?->toDateString()) }}"
                        required
                        class="mt-2 block w-full border bg-palatin-bg-light px-3.5 py-2.5 text-sm text-palatin-text-dark focus:bg-white focus:outline-none {{ $errors->has('valid_until') ? 'border-rose-400' : 'border-neutral-300 focus:border-palatin' }}"
                    >
                    @error('valid_until')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-palatin-text-dark">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active)) class="h-4 w-4 accent-palatin">
                    <span>Aktifkan voucher ini</span>
                </label>
            </div>

            <div class="flex items-center gap-3 border-t border-neutral-100 pt-5">
                <button type="submit" class="bg-palatin-button-light px-6 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.vouchers.index') }}" class="border border-neutral-300 px-5 py-2.5 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const typeSelect = document.getElementById('discount_type');
        const maxWrapper = document.getElementById('max-discount-wrapper');
        const toggleMax = () => {
            if (!typeSelect || !maxWrapper) return;
            maxWrapper.classList.toggle('hidden', typeSelect.value !== 'percentage');
        };
        toggleMax();
        typeSelect?.addEventListener('change', toggleMax);
    });
</script>
@endpush
