<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::loginView(fn () => Inertia::render('auth/Login'));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('auth/ForgotPassword', ['status' => session('status')]));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', ['email' => $request->email, 'token' => $request->route('token')]));
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('email', Str::lower($request->string('email')->toString()))->where('active', true)->first();

            return $user && Hash::check($request->string('password')->toString(), $user->password) ? $user : null;
        });
        $this->app->bind(ResetsUserPasswords::class, function () {
            return new class implements ResetsUserPasswords
            {
                public function reset($user, array $input): void
                {
                    validator($input, ['password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()]])->validate();
                    $user->forceFill(['password' => $input['password'], 'remember_token' => Str::random(60)])->save();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }
            };
        });
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(Str::lower($request->string('email')).'|'.$request->ip()));
        RateLimiter::for('office', fn (Request $request) => Limit::perMinute(90)->by((string) $request->user()?->id));
    }
}
