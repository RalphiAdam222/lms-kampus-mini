<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Hasil Quiz: {{ $quiz->title }}</h2>
    <p class="text-sm text-gray-600">{{ $course->class_name }} · percobaan {{ $attempt->attempt_number }} · status {{ $attempt->status }}</p></x-slot>
    <div class="py-8"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        @if(!$visible)
            <div class="bg-white shadow rounded-lg p-6">
                <p>Jawaban Anda sudah terkumpul. Hasil belum dapat ditampilkan sesuai kebijakan quiz
                ({{ $quiz->show_results === 'after_close' ? 'ditampilkan setelah quiz ditutup pada '.$quiz->closes_at->format('d M Y H:i') : 'menunggu rilis manual dari dosen' }}).</p>
                @if($attempt->status === 'pending_essay')<p class="mt-2 text-sm text-gray-700">Sebagian soal essay masih menunggu penilaian dosen.</p>@endif
            </div>
        @else
            <div class="bg-white shadow rounded-lg p-6">
                <div class="text-3xl font-bold">{{ $attempt->total_score }}/{{ $attempt->max_score }} <span class="text-lg">({{ $attempt->percentage() }}%)</span></div>
                <p class="text-sm text-gray-700 mt-1">Skor otomatis: {{ $attempt->auto_score }} · skor essay: {{ $attempt->manual_score }}
                @if($attempt->status === 'pending_essay') · <strong>Essay masih menunggu penilaian dosen, total belum final.</strong>
                @elseif($attempt->passed !== null) · <strong class="{{ $attempt->passed ? 'text-green-700' : 'text-red-700' }}">{{ $attempt->passed ? 'LULUS' : 'BELUM LULUS' }}</strong> (ambang {{ $quiz->passing_score }}%) @endif</p>
            </div>
            @foreach($questions as $i => $question)
                @php $ans = $answers->get($question->id); $val = $ans?->answer['value'] ?? null; $cfg = $question->config ?? []; @endphp
                <section class="bg-white shadow rounded-lg p-6">
                    <h3 class="font-semibold">{{ $i+1 }}. [{{ $question->typeLabel() }}] {{ $question->question }}</h3>
                    <p class="text-sm mt-1">Skor: <strong>{{ $ans?->score ?? 'menunggu penilaian' }}/{{ $question->points }}</strong></p>
                    <div class="text-sm mt-2 space-y-1">
                    @if(in_array($question->type, ['multiple_choice','multiple_response']))
                        @foreach($question->options as $opt)
                            <div>{{ in_array($opt->id, array_map('intval',(array)$val)) ? '☑' : '☐' }} {{ $opt->text }} @if($opt->is_correct)<strong class="text-green-700">(jawaban benar)</strong>@endif</div>
                        @endforeach
                    @elseif($question->type === 'true_false')
                        <div>Jawaban Anda: {{ (string)$val === '1' ? 'Benar' : ((string)$val === '0' ? 'Salah' : '-') }} · Kunci: {{ ($cfg['correct'] ?? false) ? 'Benar' : 'Salah' }}</div>
                    @elseif($question->type === 'short_answer')
                        <div>Jawaban Anda: {{ $val ?? '-' }} · Kunci: {{ implode(' / ', $cfg['accepted'] ?? []) }}</div>
                    @elseif($question->type === 'numeric')
                        <div>Jawaban Anda: {{ $val ?? '-' }} · Kunci: {{ $cfg['answer'] ?? '' }} ± {{ $cfg['tolerance'] ?? 0 }}</div>
                    @elseif($question->type === 'matching')
                        @foreach(($cfg['pairs'] ?? []) as $pi => $pair)
                            <div>{{ $pair['left'] }} ↔ jawaban Anda: {{ $val[$pi] ?? '-' }} · kunci: {{ $pair['right'] }}</div>
                        @endforeach
                    @elseif($question->type === 'ordering')
                        <div>Urutan Anda: {{ is_array($val) ? implode(' → ', $val) : '-' }}</div>
                        <div>Kunci: {{ implode(' → ', $cfg['items'] ?? []) }}</div>
                    @elseif($question->type === 'essay')
                        <div class="whitespace-pre-wrap border rounded p-3 bg-gray-50">{{ is_string($val) ? $val : '-' }}</div>
                        @if($ans?->feedback)<div>Umpan balik dosen: {{ $ans->feedback }}</div>@endif
                    @endif
                    @if($question->explanation)<p class="text-gray-700"><em>Penjelasan:</em> {{ $question->explanation }}</p>@endif
                    </div>
                </section>
            @endforeach
        @endif
        <a href="{{ route('courses.show', $course) }}" class="text-indigo-700 hover:underline">← Kembali ke kelas</a>
    </div></div>
</x-app-layout>
