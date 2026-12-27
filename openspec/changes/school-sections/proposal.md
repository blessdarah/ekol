## Why

Campus only fits secondary schools: the form for adding a level refuses primary, and there is nothing for nursery. Most primary schools in Cameroon also run a nursery, and some groups run nursery, primary and secondary together, so one fixed "school type" would force them to choose or to register twice.

## What Changes

- A school chooses its **sections** when it registers: Nursery, Primary, Secondary (which includes high school). It can choose one or several.
- An administrator can add a section later in School Setup, and remove one that has no levels.
- Nursery and primary levels can be added, one by one or from ready-made sets in English and French.
- Levels are kept in school order, nursery first and high school last, so that promotion always leads to the right level.
- In nursery and primary, choosing the class teacher gives that teacher all of the class's subjects, except those taught by someone else.
- Nursery and primary classes say "Class teacher" where secondary classes say "Form master".
- A starter set of primary subjects is added.
- Nursery classes are left out of assessments, rankings and report cards.
- Existing schools become Secondary and see no difference.

### Not in this change

- **A daily register.** Attendance is still taken per timetable lesson, so nursery and primary classes need a timetable to use it.
- **Primary marks and report cards.** Primary classes use marks out of 20 with coefficients, and the school's one grade scale.
- **Nursery progress reports.**
- A head teacher for each section, or limiting staff to a section.

The first two are planned as separate changes. Schools choosing Nursery or Primary are told about these limits when they register.

## Capabilities

### New Capabilities

- `school-sections`: the sections a school runs, how they are chosen and changed, and what they decide elsewhere in the app.

### Modified Capabilities

- `school-registration`: the school details step also asks for sections.
- `academic-structure`: levels gain the nursery cycle and a fixed school order; nursery and primary classes have a class teacher who takes their subjects.
- `assessment-results`: nursery levels cannot be assessed.

## Impact

- **Database:** a `sections` column on `schools`, and a wider cycle check on `levels`. Existing schools are filled in as Secondary.
- **Backend:** registration, School Setup, level and class forms, level and subject templates, subject saving, assessment planning.
- **Screens:** registration school details, School Setup profile, Levels and series, class editor, subject templates, report card and the places that name the form master.
- **Translations:** every new line needs a French entry.
- **Dependencies:** none.
