<?php

namespace App\Providers;

use Admin9\OidcServer\Contracts\ReauthenticationHandler;
use Admin9\OidcServer\Http\Controllers\OidcController;
use Admin9\OidcServer\Http\Middleware\EnforceAuthorizationPolicy;
use Admin9\OidcServer\Services\AuthorizationFlow;
use Admin9\OidcServer\Services\AuthorizationTransactions;
use Admin9\OidcServer\Services\OidcAuthorizationServer;
use App\Enums\UserRole;
use App\Http\Controllers\Sso\PortalOidcController;
use App\Http\Middleware\PortalAuthorizationPolicy;
use App\Models\AcademicSession;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Sso\EligibilityAwareAuthorizationFlow;
use App\Services\Sso\PortalAuthorizationServer;
use App\Services\Sso\PortalAuthorizationTransactions;
use App\Services\Sso\PortalReauthenticationHandler;
use App\Services\Sso\StudentSessionLifecycle;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReauthenticationHandler::class, PortalReauthenticationHandler::class);
        $this->app->bind(AuthorizationFlow::class, EligibilityAwareAuthorizationFlow::class);
        $this->app->bind(AuthorizationTransactions::class, PortalAuthorizationTransactions::class);
        $this->app->bind(OidcAuthorizationServer::class, PortalAuthorizationServer::class);
        $this->app->bind(OidcController::class, PortalOidcController::class);
        $this->app->bind(EnforceAuthorizationPolicy::class, PortalAuthorizationPolicy::class);

        $helperPath = app_path('Helpers/init.php');

        if (file_exists($helperPath)) {
            require_once $helperPath;
        }
    }

    public function boot(): void
    {
        View::composer(['layouts.*', 'livewire.auth.*'], function ($view) {
            $sessionName = config('university.fallback_session');

            if (Schema::hasTable('academic_sessions')) {
                $sessionName = AcademicSession::where('is_current', true)->value('name') ?? $sessionName;
            }

            $view->with('currentSessionName', $sessionName);
        });

        Blade::if('hasPermission', function (string ...$permissions): bool {
            $user = auth()->user();

            if (! $user) {
                return false;
            }

            // Super Admin inherently bypasses permission checks
            if ($user->role === UserRole::SUPER_ADMIN) {
                return true;
            }

            foreach ($permissions as $permission) {
                if ($user->hasPermission($permission)) {
                    return true;
                }
            }

            return false;
        });

        Event::listen(Login::class, function (Login $event) {
            /** @var User $user */
            $user = $event->user;

            app(AuditLogService::class)->record(
                module: 'auth',
                action: 'auth.login',
                description: "{$user->name} ({$user->email}) logged into the E-Portal.",
                auditable: $user,
                oldValues: null,
                newValues: ['guard' => $event->guard, 'remember' => $event->remember],
                actor: $user
            );

            app(StudentSessionLifecycle::class)->recordAuthentication(request(), $user);
        });

        Event::listen(Logout::class, function (Logout $event) {
            if (! $event->user) {
                return;
            }

            /** @var User $user */
            $user = $event->user;

            app(AuditLogService::class)->record(
                module: 'auth',
                action: 'auth.logout',
                description: "{$user->name} ({$user->email}) logged out of the E-Portal.",
                auditable: $user,
                oldValues: null,
                newValues: ['guard' => $event->guard],
                actor: $user
            );

            app(StudentSessionLifecycle::class)->clear(request());
        });

        Event::listen(Failed::class, function (Failed $event) {
            $email = $event->credentials['email'] ?? 'unknown';

            app(AuditLogService::class)->record(
                module: 'auth',
                action: 'auth.login_failed',
                description: "Failed login attempt for email: {$email}.",
                auditable: $event->user,
                oldValues: null,
                newValues: ['email' => $email, 'guard' => $event->guard],
                actor: null
            );
        });
    }
}
