<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    private const CREATABLE_ROLES = ['Verifier', 'Admin'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $roleId = $request->integer('role');

        $users = User::with('role')
            ->when($search !== '', function ($query) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';

                $query->where(function ($inner) use ($term) {
                    $inner->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                });
            })
            ->when($roleId > 0, fn ($query) => $query->where('role_id', $roleId))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::orderBy('id')->get();

        return view('admin.users.index', compact('users', 'roles', 'search', 'roleId'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'account' => new User,
            'roles' => $this->creatableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'role_id' => ['required', 'integer', Rule::in($this->creatableRoles()->pluck('id')->all())],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->messages());

        $user = User::create($validated);

        return to_route('admin.users.index')
            ->with('success', 'Akun ' . $user->name . ' berhasil dibuat sebagai ' . $user->role->name . '.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'account' => $user,
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($user->getKey())],
            'role_id' => ['required', 'integer', Rule::exists(Role::class, 'id')],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], $this->messages());

        if ($user->is($request->user()) && (int) $validated['role_id'] !== (int) $user->role_id) {
            throw ValidationException::withMessages([
                'role_id' => 'Anda tidak dapat mengubah role akun Anda sendiri.',
            ]);
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        return to_route('admin.users.index')->with('success', 'Akun ' . $user->name . ' berhasil diperbarui.');
    }

    private function creatableRoles()
    {
        return Role::whereIn('name', self::CREATABLE_ROLES)->orderBy('id')->get();
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'role_id.required' => 'Pilih role akun.',
            'role_id.integer' => 'Role yang dipilih tidak valid.',
            'role_id.in' => 'Akun baru hanya dapat dibuat sebagai Verifier atau Admin.',
            'role_id.exists' => 'Role yang dipilih tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}