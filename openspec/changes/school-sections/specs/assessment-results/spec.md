## ADDED Requirements

### Requirement: Nursery is not assessed

The system SHALL NOT include nursery levels in any assessment, ranking or report card.

#### Scenario: Usual assessments in a mixed school

- **WHEN** a school with nursery and primary adds the usual assessments for a term
- **THEN** the drafts cover its primary levels only

#### Scenario: Nursery level submitted

- **WHEN** an assessment is saved with a nursery level
- **THEN** the request is refused with a validation error

#### Scenario: Nursery-only school

- **WHEN** a school runs nursery only
- **THEN** its menu has no assessment entries, and the usual assessments cannot be added
