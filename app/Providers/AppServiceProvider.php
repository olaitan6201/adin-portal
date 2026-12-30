<?php

namespace App\Providers;

use App\Services\Audit\AuditLogService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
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

            if (!$user) {
                return false;
            }

            // Super Admin inherently bypasses permission checks
            if ($user->role === \App\Enums\UserRole::SUPER_ADMIN) {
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
            /** @var \App\Models\User $user */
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
        });

        Event::listen(Logout::class, function (Logout $event) {
            if (!$event->user) {
                return;
            }

            /** @var \App\Models\User $user */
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
