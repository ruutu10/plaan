<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signing in as somebody else, and back. A developer troubleshooting what an
 * account sees takes that account's place in their own session: every screen,
 * every permission and every write is the account's from then on, exactly as
 * if its owner had signed in. The one thing the session remembers is who is
 * really at the keyboard, so the way back needs no second login.
 *
 * No remember-me cookie is ever written for the account taken over — closing
 * the browser must not leave anybody signed in as somebody they are not — and
 * signing out ends the whole session, the developer's included.
 *
 * Both ways answer with a full page load rather than an Inertia visit: the
 * persistent layout (the sidebar, its menu and the name in it) is only built
 * once per page load, and would otherwise go on showing the previous account.
 */
class ImpersonationController extends Controller
{
    /**
     * Where the session keeps the id of the developer behind the impersonation.
     */
    public const SESSION_KEY = 'impersonator_id';

    /**
     * Sign in as the account. Who may, and as whom, is
     * {@see UserPolicy::impersonate()}.
     */
    public function store(Request $request, User $user): Response
    {
        Gate::authorize('impersonate', $user);

        $impersonator = $request->user();

        Auth::login($user);

        $request->session()->put(self::SESSION_KEY, $impersonator->id);

        $this->audit($impersonator, $user, 'impersonation_started', 'Impersonation of %s started by %s');

        return Inertia::location(route('dashboard'));
    }

    /**
     * Give the session back to the developer behind it, and take them to the
     * account they were looking at. A developer whose own account has since
     * gone has nothing to return to, so the session is simply ended.
     */
    public function destroy(Request $request): Response
    {
        $impersonatorId = $request->session()->pull(self::SESSION_KEY);

        abort_if($impersonatorId === null, 403);

        $impersonated = $request->user();
        $impersonator = User::query()->whereKey($impersonatorId)->first();

        if ($impersonator === null) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return Inertia::location(route('login'));
        }

        Auth::login($impersonator);

        $this->audit($impersonator, $impersonated, 'impersonation_stopped', 'Impersonation of %s ended by %s');

        return Inertia::location(route('admin.users.edit', $impersonated));
    }

    /**
     * Put the start or end of an impersonation on the audit trail, filed under
     * the account taken over and caused by the developer who took it. What is
     * done in between is filed under the account alone, so these entries are
     * what tell its owner's own actions from a developer's.
     */
    private function audit(User $impersonator, User $impersonated, string $event, string $description): void
    {
        Log::notice(sprintf($description, 'an account', 'a developer'), [
            'event' => $event,
            'user_id' => $impersonated->id,
            'impersonator_id' => $impersonator->id,
        ]);

        activity()
            ->performedOn($impersonated)
            ->causedBy($impersonator)
            ->event($event)
            ->log(sprintf($description, $impersonated->name, $impersonator->name));
    }

    /**
     * Whether the current session belongs to a developer acting as somebody
     * else.
     */
    public static function isImpersonating(): bool
    {
        return self::impersonator() !== null;
    }

    /**
     * The developer behind the current session's impersonation, if any.
     */
    public static function impersonator(): ?User
    {
        $request = request();

        if (! $request->hasSession() || ! $request->session()->has(self::SESSION_KEY)) {
            return null;
        }

        return User::query()->whereKey($request->session()->get(self::SESSION_KEY))->first();
    }
}
