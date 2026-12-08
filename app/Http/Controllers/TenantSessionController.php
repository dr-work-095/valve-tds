<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use App\Support\UserActivityService;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use PDOException;

class TenantSessionController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function create(): View
    {
        return view('auth.login', [
            'title' => 'Sign in to your workspace',
            'action' => route('login.store'),
            'admin' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        tenancy()->end();

        if (! Auth::guard('web')->attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'The provided credentials are invalid or the account is inactive.',
            ])->onlyInput('email');
        }

        $user = Auth::guard('web')->user();
        $tenant = Tenant::on('central')
            ->where('tenant_uid', $user->tenant_id)
            ->first();

        if ($tenant) {
            tenancy()->initialize($tenant);
            $this->activities->addActivity(
                (int) $user->getKey(),
                null,
                null,
                'User logged in.',
            );
            tenancy()->end();
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof User && $user->tenant_id) {
            $tenant = Tenant::on('central')->where('tenant_uid', $user->tenant_id)->first();

            if ($tenant) {
                try {
                    tenancy()->initialize($tenant);
                    $this->activities->addActivity(
                        (int) $user->getKey(),
                        null,
                        null,
                        'User logged out.',
                    );
                } catch (QueryException|SQLiteDatabaseDoesNotExistException|PDOException $exception) {
                    Log::error('Could not record tenant logout activity because the tenant database is unavailable.', [
                        'tenant_id' => $tenant->getKey(),
                        'user_id' => $user->getKey(),
                        'exception' => $exception,
                    ]);
                } finally {
                    if (tenancy()->initialized) {
                        tenancy()->end();
                    }
                }
            }
        }

        Auth::guard('web')->logout();
        tenancy()->end();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
