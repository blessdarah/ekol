<?php

/*
 * Standard structures for "Start from a standard structure". Each level
 * is [name, short code, cycle, uses series], listed in school order.
 */

return [
    'anglophone_nursery' => [
        'name' => 'Anglophone · Nursery 1 and 2',
        'description' => 'The two years before Class 1.',
        'subsystem' => 'anglophone',
        'levels' => [
            ['Nursery 1', 'N1', 'nursery', false],
            ['Nursery 2', 'N2', 'nursery', false],
        ],
    ],
    'francophone_nursery' => [
        'name' => 'Francophone · Petite to Grande Section',
        'description' => 'The three years before SIL.',
        'subsystem' => 'francophone',
        'levels' => [
            ['Petite Section', 'PS', 'nursery', false],
            ['Moyenne Section', 'MS', 'nursery', false],
            ['Grande Section', 'GS', 'nursery', false],
        ],
    ],
    'anglophone_primary' => [
        'name' => 'Anglophone · Class 1 to Class 6',
        'description' => 'Six years, up to the First School Leaving Certificate.',
        'subsystem' => 'anglophone',
        'levels' => [
            ['Class 1', 'C1', 'primary', false],
            ['Class 2', 'C2', 'primary', false],
            ['Class 3', 'C3', 'primary', false],
            ['Class 4', 'C4', 'primary', false],
            ['Class 5', 'C5', 'primary', false],
            ['Class 6', 'C6', 'primary', false],
        ],
    ],
    'francophone_primary' => [
        'name' => 'Francophone · SIL to CM2',
        'description' => 'Six years, up to the CEP.',
        'subsystem' => 'francophone',
        'levels' => [
            ['SIL', 'SIL', 'primary', false],
            ['CP', 'CP', 'primary', false],
            ['CE1', 'CE1', 'primary', false],
            ['CE2', 'CE2', 'primary', false],
            ['CM1', 'CM1', 'primary', false],
            ['CM2', 'CM2', 'primary', false],
        ],
    ],
    'anglophone_full' => [
        'name' => 'Anglophone · Form 1 to Upper Sixth',
        'description' => 'Five secondary forms, then Lower and Upper Sixth with series on.',
        'subsystem' => 'anglophone',
        'levels' => [
            ['Form 1', 'F1', 'secondary', false],
            ['Form 2', 'F2', 'secondary', false],
            ['Form 3', 'F3', 'secondary', false],
            ['Form 4', 'F4', 'secondary', false],
            ['Form 5', 'F5', 'secondary', false],
            ['Lower Sixth', 'L6', 'high_school', true],
            ['Upper Sixth', 'U6', 'high_school', true],
        ],
    ],
    'anglophone_secondary' => [
        'name' => 'Anglophone · Forms 1 to 5 only',
        'description' => 'For a school without a sixth form.',
        'subsystem' => 'anglophone',
        'levels' => [
            ['Form 1', 'F1', 'secondary', false],
            ['Form 2', 'F2', 'secondary', false],
            ['Form 3', 'F3', 'secondary', false],
            ['Form 4', 'F4', 'secondary', false],
            ['Form 5', 'F5', 'secondary', false],
        ],
    ],
    'francophone' => [
        'name' => 'Francophone · Sixième to Terminale',
        'description' => 'Seven levels, no series.',
        'subsystem' => 'francophone',
        'levels' => [
            ['Sixième', '6E', 'secondary', false],
            ['Cinquième', '5E', 'secondary', false],
            ['Quatrième', '4E', 'secondary', false],
            ['Troisième', '3E', 'secondary', false],
            ['Seconde', '2NDE', 'high_school', false],
            ['Première', '1ERE', 'high_school', false],
            ['Terminale', 'TLE', 'high_school', false],
        ],
    ],
];
