## 1. Sections and cycles

- [x] 1.1 Add the `SchoolSection` enum with labels, and `nursery`, order and `section()` to `SchoolCycle`
- [x] 1.2 Migrate: add and fill `schools.sections`, widen the levels cycle check, with a down migration that refuses to run while nursery levels exist
- [x] 1.3 Cast `sections` on `School`; add helpers for the cycles a school offers and for a class's section; stop reading `schools.cycle`
- [x] 1.4 Give the demo school its section
- [x] 1.5 Test the section of each cycle and that existing schools become secondary

## 2. Registration and School Setup

- [x] 2.1 Validate sections in `StoreSchoolStepRequest` and save them in `PendingRegistration::bootstrap()`, falling back to secondary
- [x] 2.2 Add the section choice and the note on current limits to the registration page
- [x] 2.3 Add sections to the School Setup profile, refusing to remove one in use or the last one, with an audit entry
- [x] 2.4 Test choosing none, one and several; the fallback; adding; both refusals; and that a user who cannot edit the profile is refused

## 3. Levels

- [x] 3.1 Renumber a school's levels by cycle whenever levels are added, from the form and from sets
- [x] 3.2 Accept only the cycles of the school's sections in the level form and level sets
- [x] 3.3 Add the nursery and primary level sets
- [x] 3.4 Show only the school's cycles and sets on the level pages
- [x] 3.5 Test order, promotion from Upper Sixth, Class 6 to Form 1, Class 6 as a final year, and refused cycles and sets

## 4. Class teachers and subjects

- [x] 4.1 Add the `AssignClassTeacher` action and use it when a class is saved
- [x] 4.2 Default new subjects in nursery and primary classes to the class teacher in `SaveSubject`
- [x] 4.3 Show in the class editor how many subjects the choice will change
- [x] 4.4 Add the primary subject set once its list is confirmed, and offer only the school's subject sets
- [x] 4.5 Test an empty class, a change of teacher, a specialist, clearing, a subject added later, unsubmitted mark sheets, and an unaffected secondary class

## 5. Assessments

- [x] 5.1 Leave nursery out of the assessment form, its validation and the usual assessments
- [x] 5.2 Hide assessment menu entries in a nursery-only school
- [x] 5.3 Test the mixed school, the refused nursery level and the nursery-only school

## 6. Wording

- [x] 6.1 Show "Class teacher" or "Form master" by section on the class list and editor, assessment progress, student academics, report card and timetable review
- [x] 6.2 Reword the standard remark that names the form master so it suits every section
- [x] 6.3 Add French entries for all new text, following `lang/fr-glossary.md`

## 7. Verify

- [x] 7.1 Run `composer ci:check` in full
- [x] 7.2 In the browser, register a nursery and primary school and set up its levels, a class teacher and an assessment, at desktop and phone widths, in English and French
- [x] 7.3 In the browser, confirm that an existing secondary school looks unchanged, then add primary to it
