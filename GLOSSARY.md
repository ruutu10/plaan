# Plaan

The house's tool for writing, handing in and running technical plans for improv performances.

## Technical plans

**Revision** (_Versioon_):
Which save of a plan's content a copy shows, counted from 1. It moves on only when what the plan says, or the files attached to it, changes.
_Avoid_: Version number (in code), edit count

**Unsaved changes** (_Salvestamata muudatused_):
Content on the editor's screen that the server does not hold yet. A plan never saved consists of nothing else.
_Avoid_: Dirty state, local changes, draft (a draft is a saved plan the crew has not been given)

**Delivered**:
A plan the technical team is holding: submitted, or confirmed by a technician since. Saving a delivered plan saves changes onto it; it is not handed in again.
_Avoid_: Sent, received (that is only the confirmed half)

## Recordings

**Download link** (_Allalaadimislink_):
A secret link that lets whoever holds it download a performance's video without logging in, until it expires. It names the performance, not one file.
_Avoid_: Magic link (that is also the login link), share link (that is a plan's), download URL

**Download page** (_Allalaadimise leht_):
What a download link opens: the performance, the file and who the link belongs to, with a button that starts the download. Opening it downloads nothing.
_Avoid_: Landing page, preview page

**Link holder** (_Lingi omanik_):
The user a download link was issued to (a letter's recipient) or by (whoever copied it). Downloads are put down to them, though a forwarded link may be used by someone else.
_Avoid_: Downloader, link creator
