# School System: design review checklist

Reviewed: 28 October 2026. Updated: 28 October 2026. Status: all 27 P0 items have Paper design proposals ready for review; no application implementation changes.

## P0 design update

The [School System review page](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-7-0) now maps every P0 item to its design. There are 69 new screens and review boards across six P0 pages. Relevant older entry screens and flow notes were also updated. The [before-update copy](https://app.paper.design/file/01M61SDW9V0NG1FEEHYBMCMH1M) preserves the previous design.

The checkboxes below remain open for review and agreement. An open P0 checkbox does not mean its design is missing. School-specific defaults, authority rules and retention periods are proposals, not policies approved by a school. The existing backend specifications still need reconciliation after those choices are accepted.

### Integration and table consistency correction

The original School Setup keeps its five sections: school profile, academic year and terms, fee installments, sequences and exams, and school day. Its section actions open the appropriate existing area. E02's change review is now a drawer over this page, rather than a competing setup screen. Grading and calculations belong under Sequences & Exams / Grading & Remarks; subject groups and coefficients belong under Classes & Subjects; role permissions belong under Teachers & Staff / Portal Access; billing rules belong under Fees / Fee Structure. The P0 Paper pages group review material and do not create product-sidebar destinations.

All 24 new tables now use compact spacing and alternating rows from the existing design tokens. Headers are 36px; one-line rows have a 40px minimum with 8px vertical and 12px horizontal padding. Editable and multiline rows retain enough height for their controls or text; the existing two-line roster pattern remains 56px. Default, alternate, hover, selected and keyboard-focus examples are recorded in the original Design System board. Hover does not change selection. These are design states, not implemented application interactions.

| Item | Design now available                                                                                 | Paper page                                                                           |
| ---- | ---------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| S01  | Secondary-school sample pilot, principal/bursar/teacher jobs and boundaries                          | [Review](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-7-0)             |
| S04  | Level-based common core and subject-group eligibility                                                | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| S05  | School-owned pass marks and versioned grading policy; teacher entry is read-only                     | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| S06  | Editable coefficients by level, separate sequence/exam weights and effective-version review          | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| S07  | Draft/private versus submitted/reviewable sheet and explicit submission                              | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| S08  | Two-decimal scores, rounding/absence/tie rules and worked calculation examples                       | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| A01  | Email entry, empty code placeholder, incorrect/expired code and attempt-limit states                 | [Access and support](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-8-0) |
| A02  | Password recovery, lost contact, authority review and principal handover                             | [Access and support](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-8-0) |
| A03  | School-role matrix, restricted support data and separate platform-support scope                      | [Access and support](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-8-0) |
| E02  | Staged setup changes, impact/effective-date review, term close and limited reopen policy             | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| E04  | Guardian relationships, verified contact/access choices and restricted support information           | [Families and fees](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-A-0)  |
| F01  | Manual external payment, independent verification and provider-confirmed receipt states              | [Families and fees](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-A-0)  |
| F02  | Guardian code verification before child lookup and linked-child selection                            | [Families and fees](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-A-0)  |
| F03  | Pending, delayed/unknown, confirmed failure, resume and late success                                 | [Families and fees](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-A-0)  |
| F04  | Correction request, both-account preview, separate approval, refund and linked history               | [Families and fees](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-A-0)  |
| F07  | Annual fee account, copied charges, installment allocation, prior-year debt and adjustments          | [Families and fees](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-A-0)  |
| R02  | Missing-sheet close gate, exceptions, result preview and explicit publication review                 | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| T03  | Present/absent/late/excused/unmarked outcomes and lesson-to-day aggregation rules                    | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| T06  | Partial coverage from lesson logs and reviewed carryover to the next owner/syllabus                  | [Academic controls](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-9-0)  |
| C02  | Verified family audience, chosen channels, fallback conditions, SMS cap and explicit urgent override | [Sending messages](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-C-0)   |
| D01  | Named support-visit reason, entry, expiry, exit and return context                                   | [Access and support](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-8-0) |
| D02  | Read-only default, scoped write request, school approval and emergency second approver               | [Access and support](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-8-0) |
| D04  | Separate demo preparation/readiness and link delivery, resend and recipient correction               | [Demo lifecycle](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-B-0)     |
| D05  | Verified return sign-in, invalid link, demo expiry, extension and deletion-date review               | [Demo lifecycle](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-B-0)     |
| D06  | Repeatable sample template, preparation progress/failure/resume, reset and simulation boundaries     | [Demo lifecycle](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-B-0)     |
| D08  | Verified clean-school conversion, resumable creation and empty-school setup checklist                | [Demo lifecycle](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-B-0)     |
| X01  | End-to-end pilot journey map with named failure/recovery walkthroughs                                | [Review](https://app.paper.design/file/01M3ZD87681ETEH10XMSH6J1YQ/p-7-0)             |

Mobbin informed interaction structure: [Braintrust](https://mobbin.com/screens/600e3a55-b5dd-45be-91f8-0b2175ddf1cf) and [Uber](https://mobbin.com/screens/a18fd18e-3f20-40cd-905a-db25dad16d3a) for code verification; [Teachable](https://mobbin.com/screens/8990ea9c-0399-45f0-ab10-2b4d3bd0004c) and [Wix](https://mobbin.com/screens/ab2106ca-bf0f-430e-826d-0453cded0186) for inspectable role scopes; [Vercel](https://mobbin.com/screens/d9755cad-4651-4459-b76c-3933115e38fc) and [HubSpot](https://mobbin.com/screens/4f34ff38-3839-433c-aafe-30950b3af19d) for reviewing changes; [Stripe](https://mobbin.com/screens/71e2e744-2c2e-45ef-8d77-5a8d9e5ed9a2) for payment source/status history; [Hex](https://mobbin.com/screens/8085175e-6127-40e0-a68e-2c29803e61d8) and [Google Workspace](https://mobbin.com/screens/05a829a2-525b-4a6e-911a-f4d5e2e5b9ce) for setup progress. These references do not establish the school's academic, financial or authority policies.

Inventory correction: the original review missed announcement screens beyond a truncated inventory response. AN1 through AN7a are present. C01 below now asks for validation and recovery coverage, rather than recreation of those screens.

## Scope and evidence

The initial review used Admin flows, Super-admin, Teachers, and the then-included University page. University is now a separate system and has been removed from this school's scope. The review covers the screen inventory, written journey/state boards, and selected screenshots. The P0 update also includes visual checks of the new design groups and affected entry screens. It is not a runtime bug reproduction or an accessibility conformance test.

Screen references below use Paper's names and numbers. “Missing” means a journey is explicitly called out as unfinished or a complete screen sequence was not found in this review; a mention on a flow board does not establish that the interaction is designed.

The current checkout is `main` at `b9cfe8b`, with registration/sign-in pages and setup/dashboard stubs. It does not contain the platform-admin implementation discussed earlier. Treat that as a checkout difference, not proof that the work was never built. Existing OpenSpec files also describe work beyond this checkout, so their checked tasks are not evidence of current runtime behavior.

Sources:

- Paper: **School System**, its six P0 review pages, **Admin flows**, **Super-admin**, **Teachers**; registration 09, staff 17, subjects 23, students 39, enrolment 48, assessments 56 and the Sequences & Exams recording board, series 63, timetable 70, teaching log 83, schemes SW0, announcements AN0–AN7a, payments 79, platform 89, demo 85/88.
- Existing specifications: [curriculum and coefficients](specs/curriculum-coefficients/spec.md), [assessments and results](specs/assessment-results/spec.md), [finance](specs/finance-ledger/spec.md), [operations and audit](specs/operations-audit/spec.md), and the [academic-year/enrolment change](changes/add-academic-year-enrolment/proposal.md).

## What to keep

The visual system is consistent, the teacher tasks have useful context, and the workflows already recognize important distinctions: draft versus published timetables, absent versus zero marks, historical versus current records, and demo versus real schools. The support-visit banner also makes the visiting identity visible. Keep those foundations while completing the decisions and recovery paths below.

## How to use this checklist

- **P0:** resolve before implementing the affected flow. These decisions change permissions, records, money, or lifecycle behavior.
- **P1:** complete before users test that flow in a pilot.
- **P2:** a later addition or a decision to defer explicitly. University is outside this project's scope.
- **Decision:** conflicting or unconfirmed product rules. **Improve:** an existing design needs work. **Missing:** an incomplete journey or screen sequence. **Proposed:** an addition to validate with users.

A checkbox is complete when the decision is recorded and its affected Paper screens/flow notes agree. For an interaction, include the successful path, relevant failure/recovery states, permission boundary, and phone layout where needed. This is a design checklist, not a list of coding tasks.

Recommended next discussion: review the proposed P0 policies and journey map, then complete the pilot's remaining P1 items. University is a separate product, not a later module of this school system.

## 1. Scope and rules that currently disagree

- [ ] **S01 · P0 · Decision — Define the first pilot.** Review the proposed secondary-school sample pilot, principal/bursar/teacher tasks, and acceptance criteria. Real records and payments require a separate readiness review. University admissions and semester operations belong to the separate university system.

- [ ] **S02 · P1 · Improve — Reconcile the screen/flow map.** Some “not designed” notes are stale: Demo requests 92, Teacher My Timetable 75, and Re-enrolment 46 exist. Distinguish existing desktop views from missing phone variants or follow-on interactions. Every step should point to its current screen and owner.

- [ ] **S03 · P1 · Decision — Settle the product vocabulary.** Platform screens say “Campus”; the domain/logo work uses “ekol”. Standardize administrator/principal, series/stream, level/class, and XAF/FCFA display conventions. Produce one navigation and terminology set for each role and supported language.

- [ ] **S04 · P0 · Decision — Resolve where series apply.** Subject flow 23 restricts series to GCE high-school levels, while the dashboard and Register Student 36 show Form 4 series. Confirm the supported curriculum models, common-core subjects, eligibility, and what an unassigned student can study. Reflect the answer in setup, registration, and promotion.

- [ ] **S05 · P0 · Decision — Decide who owns pass marks.** Setup 08 says teachers set them; Marks Entry 03 exposes an editable pass mark; Grading & Remarks 59 describes school grading. Define who sets each threshold, its scope, and when it becomes fixed. Teacher screens must reflect that authority.

- [ ] **S06 · P0 · Decision — Resolve coefficients and historical weights.** Subject flow 23 describes a shared test/exam coefficient and changes taking effect on the next entry. OpenSpec describes separate sequence/exam weights by level and forward-effective versions; assessments freeze their weight. Choose one model and show the effective date and impact before a change.

- [ ] **S07 · P0 · Decision — Separate completed, saved, and submitted marks.** The recording board says drafts stay private, but also counts a sheet when its last row is completed, before “Submit marks” confirms it. Define the exact transition that counts a submission, who can see drafts, withdrawal/resubmission, and what closing does to unsubmitted drafts.

- [ ] **S08 · P0 · Decision — Agree calculation rules before designing final reports.** Paper accepts scores such as 7.25; the existing mark specification uses one decimal place. Confirm precision, rounding order, assessment weighting, annual averages, absence/exemption handling, and tied ranks. Review one worked report example with the school.

## 2. Shared navigation, forms, and responsive behavior

- [ ] **U01 · P1 · Missing — Design phone layouts for frequent tasks.** Most school and teacher artboards are 1440px desktop layouts; phone designs concentrate on payment and demos. Add phone journeys for sign-in, school selection, attendance, marks, teaching logs, and core record lookup. Prioritize the devices pilot users actually have.

- [ ] **U02 · P1 · Improve — Specify table and drawer behavior.** Schools 90 needs explicit selected-row, change selection, close/reopen, keyboard activation, loading, empty search, and failed-detail states. Show how filters and selection interact. Include a repeated A → B → A selection scenario covering the row issue previously reported.

- [ ] **U03 · P1 · Improve — Make context persistent.** Dashboard 01 mixes annual fees, an overdue installment, and one sequence's progress. Give metrics clear periods and destinations; establish year/term selection across lists, records, reports, and forms. Historical views should be visibly distinguishable from the active year.

- [ ] **U04 · P1 · Improve — Complete the form-saving pattern.** Setup says changes save automatically; other forms use explicit saves. Specify saving/saved/failed/offline feedback, retry, unsaved navigation, and restoration after sign-in. Use explicit confirmation for consequential changes even when ordinary profile edits autosave.

- [ ] **U05 · P1 · Missing — Add shared loading, empty, error, and permission states.** Design a new school's first-use state, no search results, unavailable service, missing/deleted record, and access denied. Each should explain the situation and offer a relevant next action while preserving safe work already entered.

- [ ] **U06 · P1 · Improve — Validate readability and non-mouse use.** Dense screens use small supporting text, narrow cells, and abbreviated controls. Review text sizes, contrast, zoom, touch targets, focus order, labels, error summaries, and status meanings. Attendance P/A/L and icon-only steppers need accessible names; scheme/timetable movement needs a keyboard alternative.

- [ ] **U07 · P1 · Improve — Design for real names, languages, and data sizes.** Verify long school/student names, hundreds of roster entries, large balances, EN/FR text, local phone formatting, and school time-zone deadlines. Choose pagination/search behavior rather than relying on sample “7 of 38 shown” tables.

## 3. Identity, roles, and access

- [ ] **A01 · P0 · Missing — Finish platform-admin sign-in and code verification.** Flow 89 describes email codes, but the platform authentication screens are missing from the reviewed inventory. Design address entry, empty code input with a code example placeholder, resend, expiry, wrong code, attempt limits, and return after verification. The email address must never prefill the code field.

- [ ] **A02 · P0 · Missing — Add account recovery and principal handover.** School sign-in needs forgotten-password, expired reset link, changed/lost email or phone, and a route when the sole administrator cannot sign in. Define who can authorize recovery or transfer school ownership, with visible confirmation and history.

- [ ] **A03 · P0 · Decision — Create the role and permission matrix.** Cover principal/admin, bursar, teacher, form master, head of department, parent/student, and platform support. Specify view/edit/approve/export rights for fees, private student information, marks, schemes, messages, and settings. The HOD approval role is referenced but its access journey is unfinished.

- [ ] **A04 · P1 · Improve — Complete invitation acceptance.** Portal Access 19 and Set Password 22 need wrong recipient, already accepted, expired/revoked invite, corrected contact, and resend states. Decide how an existing user joins another school or accepts another role without creating duplicate identities.

- [ ] **A05 · P1 · Missing — Design staff departure and reassignment.** Staff flow 17 explicitly leaves this undrawn. Show removal of access, sessions ending, outstanding marks/schemes being reassigned, timetable cover, and retained history. Make reactivation distinct from inviting a new person.

- [ ] **A06 · P1 · Missing — Design role/school switching and session expiry.** Show the active identity and school for people with several assignments. Define return destinations after reauthentication, the handling of unsaved work, and what happens when access is revoked while a screen is open.

## 4. School setup, student records, and enrolment

- [ ] **E01 · P1 · Improve — Turn initial setup into a guided readiness flow.** Setup 08 is a long settings page. Define the minimum path through year/terms, classes/subjects, staff, fees, and imported students, with a readiness checklist and resumable progress. Clearly separate required setup from later customization.

- [ ] **E02 · P0 · Improve — Review high-impact setup changes explicitly.** Activating a term, changing the school day, fee dates, or assessment windows can affect existing work. Show affected records, effective dates, and confirmation. Design year/term closure, next-year preparation, historical access, and controlled correction of a mistaken closure.

- [ ] **E03 · P1 · Improve — Simplify Register Student 36.** The desktop form is very long. Establish minimum required fields, optional sections, a phone layout, and a clear save/continue outcome. Clarify “Surname” versus “Name”, and show validation without losing the registration.

- [ ] **E04 · P0 · Improve — Model guardians and sensitive information deliberately.** Father/mother columns and a shared-phone sibling suggestion are too restrictive as the only model. Support other guardian relationships and deliberate sibling linking; a shared phone alone is not proof. Define unknown/declined sensitive fields and who can view contact, disability, religion, and support information.

- [ ] **E05 · P1 · Missing — Finish the import journey.** Import 38 shows the review stage and skips problem rows. Add upload/template/mapping, duplicate comparison, progress, completion summary, and a safe corrected-row retry. Explain exactly which students, guardians, and fees were created, so retrying does not duplicate them.

- [ ] **E06 · P1 · Missing — Design changes during the school year.** Student flow 39 calls out class change and withdrawal as missing. Add transfer between classes, leave/return, wrong-record correction, and duplicate-record resolution. Show effects on attendance, subject membership, fees, reports, and retained previous placement.

- [ ] **E07 · P1 · Missing — Complete admissions and enrolment exceptions.** Flow 48 needs the parent-facing application/upload journey, missing-document requests, waitlist release, and configurable admission/promotion/capacity/debt rules. Show a disputed promotion, a repeat year, and series mapping during rollover; Re-enrolment 46 already provides the starting point.

## 5. Fees and payments

- [ ] **F01 · P0 · Decision — Define manual versus verified mobile-money payment.** Fees 04 lets an operator select “Mobile Money” and save a receipt; parent flow 79 initiates a provider transaction. Make the source and verification state unmistakable. Decide who can record an externally received transfer, what evidence is required, and when it counts toward the balance.

- [ ] **F02 · P0 · Missing — Protect the accountless child lookup.** Parent 79a uses matricule plus a phone number on record. Decide how the payer proves access before student identity, balances, or receipts are revealed. Design wrong details, repeated attempts, shared guardian phones, siblings, and a changed-number recovery route.

- [ ] **F03 · P0 · Improve — Handle delayed payment confirmation safely.** The phone-approval flow moves toward “not approved” after a timeout. Add pending/unknown, late success, resumed browser, and reconciliation states. A parent should not be encouraged to pay again while the first transaction may still complete; show how a duplicate is resolved.

- [ ] **F04 · P0 · Missing — Add adjustments and payment corrections.** Define wrong-student payment, reversal, refund, overpayment/credit, bounced cheque, exemption changes, and fee-plan correction. Show approval authority and an auditable correction instead of editing away the original receipt. State how each affects installments and balances.

- [ ] **F05 · P1 · Missing — Design school payment-service onboarding.** The design assumes provider payments can run. Add school connection/verification, a test transaction, activation, unavailable service, and reconnection. Clarify fees charged to the payer, net settlement, payout destination, and who can change that destination.

- [ ] **F06 · P1 · Improve — Complete receipts and reconciliation.** Add a final student/amount/method review, receipt identifiers, downloadable/shareable copies, and a payment history that distinguishes received, pending, reversed, and refunded money. Give bursars an exception list for unmatched payments and settlement differences.

- [ ] **F07 · P0 · Decision — Reconcile financial design with existing specifications.** OpenSpec currently describes cash-office payments without gateway fields, while Paper adds provider collection. It also describes term invoices while the UI emphasizes annual fees/installments. Agree the billing periods, allocation order, previous-year debt, and payment lifecycle before shaping the implementation.

## 6. Assessments, results, and report cards

- [ ] **R01 · P1 · Missing — Give teachers a complete marks work list.** The recording board explicitly lacks a teacher's own list across subjects/classes. Add due dates, draft/submitted/returned states, and a direct path into each owed sheet. Distinguish a reminder from permission to enter or amend marks.

- [ ] **R02 · P0 · Improve — Define safe close and publish gates.** Assessment screens need a deliberate result preview for missing sheets, absent/exempt students, transfers, invalid values, and incomplete remarks. Decide who may publish with exceptions, what their reason records, and what teachers/parents can see at each state.

- [ ] **R03 · P1 · Missing — Finish correction requests and report reissue.** Corrections 58 covers the administrator side; add teacher request/evidence, approval/rejection, status tracking, and notification. Show the original and replacement report versions, which is current, and how recipients receive the corrected copy.

- [ ] **R04 · P1 · Missing — Design parent/student result access.** Flow 56 explicitly lacks this. Cover identity/guardian access, published results, report download, withheld/unavailable states if the school uses them, and reissued reports. Design failed delivery and a safe retry or alternate collection method.

- [ ] **R05 · P1 · Missing — Finish report preparation and output.** Add form-master/head-teacher remarks and approval before generation. Validate a complete printable report with long names, missing subjects, bilingual content, signatures, multiple pages, and year/term context. Separate PDF generation failure from message-delivery failure.

- [ ] **R06 · P2 · Proposed — Decide whether moderation belongs in the pilot.** The recording board explicitly has no second-marker/moderation pass. If required, design reviewers, returned sheets, and approval before publication. If deferred, record who performs the final review so “Publish” does not imply a review that never happened.

## 7. Timetable, attendance, and teaching work

- [ ] **T01 · P1 · Missing — Complete timetable failure and editing interactions.** Flow 70 needs the actual lesson-lock interaction, impossible-constraint/generation failure, and an actionable conflict explanation. Preserve the current live timetable while a draft fails. Include accessible move/swap controls alongside drag interactions.

- [ ] **T02 · P1 · Improve — Complete timetable publication and exceptions.** Show what changes, when they take effect, who is notified, and how temporary cover/room swaps expire or are cancelled. Account for exam-room bookings and teacher availability. Add student/phone viewing; Teacher My Timetable 75 already exists on desktop.

- [ ] **T03 · P0 · Decision — Resolve attendance states and aggregation.** Teacher attendance is lesson-based with P/A/L controls; the operations specification also has “excused”. Define unmarked versus present, excused absence, lateness, daily summaries, and who can correct after the cutoff. Do not turn an unmarked lesson into an automatic absence.

- [ ] **T04 · P1 · Improve — Finish attendance saving and correction recovery.** Attendance Focus 79 says “Draft on this device” and allows edits until 18:00. Design device loss, failed sync, another teacher editing, register switching, and post-cutoff office correction. Show the saved register and prevent a success message before it is actually saved.

- [ ] **T05 · P1 · Missing — Complete scheme approval and revision screens.** SW0 references teacher editing, locked/read-only schemes, detailed “changes requested”, and HOD access without a complete sequence. Show the approver's task list and requested changes; retain the previous approved version until the replacement is approved.

- [ ] **T06 · P0 · Decision — Define coverage and carryover rules.** My Scheme 84 points to teaching-log topic completion; scheme notes also need a clear partial-coverage model. Decide how logs update coverage, how corrections propagate, and what closing a term carries forward when the class, teacher, or syllabus changes. Provide a reviewed close action and a defined mistake-recovery policy.

- [ ] **T07 · P2 · Missing — Finish preparation tools before advertising them.** Lesson Notes and Question Bank appear in teacher navigation; syllabus import is explicitly unfinished. Decide which enter the pilot. For included tools, complete creation, finding/reusing material, editing/versioning, and their relationship to lessons and assessments.

## 8. Announcements and communication

- [ ] **C01 · P1 · Improve — Validate the existing announcement sequence.** AN1–AN7a are present. Walk through composition, recipient review, scheduling, confirmation, delivery reporting, cancellation, and retry. Add any missing failure/recovery states and keep sent/delivered/read distinct where the channel cannot confirm each one.

- [ ] **C02 · P0 · Decision — Make channel, audience, and cost rules explicit.** AN0 assumes app → WhatsApp → SMS, family deduplication, a child's language, quiet hours, and urgent messages that add SMS despite the selection. Confirm these rules. Show actual recipients, excluded/missing contacts, channel charges, and any urgent override before confirmation.

- [ ] **C03 · P1 · Missing — Add recipient-side and reply flows.** AN0 explicitly lacks the parent/student inbox and “I will attend” reply list. Design delivery/read behavior, permission to see a child's messages, language choice, and attendance replies. If teacher-to-class messages are included, add their approval boundary.

- [ ] **C04 · P1 · Missing — Add communication settings and failure recovery.** Design the school sender connection, quiet hours, contact correction, and SMS-credit purchase if prepaid SMS is included. Cover insufficient credits, partial delivery, disconnected channels, retries, and recipient contact preferences so people are not charged or messaged twice unexpectedly.

## 9. Platform administration and demos

- [ ] **D01 · P0 · Improve — Complete support-visit entry and exit.** Schools 90/Inside School 91 explain a full-access visit but do not complete failure, expiry, or recovery. Show school confirmation, visit reason, permissions, start failure, expiry warning, exit, and return to the same platform list. Preserve the separate super-admin identity in every school action and audit record.

- [ ] **D02 · P0 · Decision — Agree platform support boundaries.** Flow 89 allows full access and entry into suspended schools. Decide which tasks need write access and which sensitive data should be visible, how access is revoked, and who reviews visits. Specify how the 60-minute limit and unsaved work behave; never rely on a banner alone to define authority.

- [ ] **D03 · P1 · Missing — Finish platform operations.** Add Sign-ups waiting, Visit log, suspend/reactivate, and platform-admin management journeys. Show action reasons, school impact, notification, and recovery from a mistake. Decide retention/archive/deletion policy before offering school deletion; do not make deletion a routine suspension action.

- [ ] **D04 · P0 · Missing — Separate demo creation from delivery outcomes.** Demo flow 88 combines creating a school and sending a link. Add creating/ready/failed states, a safe retry, delivery pending/failed, copy/resend, and a record of the recipient. Define duplicate requests without assuming a shared WhatsApp number always means the same school.

- [ ] **D05 · P0 · Missing — Complete demo access and expiry.** Welcome 85d promises return access after a magic link, but the return sign-in journey is unfinished. Design expired/used/revoked links, verified return access, an expired demo, extension, and the period before deletion. Make expiry and extension dates consistent in the platform and demo UI.

- [ ] **D06 · P0 · Decision — Define a repeatable demo-school template.** Decide which sample classes, staff, students, fee entries, assessments, attendance, and timetable make the test useful. Design admin-triggered preparation, readiness, failure/retry, and reset confirmation. Make this an ordinary controlled application flow that can work in production without manually running a seeder.

- [ ] **D07 · P1 · Improve — Explain demo actions that are disabled or simulated.** Demo School 93 says mobile money and SMS are off while normal payment/invite actions remain visible. Give each action a clear sample-only outcome or disabled explanation. Ensure testers can complete a useful demonstration without expecting a real charge, message, or staff invitation.

- [ ] **D08 · P0 · Missing — Finish “Start our real school”.** The existing intent is a clean school with prefilled organization details. Show what is copied, what starts empty, contact verification, administrator assignment, and the new school's setup checklist. Make an interrupted or repeated conversion resume safely, and keep demo records distinct.

- [ ] **D09 · P1 · Proposed — Add a short guided test and feedback route.** Give each pilot role a few meaningful tasks, visible completion, a restart path, and a way to report confusion. State which feedback reaches the team and which sample details may be edited. This makes the demo testable rather than just browsable.

## University is a separate system

The 30 university designs live in [University System](https://app.paper.design/file/01M61RT6AHN7M31CZC3WQ8DQ1H/p-5-0). They are not part of this checklist, the school pilot, or the P0 design update.

## Design review exit criteria

- [ ] **X01 · P0 · Decision — Agree the pilot's end-to-end journeys.** Review request demo → prepare school → receive access → return later → test tasks → give feedback → start a real school, including failures. For a real-data pilot, also review invite staff → enrol/import students → record fees → enter marks → publish/reissue reports.

- [ ] **X02 · P1 · Improve — Validate the revised design with representative users.** Have a principal, bursar, and teacher try their included tasks on their likely devices. Include a wrong entry, a failed connection, and a return visit. Record unresolved confusion before implementation begins.

- [ ] **X03 · P1 · Improve — Align the approved design and specifications.** Update affected Paper states and OpenSpec rules together, list deferred items explicitly, and reconcile the implementation branch before estimating or building. A checked design item means its behavior is settled; it does not mean the feature has been implemented.
