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
    public function index(Request $request): View
    {
        $query = RoomType::query()
            ->with('facilities')
            ->withCount('rooms');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $roomTypes = $query->orderBy('base_price')->paginate(12)->withQueryString();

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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('room-types', 'public');
        }

        $roomType = RoomType::create([
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'description' => $validated['description'],
            'base_price' => $validated['base_price'],
            'capacity' => $validated['capacity'],
            'image' => $imagePath,
            'is_active' => $request->boolean('is_active'),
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ]);

        $imagePath = $roomType->image;

        if ($request->boolean('remove_image') && $imagePath) {
            $this->deleteStoredImage($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath) {
                $this->deleteStoredImage($imagePath);
            }
            $imagePath = $request->file('image')->store('room-types', 'public');
        }

        $slug = $roomType->slug;
        if ($roomType->name !== $validated['name']) {
            $slug = $this->generateUniqueSlug($validated['name'], $roomType->id);
        }

        $roomType->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'],
            'base_price' => $validated['base_price'],
            'capacity' => $validated['capacity'],
            'image' => $imagePath,
            'is_active' => $request->boolean('is_active'),
        ]);

        $roomType->facilities()->sync($validated['facilities'] ?? []);

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar berhasil diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        if ($roomType->rooms()->exists()) {
            return back()->with('error', 'Tipe kamar tidak dapat dihapus karena masih memiliki unit kamar terdaftar.');
        }

        if ($roomType->reservations()->exists()) {
            return back()->with('error', 'Tipe kamar tidak dapat dihapus karena sudah terhubung dengan data reservasi.');
        }

        if ($roomType->image) {
            $this->deleteStoredImage($roomType->image);
        }

        $roomType->delete();

        return redirect()
            ->route('admin.room-types.index')
            ->with('success', 'Tipe kamar berhasil dihapus.');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'room-type';
        $slug = $baseSlug;
        $counter = 2;

        while (
            RoomType::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function deleteStoredImage(string $path): void
    {
        if (! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://') && ! str_starts_with($path, '/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
