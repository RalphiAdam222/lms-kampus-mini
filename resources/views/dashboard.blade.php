<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Dashboard {{ ucfirst($user->role) }}</h2></x-slot>
    <div class="py-8"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @include('partials.flash')
        <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-semibold">Selamat datang, {{ $user->name }}</h3>
            <p class="text-sm text-gray-600">{{ $user->email }} @if($user->nim) · NIM {{ $user->nim }} @endif @if($user->nidn) · NIDN {{ $user->nidn }} @endif</p>
        </div>

        @if($user->isAdmin())
            <div class="grid md:grid-cols-3 gap-4">
                <div class="bg-white shadow rounded-lg p-6"><div class="text-3xl font-bold">{{ $totalDosen }}</div><div class="text-gray-600">Dosen</div></div>
                <div class="bg-white shadow rounded-lg p-6"><div class="text-3xl font-bold">{{ $totalMahasiswa }}</div><div class="text-gray-600">Mahasiswa</div></div>
                <div class="bg-white shadow rounded-lg p-6"><div class="text-3xl font-bold">{{ $totalKelas }}</div><div class="text-gray-600">Kelas</div></div>
            </div>
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="font-semibold mb-3">Kelas</h3>
                <ul class="divide-y">@foreach($courses as $course)
                    <li class="py-2 flex justify-between"><a class="text-indigo-700 hover:underline" href="{{ route('courses.show', $course) }}">{{ $course->class_name }} — {{ $course->name }}</a>
                    <span class="text-sm text-gray-600">{{ $course->lecturer->name }} · {{ $course->students_count }} mahasiswa</span></li>
                @endforeach</ul>
            </div>
            <div class="grid md:grid-cols-2 gap-4">
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Pengumpulan Terbaru</h3>
                    <ul class="text-sm space-y-2">@forelse($recentSubmissions as $s)<li>{{ $s->student->name }} — {{ $s->assignment->title }} ({{ $s->assignment->course->class_name }})</li>@empty<li class="text-gray-500">Belum ada.</li>@endforelse</ul></div>
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Percobaan Quiz Terbaru</h3>
                    <ul class="text-sm space-y-2">@forelse($recentAttempts as $a)<li>{{ $a->student->name }} — {{ $a->quiz->title }} · {{ $a->status }}</li>@empty<li class="text-gray-500">Belum ada.</li>@endforelse</ul></div>
            </div>
        @endif

        @if($user->isDosen())
            <div class="grid md:grid-cols-2 gap-4">
                <div class="bg-white shadow rounded-lg p-6"><div class="text-3xl font-bold">{{ $ungraded }}</div><div class="text-gray-600">Pengumpulan tugas belum dinilai</div></div>
                <div class="bg-white shadow rounded-lg p-6"><div class="text-3xl font-bold">{{ $pendingEssay }}</div><div class="text-gray-600">Percobaan quiz menunggu penilaian essay</div></div>
            </div>
            <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Kelas Saya</h3>
                <ul class="divide-y">@foreach($courses as $course)
                    <li class="py-2 flex justify-between"><a class="text-indigo-700 hover:underline" href="{{ route('courses.show', $course) }}">{{ $course->class_name }} — {{ $course->name }}</a>
                    <span class="text-sm text-gray-600">{{ $course->schedule_day }} {{ $course->schedule_time }} · {{ $course->students_count }} mahasiswa</span></li>
                @endforeach</ul></div>
            <div class="grid md:grid-cols-2 gap-4">
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Tenggat Tugas Mendatang</h3>
                    <ul class="text-sm space-y-2">@forelse($upcoming as $a)<li>{{ $a->title }} — {{ $a->deadline->format('d M Y H:i') }}</li>@empty<li class="text-gray-500">Tidak ada.</li>@endforelse</ul></div>
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Quiz Mendatang / Berlangsung</h3>
                    <ul class="text-sm space-y-2">@forelse($upcomingQuizzes as $q)<li>{{ $q->title }} — tutup {{ $q->closes_at->format('d M Y H:i') }} ({{ $q->status }})</li>@empty<li class="text-gray-500">Tidak ada.</li>@endforelse</ul></div>
            </div>
        @endif

        @if($user->isMahasiswa())
            <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Kelas Saya</h3>
                <ul class="divide-y">@foreach($courses as $course)
                    <li class="py-2 flex justify-between"><a class="text-indigo-700 hover:underline" href="{{ route('courses.show', $course) }}">{{ $course->class_name }} — {{ $course->name }}</a>
                    <span class="text-sm text-gray-600">{{ $course->lecturer->name }} · {{ $course->schedule_day }} {{ $course->schedule_time }} · {{ $course->room }}</span></li>
                @endforeach</ul></div>
            <div class="grid md:grid-cols-3 gap-4">
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Tugas Mendatang</h3>
                    <ul class="text-sm space-y-2">@forelse($upcoming as $a)<li>{{ $a->title }} ({{ $a->course->class_name }}) — {{ $a->deadline->format('d M Y H:i') }}</li>@empty<li class="text-gray-500">Tidak ada.</li>@endforelse</ul></div>
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Quiz Tersedia</h3>
                    <ul class="text-sm space-y-2">@forelse($availableQuizzes as $q)<li><a class="text-indigo-700 hover:underline" href="{{ route('courses.show', $q->course) }}">{{ $q->title }}</a> ({{ $q->course->class_name }}) — tutup {{ $q->closes_at->format('d M Y H:i') }}</li>@empty<li class="text-gray-500">Tidak ada.</li>@endforelse</ul></div>
                <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Nilai Terbaru</h3>
                    <ul class="text-sm space-y-2">@forelse($recentGrades as $s)<li>{{ $s->assignment->title }}: <strong>{{ $s->score }}/{{ $s->assignment->max_score }}</strong></li>@empty<li class="text-gray-500">Belum ada nilai.</li>@endforelse</ul></div>
            </div>
        @endif

        <div class="bg-white shadow rounded-lg p-6"><h3 class="font-semibold mb-3">Pengumuman Terbaru</h3>
            <ul class="space-y-3">@forelse($announcements as $ann)
                <li><div class="font-medium">{{ $ann->title }} <span class="text-xs text-gray-500">· {{ $ann->course?->class_name ?? 'Global' }} · {{ $ann->author->name }} · {{ $ann->created_at->format('d M Y') }}</span></div>
                <p class="text-sm text-gray-700">{{ $ann->body }}</p></li>
            @empty<li class="text-gray-500">Belum ada pengumuman.</li>@endforelse</ul></div>
    </div></div>
</x-app-layout>
