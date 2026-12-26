<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\Accounts\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $resetUrl = static fn (User $user, #[\SensitiveParameter] string $token): string => rtrim(config('accounts.frontend_url'), '/')
            .'/reset-password#'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], '', '&', PHP_QUERY_RFC3986);

        ResetPassword::createUrlUsing($resetUrl);
        ResetPassword::toMailUsing(static function (User $user, #[\SensitiveParameter] string $token) use ($resetUrl): MailMessage {
            $url = $resetUrl($user, $token);

            return (new MailMessage)
                ->subject('إعادة تعيين كلمة المرور | iLink')
                ->action('تغيير كلمة المرور', $url)
                ->view([
                    'html' => 'emails.auth.reset',
                    'text' => 'emails.auth.reset-text',
                ], [
                    'resetUrl' => $url,
                    'minutes' => (int) config('auth.passwords.users.expire'),
                ]);
        });
    }
}
