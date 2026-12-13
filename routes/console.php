<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('team-invitations:prune-expired')
    ->daily()
    ->description('Delete expired team invitations');

Schedule::command('attachments:prune-stale')
    ->weekly()
    ->description('Delete staged uploads never attached to a model');

Schedule::command('planka:import')
    ->daily()
    ->description('Import new shows and performances from the Planka board');

// Nothing chases performers for a missing technical plan on a schedule: the
// reminder is sent by hand from the performance's own page, to the members the
// crew picks — see App\Http\Controllers\PerformanceReminderController.

// Every second day at nine in the morning: this one repeats for as long as the
// gap lasts, so a daily digest was mostly the same letter twice. The lead
// window is a week, which still leaves three or four chances to be read before
// the night arrives, and a morning one is read the same day it lands.
//
// Nine o'clock in the theatre, not on the server — the app runs in UTC, so the
// hour is pinned to the venue zone and stays at nine across a daylight-saving
// change, like every other clock time the house reads.
//
// `*/2` counts days of the month, so a 31-day month runs the 31st and the 1st
// back to back — a day early once in a while, never a run missed.
Schedule::command('performances:remind-missing-technicians')
    ->cron('0 9 */2 * *')
    ->timezone(config('performance.timezone'))
    ->withoutOverlapping()
    ->description('Remind the technical team about upcoming performances missing a technician');

// Daily is plenty: the command's own grace period decides when a plan goes
// quiet, and a few hours either side of it changes nothing for anybody.
Schedule::command('technical-plans:archive')
    ->daily()
    ->description('Archive technical plans whose performance has been played');

// Daily: the library's speech-to-text takes hours to days over a new video, and
// a summary a day late is no loss. Each run only lists who is still waiting —
// the reading itself is queued, one recording at a time — so it is cheap even
// on a week of nights waiting at once.
Schedule::command('performances:summarise-recordings')
    ->daily()
    ->withoutOverlapping()
    ->description('Write plot summaries for recordings whose subtitles have arrived');

// Weekly: a performance moving to archived changes nothing anybody is waiting
// on — every listing that cares whether a night is still to come asks the date,
// not the status — so the tidying can happen on the house's own quiet day. The
// command's grace period keeps a show that ran late from being filed away while
// it is still on.
Schedule::command('performances:archive')
    ->weekly()
    ->description('Archive performances whose night has been played');

// Daily: a draft a week past its night with nobody having confirmed it is not
// going to be confirmed now. The hour is irrelevant against a week's cutoff.
// The command soft-deletes on purpose — the Planka import would register a
// hard-deleted draft again off the same card the next morning.
Schedule::command('performances:prune-drafts')
    ->daily()
    ->withoutOverlapping()
    ->description('Delete draft performances left unconfirmed a week past their date');

// Weekly: it walks the whole library and only ever finds the episodes nobody
// has described yet, so most runs have little or nothing to do
Schedule::command('performances:summarise-backfill')
    ->weekly()
    ->withoutOverlapping()
    ->description('Write plot summaries into Jellyfin for undescribed episodes with subtitles');
