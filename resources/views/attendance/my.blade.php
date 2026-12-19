<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Riwayat Absensi — {{ $course->class_name }}</h2></x-slot>
    <div class="py-8"><div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow rounded-lg overflow-hidden"><table class="min-w-full text-sm">
            <thead class="bg-gray-50"><tr><th class="text-left p-3">Pertemuan</th><th class="text-left p-3">Tanggal</th><th class="text-left p-3">Topik</th><th class="text-left p-3">Status</th></tr></thead>
            <tbody>@foreach($records as $session)
                <tr class="border-t"><td class="p-3">{{ $session->meeting_number }}</td><td class="p-3">{{ $session->date->format('d M Y') }}</td>
                <td class="p-3">{{ $session->topic }}</td><td class="p-3">{{ ucfirst($session->records->first()->status ?? 'belum dicatat') }}</td></tr>
            @endforeach</tbody></table></div>
    </div></div>
</x-app-layout>
