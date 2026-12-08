@extends('layouts.admin')

@section('title', 'Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
    @php
        $roleMeta = [
            'admin' => ['label' => 'Admin', 'class' => 'border-palatin/50 bg-palatin/15 text-palatin-dark'],
            'receptionist' => ['label' => 'Resepsionis', 'class' => 'border-sky-300 bg-sky-50 text-sky-800'],
            'customer' => ['label' => 'Customer', 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'],
        ];
    @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-palatin-dark">Sistem &amp; Akses</p>
            <h2 class="mt-1 text-2xl font-light text-palatin-text-dark">Daftar Pengguna</h2>
        </div>

        <a href="{{ route('admin.users.create') }}"
           class="inline-flex items-center justify-center gap-2 bg-palatin-button-light px-5 py-2.5 text-sm font-medium text-white transition hover:bg-palatin-button-dark">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span>Tambah Pengguna</span>
        </a>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-6 grid grid-cols-1 gap-3 border border-neutral-200 bg-white p-4 sm:grid-cols-12">
        <div class="sm:col-span-6">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Cari nama, email, atau nomor telepon..."
                class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark placeholder:text-neutral-400 focus:border-palatin focus:bg-white focus:outline-none"
            >
        </div>
        <div class="sm:col-span-3">
            <select name="role" class="w-full border border-neutral-300 bg-palatin-bg-light px-3.5 py-2 text-sm text-palatin-text-dark focus:border-palatin focus:bg-white focus:outline-none">
                <option value="">Semua Role</option>
                @foreach ($roleMeta as $key => $meta)
                    <option value="{{ $key }}" @selected(request('role') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 sm:col-span-3">
            <button type="submit" class="flex-1 bg-palatin-bg-elevated px-4 py-2 text-sm font-medium text-white transition hover:bg-palatin-button-light">
                Filter
            </button>
            @if (request()->hasAny(['search', 'role']))
                <a href="{{ route('admin.users.index') }}" class="border border-neutral-300 px-3.5 py-2 text-sm text-neutral-600 transition hover:text-palatin-text-dark">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="border border-neutral-200 bg-white">
        @if ($users->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                    <thead class="bg-palatin-bg-light text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-6 py-3.5">Nama</th>
                            <th class="px-6 py-3.5">Email</th>
                            <th class="px-6 py-3.5">Telepon</th>
                            <th class="px-6 py-3.5">Role</th>
                            <th class="px-6 py-3.5">Terdaftar</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($users as $user)
                            @php
                                $meta = $roleMeta[$user->role] ?? ['label' => ucfirst($user->role), 'class' => 'border-neutral-300 bg-neutral-100 text-neutral-700'];
                                $isSelf = $user->id === auth()->id();
                            @endphp
                            <tr class="hover:bg-palatin-bg-light/70">
                                <td class="px-6 py-4 font-medium text-palatin-text-dark">
                                    <span>{{ $user->name }}</span>
                                    @if ($isSelf)
                                        <span class="ml-1.5 text-[10px] font-semibold uppercase tracking-wider text-palatin-dark">(Anda)</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-neutral-600">{{ $user->email }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-neutral-600">{{ $user->phone ?: '-' }}</td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-block border px-2.5 py-0.5 text-xs font-medium {{ $meta['class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-neutral-500">
                                    {{ $user->created_at?->format('d M Y') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}"
                                           class="border border-neutral-300 px-3 py-1.5 text-xs font-medium text-palatin-text-dark transition hover:border-palatin hover:text-palatin-dark">
                                            Edit
                                        </a>
                                        @unless ($isSelf)
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                  onsubmit="return confirm('Hapus pengguna {{ addslashes($user->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-600 hover:text-white">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-neutral-200 px-6 py-4">
                    {{ $users->links() }}
                </div>
            @endif
        @else
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-neutral-700">Tidak ada pengguna ditemukan</p>
                <p class="mt-1 text-xs text-neutral-500">Coba ubah filter pencarian atau tambahkan pengguna baru.</p>
            </div>
        @endif
    </div>
@endsection
