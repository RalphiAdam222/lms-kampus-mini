<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Peserta {{ $course->class_name }} — {{ $course->name }}</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        <p class="text-sm text-gray-700">Terdaftar: {{ $course->students()->count() }}/{{ $course->capacity }} mahasiswa · Dosen: {{ $course->lecturer->name }}</p>
        <div class="grid md:grid-cols-2 gap-4">
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="font-semibold mb-3">Mahasiswa Terdaftar</h3>
                <form method="GET" class="flex gap-2 mb-3"><input name="search" value="{{ request('search') }}" placeholder="Cari nama/NIM" class="rounded border-gray-300 flex-1"><button class="px-3 py-2 bg-indigo-600 text-white rounded">Cari</button></form>
                <ul class="divide-y text-sm">@foreach($enrolled as $s)
                    <li class="py-2 flex justify-between"><span>{{ $s->name }} <span class="text-gray-500">({{ $s->nim }})</span></span>
                    <form method="POST" action="{{ route('admin.courses.unenroll', [$course,$s]) }}" onsubmit="return confirm('Keluarkan dari kelas?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Keluarkan</button></form></li>
                @endforeach</ul>
                {{ $enrolled->links() }}
            </div>
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="font-semibold mb-3">Tambah Mahasiswa</h3>
                <form method="GET" class="flex gap-2 mb-3"><input name="candidate_search" value="{{ request('candidate_search') }}" placeholder="Cari nama/NIM" class="rounded border-gray-300 flex-1"><button class="px-3 py-2 bg-indigo-600 text-white rounded">Cari</button></form>
                <form method="POST" action="{{ route('admin.courses.enroll', $course) }}" class="flex gap-2">@csrf
                    <select name="user_id" required class="rounded border-gray-300 flex-1">
                        @foreach($candidates as $s)<option value="{{ $s->id }}">{{ $s->name }} ({{ $s->nim }})</option>@endforeach
                    </select>
                    <button class="px-4 py-2 bg-green-600 text-white rounded">Daftarkan</button>
                </form>
            </div>
        </div>
    </div></div>
</x-app-layout>
