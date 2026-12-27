## MODIFIED Requirements

### Requirement: Levels ladder

The system SHALL provide a `levels` table scoped to school with name UQ per school, ordinal, cycle in (nursery, primary, secondary, high_school), subsystem null, uses_series bool, soft deletes. Whenever levels are added, the system SHALL keep ordinals in the order nursery, primary, secondary, high school, preserving the existing order inside each cycle.

#### Scenario: Ordered ladder

- **WHEN** levels are listed ordered by ordinal
- **THEN** progression matches the configured ladder

#### Scenario: Nursery added to a secondary school

- **WHEN** a school with Form 1 to Upper Sixth adds Nursery 1
- **THEN** Nursery 1 comes before Form 1, and Upper Sixth remains a final year

#### Scenario: Primary leads to secondary

- **WHEN** a school has Class 6 and Form 1 in the same subsystem
- **THEN** promotion from Class 6 leads to Form 1

#### Scenario: Primary-only school

- **WHEN** a school's highest level is Class 6
- **THEN** Class 6 is a final year

## ADDED Requirements

### Requirement: Class teacher takes the class's subjects

For nursery and primary classes, the system SHALL give the chosen class teacher every subject of the class that has no teacher or was taught by the outgoing class teacher, and SHALL leave subjects taught by anyone else unchanged. Secondary classes SHALL NOT be affected.

#### Scenario: First class teacher

- **WHEN** a class teacher is chosen for Class 2A, whose subjects have no teacher
- **THEN** that teacher teaches all of its subjects

#### Scenario: Specialist kept

- **WHEN** another teacher takes French in Class 2A and the class teacher changes
- **THEN** French stays with the specialist and the other subjects move to the new class teacher

#### Scenario: Class teacher cleared

- **WHEN** the class teacher is removed and nobody replaces them
- **THEN** the subjects they taught in that class have no teacher

#### Scenario: Subject added later

- **WHEN** a subject is added to Class 2A without choosing a teacher
- **THEN** the class teacher teaches it

#### Scenario: Form master of a secondary class

- **WHEN** a form master is chosen for Form 1A
- **THEN** no subject's teacher changes
