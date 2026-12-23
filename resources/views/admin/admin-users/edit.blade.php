<x-layouts.dashboard :page-title="'Edit admin user'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="mb-6">
            <a href="{{ route('admin.admin-users.index') }}" class="text-sm font-medium text-blue-700 hover:text-blue-900">← Admin users</a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900">Edit admin user</h1>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.admin-users.update', $adminUser) }}" class="max-w-2xl space-y-5">
            @csrf
            @method('PUT')
            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                <input id="name" name="name" value="{{ old('name', $adminUser->name) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $adminUser->email) }}" required maxlength="255" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="role" class="mb-1 block text-sm font-medium text-slate-700">Role</label>
                <select id="role" name="role" required class="tom-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $adminUser->role->value) === $role->value)>{{ ucfirst($role->value) }}</option>
                    @endforeach
                </select>
                @error('role') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">New password <span class="font-normal text-slate-500">(leave blank to keep current)</span></label>
                <input id="password" name="password" type="password" minlength="12" maxlength="255" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="255" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $adminUser->is_active ? '1' : '0') === '1') class="rounded border-slate-300">
                    Active account
                </label>
                @error('is_active') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.admin-users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save changes</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.admin-users.destroy', $adminUser) }}" class="mt-6 max-w-2xl border-t border-slate-200 pt-5">
            @csrf
            @method('DELETE')
            <p class="mb-3 text-sm text-slate-600">Deleting an account removes it from sign-in and lists while retaining its audit references.</p>
            <button type="submit" class="rounded-lg border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">Delete account</button>
        </form>
    </div>
</x-layouts.dashboard>
