<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Kelola Pengguna</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        <div class="flex flex-wrap gap-3 items-center">
            <form method="GET" class="flex gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="Cari nama/email/NIM/NIDN" class="rounded border-gray-300">
                <select name="role" class="rounded border-gray-300">
                    <option value="">Semua peran</option>
                    @foreach(['admin','dosen','mahasiswa'] as $r)<option value="{{ $r }}" @selected(request('role')===$r)>{{ ucfirst($r) }}</option>@endforeach
                </select>
                <button class="px-4 py-2 bg-indigo-600 text-white rounded">Cari</button>
            </form>
            <a href="{{ route('admin.users.create') }}" class="px-4 py-2 bg-green-600 text-white rounded">+ Pengguna</a>
        </div>
        <div class="bg-white shadow rounded-lg overflow-x-auto"><table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr><th class="text-left p-3">Nama</th><th class="text-left p-3">Email</th><th class="text-left p-3">Peran</th><th class="text-left p-3">NIM/NIDN</th><th class="text-left p-3">Aktif</th><th class="p-3">Aksi</th></tr></thead>
            <tbody>@foreach($users as $u)
                <tr class="border-t"><td class="p-3">{{ $u->name }}</td><td class="p-3">{{ $u->email }}</td><td class="p-3">{{ ucfirst($u->role) }}</td>
                <td class="p-3">{{ $u->nim ?? $u->nidn ?? '-' }}</td><td class="p-3">{{ $u->is_active ? 'Ya' : 'Tidak' }}</td>
                <td class="p-3 text-right whitespace-nowrap">
                    <a class="text-indigo-700 hover:underline" href="{{ route('admin.users.edit', $u) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline ms-2">Hapus</button></form>
                </td></tr>
            @endforeach</tbody></table></div>
        {{ $users->links() }}
    </div></div>
</x-app-layout>
