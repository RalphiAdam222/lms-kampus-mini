<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Pengumuman</h2></x-slot>
    <div class="py-8"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @include('partials.flash')
        @foreach($announcements as $ann)
            <div class="bg-white shadow rounded-lg p-6">
                <div class="font-semibold">{{ $ann->title }}</div>
                <div class="text-xs text-gray-500 mb-2">{{ $ann->course?->class_name ?? 'Global' }} · {{ $ann->author->name }} · {{ $ann->created_at->format('d M Y H:i') }}</div>
                <p class="text-sm text-gray-800">{{ $ann->body }}</p>
                @if(auth()->user()->isAdmin() || $ann->author_id === auth()->id())
                    <form method="POST" action="{{ route('announcements.destroy', $ann) }}" class="mt-3" onsubmit="return confirm('Hapus pengumuman?')">@csrf @method('DELETE')<button class="text-red-600 text-sm hover:underline">Hapus</button></form>
                @endif
            </div>
        @endforeach
        {{ $announcements->links() }}
    </div></div>
</x-app-layout>
