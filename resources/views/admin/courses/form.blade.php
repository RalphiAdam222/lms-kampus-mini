<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $course->exists ? 'Edit' : 'Tambah' }} Kelas</h2></x-slot>
    <div class="py-8"><div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        @include('partials.flash')
        <form method="POST" action="{{ $course->exists ? route('admin.courses.update', $course) : route('admin.courses.store') }}" class="bg-white shadow rounded-lg p-6 space-y-4">
            @csrf @if($course->exists) @method('PUT') @endif
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium">Kode</label><input name="code" value="{{ old('code',$course->code) }}" required class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Kelas</label><input name="class_name" value="{{ old('class_name',$course->class_name) }}" placeholder="IF-3A" required class="mt-1 w-full rounded border-gray-300"></div>
            </div>
            <div><label class="block text-sm font-medium">Nama Mata Kuliah</label><input name="name" value="{{ old('name',$course->name) }}" required class="mt-1 w-full rounded border-gray-300"></div>
            <div><label class="block text-sm font-medium">Dosen Pengampu</label>
                <select name="lecturer_id" class="mt-1 w-full rounded border-gray-300">@foreach($dosen as $d)<option value="{{ $d->id }}" @selected(old('lecturer_id',$course->lecturer_id)==$d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium">Semester</label><input type="number" name="semester" value="{{ old('semester',$course->semester) }}" required class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Tahun Akademik</label><input name="academic_year" value="{{ old('academic_year',$course->academic_year) }}" placeholder="2026/2027 Ganjil" required class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Hari</label><input name="schedule_day" value="{{ old('schedule_day',$course->schedule_day) }}" required class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Jam</label><input name="schedule_time" value="{{ old('schedule_time',$course->schedule_time) }}" placeholder="08:00-10:30" required class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Ruang</label><input name="room" value="{{ old('room',$course->room) }}" required class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">Kapasitas</label><input type="number" name="capacity" value="{{ old('capacity',$course->capacity) }}" required class="mt-1 w-full rounded border-gray-300"></div>
            </div>
            <div><label class="block text-sm font-medium">Deskripsi</label><textarea name="description" class="mt-1 w-full rounded border-gray-300">{{ old('description',$course->description) }}</textarea></div>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Simpan</button>
        </form>
    </div></div>
</x-app-layout>
