<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Kelas</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @include('partials.flash')
        <div class="grid md:grid-cols-3 gap-4">
        @forelse($courses as $course)
            <a href="{{ route('courses.show', $course) }}" class="bg-white shadow rounded-lg p-6 hover:ring-2 ring-indigo-300 block">
                <div class="text-sm font-semibold text-indigo-700">{{ $course->code }} · {{ $course->class_name }}</div>
                <h3 class="text-lg font-semibold mt-1">{{ $course->name }}</h3>
                <p class="text-sm text-gray-600 mt-2">{{ $course->lecturer->name }}</p>
                <p class="text-sm text-gray-600">{{ $course->schedule_day }} {{ $course->schedule_time }} · {{ $course->room }}</p>
                <p class="text-sm text-gray-600">Semester {{ $course->semester }} · {{ $course->academic_year }}@isset($course->students_count) · {{ $course->students_count }} mahasiswa @endisset</p>
            </a>
        @empty
            <p class="text-gray-600">Belum ada kelas.</p>
        @endforelse
        </div>
    </div></div>
</x-app-layout>
