<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý tài khoản | Shine Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 text-stone-800 min-h-screen">
    <header class="bg-stone-900 text-white px-5 py-4">
        <div class="max-w-6xl mx-auto flex justify-between items-center gap-4">
            <a href="{{ route('admin.index') }}" class="font-bold text-lg">Shine Admin</a>
            <a href="{{ route('admin.index') }}" class="text-sm text-emerald-200 hover:underline">← Quay lại quản trị</a>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <div><h1 class="text-3xl font-bold">Quản lý tài khoản</h1><p class="text-stone-500 mt-1">Tạo và cập nhật tài khoản khách hàng, quản trị viên.</p></div>
        @if(session('success'))<div class="p-4 bg-emerald-50 text-emerald-800 rounded-xl">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="p-4 bg-red-50 text-red-700 rounded-xl">{{ $errors->first() }}</div>@endif
        <details class="bg-white rounded-2xl shadow-sm p-5" {{ $errors->any() && old('_account_form') === 'create' ? 'open' : '' }}>
            <summary class="font-bold cursor-pointer">+ Tạo tài khoản</summary>
            <form method="POST" action="{{ route('admin.accounts.store') }}" class="mt-4 grid sm:grid-cols-2 gap-3">
                @csrf
                <input type="hidden" name="_account_form" value="create">
                <label class="text-sm">Họ và tên<input required name="name" value="{{ old('_account_form') === 'create' ? old('name') : '' }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                <label class="text-sm">Tên đăng nhập<input required name="username" value="{{ old('_account_form') === 'create' ? old('username') : '' }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                <label class="text-sm">Email<input required type="email" name="email" value="{{ old('_account_form') === 'create' ? old('email') : '' }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                <label class="text-sm">Số điện thoại<input name="phone" value="{{ old('_account_form') === 'create' ? old('phone') : '' }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                <label class="text-sm">Mật khẩu (tối thiểu 8 ký tự)<input required type="password" name="password" minlength="8" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                <label class="text-sm">Nhập lại mật khẩu<input required type="password" name="password_confirmation" minlength="8" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                <label class="text-sm">Vai trò<select name="role" class="mt-1 w-full rounded-lg border border-stone-300 p-2"><option value="customer">Khách hàng</option><option value="admin" @selected(old('_account_form') === 'create' && old('role') === 'admin')>Quản trị viên</option></select></label>
                <div class="sm:col-span-2"><button class="rounded-lg bg-emerald-700 text-white px-4 py-2">Tạo tài khoản</button></div>
            </form>
        </details>
        <section class="bg-white rounded-2xl shadow-sm p-5 space-y-4">
            <form method="GET" class="flex gap-2"><input name="search" value="{{ $search }}" placeholder="Tìm tên, tên đăng nhập hoặc email" class="w-full rounded-lg border border-stone-300 p-2"><button class="rounded-lg bg-stone-900 text-white px-4">Tìm</button></form>
            <p class="text-sm text-stone-500">{{ $accounts->total() }} tài khoản</p>
            @forelse($accounts as $account)
                <details class="border border-stone-200 rounded-xl p-4" {{ $errors->any() && old('_account_form') === (string) $account->id ? 'open' : '' }}>
                    <summary class="cursor-pointer flex flex-wrap justify-between gap-2"><span><strong>{{ $account->name }}</strong> <span class="text-stone-500">{{ $account->email }}</span></span><span class="text-sm font-semibold text-emerald-700">{{ $account->is_admin ? 'Quản trị viên' : 'Khách hàng' }} · Chỉnh sửa</span></summary>
                    <form method="POST" action="{{ route('admin.accounts.update', $account) }}" class="mt-4 grid sm:grid-cols-2 gap-3">
                        @csrf @method('PUT')
                        <input type="hidden" name="_account_form" value="{{ $account->id }}">
                        <label class="text-sm">Họ và tên<input required name="name" value="{{ old('_account_form') === (string) $account->id ? old('name') : $account->name }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                        <label class="text-sm">Tên đăng nhập<input required name="username" value="{{ old('_account_form') === (string) $account->id ? old('username') : $account->username }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                        <label class="text-sm">Email<input required type="email" name="email" value="{{ old('_account_form') === (string) $account->id ? old('email') : $account->email }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                        <label class="text-sm">Số điện thoại<input name="phone" value="{{ old('_account_form') === (string) $account->id ? old('phone') : $account->phone }}" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                        <label class="text-sm">Mật khẩu mới (để trống nếu không đổi)<input type="password" name="password" minlength="8" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                        <label class="text-sm">Nhập lại mật khẩu mới<input type="password" name="password_confirmation" minlength="8" class="mt-1 w-full rounded-lg border border-stone-300 p-2"></label>
                        <label class="text-sm">Vai trò<select name="role" class="mt-1 w-full rounded-lg border border-stone-300 p-2"><option value="customer" @selected(!$account->is_admin)>Khách hàng</option><option value="admin" @selected($account->is_admin)>Quản trị viên</option></select></label>
                        <div class="sm:col-span-2"><button class="rounded-lg bg-emerald-700 text-white px-4 py-2">Lưu thay đổi</button></div>
                    </form>
                </details>
            @empty
                <p class="text-stone-500">Không tìm thấy tài khoản.</p>
            @endforelse
            {{ $accounts->links() }}
        </section>
    </main>
</body>
</html>
