# ADR 0005: Recording downloads through magic links

- **Status:** Accepted
- **Date:** 2026-12-04

## Context

PR #46 let people download a performance's video through Plaan without a Jellyfin account. The download was a proxy endpoint behind `auth` and `verified`. Someone could use it if they could open the performance page, or if they had written an approved technical plan for that night.

In practice the people who want the video most often can't log in. Performers are frequently not registered in Plaan at all, so they can't be added to a team or a performance's staff. The announcement email went to plan authors, plus on-stage house staff as blind copies. A group member who did have access had no way to share the video with the rest of the cast, because any link they forwarded asked for a login.

## Decision

The video is downloaded through a **bearer magic link**, built on the `cesargb/laravel-magiclink` package that login links already use. Anyone holding the link can download until it expires. The old login-only endpoint (`GET /performances/{id}/recording/download`) is removed.

- **Following a link opens a download page; it does not download.** Mail and chat services (Gmail, Messenger) open every link they carry to check or preview it, and must not start a 10 GB download or a `recording_downloaded` entry. The page shows the performance, the file name and size, the link holder's name ("Lingi jagas" or "Link saadeti", never their email address) and the expiry. Its "Alusta allalaadimist" button POSTs to `/magiclink/{token}/download`, which answers with a signed GET address good for 24 hours (never past the link's own expiry); the browser fetches the video there. Scanners don't submit forms, and the GET keeps resuming a dropped download working. The signed address has no rate limit of its own — the signature and the download slots guard it. Viewing the page writes nothing to the activity log. The page is `noindex`, sends no referrer and carries no Open Graph tags, so a chat preview doesn't name the performance.
- **A link is the credential.** It has a 64-character random secret, its action is HMAC-signed by the package, and it is valid for 30 days by default (`JELLYFIN_DOWNLOAD_LINK_DAYS`). It has no visit limit, because a resumed 10 GB download and a forwarded email both mean many visits.
- **A link names the performance, not a file.** If the crew re-links a corrected video, links already sent serve the new one.
- **A link records whom it was made for or by.** For an email that's the recipient; for the copy button it's the person who pressed it. Creating a link (`recording_download_link_created`) and every download (`recording_downloaded`, first byte only, not resumes) are written to the activity log under that user. The download entry also records the IP, user agent, magic link id, the source (`email` or `copied`), and the account that was logged in, if any.
- **Every email recipient gets their own letter and their own link.** The blind copy to on-stage house staff is dropped, because a shared letter would put every download down to the author it was addressed to.
- **Links are created by:** anyone who can open the performance page (its staff included), and anyone who can open an *approved* technical plan for that night, from the plan's details page. An unapproved plan doesn't count, since anyone with a login can file a plan against any night.
- **A link that can't be followed** shows "Link on aegunud" (410) when it exists but has run out, or "Linki ei leitud" (404) when it doesn't exist. This replaces the package's bare `forbidden` app-wide, so login links get it too.
- **Rate limit:** 30 requests per 10 minutes per IP on the magic link route. The package's own limiter has no key, so it was one bucket shared by every visitor. The app redefines it, keyed by IP.

## Consequences

- Forwarding is the point: the activity log names the person the link was issued to, not necessarily the person who downloaded. The UI and the email say so: "Selle lingiga saab videot alla laadida Plaani sisse logimata - jaga linki ainult esinejatega."
- A link can't be revoked before it expires. Deleting its row from `magic_links` is the only way.
- Download links in emails sent before this change now return 404. A fresh link can be copied from the performance page.
- Login and download links share the rate limit and the invalid-link page.
- Expired links stay in `magic_links` (nothing prunes them), which is what lets the invalid-link page tell expired from unknown.

## Considered options

- **The link starts the download directly.** Simplest, and how this shipped at first, but link scanners in mail and chat opened it, starting downloads and filling the activity log with downloads nobody made.
- **A plain `?download=1` link on the download page.** Scanners that crawl the page they opened would follow it too.
- **The button's POST streams the video itself.** One request fewer, but a download started by a POST can't be resumed by the browser.

- **Keep the login gate and invite performers to register.** This keeps downloads tied to accounts, but needs every performer to sign up before they can see a video of themselves, and peers still can't share it.
- **Laravel signed URLs.** These are stateless, but there's no record of whom a URL was issued to, and they can't be told apart from a tampered URL to show an "expired" page. The magic link table already does both.
- **Pin a link to one recording.** This is safer if a video is replaced by mistake, but a corrected re-link would break every link already sent out.
- **Keep blind copies with one shared link.** Fewer emails, but downloads by on-stage staff would be logged under the carrying author.
