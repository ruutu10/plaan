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
