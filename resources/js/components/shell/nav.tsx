import { index as levelsIndex } from '@/actions/App/Http/Controllers/StructureController';
import { index as subjectsIndex } from '@/actions/App/Http/Controllers/SubjectController';
import { index as seriesRegistration } from '@/actions/App/Http/Controllers/SeriesRegistrationController';
import { index as seriesSetup } from '@/actions/App/Http/Controllers/SeriesController';
import { index as schemesIndex } from '@/actions/App/Http/Controllers/SchemeController';
import { index as ptaTeachersIndex } from '@/actions/App/Http/Controllers/PtaTeacherController';
import { index as announcementsIndex } from '@/actions/App/Http/Controllers/AnnouncementController';
import { index as teacherAnnouncementsIndex } from '@/actions/App/Http/Controllers/TeacherAnnouncementController';
import { index as roomsIndex } from '@/actions/App/Http/Controllers/TimetableRoomController';
import { show as dashboard } from '@/actions/App/Http/Controllers/DashboardController';
import { index as studentsIndex } from '@/actions/App/Http/Controllers/StudentRosterController';
import { index as assessmentsIndex } from '@/actions/App/Http/Controllers/AssessmentController';
import { index as timetableIndex } from '@/actions/App/Http/Controllers/TimetableController';
import { index as enrolmentIndex } from '@/actions/App/Http/Controllers/EnrolmentController';
import { index as applicationsIndex } from '@/actions/App/Http/Controllers/ApplicationRosterController';
import { reEnrolment } from '@/actions/App/Http/Controllers/ReEnrolmentController';
import { placement } from '@/actions/App/Http/Controllers/StudentPlacementController';
import { index as feesIndex } from '@/actions/App/Http/Controllers/FeeController';
import { index as staffIndex } from '@/actions/App/Http/Controllers/StaffRosterController';
import { show as setup } from '@/actions/App/Http/Controllers/SetupController';
import { show as teacherTimetable } from '@/actions/App/Http/Controllers/TeacherTimetableController';
import { show as attendance } from '@/actions/App/Http/Controllers/AttendanceController';
import { index as teachingLogIndex } from '@/actions/App/Http/Controllers/TeachingLogController';
import { index as markSheetsIndex } from '@/actions/App/Http/Controllers/MarkSheetController';
import { index as teacherSchemeIndex } from '@/actions/App/Http/Controllers/TeacherSchemeController';
import { lessonNotes, questionBank } from '@/routes';

function Icon({ d }: { d: string }) {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="shrink-0"
        >
            <path d={d} />
        </svg>
    );
}

export const Icons = {
    levels: <Icon d="M4 20v-5h5v-5h5V4h6v16H4" />,
    rooms: <Icon d="M3 21h18M6 21V3h12v18M14 12h.01" />,
    dashboard: <Icon d="M4 4h7v7H4zM13 4h7v4h-7zM13 11h7v9h-7zM4 14h7v6H4z" />,
    students: (
        <Icon d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9.5 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM21 19v-1a4 4 0 0 0-3-3.87M15 3.13a4 4 0 0 1 0 7.75" />
    ),
    newYear: (
        <Icon d="M15 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M8.5 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM19 8v6M16 11h6" />
    ),
    admissions: (
        <Icon d="M14 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M8 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM16 13l2 2 4-4" />
    ),
    promotion: <Icon d="M4 20l6-6 4 4 6-8M14 10h6v6" />,
    placement: <Icon d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" />,
    classes: (
        <Icon d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 19.5A2.5 2.5 0 0 0 6.5 22H20V2H6.5A2.5 2.5 0 0 0 4 4.5z" />
    ),
    series: (
        <Icon d="M12 2 2 7l10 5 10-5-10-5zM2 12l10 5 10-5M2 17l10 5 10-5" />
    ),
    assessments: (
        <Icon d="M9 11l3 3 8-8M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9" />
    ),
    timetable: (
        <Icon d="M8 2v4M16 2v4M3 9h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z" />
    ),
    fees: (
        <Icon d="M20 7H5a2 2 0 0 1 0-4h14v4M20 7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5M18 14h.01" />
    ),
    staff: (
        <Icon d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87M15.5 3.13a4 4 0 0 1 0 7.75" />
    ),
    pay: (
        <Icon d="M3 6h18v12H3zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6.5 12h.01M17.5 12h.01" />
    ),
    settings: (
        <Icon d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
    ),
    today: <Icon d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2" />,
    attendance: (
        <Icon d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9.5 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM16 11l2 2 4-4" />
    ),
    log: <Icon d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" />,
    marks: (
        <Icon d="M9 11l3 3 8-8M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9" />
    ),
    notes: <Icon d="M6 3h9l5 5v13H6zM14 3v6h6M9 13h7M9 17h5" />,
    scheme: <Icon d="M4 6h16M4 12h16M4 18h10" />,
    bank: <Icon d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-4.3-4.3" />,
    announcements: (
        <Icon d="M3 10v4h4l9 5V5L7 10zM19.5 9a4.5 4.5 0 0 1 0 6M8 14v5h3v-3.5" />
    ),
    chevron: <Icon d="M6 9l6 6 6-6" />,
};

export interface NavLink {
    href: string;
    label: string;
    icon: keyof typeof Icons;
    badge?: number | null;
    activePaths?: string[];
    fallback?: { ability: string; href: string };
    /** The ability needed to see the link at all. */
    ability?: string;
    /** Only useful where some classes sit assessments: not in a nursery alone. */
    assessed?: boolean;
}

export interface NavSection {
    label: string;
    links: NavLink[];
}

export const NAV_SECTIONS: NavSection[] = [
    {
        label: 'Academics',
        links: [
            { href: dashboard.url(), label: 'Dashboard', icon: 'dashboard' },
            { href: studentsIndex.url(), label: 'Students', icon: 'students' },
            {
                href: levelsIndex.url(),
                label: 'Levels and series',
                icon: 'levels',
                activePaths: [
                    seriesRegistration.url(),
                    seriesSetup.url(),
                    roomsIndex.url(),
                ],
                fallback: {
                    ability: 'manage-structure',
                    href: seriesRegistration.url(),
                },
            },
            {
                href: subjectsIndex.url(),
                label: 'Subjects',
                icon: 'rooms',
            },
            {
                href: schemesIndex.url(),
                label: 'Schemes of work',
                icon: 'scheme',
            },
            {
                href: assessmentsIndex.url(),
                label: 'Sequences & Exams',
                icon: 'assessments',
                assessed: true,
            },
            {
                href: timetableIndex.url(),
                label: 'Timetable',
                icon: 'timetable',
            },
        ],
    },
    {
        label: 'New school year',
        links: [
            { href: enrolmentIndex.url(), label: 'Overview', icon: 'newYear' },
            {
                href: applicationsIndex.url(),
                label: 'Admissions',
                icon: 'admissions',
            },
            {
                href: reEnrolment.url(),
                label: 'Promotion',
                icon: 'promotion',
            },
            {
                href: placement.url(),
                label: 'Class placement',
                icon: 'placement',
            },
        ],
    },
    {
        label: 'Administration',
        links: [
            { href: feesIndex.url(), label: 'Fees', icon: 'fees' },
            {
                href: announcementsIndex.url(),
                label: 'Announcements',
                icon: 'announcements',
                ability: 'manage-announcements',
            },
            {
                href: staffIndex.url(),
                label: 'Teachers & Staff',
                icon: 'staff',
            },
            {
                href: ptaTeachersIndex.url(),
                label: 'PTA teachers',
                icon: 'pay',
                ability: 'pay-staff',
            },
            {
                href: setup.url(),
                label: 'School Setup',
                icon: 'settings',
                ability: 'manage-setup',
            },
        ],
    },
];

export const TEACHER_NAV_SECTIONS: NavSection[] = [
    {
        label: '',
        links: [
            { href: dashboard.url(), label: 'Today', icon: 'today' },
            {
                href: teacherTimetable.url(),
                label: 'My Timetable',
                icon: 'timetable',
            },
            {
                href: teacherAnnouncementsIndex.url(),
                label: 'Announcements',
                icon: 'announcements',
            },
        ],
    },
    {
        label: 'In class',
        links: [
            { href: attendance.url(), label: 'Attendance', icon: 'attendance' },
            {
                href: teachingLogIndex.url(),
                label: 'Teaching Log',
                icon: 'log',
            },
            {
                href: markSheetsIndex.url(),
                label: 'Marks',
                icon: 'marks',
                assessed: true,
            },
        ],
    },
    {
        label: 'Preparation',
        links: [
            {
                href: teacherSchemeIndex.url(),
                label: 'Scheme of Work',
                icon: 'scheme',
            },
            { href: lessonNotes.url(), label: 'Lesson Notes', icon: 'notes' },
            { href: questionBank.url(), label: 'Question Bank', icon: 'bank' },
        ],
    },
];
