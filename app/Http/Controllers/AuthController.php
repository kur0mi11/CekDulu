<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->intended('dashboard');
        }

        return back()
            ->withErrors(['email' => 'Email atau password yang Anda masukkan salah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function profile(Request $request): View
    {
        return view('profile', ['account' => $request->user()]);
    }

    public function editProfile(Request $request): View
    {
        return view('accounts.form', [
            'account' => $request->user(),
            'editingProfile' => true,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $account = $request->user();
        $changesCredentials = $request->input('email') !== $account->email || $request->filled('password');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($account->getKey())],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => [Rule::excludeIf(!$changesCredentials), 'bail', 'required', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk mengubah email atau kata sandi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ], [
            'name' => 'nama',
            'password' => 'kata sandi baru',
        ]);

        $account->fill(['name' => $validated['name'], 'email' => $validated['email']]);

        if ($account->isDirty('email')) {
            $account->email_verified_at = null;
        }

        if (filled($validated['password'] ?? null)) {
            $account->password = $validated['password'];
        }

        try {
            $account->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email sudah digunakan akun lain.']);
        }

        if ($changesCredentials) {
            $request->session()->regenerate(true);
        }

        return to_route('profile.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function dashboard()
    {
        $user = auth()->user();
        $role = $user->role?->name;

        $reports = collect();
        $queue = collect();
        $stats = [];
        $disputes = collect();
        $disputeQueue = collect();
        $disputeStats = [];

        if ($role === 'User') {
            $stats = Report::where('user_id', $user->id)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $reports = Report::with('category')
                ->where('user_id', $user->id)
                ->latest()
                ->orderByDesc('id')
                ->take(5)
                ->get();

            $disputeStats = NumberDispute::where('user_id', $user->id)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $disputes = NumberDispute::where('user_id', $user->id)
                ->latest()
                ->orderByDesc('id')
                ->take(5)
                ->get();
        } elseif ($role === 'Verifier') {
            $stats = [
                'pending'       => Report::where('status', 'pending')->count(),
                'need_revision' => Report::where('status', 'need_revision')->count(),
                'done'          => Report::where('verifier_id', $user->id)
                                        ->where('status', '!=', 'pending')
                                        ->count(),
            ];

            $disputeStats = [
                'active' => NumberDispute::whereIn('status', ['waiting_ownership', 'pending'])->count(),
                'done'   => NumberDispute::where('verifier_id', $user->id)
                                ->whereNotIn('status', ['waiting_ownership', 'pending'])
                                ->count(),
            ];
        } elseif ($role === 'Admin') {
            $stats = Report::selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $queue = Report::with('category')
                ->where('status', 'pending_admin_review')
                ->oldest()
                ->take(5)
                ->get();

            $disputeStats = NumberDispute::selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            $disputeQueue = NumberDispute::with('user')
                ->where('status', 'pending_admin_review')
                ->oldest()
                ->orderBy('id')
                ->take(5)
                ->get();
        }

        return view('dashboard', compact('role', 'stats', 'reports', 'queue', 'disputes', 'disputeQueue', 'disputeStats'));
    }

    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $roleId = Role::where('name', 'User')->value('id');

        if (!$roleId) {
            abort(500, 'Role User belum tersedia. Jalankan: php artisan db:seed --class=RoleSeeder');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // di-hash otomatis oleh cast 'hashed' di model User
            'role_id' => $roleId,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Registrasi berhasil! Selamat datang di CekDulu.');
    }
}
