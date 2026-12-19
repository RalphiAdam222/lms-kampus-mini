<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Hasil Quiz: {{ $quiz->title }}</h2>
    <p class="text-sm text-gray-600">{{ $course->class_name }} · kebijakan hasil: {{ $quiz->show_results }}@if($quiz->results_released_at) · dirilis {{ $quiz->results_released_at->format('d M Y H:i') }}@endif</p></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        <div class="grid md:grid-cols-5 gap-4">
            <div class="bg-white shadow rounded-lg p-4"><div class="text-2xl font-bold">{{ $stats['attempts'] }}</div><div class="text-sm text-gray-600">Percobaan</div></div>
            <div class="bg-white shadow rounded-lg p-4"><div class="text-2xl font-bold">{{ $stats['average'] ?? '-' }}%</div><div class="text-sm text-gray-600">Rata-rata</div></div>
            <div class="bg-white shadow rounded-lg p-4"><div class="text-2xl font-bold">{{ $stats['highest'] ?? '-' }}%</div><div class="text-sm text-gray-600">Tertinggi</div></div>
            <div class="bg-white shadow rounded-lg p-4"><div class="text-2xl font-bold">{{ $stats['lowest'] ?? '-' }}%</div><div class="text-sm text-gray-600">Terendah</div></div>
            <div class="bg-white shadow rounded-lg p-4"><div class="text-2xl font-bold">{{ $stats['pass_rate'] ?? '-' }}%</div><div class="text-sm text-gray-600">Tingkat kelulusan</div></div>
        </div>
        <div class="flex gap-3 flex-wrap">
            <a href="{{ route('courses.quizzes.export', [$course,$quiz]) }}" class="px-4 py-2 bg-gray-700 text-white rounded">Unduh CSV Hasil Quiz</a>
            @if($quiz->show_results === 'manual' && !$quiz->results_released_at)
                <form method="POST" action="{{ route('courses.quizzes.release', [$course,$quiz]) }}">@csrf<button class="px-4 py-2 bg-green-600 text-white rounded">Rilis Hasil ke Mahasiswa</button></form>
            @endif
            <form method="GET" class="flex gap-2"><input name="search" value="{{ request('search') }}" placeholder="Cari nama/NIM" class="rounded border-gray-300"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Cari</button></form>
        </div>
        <div class="bg-white shadow rounded-lg overflow-x-auto"><table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr><th class="text-left p-3">Mahasiswa</th><th class="text-left p-3">Percobaan</th><th class="text-left p-3">Mulai</th><th class="text-left p-3">Kumpul</th><th class="text-left p-3">Status</th><th class="text-left p-3">Skor</th><th class="p-3">Aksi</th></tr></thead>
            <tbody>@foreach($attempts as $a)
                <tr class="border-t align-top">
                    <td class="p-3">{{ $a->student->name }}<br><span class="text-gray-500">{{ $a->student->nim }}</span></td>
                    <td class="p-3">{{ $a->attempt_number }}</td>
                    <td class="p-3">{{ $a->started_at->format('d M Y H:i') }}</td>
                    <td class="p-3">{{ $a->submitted_at?->format('d M Y H:i') ?? '-' }}</td>
                    <td class="p-3">{{ $a->status }}</td>
                    <td class="p-3">@if($a->total_score !== null){{ $a->total_score }}/{{ $a->max_score }} ({{ $a->percentage() }}%)@else-@endif</td>
                    <td class="p-3 text-right"><a class="text-indigo-700 hover:underline" href="{{ route('courses.quizzes.attempts.result', [$course,$quiz,$a]) }}">Detail</a></td>
                </tr>
                @php $essays = $a->answers()->with('question')->whereHas('question', fn ($q) => $q->where('type','essay'))->get(); @endphp
                @if($essays->count() && in_array($a->status, ['pending_essay','graded']))
                <tr class="border-t bg-amber-50"><td colspan="7" class="p-4">
                    <form method="POST" action="{{ route('courses.quizzes.attempts.grade-essay', [$course,$quiz,$a]) }}" class="space-y-3">@csrf
                        <div class="font-medium text-sm">Penilaian Essay — {{ $a->student->name }}</div>
                        @foreach($essays as $ans)
                            <div>
                                <p class="text-sm"><strong>{{ $ans->question->question }}</strong> (maks {{ $ans->question->points }} poin)</p>
                                <div class="whitespace-pre-wrap border rounded p-3 bg-white text-sm">{{ $ans->answer['value'] ?? '-' }}</div>
                                <div class="flex gap-2 mt-1">
                                    <input type="number" step="0.01" name="scores[{{ $ans->id }}]" value="{{ $ans->score }}" min="0" max="{{ $ans->question->points }}" required class="w-28 rounded border-gray-300" placeholder="Skor">
                                    <input name="feedbacks[{{ $ans->id }}]" value="{{ $ans->feedback }}" placeholder="Umpan balik" class="flex-1 rounded border-gray-300">
                                </div>
                            </div>
                        @endforeach
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Simpan Nilai Essay</button>
                    </form>
                </td></tr>
                @endif
            @endforeach</tbody></table></div>
        {{ $attempts->links() }}
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold mb-3">Analisis per Soal</h3>
            <ul class="text-sm space-y-1">@foreach($questionStats as $qs)
                <li>[{{ $qs['question']->typeLabel() }}] {{ $qs['question']->question }} — dijawab {{ $qs['answered'] }}x · rata-rata capaian {{ $qs['avg_ratio'] ?? '-' }}%</li>
            @endforeach</ul>
        </div>
    </div></div>
</x-app-layout>
