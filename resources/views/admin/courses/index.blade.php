<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Kelola Kelas</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        <div class="flex gap-3">
            <form method="GET" class="flex gap-2"><input name="search" value="{{ request('search') }}" placeholder="Cari kelas" class="rounded border-gray-300"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Cari</button></form>
            <a href="{{ route('admin.courses.create') }}" class="px-4 py-2 bg-green-600 text-white rounded">+ Kelas</a>
        </div>
        <div class="bg-white shadow rounded-lg overflow-x-auto"><table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr><th class="text-left p-3">Kode</th><th class="text-left p-3">Mata Kuliah</th><th class="text-left p-3">Kelas</th><th class="text-left p-3">Dosen</th><th class="text-left p-3">Jadwal</th><th class="text-left p-3">Mahasiswa</th><th class="p-3">Aksi</th></tr></thead>
            <tbody>@foreach($courses as $c)
                <tr class="border-t"><td class="p-3">{{ $c->code }}</td><td class="p-3">{{ $c->name }}</td><td class="p-3">{{ $c->class_name }}</td>
                <td class="p-3">{{ $c->lecturer->name }}</td><td class="p-3">{{ $c->schedule_day }} {{ $c->schedule_time }} · {{ $c->room }}</td>
                <td class="p-3">{{ $c->students_count }}/{{ $c->capacity }}</td>
                <td class="p-3 text-right whitespace-nowrap">
                    <a class="text-indigo-700 hover:underline" href="{{ route('admin.courses.enrollments', $c) }}">Peserta</a>
                    <a class="text-indigo-700 hover:underline ms-2" href="{{ route('admin.courses.edit', $c) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.courses.destroy', $c) }}" class="inline" onsubmit="return confirm('Hapus kelas ini?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline ms-2">Hapus</button></form>
                </td></tr>
            @endforeach</tbody></table></div>
        {{ $courses->links() }}
        <form method="POST" action="{{ route('admin.announcements.store') }}" class="bg-white shadow rounded-lg p-6 space-y-3">
            @csrf <h3 class="font-semibold">Pengumuman Global</h3>
            <input name="title" placeholder="Judul" required class="w-full rounded border-gray-300">
            <textarea name="body" placeholder="Isi pengumuman" required class="w-full rounded border-gray-300"></textarea>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Terbitkan</button>
        </form>
    </div></div>
</x-app-layout>
