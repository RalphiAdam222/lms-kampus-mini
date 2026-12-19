<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Pengumpulan: {{ $assignment->title }}</h2>
    <p class="text-sm text-gray-600">{{ $course->class_name }} · tenggat {{ $assignment->deadline->format('d M Y H:i') }} · skor maks {{ $assignment->max_score }}</p></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        <form method="GET" class="flex gap-2"><input name="search" value="{{ request('search') }}" placeholder="Cari nama/NIM" class="rounded border-gray-300"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Cari</button></form>
        <div class="bg-white shadow rounded-lg overflow-x-auto"><table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr><th class="text-left p-3">Mahasiswa</th><th class="text-left p-3">Waktu Kumpul</th><th class="text-left p-3">Status</th><th class="text-left p-3">Jawaban</th><th class="text-left p-3">Nilai & Umpan Balik</th></tr></thead>
            <tbody>@foreach($submissions as $s)
                <tr class="border-t align-top">
                    <td class="p-3">{{ $s->student->name }}<br><span class="text-gray-500">{{ $s->student->nim }}</span></td>
                    <td class="p-3">{{ $s->submitted_at->format('d M Y H:i') }}</td>
                    <td class="p-3">{{ $s->score !== null ? 'Dinilai' : ($s->is_late ? 'Terlambat' : 'Terkumpul') }}</td>
                    <td class="p-3 max-w-xs"><p class="whitespace-pre-wrap">{{ $s->content }}</p>
                        @if($s->file_path)<a class="text-indigo-700 hover:underline" href="{{ route('courses.assignments.submission.download', [$course,$assignment,$s]) }}">Unduh {{ $s->file_name }}</a>@endif</td>
                    <td class="p-3">
                        <form method="POST" action="{{ route('courses.assignments.grade', [$course,$assignment,$s]) }}" class="flex gap-2">@csrf
                            <input type="number" step="0.01" name="score" value="{{ $s->score }}" min="0" max="{{ $assignment->max_score }}" required class="w-24 rounded border-gray-300">
                            <input name="feedback" value="{{ $s->feedback }}" placeholder="Umpan balik" class="rounded border-gray-300 flex-1">
                            <button class="px-3 py-2 bg-indigo-600 text-white rounded">Nilai</button>
                        </form>
                    </td>
                </tr>
            @endforeach</tbody></table></div>
        {{ $submissions->links() }}
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold mb-2">Belum Mengumpulkan ({{ $missing->count() }})</h3>
            <p class="text-sm text-gray-700">{{ $missing->map(fn ($s) => $s->name.' ('.$s->nim.')')->join(', ') ?: 'Semua sudah mengumpulkan.' }}</p>
        </div>
    </div></div>
</x-app-layout>
