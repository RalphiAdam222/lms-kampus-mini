<x-app-layout>
    @php $autosaveUrl = route('courses.quizzes.attempts.autosave', [$course, $quiz, $attempt]); @endphp
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $quiz->title }}</h2>
    <p class="text-sm text-gray-600">{{ $course->class_name }} · percobaan {{ $attempt->attempt_number }} · sisa waktu <strong id="countdown">--:--</strong> · <span id="save-status">Jawaban tersimpan otomatis</span></p></x-slot>
    <div class="py-8"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        @if($quiz->description)<div class="bg-white shadow rounded-lg p-4 text-sm">{{ $quiz->description }}</div>@endif
        @if($quiz->shuffle_questions)<p class="text-xs text-gray-600">Urutan soal diacak khusus untukmu, jadi nomor soal dapat berbeda dari mahasiswa lain. Urutan ini tetap sama selama percobaan ini.</p>@endif
        <nav class="flex flex-wrap gap-2" id="qnav">
            @foreach($questions as $i => $question)
                <a href="#soal-{{ $question->id }}" data-qid="{{ $question->id }}" class="qnav-item px-3 py-1 rounded border text-sm bg-white">{{ $i+1 }}</a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('courses.quizzes.attempts.submit', [$course,$quiz,$attempt]) }}" id="quiz-form" class="space-y-4">
            @csrf
            @foreach($questions as $i => $question)
                @php $saved = $answers->get($question->id)?->answer['value'] ?? null; $cfg = $question->config ?? []; @endphp
                <section id="soal-{{ $question->id }}" class="bg-white shadow rounded-lg p-6 question-block" data-qid="{{ $question->id }}">
                    <h3 class="font-semibold">{{ $i+1 }}. [{{ $question->typeLabel() }}] {{ $question->question }} <span class="text-sm font-normal text-gray-600">({{ $question->points }} poin)</span></h3>
                    <div class="mt-3 space-y-2">
                    @if($question->type === 'multiple_choice')
                        @php
                            $opts = $quiz->shuffle_options ? collect(\App\Services\QuizOrderShuffler::seededShuffle($question->options->all(), $attempt->id, $question->id, 'options')) : $question->options;
                        @endphp
                        @foreach($opts as $opt)
                            <label class="flex gap-2 items-center"><input type="radio" name="answers[{{ $question->id }}]" value="{{ $opt->id }}" @checked((string)$saved === (string)$opt->id) class="answer-input"> {{ $opt->text }}</label>
                        @endforeach
                    @elseif($question->type === 'multiple_response')
                        @php
                            $opts = $quiz->shuffle_options ? collect(\App\Services\QuizOrderShuffler::seededShuffle($question->options->all(), $attempt->id, $question->id, 'options')) : $question->options;
                        @endphp
                        <p class="text-xs text-gray-600">Pilih semua yang benar.</p>
                        @foreach($opts as $opt)
                            <label class="flex gap-2 items-center"><input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $opt->id }}" @checked(in_array($opt->id, array_map('intval',(array)$saved))) class="answer-input rounded"> {{ $opt->text }}</label>
                        @endforeach
                    @elseif($question->type === 'true_false')
                        <label class="flex gap-2 items-center"><input type="radio" name="answers[{{ $question->id }}]" value="1" @checked((string)$saved === '1') class="answer-input"> Benar</label>
                        <label class="flex gap-2 items-center"><input type="radio" name="answers[{{ $question->id }}]" value="0" @checked((string)$saved === '0') class="answer-input"> Salah</label>
                    @elseif($question->type === 'short_answer')
                        <input name="answers[{{ $question->id }}]" value="{{ is_string($saved) ? $saved : '' }}" placeholder="Jawaban singkat" class="w-full rounded border-gray-300 answer-input">
                    @elseif($question->type === 'numeric')
                        <input type="number" step="any" name="answers[{{ $question->id }}]" value="{{ $saved }}" placeholder="Jawaban numerik" class="w-full rounded border-gray-300 answer-input">
                    @elseif($question->type === 'matching')
                        @php
                            $rights = $quiz->shuffle_options ? collect(\App\Services\QuizOrderShuffler::seededShuffle(collect($cfg['pairs'] ?? [])->pluck('right')->all(), $attempt->id, $question->id, 'matching')) : collect($cfg['pairs'] ?? [])->pluck('right');
                        @endphp
                        @foreach(($cfg['pairs'] ?? []) as $pi => $pair)
                            <div class="flex gap-2 items-center">
                                <span class="flex-1">{{ $pair['left'] }}</span><span>↔</span>
                                <select name="answers[{{ $question->id }}][{{ $pi }}]" class="flex-1 rounded border-gray-300 answer-input">
                                    <option value="">— pilih —</option>
                                    @foreach($rights as $right)<option value="{{ $right }}" @selected(($saved[$pi] ?? null) === $right)>{{ $right }}</option>@endforeach
                                </select>
                            </div>
                        @endforeach
                    @elseif($question->type === 'ordering')
                        <p class="text-xs text-gray-600">Gunakan tombol ↑ ↓ untuk menyusun urutan yang benar.</p>
                        @php
                            $items = is_array($saved) && count($saved) ? $saved : ($quiz->shuffle_options ? \App\Services\QuizOrderShuffler::seededShuffle($cfg['items'] ?? [], $attempt->id, $question->id, 'ordering') : ($cfg['items'] ?? []));
                        @endphp
                        <ol class="ordering-list space-y-2">
                        @foreach($items as $item)
                            <li class="flex gap-2 items-center border rounded p-2 ordering-item">
                                <span class="flex-1">{{ $item }}</span>
                                <input type="hidden" name="answers[{{ $question->id }}][]" value="{{ $item }}">
                                <button type="button" class="move-up px-2 border rounded">↑</button>
                                <button type="button" class="move-down px-2 border rounded">↓</button>
                            </li>
                        @endforeach
                        </ol>
                    @elseif($question->type === 'essay')
                        <textarea name="answers[{{ $question->id }}]" rows="5" placeholder="Tulis jawaban essay" class="w-full rounded border-gray-300 answer-input">{{ is_string($saved) ? $saved : '' }}</textarea>
                    @endif
                    </div>
                </section>
            @endforeach
            <button class="px-6 py-3 bg-green-600 text-white rounded font-semibold" onclick="return confirm('Kumpulkan quiz sekarang? Jawaban tidak dapat diubah setelah dikumpulkan.')">Kumpulkan Quiz</button>
        </form>
    </div></div>
<script>
(function () {
    const expires = new Date(@json($attempt->expires_at->toIso8601String())).getTime();
    const cd = document.getElementById('countdown');
    const form = document.getElementById('quiz-form');
    function tick() {
        const diff = Math.max(0, expires - Date.now());
        const m = Math.floor(diff / 60000), s = Math.floor(diff % 60000 / 1000);
        cd.textContent = String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
        if (diff <= 0) { form.submit(); }
    }
    tick(); setInterval(tick, 1000);

    function collect() {
        const answers = {};
        document.querySelectorAll('.question-block').forEach(block => {
            const qid = block.dataset.qid;
            const checked = block.querySelectorAll('input[type=checkbox]:checked');
            const radio = block.querySelector('input[type=radio]:checked');
            const ordering = block.querySelectorAll('.ordering-item input[type=hidden]');
            const selects = block.querySelectorAll('select');
            const text = block.querySelector('input[type=text], input:not([type]), input[type=number], textarea');
            if (ordering.length) answers[qid] = [...ordering].map(i => i.value);
            else if (checked.length) answers[qid] = [...checked].map(i => i.value);
            else if (radio) answers[qid] = radio.value;
            else if (selects.length) { answers[qid] = {}; selects.forEach((sel, i) => answers[qid][i] = sel.value); }
            else if (text) answers[qid] = text.value;
        });
        return answers;
    }
    function markNav() {
        const answers = collect();
        document.querySelectorAll('.qnav-item').forEach(item => {
            const v = answers[item.dataset.qid];
            const answered = Array.isArray(v) ? v.length > 0 : (v && typeof v === 'object' ? Object.values(v).some(x => x !== '') : (v !== undefined && v !== ''));
            item.classList.toggle('bg-green-100', !!answered);
            item.classList.toggle('bg-white', !answered);
        });
    }
    let timer;
    function autosave() {
        fetch(@json($autosaveUrl), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json'},
            body: JSON.stringify({answers: collect()})
        }).then(r => r.json()).then(d => {
            document.getElementById('save-status').textContent = 'Tersimpan otomatis pukul ' + d.saved_at;
        }).catch(() => {});
    }
    form.addEventListener('change', () => { markNav(); clearTimeout(timer); timer = setTimeout(autosave, 800); });
    form.addEventListener('input', () => { markNav(); clearTimeout(timer); timer = setTimeout(autosave, 1500); });
    setInterval(autosave, 30000);
    document.querySelectorAll('.move-up,.move-down').forEach(btn => btn.addEventListener('click', () => {
        const li = btn.closest('.ordering-item');
        if (btn.classList.contains('move-up') && li.previousElementSibling) li.parentNode.insertBefore(li, li.previousElementSibling);
        if (btn.classList.contains('move-down') && li.nextElementSibling) li.parentNode.insertBefore(li.nextElementSibling, li);
        markNav(); autosave();
    }));
    markNav();
})();
</script>
</x-app-layout>
