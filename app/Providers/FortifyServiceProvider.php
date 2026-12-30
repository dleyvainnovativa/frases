<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\PasswordResetLinkRequestResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /** The hash of a random password that nobody knows. */
    private const UNUSED_HASH = '$2y$12$CYOQjD9Z1Xvw9ghzxZzxpOMRwIXJ6UtjXjEn08nu/WXFbn7TV.jGa';

    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkRequestResponse::class);
    }

    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // A disabled account gets the same answer as a wrong password.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->string('email'))->first();

            // Checking a password every time keeps the answer equally slow for unknown addresses.
            $matches = Hash::check((string) $request->string('password'), $user->password ?? self::UNUSED_HASH);

            return $matches && $user?->isActive() ? $user : null;
        });
        Fortify::loginView('auth.login');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::confirmPasswordView('auth.confirm-password');

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(app(LoginRateLimiter::class)->throttleKeyFor($request)));
    }
}
