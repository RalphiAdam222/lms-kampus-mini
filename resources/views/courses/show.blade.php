<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">{{ $course->class_name }} — {{ $course->name }}</h2>
        <p class="text-sm text-gray-600">{{ $course->code }} · {{ $course->lecturer->name }} · {{ $course->schedule_day }} {{ $course->schedule_time }} · {{ $course->room }} · Semester {{ $course->semester }} · {{ $course->academic_year }}</p>
    </x-slot>
    @php $user = auth()->user(); $canManage = $user->isAdmin() || $course->isTaughtBy($user); @endphp
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @include('partials.flash')
        @if($course->description)<div class="bg-white shadow rounded-lg p-6 text-sm text-gray-800">{{ $course->description }}</div>@endif

        {{-- Pengumuman kelas --}}
        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Pengumuman Kelas</h3>
            <ul class="space-y-3">@forelse($course->announcements as $ann)
                <li><span class="font-medium">{{ $ann->title }}</span> <span class="text-xs text-gray-500">{{ $ann->created_at->format('d M Y') }}</span>
                <p class="text-sm text-gray-700">{{ $ann->body }}</p></li>
            @empty<li class="text-gray-500 text-sm">Belum ada pengumuman.</li>@endforelse</ul>
            @if($canManage)
            <form method="POST" action="{{ route('courses.announcements.store', $course) }}" class="mt-4 space-y-2">@csrf
                <input name="title" placeholder="Judul pengumuman" required class="w-full rounded border-gray-300">
                <textarea name="body" placeholder="Isi pengumuman" required class="w-full rounded border-gray-300"></textarea>
                <button class="px-4 py-2 bg-indigo-600 text-white rounded">Terbitkan Pengumuman</button>
            </form>
            @endif
        </section>

        {{-- Materi --}}
        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Materi per Pertemuan</h3>
            <ul class="divide-y">@forelse($course->materials as $m)
                <li class="py-3">
                    <div class="flex justify-between flex-wrap gap-2">
                        <span><strong>Pertemuan {{ $m->week }}:</strong> {{ $m->title }}</span>
                        <span class="text-sm">
                        @if($m->type === 'link' && $m->url)<a class="text-indigo-700 hover:underline" href="{{ $m->url }}" target="_blank" rel="noopener">Buka tautan</a>@endif
                        @if($m->file_path)<a class="text-indigo-700 hover:underline" href="{{ route('courses.materials.download', [$course,$m]) }}">Unduh {{ $m->file_name }}</a>@endif
                        @if($canManage)
                            <form method="POST" action="{{ route('courses.materials.destroy', [$course,$m]) }}" class="inline" onsubmit="return confirm('Hapus materi?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline ms-2">Hapus</button></form>
                        @endif
                        </span>
                    </div>
                    @if($m->description)<p class="text-sm text-gray-700">{{ $m->description }}</p>@endif
                    @if($canManage)
                    <details class="mt-2"><summary class="text-sm text-indigo-700 cursor-pointer">Edit materi</summary>
                        <form method="POST" enctype="multipart/form-data" action="{{ route('courses.materials.update', [$course,$m]) }}" class="mt-2 grid md:grid-cols-2 gap-2">@csrf @method('PUT')
                            <input type="number" name="week" value="{{ $m->week }}" required class="rounded border-gray-300">
                            <input name="title" value="{{ $m->title }}" required class="rounded border-gray-300">
                            <input name="description" value="{{ $m->description }}" placeholder="Deskripsi" class="rounded border-gray-300">
                            <select name="type" class="rounded border-gray-300"><option value="link" @selected($m->type==='link')>Tautan</option><option value="file" @selected($m->type==='file')>Berkas</option></select>
                            <input name="url" value="{{ $m->url }}" placeholder="https://..." class="rounded border-gray-300">
                            <input type="file" name="file" class="rounded border-gray-300">
                            <button class="px-3 py-2 bg-indigo-600 text-white rounded">Simpan</button>
                        </form>
                    </details>
                    @endif
                </li>
            @empty<li class="py-3 text-gray-500 text-sm">Belum ada materi.</li>@endforelse</ul>
            @if($canManage)
            <form method="POST" enctype="multipart/form-data" action="{{ route('courses.materials.store', $course) }}" class="mt-4 grid md:grid-cols-2 gap-2 border-t pt-4">@csrf
                <input type="number" name="week" placeholder="Pertemuan ke-" required class="rounded border-gray-300">
                <input name="title" placeholder="Judul materi" required class="rounded border-gray-300">
                <input name="description" placeholder="Deskripsi" class="rounded border-gray-300">
                <select name="type" class="rounded border-gray-300"><option value="link">Tautan</option><option value="file">Berkas</option></select>
                <input name="url" placeholder="https://..." class="rounded border-gray-300">
                <input type="file" name="file" class="rounded border-gray-300">
                <button class="px-4 py-2 bg-green-600 text-white rounded">+ Materi</button>
            </form>
            @endif
        </section>

        {{-- Tugas --}}
        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Tugas</h3>
            <ul class="divide-y">@forelse($course->assignments as $a)
                @php $mine = $mySubmissions->get($a->id); @endphp
                <li class="py-3">
                    <div class="flex justify-between flex-wrap gap-2">
                        <span><strong>{{ $a->title }}</strong> <span class="text-sm text-gray-600">· tenggat {{ $a->deadline->format('d M Y H:i') }} · skor maks {{ $a->max_score }}</span></span>
                        <span class="text-sm">
                        @if($a->file_path)<a class="text-indigo-700 hover:underline" href="{{ route('courses.assignments.download', [$course,$a]) }}">Lampiran tugas</a>@endif
                        @if($canManage)
                            <a class="text-indigo-700 hover:underline ms-2" href="{{ route('courses.assignments.submissions', [$course,$a]) }}">Lihat pengumpulan</a>
                            <form method="POST" action="{{ route('courses.assignments.destroy', [$course,$a]) }}" class="inline" onsubmit="return confirm('Hapus tugas?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline ms-2">Hapus</button></form>
                        @endif
                        </span>
                    </div>
                    @if($a->description)<p class="text-sm text-gray-700">{{ $a->description }}</p>@endif
                    @if($user->isMahasiswa())
                        <div class="text-sm mt-1">
                        @if($mine)
                            Status: <strong>{{ $mine->score !== null ? 'Dinilai' : ($mine->is_late ? 'Terkumpul (terlambat)' : 'Terkumpul') }}</strong>
                            · {{ $mine->submitted_at->format('d M Y H:i') }}
                            @if($mine->score !== null)<br>Nilai: <strong>{{ $mine->score }}/{{ $a->max_score }}</strong>@if($mine->feedback) · Umpan balik: {{ $mine->feedback }}@endif @endif
                        @else
                            Status: <strong>{{ now()->greaterThan($a->deadline) ? 'Belum dikumpul (lewat tenggat)' : 'Belum dikumpul' }}</strong>
                        @endif
                        </div>
                        @if(!$mine || $mine->score === null)
                        <form method="POST" enctype="multipart/form-data" action="{{ route('courses.assignments.submit', [$course,$a]) }}" class="mt-2 space-y-2">@csrf
                            <textarea name="content" placeholder="Tulis jawaban / tautan pengerjaan" class="w-full rounded border-gray-300">{{ $mine->content ?? '' }}</textarea>
                            <div class="flex gap-2 items-center"><input type="file" name="file" class="rounded border-gray-300">
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded">{{ $mine ? 'Kumpulkan Ulang' : 'Kumpulkan' }}</button></div>
                        </form>
                        @endif
                    @endif
                    @if($canManage)
                    <details class="mt-2"><summary class="text-sm text-indigo-700 cursor-pointer">Edit tugas</summary>
                        <form method="POST" enctype="multipart/form-data" action="{{ route('courses.assignments.update', [$course,$a]) }}" class="mt-2 grid md:grid-cols-2 gap-2">@csrf @method('PUT')
                            <input name="title" value="{{ $a->title }}" required class="rounded border-gray-300">
                            <input type="datetime-local" name="deadline" value="{{ $a->deadline->format('Y-m-d\TH:i') }}" required class="rounded border-gray-300">
                            <input name="description" value="{{ $a->description }}" placeholder="Deskripsi" class="rounded border-gray-300">
                            <input type="number" name="max_score" value="{{ $a->max_score }}" required class="rounded border-gray-300">
                            <input type="file" name="file" class="rounded border-gray-300">
                            <button class="px-3 py-2 bg-indigo-600 text-white rounded">Simpan</button>
                        </form>
                    </details>
                    @endif
                </li>
            @empty<li class="py-3 text-gray-500 text-sm">Belum ada tugas.</li>@endforelse</ul>
            @if($canManage)
            <form method="POST" enctype="multipart/form-data" action="{{ route('courses.assignments.store', $course) }}" class="mt-4 grid md:grid-cols-2 gap-2 border-t pt-4">@csrf
                <input name="title" placeholder="Judul tugas" required class="rounded border-gray-300">
                <input type="datetime-local" name="deadline" required class="rounded border-gray-300">
                <input name="description" placeholder="Deskripsi" class="rounded border-gray-300">
                <input type="number" name="max_score" value="100" required class="rounded border-gray-300">
                <input type="file" name="file" class="rounded border-gray-300">
                <button class="px-4 py-2 bg-green-600 text-white rounded">+ Tugas</button>
            </form>
            @endif
        </section>

        {{-- Quiz --}}
        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Quiz</h3>
            <ul class="divide-y">@forelse($course->quizzes as $q)
                @php $attempts = $myAttempts->get($q->id, collect()); @endphp
                <li class="py-3">
                    <div class="flex justify-between flex-wrap gap-2">
                        <span><strong>{{ $q->title }}</strong>
                        <span class="text-xs px-2 py-0.5 rounded {{ $q->status==='published' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">{{ $q->status === 'published' ? 'Terbit' : 'Draft' }}</span>
                        <span class="text-sm text-gray-600">· {{ $q->opens_at->format('d M Y H:i') }} s.d. {{ $q->closes_at->format('d M Y H:i') }} · {{ $q->duration_minutes }} menit · maks {{ $q->max_attempts }}x percobaan · lulus ≥ {{ $q->passing_score }}%</span></span>
                        <span class="text-sm">
                        @if($canManage)
                            <a class="text-indigo-700 hover:underline" href="{{ route('courses.quizzes.edit', [$course,$q]) }}">Atur soal</a>
                            <a class="text-indigo-700 hover:underline ms-2" href="{{ route('courses.quizzes.attempts.index', [$course,$q]) }}">Hasil & penilaian</a>
                        @endif
                        </span>
                    </div>
                    @if($q->description)<p class="text-sm text-gray-700">{{ $q->description }}</p>@endif
                    @if($user->isMahasiswa())
                        @foreach($attempts as $att)
                            <div class="text-sm mt-1">Percobaan {{ $att->attempt_number }}: {{ $att->status }}
                                @if($att->status !== 'in_progress' && $q->resultsVisible()) · skor {{ $att->total_score }}/{{ $att->max_score }} ({{ $att->percentage() }}%) @endif
                                <a class="text-indigo-700 hover:underline" href="{{ route('courses.quizzes.attempts.result', [$course,$q,$att]) }}">Lihat hasil</a>
                            </div>
                        @endforeach
                        @if($q->isOpen() && $attempts->count() < $q->max_attempts)
                            <form method="POST" action="{{ route('courses.quizzes.start', [$course,$q]) }}" class="mt-2">@csrf
                                <button class="px-4 py-2 bg-indigo-600 text-white rounded">{{ $attempts->where('status','in_progress')->count() ? 'Lanjutkan Quiz' : 'Mulai Quiz' }}</button>
                            </form>
                        @elseif($q->status === 'published' && now()->lessThan($q->opens_at))
                            <p class="text-sm text-gray-600 mt-1">Quiz belum dibuka.</p>
                        @elseif($q->status === 'published' && now()->greaterThan($q->closes_at))
                            <p class="text-sm text-gray-600 mt-1">Quiz sudah ditutup.</p>
                        @endif
                    @endif
                </li>
            @empty<li class="py-3 text-gray-500 text-sm">Belum ada quiz.</li>@endforelse</ul>
            @if($canManage)
            <form method="POST" action="{{ route('courses.quizzes.store', $course) }}" class="mt-4 grid md:grid-cols-2 gap-2 border-t pt-4">@csrf
                <input name="title" placeholder="Judul quiz" required class="rounded border-gray-300">
                <input name="description" placeholder="Instruksi" class="rounded border-gray-300">
                <label class="text-sm">Dibuka <input type="datetime-local" name="opens_at" required class="w-full rounded border-gray-300"></label>
                <label class="text-sm">Ditutup <input type="datetime-local" name="closes_at" required class="w-full rounded border-gray-300"></label>
                <label class="text-sm">Durasi (menit) <input type="number" name="duration_minutes" value="30" required class="w-full rounded border-gray-300"></label>
                <label class="text-sm">Maks percobaan <input type="number" name="max_attempts" value="1" required class="w-full rounded border-gray-300"></label>
                <label class="text-sm">Nilai lulus (%) <input type="number" step="0.01" name="passing_score" value="60" required class="w-full rounded border-gray-300"></label>
                <label class="text-sm">Tampilkan hasil
                    <select name="show_results" class="w-full rounded border-gray-300">
                        <option value="immediate">Langsung setelah kumpul</option>
                        <option value="after_close">Setelah quiz ditutup</option>
                        <option value="manual">Rilis manual oleh dosen</option>
                    </select></label>
                <label class="text-sm">Status
                    <select name="status" class="w-full rounded border-gray-300"><option value="draft">Draft</option><option value="published">Terbit</option></select></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_questions" value="1" checked class="rounded"> Acak urutan soal untuk setiap mahasiswa (nomor soal berbeda-beda tiap mahasiswa)</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="shuffle_options" value="1" checked class="rounded"> Acak urutan opsi jawaban untuk setiap mahasiswa</label>
                <button class="px-4 py-2 bg-green-600 text-white rounded">+ Quiz</button>
            </form>
            @endif
        </section>

        {{-- Absensi --}}
        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Absensi</h3>
            @if($user->isMahasiswa())
                <a class="text-indigo-700 hover:underline text-sm" href="{{ route('courses.attendance.my', $course) }}">Lihat riwayat absensi saya</a>
            @endif
            <ul class="divide-y">@forelse($course->attendanceSessions as $session)
                <li class="py-3">
                    <strong>Pertemuan {{ $session->meeting_number }}</strong> · {{ $session->date->format('d M Y') }} @if($session->topic)· {{ $session->topic }}@endif
                    <span class="text-sm text-gray-600">· hadir {{ $session->records->where('status','hadir')->count() }}/{{ $session->records->count() }}</span>
                    @if($canManage)
                    <details class="mt-2"><summary class="text-sm text-indigo-700 cursor-pointer">Tandai kehadiran</summary>
                        <form method="POST" action="{{ route('courses.attendance.mark', [$course,$session]) }}" class="mt-2 space-y-1">@csrf
                            @foreach($course->students()->get() as $s)
                                @php $rec = $session->records->firstWhere('user_id', $s->id); @endphp
                                <div class="flex justify-between text-sm border-b py-1"><span>{{ $s->name }} ({{ $s->nim }})</span>
                                    <select name="status[{{ $s->id }}]" class="rounded border-gray-300 text-sm">
                                        @foreach(['hadir','izin','sakit','alpa'] as $st)<option value="{{ $st }}" @selected(($rec->status ?? 'hadir')===$st)>{{ ucfirst($st) }}</option>@endforeach
                                    </select></div>
                            @endforeach
                            <button class="px-4 py-2 bg-indigo-600 text-white rounded mt-2">Simpan Absensi</button>
                        </form>
                    </details>
                    @endif
                </li>
            @empty<li class="py-3 text-gray-500 text-sm">Belum ada pertemuan absensi.</li>@endforelse</ul>
            @if($canManage)
            <form method="POST" action="{{ route('courses.attendance.store', $course) }}" class="mt-4 flex flex-wrap gap-2 border-t pt-4">@csrf
                <input type="number" name="meeting_number" placeholder="Pertemuan ke-" required class="rounded border-gray-300">
                <input type="date" name="date" required class="rounded border-gray-300">
                <input name="topic" placeholder="Topik" class="rounded border-gray-300">
                <button class="px-4 py-2 bg-green-600 text-white rounded">+ Pertemuan</button>
            </form>
            <div class="mt-4 flex gap-3">
                <a href="{{ route('courses.grades.show', $course) }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Rekap Nilai</a>
                <a href="{{ route('courses.grades.export', $course) }}" class="px-4 py-2 bg-gray-700 text-white rounded">Unduh CSV Rekap</a>
            </div>
            @endif
        </section>

        @if($canManage)
        <section class="bg-white shadow rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-3">Daftar Mahasiswa ({{ $course->students()->count() }}/{{ $course->capacity }})</h3>
            <ul class="grid md:grid-cols-2 gap-x-6 text-sm">@foreach($roster as $s)
                <li class="py-1 border-b">{{ $s->name }} <span class="text-gray-500">({{ $s->nim }})</span></li>
            @endforeach</ul>
            <div class="mt-3">{{ $roster->links() }}</div>
        </section>
        @endif
    </div></div>
</x-app-layout>
