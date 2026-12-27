## MODIFIED Requirements

### Requirement: Staged school capture with live slug check

The system SHALL provide a registration flow capturing school details (name, short name, workspace slug, type, location, subsystem, and one or more sections) with a live availability check on the slug, staging the payload without persisting any domain rows until verification completes. When nursery or primary is chosen, the form SHALL say that attendance needs a timetable, that primary marks are out of 20, and that nursery has no marks.

#### Scenario: Slug taken

- **WHEN** a registrar types a workspace slug already in use
- **THEN** the form reports it as unavailable before submission

#### Scenario: Choose sections

- **WHEN** a registrar ticks nursery and primary and completes verification
- **THEN** the created school has exactly those two sections

#### Scenario: No section chosen

- **WHEN** the school details are submitted without a section
- **THEN** the step is refused with a validation error

#### Scenario: Registration started before sections existed

- **WHEN** a registration staged without sections is verified
- **THEN** the school is created with the secondary section
