@extends('layouts.admin')

@section('title', 'Fasilitas')
@section('page_title', 'Fasilitas Kamar')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#b5705a]">Master Data</p>
            <h2 class="mt-1 text-2xl font-light text-[#141416]">Daftar Fasilitas</h2>
        </div>

        <a href="{{ route('admin.facilities.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-[#cb8670] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-[#b5705a]">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span>Tambah Fasilitas</span>
        </a>
    </div>

    {{-- Search Bar --}}
    <form method="GET" action="{{ route('admin.facilities.index') }}" class="mb-6 flex flex-col gap-3 border border-neutral-200 bg-white p-4 sm:flex-row sm:items-center">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Cari nama fasilitas..."
            class="flex-1 border border-neutral-300 bg-[#faf8f5] px-3.5 py-2 text-sm text-[#141416] placeholder:text-neutral-400 focus:border-[#cb8670] focus:bg-white focus:outline-none"
        >
        <div class="flex items-center gap-2">
            <button type="submit" class="bg-[#141416] px-5 py-2 text-sm font-medium text-white transition hover:bg-[#cb8670]">
                Cari
            </button>
            @if (request()->filled('search'))
                <a href="{{ route('admin.facilities.index') }}" class="border border-neutral-300 px-4 py-2 text-sm text-neutral-600 transition hover:border-neutral-400 hover:text-[#141416]">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($facilities->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-[#faf8f5] text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Nama Fasilitas</th>
                            <th class="px-6 py-3.5">Kode / Ikon</th>
                            <th class="px-6 py-3.5">Digunakan di Tipe Kamar</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($facilities as $facility)
                            <tr class="hover:bg-[#faf8f5]/70">
                                <td class="px-6 py-4 font-medium text-[#141416]">
                                    {{ $facility->name }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-neutral-500">
                                    {{ $facility->icon ?: '-' }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="border border-[#cb8670]/40 bg-[#cb8670]/10 px-2.5 py-0.5 text-xs font-medium text-[#9c5b46]">
                                        {{ $facility->room_types_count }} tipe kamar
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.facilities.edit', $facility) }}"
                                           class="border border-neutral-300 px-3 py-1.5 text-xs font-medium text-[#141416] transition hover:border-[#cb8670] hover:text-[#b5705a]">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.facilities.destroy', $facility) }}"
                                              onsubmit="return confirm('Hapus fasilitas {{ addslashes($facility->name) }}?');">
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

            @if ($facilities->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $facilities->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Belum ada data fasilitas</p>
                <p class="mt-1 text-xs text-neutral-500">Tambahkan fasilitas seperti Wi-Fi, AC, Smart TV, atau Sarapan agar dapat dipilih pada tipe kamar.</p>
            </div>
        @endif
    </div>
@endsection
