@php
    $q = $question ?? null;
    $cfg = $q->config ?? [];
    $action = $q ? route('courses.quizzes.questions.update', [$course,$quiz,$q]) : route('courses.quizzes.questions.store', [$course,$quiz]);
@endphp
<form method="POST" action="{{ $action }}" class="space-y-3 question-form" id="{{ $formId }}">
    @csrf @if($q) @method('PUT') @endif
    <div class="grid md:grid-cols-3 gap-2">
        <label class="text-sm">Tipe soal
            <select name="type" class="qtype w-full rounded border-gray-300">
                @foreach(\App\Models\QuizQuestion::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(($q->type ?? 'multiple_choice') === $key)>{{ $label }}</option>
                @endforeach
            </select></label>
        <label class="text-sm">Poin <input type="number" step="0.5" name="points" value="{{ $q->points ?? 10 }}" required class="w-full rounded border-gray-300"></label>
        <label class="text-sm">Penjelasan (tampil di hasil) <input name="explanation" value="{{ $q->explanation ?? '' }}" class="w-full rounded border-gray-300"></label>
    </div>
    <textarea name="question" placeholder="Tulis pertanyaan" required class="w-full rounded border-gray-300">{{ $q->question ?? '' }}</textarea>

    <div class="qsection" data-types="multiple_choice,multiple_response">
        <p class="text-sm font-medium">Opsi jawaban — centang yang benar (pilihan ganda kompleks: nilai parsial = (benar dipilih − salah dipilih) / total benar)</p>
        <div class="options space-y-2">
            @php $opts = $q && $q->options->count() ? $q->options : collect([null,null,null,null]); @endphp
            @foreach($opts as $i => $opt)
            <div class="flex gap-2 items-center option-row">
                <input type="checkbox" name="correct_options[]" value="{{ $i }}" @checked($opt?->is_correct) class="rounded correct-box">
                <input name="options[]" value="{{ $opt->text ?? '' }}" placeholder="Opsi {{ $i+1 }}" class="flex-1 rounded border-gray-300">
            </div>
            @endforeach
        </div>
        <button type="button" class="add-option text-sm text-indigo-700 hover:underline mt-1">+ Tambah opsi</button>
    </div>

    <div class="qsection" data-types="true_false">
        <label class="text-sm">Jawaban benar
            <select name="correct_boolean" class="rounded border-gray-300">
                <option value="1" @selected(($cfg['correct'] ?? true) == true)>Benar</option>
                <option value="0" @selected(($cfg['correct'] ?? true) == false)>Salah</option>
            </select></label>
    </div>

    <div class="qsection" data-types="short_answer">
        <label class="text-sm block">Jawaban yang diterima (satu per baris; tidak peka huruf besar/kecil)
            <textarea name="accepted_answers" class="w-full rounded border-gray-300" placeholder="mis. Jakarta&#10;DKI Jakarta">{{ isset($cfg['accepted']) ? implode("\n", $cfg['accepted']) : '' }}</textarea></label>
    </div>

    <div class="qsection" data-types="numeric">
        <div class="grid grid-cols-2 gap-2">
            <label class="text-sm">Jawaban numerik <input type="number" step="any" name="numeric_answer" value="{{ $cfg['answer'] ?? '' }}" class="w-full rounded border-gray-300"></label>
            <label class="text-sm">Toleransi (±) <input type="number" step="any" min="0" name="tolerance" value="{{ $cfg['tolerance'] ?? 0 }}" class="w-full rounded border-gray-300"></label>
        </div>
    </div>

    <div class="qsection" data-types="matching">
        <p class="text-sm font-medium">Pasangan menjodohkan (kiri ↔ kanan yang benar; nilai parsial per pasangan)</p>
        <div class="pairs space-y-2">
            @php $pairs = $cfg['pairs'] ?? [['left'=>'','right'=>''],['left'=>'','right'=>''],['left'=>'','right'=>'']]; @endphp
            @foreach($pairs as $pair)
            <div class="flex gap-2 pair-row">
                <input name="match_left[]" value="{{ $pair['left'] }}" placeholder="Kiri" class="flex-1 rounded border-gray-300">
                <span class="self-center">↔</span>
                <input name="match_right[]" value="{{ $pair['right'] }}" placeholder="Kanan" class="flex-1 rounded border-gray-300">
            </div>
            @endforeach
        </div>
        <button type="button" class="add-pair text-sm text-indigo-700 hover:underline mt-1">+ Tambah pasangan</button>
    </div>

    <div class="qsection" data-types="ordering">
        <p class="text-sm font-medium">Item dalam urutan yang benar (nilai parsial per posisi tepat)</p>
        <div class="items space-y-2">
            @php $items = $cfg['items'] ?? ['','','','']; @endphp
            @foreach($items as $item)
            <div class="item-row"><input name="order_items[]" value="{{ $item }}" placeholder="Item" class="w-full rounded border-gray-300"></div>
            @endforeach
        </div>
        <button type="button" class="add-item text-sm text-indigo-700 hover:underline mt-1">+ Tambah item</button>
    </div>

    <div class="qsection" data-types="essay">
        <p class="text-sm text-gray-700">Soal essay dinilai manual oleh dosen (skor 0 s.d. poin soal + umpan balik).</p>
    </div>

    <button class="px-4 py-2 bg-indigo-600 text-white rounded">{{ $q ? 'Simpan Soal' : '+ Tambah Soal' }}</button>
</form>
<script>
(function () {
    const form = document.getElementById(@json($formId));
    if (!form || form.dataset.ready) return; form.dataset.ready = 1;
    const typeSel = form.querySelector('.qtype');
    function refresh() {
        form.querySelectorAll('.qsection').forEach(s => {
            s.style.display = s.dataset.types.split(',').includes(typeSel.value) ? '' : 'none';
        });
    }
    typeSel.addEventListener('change', refresh); refresh();
    function renumber() {
        form.querySelectorAll('.option-row').forEach((row, i) => {
            const box = row.querySelector('.correct-box'); if (box) box.value = i;
        });
    }
    form.querySelector('.add-option')?.addEventListener('click', () => {
        const row = form.querySelector('.option-row').cloneNode(true);
        row.querySelectorAll('input').forEach(i => { if (i.type === 'checkbox') i.checked = false; else i.value = ''; });
        form.querySelector('.options').appendChild(row); renumber();
    });
    form.querySelector('.add-pair')?.addEventListener('click', () => {
        const row = form.querySelector('.pair-row').cloneNode(true);
        row.querySelectorAll('input').forEach(i => i.value = '');
        form.querySelector('.pairs').appendChild(row);
    });
    form.querySelector('.add-item')?.addEventListener('click', () => {
        const row = form.querySelector('.item-row').cloneNode(true);
        row.querySelector('input').value = '';
        form.querySelector('.items').appendChild(row);
    });
})();
</script>
