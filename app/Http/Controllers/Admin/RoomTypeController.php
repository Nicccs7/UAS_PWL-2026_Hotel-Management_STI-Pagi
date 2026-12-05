<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoomTypeController extends Controller
{
    public function index(): View
    {
        $roomTypes = RoomType::query()
            ->with('facilities')
            ->withCount('rooms')
            ->orderBy('base_price')
            ->paginate(10);

        return view('admin.room-types.index', compact('roomTypes'));
    }

    public function create(): View
    {
        $facilities = Facility::query()->orderBy('name')->get();

        return view('admin.room-types.create', compact('facilities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('room-types', 'public')
            : null;

        $roomType = RoomType::create([
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'description' => $validated['description'],
            'base_price' => $validated['base_price'],
            'capacity' => $validated['capacity'],
            'image' => $imagePath,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $roomType->facilities()->sync($validated['facilities'] ?? []);

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar berhasil ditambahkan.');
    }

    public function edit(RoomType $roomType): View
    {
        $roomType->load('facilities');
        $facilities = Facility::query()->orderBy('name')->get();

        return view('admin.room-types.edit', compact('roomType', 'facilities'));
    }

    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $imagePath = $roomType->image;

        if ($request->hasFile('image')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }

            $imagePath = $request->file('image')->store('room-types', 'public');
        }

        $roomType->update([
            'name' => $validated['name'],
            'slug' => $roomType->name !== $validated['name']
                ? $this->generateUniqueSlug($validated['name'], $roomType->id)
                : $roomType->slug,
            'description' => $validated['description'],
            'base_price' => $validated['base_price'],
            'capacity' => $validated['capacity'],
            'image' => $imagePath,
            'is_active' => $request->boolean('is_active', false),
        ]);

        $roomType->facilities()->sync($validated['facilities'] ?? []);

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar berhasil diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        if ($roomType->rooms()->exists() || $roomType->reservations()->exists()) {
            return back()->with('error', 'Tipe kamar tidak dapat dihapus karena masih memiliki data kamar atau reservasi.');
        }

        if ($roomType->image && Storage::disk('public')->exists($roomType->image)) {
            Storage::disk('public')->delete($roomType->image);
        }

        $roomType->delete();

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar berhasil dihapus.');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (
            RoomType::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
