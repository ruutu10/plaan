<?php

namespace App\Providers;

use App\Actions\GrantStaffAccess;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Verified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use SocialiteProviders\Authentik\Provider as AuthentikProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureSocialite();
        $this->configureStaffAccess();
        $this->configureSecureUrls();
        $this->configureMagicLinkRateLimit();
        $this->configureTranslations();
    }

    /**
     * The app's own text is written in Estonian only, in lang/et/*.php. A key
     * looked up under another locale — a queued mail, a test, a stray
     * `setLocale()` — is answered from there rather than shown as the bare
     * key. The framework's own messages still fall back to English as before.
     *
     * See docs/adr/0008-user-facing-text-in-language-files.md.
     */
    protected function configureTranslations(): void
    {
        Lang::handleMissingKeysUsing(function (string $key, array $replace, ?string $locale): ?string {
            if ($locale === 'et') {
                return null;
            }

            $line = Lang::get($key, [], 'et', false);

            // A key naming a whole group answers with an array; only a
            // single message can stand in for the one asked for.
            return is_string($line) && $line !== $key ? $line : null;
        });
    }

    /**
     * Limit how often one address may follow magic links: recording downloads
     * open to anybody holding the link, and login links to anybody holding
     * theirs. The package defines this limiter without keying it, which would
     * put every visitor in one shared bucket; app providers boot after the
     * package's, so this definition replaces it.
     */
    private function configureMagicLinkRateLimit(): void
    {
        RateLimiter::for('magiclink', fn (Request $request): Limit => Limit::perMinutes(10, 30)->by((string) $request->ip()));
    }

    protected function configureSecureUrls(): void
    {
        // Determine if HTTPS should be enforced
        $enforceHttps = $this->app->environment(['production', 'staging'])
            && ! $this->app->runningUnitTests();

        // Force HTTPS for all generated URLs
        URL::forceHttps($enforceHttps);

        // Ensure proper server variable is set
        if ($enforceHttps) {
            request()->server->set('HTTPS', 'on');
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }

    /**
     * Take an account into the house the moment its address is proven to be
     * one of the theatre's own — however it came to be proven. This is the only
     * place the grant hangs off for accounts that sign up by hand: an address
     * nobody has answered mail at is not evidence of anything.
     */
    private function configureStaffAccess(): void
    {
        Event::listen(function (Verified $event) {
            // The event only promises somebody with a verifiable address; the
            // grant needs the application's own user.
            if ($event->user instanceof User) {
                app(GrantStaffAccess::class)->handle($event->user);
            }
        });
    }

    /**
     * Register the community Socialite provider for Authentik SSO.
     */
    private function configureSocialite(): void
    {
        Event::listen(function (SocialiteWasCalled $event) {
            $event->extendSocialite('authentik', AuthentikProvider::class);
        });
    }
}
