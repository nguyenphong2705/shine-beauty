<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminAccountController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(Auth::check() && Auth::user()->is_admin, 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $search = trim((string) $request->query('search', ''));
        $accounts = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%")
                        ->orWhere('username', 'ilike', "%{$search}%");
                });
            })
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.accounts', compact('accounts', 'search'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $data = $this->validated($request);
        $data['is_admin'] = $data['role'] === 'admin';
        User::create($data);

        return redirect()->route('admin.accounts.index')->with('success', 'Đã tạo tài khoản.');
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeAdmin();
        $data = $this->validated($request, $user);
        if ($user->is(Auth::user()) && $data['role'] !== 'admin') {
            throw ValidationException::withMessages(['role' => 'Bạn không thể tự bỏ quyền quản trị của mình.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['is_admin'] = $data['role'] === 'admin';
        $user->update($data);

        return redirect()->route('admin.accounts.index')->with('success', 'Đã cập nhật tài khoản.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'customer'])],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);
    }
}
