# ADR 0006: Signing in as another user

- **Status:** Accepted
- **Date:** 2026-12-06

## Context

When someone reports that a screen looks wrong or an action is refused, the cause usually depends on who they are: their roles, their teams, the performances they staff, the plans they wrote. A technician can read most of this on the account management screen, but can't see what the person actually sees. Reproducing a report means guessing at the person's setup, or asking them for screenshots.

## Decision

A developer can sign in as another user from that user's account screen and act as them until they choose to return.

- **A new `developer` role carries two permissions:** a new `users.impersonate` and the existing `users.manage`. The developer needs `users.manage` to open the account screen the button sits on. Nobody holds the role at first; a technician grants it from the account screen. Estonian labels: "Arendaja" and "Teise kasutajana sisselogimine".
- **Starting** (`POST /admin/users/{user}/impersonate`) logs the session in as the user, stores the developer's id in the session under `impersonator_id`, and opens the dashboard. `UserPolicy::impersonate()` refuses impersonating yourself and starting a second impersonation while one is running. Other developers and technicians can be impersonated.
- **While impersonating, the developer has exactly the user's rights.** Nothing is blocked apart from starting a second impersonation, including the user's own account security settings. That is what makes the session useful for troubleshooting. Activity logged during this time is attributed to the user alone.
- **Every layout shows a banner** naming the user, with "Tagasi oma kontole". It is driven by the shared `auth.impersonator` prop.
- **Returning** (`DELETE /impersonation`) logs the developer back in without a password and opens the user's account screen. It doesn't require `verified`, because the impersonated user may be unverified. If the developer's own account was deleted in the meantime, the session is ended.
- **Logging out ends the whole session.** It doesn't return the developer to their own account. There is no separate time limit, and no remember-me cookie is ever written for the impersonated user.
- **Audit:** `ImpersonationController` writes `impersonation_started` and `impersonation_stopped` to the activity log (subject = user, causer = developer) and a `Log::notice`. There is no event and listener, because logging is the only thing that happens.
- **Available in every environment, production included.** Troubleshooting real data is the point. The permission and the audit trail are the controls.

## Consequences

- An action taken during impersonation can be told apart from the user's own only by its timestamp, falling between that user's `impersonation_started` and `impersonation_stopped` entries.
- A developer impersonating a user can change that user's password, email, two-factor setup and passkeys. The user is the one who would have to notice.
- A developer impersonating a technician has the technician's rights, including granting roles.
- If a session expires during impersonation, the developer's own remember-me cookie, if they have one, signs them back in as themselves, not as the user.

## Considered options

- **Tag every activity entry recorded during impersonation with `impersonated_by`.** This would make attribution precise, but every place that writes activity would need to know about it. Logging start and stop was judged enough.
- **Block account security changes during impersonation.** This was rejected: it would hide parts of the system from troubleshooting, and the audit trail records who was in the session.
- **Refuse impersonating other developers or technicians.** This was rejected: only impersonating yourself and starting a second impersonation are refused.
- **A `developer` role with only `users.impersonate`, granted alongside `technician`.** This keeps each role to one right, but leaves the developer unable to reach the button without a second role.
- **Non-production only.** This is safer, but most reports are about production data.
