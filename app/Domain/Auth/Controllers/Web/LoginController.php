<?php

namespace App\Domain\Auth\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Notification\Models\Notification;
use App\Domain\User\Models\User;
use App\Domain\Audit\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct(private AuditService $auditService) {}

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if ($user && $user->isLocked()) {
            return back()->withErrors(['username' => 'Compte temporairement bloque. Reessayez dans quelques minutes.'])->withInput();
        }

        if (Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                return back()->withErrors(['username' => 'Ce compte est desactive.'])->withInput();
            }

            if ($user->hasRole('agent_cidec')) {
                Auth::logout();
                return back()->withErrors(['username' => 'Les agents CIDEC doivent utiliser l\'application mobile.'])->withInput();
            }

            $user->update(['last_login_at' => now(), 'failed_login_attempts' => 0, 'locked_until' => null]);

            $this->auditService->log('login', 'auth', $user->id, $request, 200, 'web', $user->id);

            $redirectTo = $this->resolveLandingUrl($user);
            return redirect()->intended($redirectTo);
        }

        if ($user) {
            $attempts = $user->failed_login_attempts + 1;
            $update = ['failed_login_attempts' => $attempts];
            if ($attempts >= 3) {
                $update['locked_until'] = now()->addMinutes(15);
                $user->update($update);
                $this->notifyAdminsAccountLocked($user);
            } else {
                $user->update($update);
            }
        }

        return back()->withErrors(['username' => 'Identifiants incorrects.'])->withInput();
    }

    private function resolveLandingUrl(User $user): string
    {
        $roleLandings = [
            'admin_sodeci'      => '/dashboard',
            'supervisor_sodeci' => '/dashboard',
            'supervisor_cidec'  => '/dashboard',
            'agent_dbcg'        => '/f01',
            'validateur_dbcg'   => '/f01',
            'agent_dla'         => '/f04',
            'validateur_dla'    => '/f04',
            'agent_dfc'         => '/f06',
            'validateur_dfc'    => '/f06',
            'agent_dcgfl'       => '/f03',
            'validateur_dcgfl'  => '/f03',
            'finance_dbcg'      => '/f01',
            'finance_dfc'       => '/f06',
            'validateur_sodeci' => '/dashboard',
        ];

        foreach ($roleLandings as $role => $url) {
            if ($user->hasRole($role)) {
                return $url;
            }
        }

        if ($user->hasPermissionTo('dashboard.view')) {
            return '/dashboard';
        }

        if ($user->hasPermissionTo('program.view')) {
            return '/f01';
        }

        if ($user->hasPermissionTo('vehicle.view')) {
            return '/vehicles';
        }

        return '/notifications';
    }

    private function notifyAdminsAccountLocked(User $lockedUser): void
    {
        $admins = User::role('admin_sodeci')->where('is_active', true)->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'type' => 'account_locked',
                'title' => 'Compte verrouille',
                'message' => "Le compte de {$lockedUser->full_name} ({$lockedUser->username}) a ete verrouille apres 3 tentatives de connexion echouees.",
                'data' => [
                    'locked_user_id' => $lockedUser->id,
                    'locked_user_username' => $lockedUser->username,
                    'locked_until' => $lockedUser->locked_until?->toIso8601String(),
                ],
            ]);
        }
    }

    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            $this->auditService->log('logout', 'auth', $user->id, $request, 200, 'web', $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
