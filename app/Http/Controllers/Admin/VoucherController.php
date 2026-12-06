<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $query = Voucher::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('discount_type')) {
            $query->where('discount_type', (string) $request->input('discount_type'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $vouchers = $query->latest()->paginate(15)->withQueryString();

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function create(): View
    {
        return view('admin.vouchers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $discountRules = ['required', 'numeric', 'min:0.01'];
        if ($request->input('discount_type') === Voucher::TYPE_PERCENTAGE) {
            $discountRules[] = 'max:100';
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', Rule::in([Voucher::TYPE_PERCENTAGE, Voucher::TYPE_FIXED])],
            'discount_value' => $discountRules,
            'min_transaction' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Voucher::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_transaction' => $validated['min_transaction'] ?? 0,
            'max_discount' => $validated['discount_type'] === Voucher::TYPE_PERCENTAGE
                ? ($validated['max_discount'] ?? null)
                : null,
            'quota' => $validated['quota'] ?? null,
            'used_count' => 0,
            'valid_from' => $validated['valid_from'],
            'valid_until' => $validated['valid_until'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher promo berhasil ditambahkan.');
    }

    public function edit(Voucher $voucher): View
    {
        return view('admin.vouchers.edit', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $discountRules = ['required', 'numeric', 'min:0.01'];
        if ($request->input('discount_type') === Voucher::TYPE_PERCENTAGE) {
            $discountRules[] = 'max:100';
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('vouchers', 'code')->ignore($voucher->id)],
            'name' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', Rule::in([Voucher::TYPE_PERCENTAGE, Voucher::TYPE_FIXED])],
            'discount_value' => $discountRules,
            'min_transaction' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:'.max(1, (int) $voucher->used_count)],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['required', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $voucher->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_transaction' => $validated['min_transaction'] ?? 0,
            'max_discount' => $validated['discount_type'] === Voucher::TYPE_PERCENTAGE
                ? ($validated['max_discount'] ?? null)
                : null,
            'quota' => $validated['quota'] ?? null,
            'valid_from' => $validated['valid_from'],
            'valid_until' => $validated['valid_until'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher promo berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->reservations()->exists()) {
            return back()->with('error', 'Voucher tidak dapat dihapus karena sudah pernah digunakan dalam reservasi.');
        }

        $voucher->delete();

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', 'Voucher promo berhasil dihapus.');
    }
}
