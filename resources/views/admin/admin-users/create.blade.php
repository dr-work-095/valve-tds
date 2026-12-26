<x-layouts.dashboard :page-title="'Add admin user'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    <div class="page-container">
        <div class="mb-4">
            <a href="{{ route('admin.admin-users.index') }}" class="text-link text-sm font-medium">← Admin users</a>
            <h1 class="page-title mt-3">Add admin user</h1>
        </div>

        @if ($errors->any())
            <div role="alert" class="alert alert-error mb-4">
                <ul class="report-error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.admin-users.store') }}" class="page-container--narrow" style="margin: 0; display: flex; flex-direction: column; gap: 1.25rem;">
            @csrf
            <div>
                <label for="name" class="form-label">Name</label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="form-control">
                @error('name') <p class="form-error mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" class="form-control">
                @error('email') <p class="form-error mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="role" class="form-label">Role</label>
                <select id="role" name="role" required class="tom-select form-control">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', 'sales') === $role->value)>{{ ucfirst($role->value) }}</option>
                    @endforeach
                </select>
                @error('role') <p class="form-error mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="form-label">Temporary password</label>
                <input id="password" name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password" class="form-control">
                @error('password') <p class="form-error mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="form-label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password" class="form-control">
            </div>
            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="form-checkbox-label">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') === '1')>
                    Active account
                </label>
                @error('is_active') <p class="form-error mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="form-actions" style="border-top: 0; padding-top: 0;">
                <a href="{{ route('admin.admin-users.index') }}" class="btn btn-outline-neutral">Cancel</a>
                <button type="submit" class="btn btn-primary btn-primary--solid">Create account</button>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
