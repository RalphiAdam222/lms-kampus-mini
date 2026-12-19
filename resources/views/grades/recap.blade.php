<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Rekap Nilai — {{ $course->class_name }} {{ $course->name }}</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <a href="{{ route('courses.grades.export', $course) }}" class="px-4 py-2 bg-gray-700 text-white rounded inline-block">Unduh CSV</a>
        <div class="bg-white shadow rounded-lg overflow-x-auto"><table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr>@foreach($headers as $h)<th class="text-left p-3 whitespace-nowrap">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>@foreach($rows as $row)
                <tr class="border-t">@foreach($row as $cell)<td class="p-3 whitespace-nowrap">{{ $cell ?? '-' }}</td>@endforeach</tr>
            @endforeach</tbody></table></div>
    </div></div>
</x-app-layout>
