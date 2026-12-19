<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $user->exists ? 'Edit' : 'Tambah' }} Pengguna</h2></x-slot>
    <div class="py-8"><div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        @include('partials.flash')
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="bg-white shadow rounded-lg p-6 space-y-4">
            @csrf @if($user->exists) @method('PUT') @endif
            <div><label class="block text-sm font-medium">Nama</label><input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded border-gray-300"></div>
            <div><label class="block text-sm font-medium">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded border-gray-300"></div>
            <div><label class="block text-sm font-medium">Kata Sandi {{ $user->exists ? '(kosongkan bila tidak diubah)' : '' }}</label><input type="password" name="password" class="mt-1 w-full rounded border-gray-300"></div>
            <div><label class="block text-sm font-medium">Peran</label>
                <select name="role" class="mt-1 w-full rounded border-gray-300">@foreach(['admin','dosen','mahasiswa'] as $r)<option value="{{ $r }}" @selected(old('role',$user->role)===$r)>{{ ucfirst($r) }}</option>@endforeach</select></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium">NIM (mahasiswa)</label><input name="nim" value="{{ old('nim', $user->nim) }}" class="mt-1 w-full rounded border-gray-300"></div>
                <div><label class="block text-sm font-medium">NIDN (dosen)</label><input name="nidn" value="{{ old('nidn', $user->nidn) }}" class="mt-1 w-full rounded border-gray-300"></div>
            </div>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded"> Akun aktif</label>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Simpan</button>
        </form>
    </div></div>
</x-app-layout>
