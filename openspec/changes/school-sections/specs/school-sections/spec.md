## ADDED Requirements

### Requirement: Sections of a school

The system SHALL store the sections each school runs as a non-empty set drawn from nursery, primary and secondary, where secondary includes high school. A level's section SHALL be derived from its cycle.

#### Scenario: School with several sections

- **WHEN** a school runs nursery and primary
- **THEN** both sections are stored on the one school, sharing its staff, fees and academic year

#### Scenario: High school level

- **WHEN** a level has the high school cycle
- **THEN** its section is secondary

#### Scenario: Existing schools

- **WHEN** the change is deployed
- **THEN** every existing school has the secondary section only, and its levels, classes and menus are unchanged

### Requirement: Changing sections in School Setup

The system SHALL let an administrator who can edit the school profile add a section at any time, and remove a section only while the school has no level in it. At least one section SHALL remain. Changes SHALL be recorded in the audit trail.

#### Scenario: Add a section

- **WHEN** a secondary school adds primary
- **THEN** primary levels and level sets are offered on Levels and series

#### Scenario: Remove a section in use

- **WHEN** an administrator removes primary while a primary level exists
- **THEN** the change is refused with a message naming the section

#### Scenario: Remove the last section

- **WHEN** an administrator removes the only section
- **THEN** the change is refused

### Requirement: Forms follow the school's sections

The system SHALL offer, and accept, only the cycles, level sets and subject sets that belong to the school's sections.

#### Scenario: Level outside the school's sections

- **WHEN** a primary-only school submits a secondary level
- **THEN** the request is refused with a validation error

#### Scenario: Template outside the school's sections

- **WHEN** a primary-only school submits a secondary level set
- **THEN** the request is refused and no level is created

### Requirement: Wording follows the section

The system SHALL call the person in charge of a nursery or primary class the class teacher, and of a secondary class the form master, in English and in French.

#### Scenario: Mixed school

- **WHEN** a school with primary and secondary opens Class 1A and then Form 1A
- **THEN** the first shows "Class teacher" and the second "Form master"

### Requirement: Ready-made nursery and primary sets

The system SHALL provide level sets for nursery and primary in the English and French subsystems, and a primary subject set.

#### Scenario: Start a primary school

- **WHEN** a primary school uses the English primary set with two classes per level
- **THEN** Class 1 to Class 6 are created in order, with classes such as "Class 1A" and "Class 1B"
