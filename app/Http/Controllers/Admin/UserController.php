<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::when($request->role, fn ($q) => $q->where('role', $request->role))
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('name','like',"%{$request->search}%")->orWhere('email','like',"%{$request->search}%")->orWhere('nim','like',"%{$request->search}%")->orWhere('nidn','like',"%{$request->search}%")))
            ->orderBy('role')->orderBy('name')->paginate(15)->withQueryString();
        return view('admin.users.index', compact('users'));
    }
    public function create() { return view('admin.users.form', ['user' => new User(['role' => 'mahasiswa', 'is_active' => true])]); }
    public function store(Request $request)
    {
        $data = $this->validateUser($request);
        $data['password'] = Hash::make($data['password']);
        User::create($data);
        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }
    public function edit(User $user) { return view('admin.users.form', compact('user')); }
    public function update(Request $request, User $user)
    {
        $data = $this->validateUser($request, $user);
        if (! empty($data['password'])) $data['password'] = Hash::make($data['password']); else unset($data['password']);
        $user->update($data);
        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }
    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403, 'Tidak dapat menghapus akun sendiri.');
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
    private function validateUser(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required','string','max:255'],
            'email' => ['required','email','max:255', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required','string','min:8'],
            'role' => ['required', Rule::in(['admin','dosen','mahasiswa'])],
            'nim' => ['nullable','string','max:30', Rule::unique('users')->ignore($user?->id), 'required_if:role,mahasiswa'],
            'nidn' => ['nullable','string','max:30', Rule::unique('users')->ignore($user?->id), 'required_if:role,dosen'],
            'is_active' => ['boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
