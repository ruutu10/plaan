# ADR 0004: Guarding against copies of a plan that was never saved

- **Status:** Accepted
- **Date:** 2026-11-30

## Context

The wizard keeps the plan being edited in the browser and writes it to the server only when somebody presses a save button. Nothing stopped an editor from changing a plan, printing it to PDF or handing out its link, and never saving. The printout then said something the server did not, and nobody could tell which was current. The "Jagatav link" button made it worse: it saved the plan on the way, so on a plan the crew already held it updated it without anybody pressing a save button.

## Decision

Three parts, each closing a different gap:

1. **A revision number on every plan.** It starts at 1 and moves on by one with every save that changes the plan's content or attachments, including moving it to another performance. Status changes and comments leave it alone. A save that changes nothing does not count, or the number would stop saying whether a printout is current. The number is printed in the plan's header and shown on the details page and in the listing.
2. **The wizard knows when it has unsaved changes, and holds back copies.** It compares what a save would send now with what it sent last (or loaded with), and counts an upload still in progress as unsaved. While there are unsaved changes, "Ava PDF" and "Jagatav link" are disabled, the save button pulses, and the Stepper says so. "Jagatav link" no longer saves at all. A saved plan also asks before the editor leaves it, by a link inside the app or by the browser itself, because it has no local draft to fall back on. Back and forward buttons within the app are not asked about: browsers do not let a page cancel them.
3. **Saves from an outdated revision are refused.** Each save sends the revision it was made from. If the stored plan has moved on, the server answers 409, even for a save that would change nothing, because the editor's screen is out of date either way. The editor then chooses: reload, which drops their changes, or overwrite on purpose (`force`), which saves as a new revision. Moving a plan to another performance from the details page is not checked: it is one field, picked on a freshly loaded page.

A save with no base revision is accepted unchecked, so a wizard tab opened before this was deployed keeps working.

## Considered options

- **Autosave.** It would remove unsaved changes as a state, but for a delivered plan every keystroke would update the plan the crew is holding. Saving stays a deliberate act.
- **A "touched" flag instead of comparing content.** Simpler, but an edit undone by hand would still block the PDF. It would also miss the server re-keying files after a save.
- **Last save wins, with no conflict check.** This is how it worked before. With a revision number visible, a silent overwrite would now show up as a jump in the number nobody could explain, so the conflict is surfaced at save time instead.
