<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Atur Quiz: {{ $quiz->title }}</h2>
    <p class="text-sm text-gray-600">{{ $course->class_name }} · total {{ $quiz->questions->sum('points') }} poin · {{ $quiz->questions->count() }} soal</p></x-slot>
    <div class="py-8"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @include('partials.flash')
        <form method="POST" action="{{ route('courses.quizzes.update', [$course,$quiz]) }}" class="bg-white shadow rounded-lg p-6 grid md:grid-cols-2 gap-3">@csrf @method('PUT')
            <input name="title" value="{{ $quiz->title }}" required class="rounded border-gray-300">
            <input name="description" value="{{ $quiz->description }}" placeholder="Instruksi" class="rounded border-gray-300">
            <label class="text-sm">Dibuka <input type="datetime-local" name="opens_at" value="{{ $quiz->opens_at->format('Y-m-d\TH:i') }}" required class="w-full rounded border-gray-300"></label>
            <label class="text-sm">Ditutup <input type="datetime-local" name="closes_at" value="{{ $quiz->closes_at->format('Y-m-d\TH:i') }}" required class="w-full rounded border-gray-300"></label>
            <label class="text-sm">Durasi (menit) <input type="number" name="duration_minutes" value="{{ $quiz->duration_minutes }}" required class="w-full rounded border-gray-300"></label>
            <label class="text-sm">Maks percobaan <input type="number" name="max_attempts" value="{{ $quiz->max_attempts }}" required class="w-full rounded border-gray-300"></label>
            <label class="text-sm">Nilai lulus (%) <input type="number" step="0.01" name="passing_score" value="{{ $quiz->passing_score }}" required class="w-full rounded border-gray-300"></label>
            <label class="text-sm">Tampilkan hasil
                <select name="show_results" class="w-full rounded border-gray-300">
                    <option value="immediate" @selected($quiz->show_results==='immediate')>Langsung setelah kumpul</option>
                    <option value="after_close" @selected($quiz->show_results==='after_close')>Setelah quiz ditutup</option>
                    <option value="manual" @selected($quiz->show_results==='manual')>Rilis manual oleh dosen</option>
                </select></label>
            <label class="text-sm">Status
                <select name="status" class="w-full rounded border-gray-300">
                    <option value="draft" @selected($quiz->status==='draft')>Draft</option>
                    <option value="published" @selected($quiz->status==='published')>Terbit</option>
                </select></label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_questions" value="1" @checked($quiz->shuffle_questions) class="rounded"> Acak urutan soal untuk setiap mahasiswa (nomor soal berbeda-beda tiap mahasiswa)</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_options" value="1" @checked($quiz->shuffle_options) class="rounded"> Acak urutan opsi jawaban untuk setiap mahasiswa</label>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Simpan Pengaturan</button>
        </form>

        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Daftar Soal</h3>
            <ol class="space-y-4">
            @forelse($quiz->questions as $question)
                <li class="border rounded p-4">
                    <div class="flex justify-between flex-wrap gap-2">
                        <span><strong>{{ $loop->iteration }}. [{{ $question->typeLabel() }}]</strong> {{ $question->question }} <span class="text-sm text-gray-600">({{ $question->points }} poin)</span></span>
                        <span class="flex gap-2 text-sm">
                            <form method="POST" action="{{ route('courses.quizzes.questions.move', [$course,$quiz,$question]) }}">@csrf<input type="hidden" name="direction" value="up"><button class="text-indigo-700 hover:underline">↑</button></form>
                            <form method="POST" action="{{ route('courses.quizzes.questions.move', [$course,$quiz,$question]) }}">@csrf<input type="hidden" name="direction" value="down"><button class="text-indigo-700 hover:underline">↓</button></form>
                            <form method="POST" action="{{ route('courses.quizzes.questions.destroy', [$course,$quiz,$question]) }}" onsubmit="return confirm('Hapus soal?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Hapus</button></form>
                        </span>
                    </div>
                    @if($question->options->count())
                        <ul class="text-sm mt-1 ms-5 list-disc">@foreach($question->options as $opt)<li>{{ $opt->text }} @if($opt->is_correct)<strong class="text-green-700">(benar)</strong>@endif</li>@endforeach</ul>
                    @endif
                    @if($question->config)<p class="text-xs text-gray-600 mt-1">Kunci: {{ json_encode($question->config, JSON_UNESCAPED_UNICODE) }}</p>@endif
                    <details class="mt-2"><summary class="text-sm text-indigo-700 cursor-pointer">Edit soal</summary>
                        <div class="mt-3">@include('quizzes._question_form', ['question' => $question, 'formId' => 'qform-'.$question->id])</div>
                    </details>
                </li>
            @empty<li class="text-gray-500">Belum ada soal. Tambahkan di bawah.</li>@endforelse
            </ol>
        </section>

        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Tambah Soal Baru</h3>
            @include('quizzes._question_form', ['question' => null, 'formId' => 'qform-new'])
        </section>

        <div class="flex gap-3">
            <a href="{{ route('courses.quizzes.attempts.index', [$course,$quiz]) }}" class="px-4 py-2 bg-gray-700 text-white rounded">Hasil & Penilaian</a>
            <form method="POST" action="{{ route('courses.quizzes.destroy', [$course,$quiz]) }}" onsubmit="return confirm('Hapus quiz beserta soalnya?')">@csrf @method('DELETE')<button class="px-4 py-2 bg-red-600 text-white rounded">Hapus Quiz</button></form>
        </div>
    </div></div>
</x-app-layout>
