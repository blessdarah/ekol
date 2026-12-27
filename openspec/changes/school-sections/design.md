## Context

- `SchoolCycle` has `primary`, `secondary` and `high_school`. Every level stores a cycle. `StoreLevelRequest` accepts only the last two.
- `schools.cycle` holds a single value. Registration never asks for it, so it is normally empty, and no rule depends on it.
- New levels get the highest `ordinal` plus one. `School::successorLevels()` promotes to the next ordinal in the same subsystem. A secondary school that added nursery today would promote Upper Sixth into Nursery 1.
- `class_subjects.staff_id` says who teaches a subject in a class. `school_classes.form_master_id` names the form master. The two are independent.
- Grade bands belong to the whole school. Marks are out of 20 (`AssessmentPlan::OUT_OF`).
- Attendance rows belong to a timetable slot.

## Goals / Non-Goals

**Goals:**

- One school can run any mix of nursery, primary and secondary.
- A school with one section never sees the word "section" in daily use.
- No change for existing schools.
- Later changes (daily register, primary report cards) can ask a class which section it is in.

**Non-Goals:**

- Daily register, primary or nursery reports, grade bands per section, permissions per section.

## Decisions

### 1. Store sections as a list on the school

`schools.sections` is a JSON list of `SchoolSection` values: `nursery`, `primary`, `secondary`. It is never empty.

_Alternative: a `sections` table._ Better if a section had its own head, settings or staff. It has none yet, and a table can replace the list later. _Alternative: work sections out from levels._ A new school has no levels, and needs its sections in order to be offered the right ones.

### 2. A level's section comes from its cycle

`SchoolCycle` gains `nursery`. `SchoolCycle::section()` maps nursery to nursery, primary to primary, and both secondary and high school to secondary. A class's section is its level's section. Nothing is stored twice.

### 3. Leave `schools.cycle` in place, unused

Code stops reading it. Dropping it would touch many tests and remove the easy way back. A later clean-up can remove it.

### 4. Renumber levels whenever one is added

When levels are created, all of the school's levels, retired ones included, are renumbered in the same transaction: by cycle (nursery, primary, secondary, high school), then by their existing order. Everything that already sorts by `ordinal`, promotion included, stays correct without changes.

_Alternative: sort by cycle wherever levels are listed._ There are over a dozen such places, and missing one gives wrong promotions.

The last primary level leads to the first secondary level when the school has both in the same subsystem. Pupils who go elsewhere use the existing "leaving" decision.

### 5. Class teacher is the existing `form_master_id`

Only the label differs. For nursery and primary classes, an `AssignClassTeacher` action also updates `class_subjects`:

| Subject's teacher now       | After choosing a new class teacher      |
| --------------------------- | --------------------------------------- |
| Nobody                      | New class teacher                       |
| The outgoing class teacher  | New class teacher, or nobody if cleared |
| Someone else (a specialist) | Unchanged                               |

`SaveSubject` gives a subject added to such a class to the class teacher when no teacher is chosen. Mark sheets not yet submitted follow the new teacher through `AssessmentPlan::sync()`, as they do today. Timetable lessons already published are not changed; the usual timetable screens handle that.

Secondary classes keep today's behaviour exactly.

### 6. Nursery levels are kept out of assessment plans

`SaveAssessmentPlanRequest` refuses nursery levels, the form does not offer them, and "the usual assessments" skips them. With no plan there are no mark sheets, ranks or report cards. A nursery-only school does not see the assessment menu entries.

### 7. Forms offer only the school's sections

Cycles, level sets and subject sets are limited to the school's sections, and the server enforces the same rule. Level forms show the cycle choice only when there is more than one to choose from.

### 8. Ready-made sets

| Set              | Levels                                          |
| ---------------- | ----------------------------------------------- |
| Nursery, English | Nursery 1, Nursery 2                            |
| Nursery, French  | Petite Section, Moyenne Section, Grande Section |
| Primary, English | Class 1 to Class 6                              |
| Primary, French  | SIL, CP, CE1, CE2, CM1, CM2                     |

Primary subject codes are distinct from the secondary ones, because a template subject counts as registered when its code exists.

## Risks / Trade-offs

- [Primary schools expect a daily register and their own report card] → The limits are shown when Nursery or Primary is chosen, and the daily register is the next change.
- [Renumbering changes order in a school with unusual levels] → Order inside each cycle is kept, and creating levels is the only trigger.
- [Changing class teacher overwrites a deliberate choice] → Only empty subjects and those of the outgoing class teacher change. The class editor says how many will.
- [Registrations in progress during the deploy have no sections] → They are created as Secondary.
- [One grade scale for the whole school] → Accepted until the primary report card change.
- [Two finished changes not yet archived also modify `tenant-core`] → Sections are specified in their own capability, so the deltas do not collide.

## Migration Plan

1. Add `schools.sections`, fill every school with `["secondary"]`, then make it required.
2. Replace the PostgreSQL `levels_cycle_check` so it allows `nursery`.
3. Deploy. No existing level is renumbered until a level is next added.

**Rollback:** the down migration drops the column and restores the check. It stops with a clear message if nursery levels exist, rather than deleting them.

## Open Questions

1. Primary subjects, settled: English Language, French, Mathematics, Science and Technology, Citizenship, Arts and Crafts, Physical Education, ICT. Social Studies and National Languages are left out; a school can add them itself.
2. Should Pre-Nursery be in the English nursery set? Proposed: no; a school can add it itself.
