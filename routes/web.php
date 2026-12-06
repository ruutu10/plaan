<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ClaudeReasoningLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormatController;
use App\Http\Controllers\FormatPageController;
use App\Http\Controllers\MagicLoginController;
use App\Http\Controllers\ManualController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\PerformancePageController;
use App\Http\Controllers\PerformancePlankaImportController;
use App\Http\Controllers\PerformancePlotSummaryController;
use App\Http\Controllers\PerformanceRecordingController;
use App\Http\Controllers\PerformanceReminderController;
use App\Http\Controllers\PerformanceStaffController;
use App\Http\Controllers\RecordingDownloadController;
use App\Http\Controllers\Teams\TeamAdminController;
use App\Http\Controllers\Teams\TeamAdminMemberController;
use App\Http\Controllers\Teams\TeamAdminPageController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\TechnicalPlanCommentController;
use App\Http\Controllers\TechnicalPlanController;
use App\Http\Controllers\Users\ImpersonationController;
use App\Http\Controllers\Users\UserAdminController;
use App\Http\Controllers\Users\UserRoleController;
use App\Models\ClaudeReasoningLog;
use App\Models\Performance;
use App\Models\TechnicalPlan;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Every screen of the signed-in back office is served under /admin — the
// dashboard, the formats, the plan overview and the crew's own listings alike.
// What stays outside it is what a performer meets without an account: the
// welcome page, the manual, and the technical-plan wizard under /tehnikaplaan,
// which is the whole of the application for most of the people who use it.
// The JSON APIs keep to /api, whichever side of that line they are read from.

Route::inertia('/', 'Welcome')->name('home');

// The user manual. Open to everyone: a performer who has not signed in yet is
// exactly the reader most likely to need it.
Route::get('abi', ManualController::class)->name('manual');

// The login page's third door, beside the password and passkey ones Fortify
// owns: mail the address the visitor typed a one-time link that signs them in.
// Shares its controller with the plan wizard's own login step further down.
Route::post('login/magic-link', [MagicLoginController::class, 'send'])
    ->middleware(['guest', 'throttle:6,1,magic-link'])
    ->name('login.magic-link');

// Generic, model-agnostic file staging shared by any feature that needs
// attachments (see App\Concerns\HasAttachments).
Route::prefix('api/attachments')->name('attachments.')->group(function () {
    // Putting a file on the server — and discarding one again — is only for
    // signed-in users; every feature that offers uploads sits behind a login.
    Route::middleware('auth')->group(function () {
        Route::post('/', [AttachmentController::class, 'store'])->name('store')->middleware('throttle:20,1,attachments-store');
        Route::delete('{uuid}', [AttachmentController::class, 'destroy'])->name('destroy')->middleware('throttle:20,1,attachments-destroy');
    });

    // Reading a stored file stays open: a plan shared by its public link must
    // be readable — attachments included — without an account.
    Route::get('{uuid}', [AttachmentController::class, 'show'])->name('show');
});

// Inertia-rendered wizard pages.
Route::prefix('tehnikaplaan')->name('technical-plan.')->group(function () {
    Route::get('/', [TechnicalPlanController::class, 'index'])->name('index');
    Route::get('p/{plan:token}', [TechnicalPlanController::class, 'public'])->name('public');
});

// The overview of the plans that have been written, whatever state they are in.
// Open to every signed-in user, because how far it reaches is the listing's own
// question rather than the door's: holders of the view-all permission (the
// "technician" role) are shown the whole house, everybody else their own plans,
// their groups' and those of the nights they are on the staff of — see
// App\Models\TechnicalPlan::listableBy().
Route::get('admin/technical-plans', [TechnicalPlanController::class, 'overview'])
    ->middleware(['auth'])
    ->name('technical-plans.index');

// A single plan's details, opened from a row of the overview above. Guarded by
// the same reach as the listing, checked in the controller against the plan.
Route::get('admin/technical-plans/{plan:token}', [TechnicalPlanController::class, 'showDetails'])
    ->middleware(['auth'])
    ->name('technical-plans.show');

// Changing a plan's status from its details page is a right of its own — held
// by the same "technician" role, but not implied by being able to merely view it.
Route::patch('admin/technical-plans/{plan:token}', [TechnicalPlanController::class, 'updateStatus'])
    ->middleware(['auth', 'can:'.TechnicalPlan::EDIT_ALL_PERMISSION])
    ->name('technical-plans.update-status');

// Moving a plan to a different night — a plan written before its evening was on
// the books, once it is. The crew's own right, the same as the status above.
Route::patch('admin/technical-plans/{plan:token}/performance', [TechnicalPlanController::class, 'updatePerformance'])
    ->middleware(['auth', 'can:'.TechnicalPlan::EDIT_ALL_PERMISSION])
    ->name('technical-plans.update-performance');

// JSON API consumed by the technical-plan wizard frontend.
Route::prefix('api/tehnikaplaan')
    ->name('technical-plan.')
    ->group(function () {
        // The first step of the flow is always to log the user in: e-mailing a
        // magic link is the only action available before authentication.
        Route::post('login', [MagicLoginController::class, 'send'])->name('login')->middleware('throttle:6,1,magic-link');

        // Reading a plan's conversation stays open, like the plan itself: a
        // share link opens the whole overview page without an account, and what
        // has been said about the plan is part of what that page shows. Only
        // the writers' names travel with it, never their addresses.
        Route::get('plans/{plan:token}/comments', [TechnicalPlanCommentController::class, 'index'])
            ->name('comments.index')
            ->middleware('throttle:60,1,plan-comments-index');

        // Every plan action requires an authenticated user.
        Route::middleware(['auth', 'throttle:200,1'])
            ->group(function () {
                Route::post('/', [TechnicalPlanController::class, 'store'])->name('store');
                Route::post('lookup', [TechnicalPlanController::class, 'lookup'])->name('lookup');
                Route::get('performances', [TechnicalPlanController::class, 'performances'])->name('performances');
                // Reusing a cue the performer already has on an earlier plan:
                // the listing, and the copy that stages one for this plan.
                Route::get('sounds', [TechnicalPlanController::class, 'sounds'])->name('sounds');
                Route::post('sounds/{uuid}/reuse', [TechnicalPlanController::class, 'reuseSound'])->name('sounds.reuse');
                Route::post('ai-review', [TechnicalPlanController::class, 'aiReview'])->name('ai')->middleware('throttle:15,10,plan-ai-review');
                Route::get('plans/{plan:token}', [TechnicalPlanController::class, 'show'])->name('show');
                Route::post('plans/{plan:token}/copy', [TechnicalPlanController::class, 'copy'])->name('copy');
                // A technician confirming a submitted plan from its overview
                // page — the details page's status change, in a single click.
                Route::post('plans/{plan:token}/confirm', [TechnicalPlanController::class, 'confirm'])
                    ->name('confirm')
                    ->middleware('can:'.TechnicalPlan::EDIT_ALL_PERMISSION);
                // Saying something about a plan. Throttled well under the group's
                // own allowance: a comment is typed by hand, and a burst of them
                // is a mailbox filling up on the far side.
                Route::post('plans/{plan:token}/comments', [TechnicalPlanCommentController::class, 'store'])
                    ->name('comments.store')
                    ->middleware('throttle:20,10,plan-comments-store');
                // Taking a remark back off a plan: its writer's own right, and
                // the crew's over any of them.
                Route::delete('plans/{plan:token}/comments/{comment}', [TechnicalPlanCommentController::class, 'destroy'])
                    ->name('comments.destroy');
            });
    });

// Inertia-rendered format-management pages. Each is a shell: what it lists and
// what it saves travels over the JSON API below, so the browser is served by
// the same endpoints as any other client.
Route::prefix('admin')->middleware(['auth', 'verified'])->group(function () {
    Route::get('formats', [FormatPageController::class, 'index'])->name('formats.index');
    Route::get('formats/{format}/edit', [FormatPageController::class, 'edit'])->name('formats.edit');

    // A single performance's own details, reached from the format's edit page.
    // Scoped bindings tie the performance to the format in the URL, matching
    // the JSON API this shell reads from.
    Route::get('formats/{format}/performances/{performance}', [PerformancePageController::class, 'show'])
        ->name('formats.performances.show')
        ->scopeBindings();
});

// A fresh link that downloads a night's video with no login, for the copy
// button. Following it opens the download page through the magic link route —
// see App\Actions\MagicLink\DownloadPerformanceRecording.
Route::post('performances/{performance}/recording/download-links', [PerformanceRecordingController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:30,1,recording-download-link'])
    ->name('performances.recording.download-links.store');

// The download page's button: no login, the link's token is the key. It answers
// with a short-lived signed address the browser then fetches the video from,
// resuming a dropped download there without counting against the link's rate
// limit; the signature and the download slots are its guard.
Route::post('magiclink/{token}/download', [RecordingDownloadController::class, 'store'])
    ->middleware('throttle:magiclink')
    ->name('recording-downloads.store');
Route::get('recording-downloads/{magicLink}', [RecordingDownloadController::class, 'show'])
    ->name('recording-downloads.show');

// JSON API for format management. A user reaches the formats of the groups they
// belong to and no others; holders of App\Models\Format::EDIT_ALL_PERMISSION
// reach every format in the house.
Route::prefix('api/formats')
    ->name('api.formats.')
    ->middleware(['auth', 'verified', 'throttle:200,1'])
    ->group(function () {
        Route::get('/', [FormatController::class, 'index'])->name('index');
        Route::post('/', [FormatController::class, 'store'])->name('store');
        Route::get('{format}', [FormatController::class, 'show'])->name('show');
        Route::patch('{format}', [FormatController::class, 'update'])->name('update');
        Route::delete('{format}', [FormatController::class, 'destroy'])->name('destroy');

        // What the AI made of the cards this format was built from. A debugging
        // aid for the house's own people, so the permission alone governs it —
        // the listings decide which formats a user is offered it on.
        Route::get('{format}/claude-logs', [ClaudeReasoningLogController::class, 'forFormat'])
            ->middleware('can:'.ClaudeReasoningLog::VIEW_PERMISSION)
            ->name('claude-logs');

        // A format's dated performances. Scoped bindings tie the performance to the format
        // in the URL, so one format's id can never reach another's performance.
        Route::prefix('{format}/performances')
            ->name('performances.')
            ->scopeBindings()
            ->group(function () {
                Route::get('/', [PerformanceController::class, 'index'])->name('index');
                Route::post('/', [PerformanceController::class, 'store'])->name('store');
                Route::get('{performance}', [PerformanceController::class, 'show'])->name('show');
                Route::patch('{performance}', [PerformanceController::class, 'update'])->name('update');
                Route::delete('{performance}', [PerformanceController::class, 'destroy'])->name('destroy');

                // Chase this night's performers about the technical plan
                // nobody has handed in. Sent by hand, to the members of the
                // playing group the crew picks; nothing sends it on a schedule.
                Route::post('{performance}/reminders', [PerformanceReminderController::class, 'store'])
                    ->name('reminders.store');

                // Staff put on this night by hand, beside whoever the Planka
                // card names. Only hand-added rows can be taken off again.
                Route::post('{performance}/staff', [PerformanceStaffController::class, 'store'])
                    ->name('staff.store');
                Route::delete('{performance}/staff/{staffing}', [PerformanceStaffController::class, 'destroy'])
                    ->name('staff.destroy');

                // Read the board again for this one performance, now, instead
                // of waiting for the nightly run. Narrowed to its own card; the
                // crew alone may ask — see
                // App\Policies\PerformancePolicy::reimportFromPlanka(). Every
                // press is a fresh, paid reading by the model, so it is
                // throttled well under the group's.
                Route::post('{performance}/planka-import', [PerformancePlankaImportController::class, 'store'])
                    ->name('planka-import')
                    ->middleware('throttle:10,45,planka-import');

                // Read the plot off the recording's subtitles again, now. The
                // crew's — see PerformancePolicy::regeneratePlotSummary() — and
                // each press is a fresh, paid reading by the model.
                Route::post('{performance}/plot-summary', [PerformancePlotSummaryController::class, 'store'])
                    ->name('plot-summary.store')
                    ->middleware('throttle:10,60,plot-summary');

                Route::get('{performance}/claude-logs', [ClaudeReasoningLogController::class, 'forPerformance'])
                    ->middleware('can:'.ClaudeReasoningLog::VIEW_PERMISSION)
                    ->name('claude-logs');
            });
    });

// The house's overview of every performance, whatever format it belongs to and
// whichever group plays it. Opened by the performance view-all permission (the
// "technician" and "staff" roles), which is also what decides how far the listing
// itself reaches; everybody else keeps to their own groups' formats above.
// Changing a performance is a right of its own and stays with the crew — see
// Performance::EDIT_ALL_PERMISSION and the API routes above.
Route::get('admin/performances', [PerformanceController::class, 'overview'])
    ->middleware(['auth', 'verified', 'can:'.Performance::VIEW_ALL_PERMISSION])
    ->name('admin.performances.index');

// The audit trail every state change in the house is kept in — see
// App\Concerns\LogsModelActivity. Open to the technicians alone.
Route::get('admin/audit-log', [AuditLogController::class, 'index'])
    ->middleware(['auth', 'verified', 'can:'.AuditLogController::VIEW_PERMISSION])
    ->name('admin.audit-log.index');

// Inertia-rendered team-management pages, shells like the show ones above.
// These are the admin's view of the groups themselves; a user's own team
// settings live under /settings/teams (see routes/settings.php).
Route::prefix('admin')->middleware(['auth', 'verified'])->group(function () {
    Route::get('teams', [TeamAdminPageController::class, 'index'])->name('admin.teams.index');
    Route::get('teams/{team:id}/edit', [TeamAdminPageController::class, 'edit'])->name('admin.teams.edit');
});

// JSON API for team management. A user reaches the teams they belong to and no
// others; holders of App\Models\Team::EDIT_ALL_PERMISSION reach every team in
// the house. The team is bound by id rather than its slug, which follows the
// name and would go stale the moment a team is renamed here.
Route::prefix('api/teams')
    ->name('api.teams.')
    ->middleware(['auth', 'verified', 'throttle:200,1'])
    ->group(function () {
        Route::get('/', [TeamAdminController::class, 'index'])->name('index');
        Route::post('/', [TeamAdminController::class, 'store'])->name('store');
        Route::get('{team:id}', [TeamAdminController::class, 'show'])->name('show');
        Route::patch('{team:id}', [TeamAdminController::class, 'update'])->name('update');
        Route::delete('{team:id}', [TeamAdminController::class, 'destroy'])->name('destroy');

        // Who belongs to the team, and as what.
        Route::prefix('{team:id}/members')
            ->name('members.')
            ->group(function () {
                Route::post('/', [TeamAdminMemberController::class, 'store'])->name('store');
                Route::patch('{user}', [TeamAdminMemberController::class, 'update'])->name('update');
                Route::delete('{user}', [TeamAdminMemberController::class, 'destroy'])->name('destroy');
            });
    });

// Inertia-rendered account-management pages, shells like the team ones above.
// Everything here belongs to the technicians alone: the listing is the whole
// house, and the roles handed out on it carry every right the application has.
// Unlike a team, an account has no owner to ask, so the permission decides the
// whole screen and the guard sits here rather than inside the controller.
Route::prefix('admin')->middleware(['auth', 'verified', 'can:'.User::MANAGE_PERMISSION])->group(function () {
    Route::get('users', [UserAdminController::class, 'overview'])->name('admin.users.index');
    Route::get('users/{user}/edit', [UserAdminController::class, 'edit'])->name('admin.users.edit');
});

// Signing in as somebody else to troubleshoot what they see, and back. Who may
// start one is App\Policies\UserPolicy::impersonate(); the way back is open to
// any session that started one, whatever the account it now runs as may do —
// it may be unverified, so `verified` is left off.
Route::post('admin/users/{user}/impersonate', [ImpersonationController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('admin.users.impersonate');
Route::delete('impersonation', [ImpersonationController::class, 'destroy'])
    ->middleware('auth')
    ->name('impersonation.destroy');

// Finding an account by name, for any screen that adds a person to something —
// a night's staff, say. Wider than the account screens below, so it answers to
// App\Policies\UserPolicy::search() rather than to their permission, and a few
// names at a time: never the whole house in one answer. Registered ahead of
// them so `{user}` does not take "search" for an id.
Route::get('api/users/search', [UserAdminController::class, 'search'])
    ->middleware(['auth', 'verified', 'throttle:60,1,users-search'])
    ->name('api.users.search');

// JSON API behind those pages, guarded by the same permission rather than by
// what the reader belongs to — an account is nobody's to keep but the crew's.
// Handing out a role is a right of its own on top of it; see UserRoleController.
Route::prefix('api/users')
    ->name('api.users.')
    ->middleware(['auth', 'verified', 'can:'.User::MANAGE_PERMISSION, 'throttle:200,1'])
    ->group(function () {
        Route::get('/', [UserAdminController::class, 'index'])->name('index');
        Route::post('/', [UserAdminController::class, 'store'])->name('store');
        Route::get('{user}', [UserAdminController::class, 'show'])->name('show');
        Route::patch('{user}', [UserAdminController::class, 'update'])->name('update');

        // Which roles the account holds. The role is named rather than
        // numbered: the name is what the permission tables are written with,
        // and what a log line has to be readable by a year from now.
        Route::prefix('{user}/roles')
            ->name('roles.')
            ->group(function () {
                Route::post('/', [UserRoleController::class, 'store'])->name('store');

                // Naming the role turns on Laravel's implicit scoping, which
                // would look the role up through the ones the account already
                // holds — and answer "no such page" for a role it does not.
                // Taking away a role nobody holds is the state being asked for,
                // not a mistake, so the role is read on its own and a repeated
                // click changes nothing. Only a role that exists nowhere 404s.
                Route::delete('{role:name}', [UserRoleController::class, 'destroy'])
                    ->withoutScopedBindings()
                    ->name('destroy');
            });
    });

// Not scoped to a team: the dashboard shows the signed-in user's own
// invitations, upcoming performances and plans, none of which belong to a
// particular team, so it must stay reachable for a user who is on none.
Route::get('admin/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth-sso.php';
