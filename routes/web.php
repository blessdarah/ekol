<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApplicationRosterController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AssessmentProgressController;
use App\Http\Controllers\AssessmentResultController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\StaffInvitationController;
use App\Http\Controllers\CorrectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoSchoolController;
use App\Http\Controllers\EnrolmentConfirmationController;
use App\Http\Controllers\EnrolmentController;
use App\Http\Controllers\ExamScheduleController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\FeeExemptionController;
use App\Http\Controllers\FeePaymentController;
use App\Http\Controllers\FeeStructureController;
use App\Http\Controllers\GradingController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarkSheetController;
use App\Http\Controllers\MinistryReceiptController;
use App\Http\Controllers\MobilePaymentController;
use App\Http\Controllers\ParentController;
use App\Http\Controllers\ParentFeeController;
use App\Http\Controllers\PlatformAuthController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PtaTeacherController;
use App\Http\Controllers\ReEnrolmentController;
use App\Http\Controllers\SchemeClosingController;
use App\Http\Controllers\SchemeController;
use App\Http\Controllers\SchemeOpeningController;
use App\Http\Controllers\SchemeReviewController;
use App\Http\Controllers\SchoolClassController;
use App\Http\Controllers\SchoolScheduleController;
use App\Http\Controllers\SeriesBulkRegistrationController;
use App\Http\Controllers\SeriesChangeController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SeriesRegistrationController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\StaffAccessController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffPaymentController;
use App\Http\Controllers\StaffRosterController;
use App\Http\Controllers\StructureController;
use App\Http\Controllers\StudentAcademicsController;
use App\Http\Controllers\StudentAttendanceController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentFeeController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentPlacementController;
use App\Http\Controllers\StudentRegistrationController;
use App\Http\Controllers\StudentRosterController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SubjectRegistrationController;
use App\Http\Controllers\SubjectTemplateController;
use App\Http\Controllers\SyllabusController;
use App\Http\Controllers\TeacherAnnouncementController;
use App\Http\Controllers\TeacherSchemeController;
use App\Http\Controllers\TeacherTimetableController;
use App\Http\Controllers\TeachingLogController;
use App\Http\Controllers\TermReportController;
use App\Http\Controllers\TermResultController;
use App\Http\Controllers\TimetableChangeController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableReviewController;
use App\Http\Controllers\TimetableRoomController;
use App\Http\Controllers\TimetableSlotController;
use App\Http\Middleware\ResolveSchool;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::prefix('platform')->name('platform.')->group(function () {
    Route::get('/login', [PlatformAuthController::class, 'show'])->name('login');
    Route::post('/login', [PlatformAuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::post('/verify', [PlatformAuthController::class, 'verify'])->middleware('throttle:5,1')->name('verify');
    Route::post('/logout', [PlatformAuthController::class, 'logout'])->name('logout');
    Route::get('/', [PlatformController::class, 'schools'])->name('schools');
    Route::post('/schools/{school}/visit', [PlatformController::class, 'visit'])->name('visit');
    Route::post('/leave', [PlatformController::class, 'leave'])->name('leave');
    Route::get('/visits', [PlatformController::class, 'visits'])->name('visits');
    Route::get('/sign-ups', [PlatformController::class, 'signups'])->name('signups');
    Route::get('/demos', [PlatformController::class, 'demos'])->name('demos');
    Route::post('/demos/{demo}', [PlatformController::class, 'updateDemo'])->name('demos.update');
    Route::post('/demos/{demo}/email', [PlatformController::class, 'emailDemo'])->middleware('throttle:3,1')->name('demos.email');
});

Route::middleware([ResolveSchool::class, SetLocale::class])->group(function () {
    Route::get('/demo-school/{demo}', [DemoSchoolController::class, 'show'])->middleware('signed:relative')->name('demo-school.show');
    Route::post('/demo-school/{demo}/open', [DemoSchoolController::class, 'open'])->middleware('signed:relative')->name('demo-school.open');
    Route::post('/demo-start', [DemoSchoolController::class, 'start'])->middleware('auth')->name('demo-school.start');
    Route::get('/demo-register/{demo}', [DemoSchoolController::class, 'register'])->middleware('signed:relative')->name('demo-school.register');
});

Route::get('/', [LandingController::class, 'show'])->middleware([ResolveSchool::class, SetLocale::class])->name('home');
Route::post('/demo', [LandingController::class, 'storeDemo'])->middleware([SetLocale::class, 'throttle:6,1'])->name('demo.store');

/*
 * School tenancy resolves from the subdomain (ResolveSchool): requests on
 * {slug}.{parent-host} bind that school, bare-domain requests pass through
 * for the general sign-in and registration.
 *
 * Local development: add per-school entries to /etc/hosts, e.g.
 *   127.0.0.1  ekol.test acme.ekol.test
 * Production wildcard DNS (*.parent) needs no per-school entries.
 * Session cookies are host-only by default (SESSION_DOMAIN=null), which is
 * correct because login happens on the school host itself.
 */

Route::post('/locale', [LocaleController::class, 'update'])
    ->middleware([ResolveSchool::class, SetLocale::class])->name('locale.update');

Route::middleware([ResolveSchool::class, SetLocale::class])->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1,sign-in')->name('login.store');
    Route::post('/login/find-school', [LoginController::class, 'findSchool'])->name('login.find');
    Route::get('/forgot-password', [PasswordResetController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/forgot-password/code', [PasswordResetController::class, 'code'])->name('password.code');
    Route::post('/forgot-password/code', [PasswordResetController::class, 'checkCode'])->middleware('throttle:10,1')->name('password.code.check');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password/{token}', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/invitation/{token}', [StaffInvitationController::class, 'show'])->name('invitation.show');
    Route::post('/invitation/{token}', [StaffInvitationController::class, 'store'])
        ->middleware('throttle:10,1')->name('invitation.store');

    Route::get('/pay', [ParentController::class, 'fromSchool'])->name('pay');

    Route::middleware(['auth', 'auth.session'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
        Route::get('/my-timetable', [TeacherTimetableController::class, 'show'])->name('my-timetable');
        Route::get('/attendance', [AttendanceController::class, 'show'])->name('attendance');
        Route::post('/attendance/{slot}', [AttendanceController::class, 'store'])->name('attendance.store');

        Route::group(['prefix' => 'my-scheme'], function () {
            Route::get('/', [TeacherSchemeController::class, 'index'])->name('my-scheme');
            Route::get('/template', [TeacherSchemeController::class, 'template'])->name('my-scheme.template');
            Route::get('/{scheme}', [TeacherSchemeController::class, 'show'])->name('my-scheme.show');
            Route::post('/{scheme}/start', [TeacherSchemeController::class, 'start'])->name('my-scheme.start');
            Route::post('/{scheme}/items', [TeacherSchemeController::class, 'add'])->name('my-scheme.items.store');
            Route::post('/{scheme}/weeks/{week}', [TeacherSchemeController::class, 'fill'])->whereNumber('week')->name('my-scheme.weeks.fill');
            Route::patch('/{scheme}/items/{item}', [TeacherSchemeController::class, 'place'])->name('my-scheme.items.place');
            Route::patch('/{scheme}/items/{item}/shift', [TeacherSchemeController::class, 'shift'])->name('my-scheme.items.shift');
            Route::delete('/{scheme}/items/{item}', [TeacherSchemeController::class, 'remove'])->name('my-scheme.items.destroy');
            Route::patch('/{scheme}/items/{item}/taught', [TeacherSchemeController::class, 'tick'])->name('my-scheme.items.tick');
            Route::post('/{scheme}/submit', [TeacherSchemeController::class, 'submit'])->name('my-scheme.submit');
            Route::post('/{scheme}/withdraw', [TeacherSchemeController::class, 'withdraw'])->name('my-scheme.withdraw');
        });

        Route::group(['prefix' => 'teaching-log'], function () {
            Route::get('/', [TeachingLogController::class, 'index'])->name('teaching-log');
            Route::get('/{slot}/{date}', [TeachingLogController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}')->name('teaching-log.show');
            Route::put('/{slot}/{date}', [TeachingLogController::class, 'save'])->where('date', '\d{4}-\d{2}-\d{2}')->name('teaching-log.save');
            Route::post('/{slot}/{date}/corrections', [TeachingLogController::class, 'correct'])->where('date', '\d{4}-\d{2}-\d{2}')->name('teaching-log.correct');
        });

        $teacherStubs = [
            '/lesson-notes' => ['Lesson Notes', 'lesson notes flow'],
            '/question-bank' => ['Question Bank', 'question bank flow'],
        ];

        foreach ($teacherStubs as $uri => [$section, $flow]) {
            Route::inertia($uri, 'shell/stub', ['section' => $section, 'flow' => $flow])->name(trim($uri, '/'));
        }

        Route::group(['prefix' => 'setup', 'middleware' => 'can:manage-setup'], function () {
            Route::get('/', [SetupController::class, 'show'])->name('setup');
            Route::patch('/profile', [SetupController::class, 'updateProfile'])->name('setup.profile');
            Route::post('/years', [SetupController::class, 'storeYear'])->name('setup.years.store');
            Route::patch('/years/{year}', [SetupController::class, 'updateYear'])->name('setup.years.update');
            Route::patch('/years/{year}/active', [SetupController::class, 'activateYear'])->name('setup.years.activate');
            Route::patch('/terms', [SetupController::class, 'updateTerms'])->name('setup.terms');
            Route::patch('/terms/{term}/active', [SetupController::class, 'activateTerm'])->name('setup.terms.activate');
            Route::patch('/installments', [SchoolScheduleController::class, 'updateInstallments'])->name('setup.installments');
            Route::patch('/windows', [SchoolScheduleController::class, 'updateWindows'])->name('setup.windows');
            Route::patch('/schoolday', [SchoolScheduleController::class, 'updateSchoolday'])->name('setup.schoolday');
        });

        Route::group(['prefix' => 'staff', 'middleware' => 'can:manage-staff'], function () {
            Route::get('/', [StaffRosterController::class, 'index'])->name('staff');
            Route::get('/register', [StaffController::class, 'create'])->name('staff.create');
            Route::get('/export', [StaffRosterController::class, 'export'])->name('staff.export');
            Route::post('', [StaffController::class, 'store'])->name('staff.store');
            Route::get('/{staff}', [StaffController::class, 'show'])->name('staff.show');
            Route::get('/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::patch('/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::get('/{staff}/access', [StaffAccessController::class, 'access'])->name('staff.access');
            Route::post('/{staff}/access', [StaffAccessController::class, 'saveAccess'])->name('staff.access.save');
            Route::post('/{staff}/reminder', [StaffAccessController::class, 'remind'])->name('staff.remind');
            Route::patch('/{staff}/hours', [StaffController::class, 'updateHours'])->name('staff.hours');
        });

        Route::group(['prefix' => 'announcements', 'middleware' => 'can:manage-announcements'], function () {
            Route::get('/', [AnnouncementController::class, 'index'])->name('announcements');
            Route::get('/new', [AnnouncementController::class, 'create'])->name('announcements.create');
            Route::post('/', [AnnouncementController::class, 'store'])->name('announcements.store');
            Route::get('/{announcement}', [AnnouncementController::class, 'show'])->whereUuid('announcement')->name('announcements.show');
            Route::get('/{announcement}/edit', [AnnouncementController::class, 'edit'])->whereUuid('announcement')->name('announcements.edit');
            Route::put('/{announcement}', [AnnouncementController::class, 'update'])->whereUuid('announcement')->name('announcements.update');
            Route::post('/{announcement}/publish', [AnnouncementController::class, 'publish'])->whereUuid('announcement')->name('announcements.publish');
            Route::post('/{announcement}/unschedule', [AnnouncementController::class, 'unschedule'])->whereUuid('announcement')->name('announcements.unschedule');
            Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->whereUuid('announcement')->name('announcements.destroy');
        });

        Route::group(['prefix' => 'my-announcements', 'middleware' => 'can:read-announcements'], function () {
            Route::get('/', [TeacherAnnouncementController::class, 'index'])->name('my-announcements');
            Route::get('/{announcement}', [TeacherAnnouncementController::class, 'show'])->whereUuid('announcement')->name('my-announcements.show');
        });

        Route::group(['prefix' => 'pta-teachers', 'middleware' => 'can:pay-staff'], function () {
            Route::get('/', [PtaTeacherController::class, 'index'])->name('pta-teachers');
            Route::get('/{staff}', [PtaTeacherController::class, 'show'])->name('pta-teachers.show');
            Route::put('/{staff}/salary', [PtaTeacherController::class, 'setSalary'])->middleware('can:set-salaries')->name('pta-teachers.salary');
            Route::post('/{staff}/payments', [StaffPaymentController::class, 'store'])->name('pta-teachers.payments.store');
            Route::delete('/{staff}/payments/{payment}', [StaffPaymentController::class, 'cancel'])->name('pta-teachers.payments.cancel');
        });

        Route::group(['prefix' => 'classes'], function () {
            Route::get('/', [StructureController::class, 'index'])->middleware('can:manage-structure')->name('classes');
            Route::get('/levels/new', [LevelController::class, 'createLevel'])->middleware('can:manage-structure')->name('classes.levels.create');
            Route::post('/levels', [LevelController::class, 'storeLevel'])->middleware('can:manage-structure')->name('classes.levels.store');
            Route::get('/levels/templates', [LevelController::class, 'levelTemplates'])->middleware('can:manage-structure')->name('classes.levels.templates');
            Route::post('/levels/templates', [LevelController::class, 'storeLevelTemplates'])->middleware('can:manage-structure')->name('classes.levels.templates.store');
            Route::patch('/levels/{level}', [LevelController::class, 'updateLevel'])->middleware('can:manage-structure')->name('classes.levels.update');
            Route::post('/levels/{level}/classes', [SchoolClassController::class, 'storeClass'])->middleware('can:manage-structure')->name('classes.classes.store');
            Route::patch('/classes/{class}', [SchoolClassController::class, 'updateClass'])->middleware('can:manage-structure')->name('classes.classes.update');
            Route::delete('/classes/{class}', [SchoolClassController::class, 'destroyClass'])->middleware('can:manage-structure')->name('classes.classes.destroy');
            Route::post('/rooms', [StructureController::class, 'storeRoom'])->middleware('can:manage-structure')->name('classes.rooms.store');
            Route::get('/series', [SeriesController::class, 'index'])->middleware('can:manage-structure')->name('classes.series');
            Route::get('/series/new', [SeriesController::class, 'create'])->middleware('can:manage-structure')->name('classes.series.create');
            Route::post('/series', [SeriesController::class, 'store'])->middleware('can:manage-structure')->name('classes.series.store');
            Route::get('/series/{series}', [SeriesController::class, 'edit'])->middleware('can:manage-structure')->name('classes.series.edit');
            Route::patch('/series/{series}', [SeriesController::class, 'update'])->middleware('can:manage-structure')->name('classes.series.update');
            Route::group(['prefix' => 'schemes'], function () {
                Route::get('/', [SchemeController::class, 'index'])->middleware('can:follow-schemes')->name('schemes');
                Route::get('/export', [SchemeController::class, 'export'])->middleware('can:follow-schemes')->name('schemes.export');
                Route::get('/syllabus', [SyllabusController::class, 'show'])->middleware('can:manage-schemes')->name('schemes.syllabus');
                Route::post('/syllabus/topics', [SyllabusController::class, 'store'])->middleware('can:manage-schemes')->name('schemes.syllabus.store');
                Route::patch('/syllabus/topics/{topic}', [SyllabusController::class, 'update'])->middleware('can:manage-schemes')->name('schemes.syllabus.update');
                Route::delete('/syllabus/topics/{topic}', [SyllabusController::class, 'destroy'])->middleware('can:manage-schemes')->name('schemes.syllabus.destroy');
                Route::patch('/syllabus/topics/{topic}/move', [SyllabusController::class, 'move'])->middleware('can:manage-schemes')->name('schemes.syllabus.move');
                Route::get('/open', [SchemeOpeningController::class, 'opening'])->middleware('can:manage-schemes')->name('schemes.open');
                Route::post('/open', [SchemeOpeningController::class, 'open'])->middleware('can:manage-schemes')->name('schemes.open.store');
                Route::get('/close', [SchemeClosingController::class, 'closing'])->middleware('can:manage-schemes')->name('schemes.close');
                Route::post('/close', [SchemeClosingController::class, 'close'])->middleware('can:manage-schemes')->name('schemes.close.store');
                Route::get('/close/report', [SchemeClosingController::class, 'report'])->middleware('can:manage-schemes')->name('schemes.report');
                Route::get('/{scheme}', [SchemeReviewController::class, 'show'])->middleware('can:follow-schemes')->name('schemes.show');
                Route::post('/{scheme}/review', [SchemeReviewController::class, 'review'])->middleware('can:follow-schemes')->name('schemes.review');
                Route::post('/{scheme}/notes', [SchemeReviewController::class, 'note'])->middleware('can:follow-schemes')->name('schemes.note');
            });
            Route::get('/subjects', [SubjectController::class, 'index'])->middleware('can:manage-structure')->name('classes.subjects');
            Route::get('/subjects/export', [SubjectController::class, 'export'])->middleware('can:manage-structure')->name('classes.subjects.export');
            Route::get('/subjects/new', [SubjectRegistrationController::class, 'create'])->middleware('can:manage-structure')->name('classes.subjects.create');
            Route::post('/subjects', [SubjectRegistrationController::class, 'store'])->middleware('can:manage-structure')->name('classes.subjects.store');
            Route::get('/subjects/templates', [SubjectTemplateController::class, 'templates'])->middleware('can:manage-structure')->name('classes.subjects.templates');
            Route::post('/subjects/templates', [SubjectTemplateController::class, 'storeTemplates'])->middleware('can:manage-structure')->name('classes.subjects.templates.store');
            Route::get('/subjects/{subject}', [SubjectController::class, 'show'])->middleware('can:manage-structure')->name('classes.subjects.show');
            Route::get('/subjects/{subject}/edit', [SubjectRegistrationController::class, 'edit'])->middleware('can:manage-structure')->name('classes.subjects.edit');
            Route::patch('/subjects/{subject}', [SubjectRegistrationController::class, 'update'])->middleware('can:manage-structure')->name('classes.subjects.update');
        });

        Route::get('/students/{student}/fees', [StudentFeeController::class, 'studentTab'])->middleware('can:read-student-fees')->name('students.fees');

        Route::group(['prefix' => 'students', 'middleware' => 'can:manage-students'], function () {
            Route::get('/', [StudentRosterController::class, 'index'])->name('students');
            Route::get('/export', [StudentRosterController::class, 'export'])->name('students.export');
            Route::get('/new', [StudentRegistrationController::class, 'create'])->name('students.create');
            Route::post('', [StudentRegistrationController::class, 'store'])->name('students.store');
            Route::get('/sibling-check', [StudentRegistrationController::class, 'siblingCheck'])->name('students.sibling-check');
            Route::get('/import', [StudentImportController::class, 'show'])->name('students.import');
            Route::post('/import', [StudentImportController::class, 'upload'])->name('students.import.upload');
            Route::delete('/import', [StudentImportController::class, 'destroy'])->name('students.import.destroy');
            Route::post('/import/mapping', [StudentImportController::class, 'mapping'])->name('students.import.mapping');
            Route::delete('/import/mapping', [StudentImportController::class, 'clearMapping'])->name('students.import.mapping.clear');
            Route::post('/import/run', [StudentImportController::class, 'run'])->name('students.import.run');
            Route::get('/import/problems', [StudentImportController::class, 'problems'])->name('students.import.problems');
            Route::get('/import/template', [StudentImportController::class, 'template'])->name('students.import.template');
            Route::get('/{student}', [StudentController::class, 'show'])->name('students.show');
            Route::get('/{student}/academics', [StudentAcademicsController::class, 'show'])->name('students.academics');
            Route::get('/{student}/attendance', [StudentAttendanceController::class, 'show'])->name('students.attendance');
            Route::post('/{student}/attendance/{attendance}/excuse', [StudentAttendanceController::class, 'excuse'])->name('students.attendance.excuse');
            Route::get('/{student}/edit', [StudentRegistrationController::class, 'edit'])->name('students.edit');
            Route::patch('/{student}', [StudentRegistrationController::class, 'update'])->name('students.update');
        });

        Route::group(['prefix' => 'series', 'middleware' => 'can:manage-students'], function () {
            Route::get('/', [SeriesRegistrationController::class, 'index'])->name('series');
            Route::get('/register', [SeriesRegistrationController::class, 'one'])->name('series.one');
            Route::post('/register', [SeriesRegistrationController::class, 'register'])->name('series.register');
            Route::get('/bulk', [SeriesBulkRegistrationController::class, 'bulk'])->name('series.bulk');
            Route::post('/bulk', [SeriesBulkRegistrationController::class, 'bulkStore'])->name('series.bulk.store');
            Route::get('/students/{student}/change', [SeriesChangeController::class, 'change'])->name('series.change');
            Route::post('/students/{student}/change', [SeriesChangeController::class, 'changeStore'])->name('series.change.store');
        });

        Route::group(['prefix' => 'enrolment', 'middleware' => 'can:manage-students'], function () {
            Route::get('/', [EnrolmentController::class, 'index'])->name('enrolment');
            Route::post('/classes', [EnrolmentController::class, 'copyClasses'])->name('enrolment.classes.copy');
            Route::post('/levels/{level}/classes', [EnrolmentController::class, 'storeClass'])->name('enrolment.classes.store');
            Route::get('/applications', [ApplicationRosterController::class, 'index'])->name('enrolment.applications');
            Route::get('/applications/export', [ApplicationRosterController::class, 'export'])->name('enrolment.applications.export');
            Route::get('/applications/new', [ApplicationController::class, 'create'])->name('enrolment.applications.create');
            Route::post('/applications', [ApplicationController::class, 'store'])->name('enrolment.applications.store');
            Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('enrolment.applications.show');
            Route::patch('/applications/{application}/documents', [ApplicationController::class, 'documents'])->name('enrolment.applications.documents');
            Route::post('/applications/{application}/decision', [ApplicationController::class, 'decide'])->name('enrolment.applications.decide');
            Route::get('/re-enrolment', [ReEnrolmentController::class, 'reEnrolment'])->name('enrolment.re-enrolment');
            Route::post('/re-enrolment', [ReEnrolmentController::class, 'decide'])->name('enrolment.re-enrolment.decide');
            Route::post('/re-enrolment/promote', [ReEnrolmentController::class, 'promoteClass'])->name('enrolment.re-enrolment.promote');
            Route::get('/placement', [StudentPlacementController::class, 'placement'])->name('enrolment.placement');
            Route::post('/placement', [StudentPlacementController::class, 'place'])->name('enrolment.placement.place');
            Route::post('/placement/all', [StudentPlacementController::class, 'placeAll'])->name('enrolment.placement.all');
            Route::post('/placement/clear', [StudentPlacementController::class, 'clearClass'])->name('enrolment.placement.clear');
            Route::get('/confirm', [EnrolmentConfirmationController::class, 'confirm'])->name('enrolment.confirm');
            Route::post('/confirm', [EnrolmentConfirmationController::class, 'storeConfirmation'])->name('enrolment.confirm.store');
        });

        Route::group(['prefix' => 'timetable', 'middleware' => 'can:manage-structure'], function () {
            Route::get('/', [TimetableController::class, 'index'])->name('timetable');
            Route::get('/setup', [TimetableController::class, 'setup'])->name('timetable.setup');
            Route::get('/rooms', [TimetableRoomController::class, 'index'])->name('timetable.rooms');
            Route::post('/rooms', [TimetableRoomController::class, 'store'])->name('timetable.rooms.store');
            Route::patch('/rooms/{room}', [TimetableRoomController::class, 'update'])->name('timetable.rooms.update');
            Route::delete('/rooms/{room}', [TimetableRoomController::class, 'destroy'])->name('timetable.rooms.destroy');
            Route::get('/checks', [TimetableController::class, 'checks'])->name('timetable.checks');
            Route::get('/generate', [TimetableController::class, 'generator'])->name('timetable.generate');
            Route::post('/generate', [TimetableController::class, 'generate'])->name('timetable.generate.run');
            Route::get('/review', [TimetableReviewController::class, 'show'])->name('timetable.review');
            Route::post('/slots', [TimetableSlotController::class, 'store'])->name('timetable.slots.store');
            Route::patch('/slots/{slot}', [TimetableSlotController::class, 'update'])->name('timetable.slots.update');
            Route::delete('/slots/{slot}', [TimetableSlotController::class, 'destroy'])->name('timetable.slots.destroy');
            Route::get('/publish', [TimetableController::class, 'publishing'])->name('timetable.publish');
            Route::post('/publish', [TimetableController::class, 'publish'])->name('timetable.publish.store');
            Route::get('/changes', [TimetableChangeController::class, 'index'])->name('timetable.changes');
            Route::post('/changes', [TimetableChangeController::class, 'store'])->name('timetable.changes.store');
        });

        Route::group(['prefix' => 'fees', 'middleware' => 'can:manage-fees'], function () {
            Route::get('/', [FeeController::class, 'index'])->name('fees');
            Route::get('/export', [FeeController::class, 'export'])->name('fees.export');
            Route::get('/structure', [FeeStructureController::class, 'structure'])->name('fees.structure');
            Route::patch('/structure', [FeeStructureController::class, 'updateStructure'])->name('fees.structure.update');
            Route::post('/structure/bill', [FeeStructureController::class, 'bill'])->name('fees.structure.bill');
            Route::get('/students/{student}', [FeePaymentController::class, 'student'])->name('fees.student');
            Route::post('/students/{student}/payments', [FeePaymentController::class, 'pay'])->name('fees.pay');
            Route::post('/invoices/{invoice}/exemption', [FeeExemptionController::class, 'exempt'])->name('fees.exemption');
            Route::delete('/invoices/{invoice}/exemption', [FeeExemptionController::class, 'removeExemption'])->name('fees.exemption.remove');
            Route::get('/payments/{payment}/receipt', [FeePaymentController::class, 'receipt'])->name('fees.receipt');
            Route::get('/mobile-money', [MobilePaymentController::class, 'index'])->name('fees.mobile');
            Route::get('/ministry-receipts', [MinistryReceiptController::class, 'index'])->name('fees.ministry');
            Route::post('/students/{student}/ministry-receipts', [MinistryReceiptController::class, 'store'])->name('fees.ministry.store');
            Route::post('/ministry-receipts/{receipt}/confirm', [MinistryReceiptController::class, 'confirm'])->name('fees.ministry.confirm');
            Route::post('/ministry-receipts/{receipt}/refuse', [MinistryReceiptController::class, 'refuse'])->name('fees.ministry.refuse');
            Route::get('/ministry-receipts/{receipt}/scan', [MinistryReceiptController::class, 'scan'])->name('fees.ministry.scan');
        });

        Route::group(['prefix' => 'assessments'], function () {
            Route::get('/', [AssessmentController::class, 'index'])->middleware('can:open-assessments')->name('assessments');
            Route::get('/new', [AssessmentController::class, 'create'])->middleware('can:manage-assessments')->name('assessments.create');
            Route::post('', [AssessmentController::class, 'store'])->middleware('can:manage-assessments')->name('assessments.store');
            Route::post('/terms/{term}/usual', [AssessmentController::class, 'usual'])->middleware('can:manage-assessments')->name('assessments.usual');
            Route::get('/schedule', [ExamScheduleController::class, 'show'])->middleware('can:manage-assessments')->name('assessments.schedule');
            Route::post('/schedule/{plan}/papers', [ExamScheduleController::class, 'save'])->middleware('can:manage-assessments')->name('assessments.schedule.save');
            Route::delete('/schedule/{plan}/papers/{paper}', [ExamScheduleController::class, 'destroy'])->middleware('can:manage-assessments')->name('assessments.schedule.destroy');
            Route::post('/schedule/{plan}/publish', [ExamScheduleController::class, 'publish'])->middleware('can:manage-assessments')->name('assessments.schedule.publish');
            Route::get('/progress', [AssessmentProgressController::class, 'progress'])->middleware('can:manage-assessments')->name('assessments.progress');
            Route::get('/results', [AssessmentResultController::class, 'results'])->middleware('can:manage-assessments')->name('assessments.results');
            Route::get('/term', [TermResultController::class, 'term'])->middleware('can:manage-assessments')->name('assessments.term');
            Route::get('/reports', [TermReportController::class, 'reports'])->middleware('can:manage-assessments')->name('assessments.reports');
            Route::get('/reports/print', [TermReportController::class, 'print'])->middleware('can:manage-assessments')->name('assessments.reports.print');
            Route::get('/corrections', [CorrectionController::class, 'index'])->middleware('can:manage-assessments')->name('assessments.corrections');
            Route::post('/corrections', [CorrectionController::class, 'store'])->name('assessments.corrections.store');
            Route::post('/corrections/{correction}/decision', [CorrectionController::class, 'decide'])->middleware(['can:manage-assessments', 'can:manage-staff'])->name('assessments.corrections.decide');
            Route::get('/grading', [GradingController::class, 'show'])->middleware('can:manage-assessments')->name('assessments.grading');
            Route::put('/grading', [GradingController::class, 'update'])->middleware(['can:manage-assessments', 'can:manage-staff'])->name('assessments.grading.update');
            Route::get('/sheets', [MarkSheetController::class, 'index'])->name('assessments.sheets');
            Route::get('/sheets/{sheet}', [MarkSheetController::class, 'show'])->name('assessments.sheets.show');
            Route::patch('/sheets/{sheet}', [MarkSheetController::class, 'update'])->name('assessments.sheets.update');
            Route::get('/{plan}/edit', [AssessmentController::class, 'edit'])->middleware('can:manage-assessments')->name('assessments.edit');
            Route::patch('/{plan}', [AssessmentController::class, 'update'])->middleware('can:manage-assessments')->name('assessments.update');
            Route::post('/{plan}/close', [AssessmentProgressController::class, 'close'])->middleware('can:manage-assessments')->name('assessments.close');
            Route::post('/{plan}/window', [AssessmentProgressController::class, 'window'])->middleware('can:manage-assessments')->name('assessments.window');
            Route::post('/{plan}/publish', [AssessmentResultController::class, 'publish'])->middleware('can:manage-assessments')->name('assessments.publish');
        });

        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    });
});

/*
 * Parent services live on the main address: parents do not know their
 * school's subdomain. They find the school, then prove the child is
 * theirs with the matricule, the phone the school has and an SMS code.
 */
Route::get('/receipts/{payment}/verify', [FeePaymentController::class, 'verifyReceipt'])->middleware(['signed', 'throttle:60,1', SetLocale::class])->name('receipts.verify');

Route::group(['prefix' => 'parents', 'middleware' => SetLocale::class], function () {
    Route::get('/', [ParentController::class, 'show'])->name('parents');
    Route::get('/schools', [ParentController::class, 'schools'])->middleware('throttle:60,1')->name('parents.schools');
    Route::post('/', [ParentController::class, 'find'])->middleware('throttle:10,1')->name('parents.find');
    Route::get('/verify', [ParentController::class, 'verification'])->name('parents.verify');
    Route::post('/verify', [ParentController::class, 'verify'])->middleware('throttle:10,1')->name('parents.verify.store');
    Route::post('/verify/resend', [ParentController::class, 'resend'])->middleware('throttle:3,1')->name('parents.verify.resend');
    Route::get('/home', [ParentController::class, 'home'])->name('parents.home');
    Route::get('/attendance', [ParentController::class, 'attendance'])->name('parents.attendance');
    Route::post('/leave', [ParentController::class, 'leave'])->name('parents.leave');
    Route::get('/receipts/{payment}', [ParentFeeController::class, 'receipt'])->name('parents.receipt');
    Route::get('/fees', [ParentFeeController::class, 'show'])->name('parents.fees');
    Route::get('/pay', fn () => redirect()->route('parents.fees'))->name('parents.pay');
});

Route::group(['prefix' => 'register', 'middleware' => SetLocale::class], function () {
    Route::get('/', [RegistrationController::class, 'showSchoolStep'])->name('register.school');
    Route::get('/slug-check', [RegistrationController::class, 'slugCheck'])->name('register.slug-check');
    Route::post('/school', [RegistrationController::class, 'storeSchoolStep'])->name('register.school.store');
    Route::get('/admin', [RegistrationController::class, 'showAdminStep'])->name('register.admin');
    Route::post('/admin', [RegistrationController::class, 'storeAdminStep'])->middleware('throttle:6,1,register-admin')->name('register.admin.store');
    Route::get('/verify', [RegistrationController::class, 'showVerifyStep'])->name('register.verify');
    Route::post('/verify', [RegistrationController::class, 'verify'])->middleware('throttle:10,1,register-verify')->name('register.verify.store');
    Route::post('/resend', [RegistrationController::class, 'resend'])->middleware('throttle:6,1,register-code')->name('register.resend');
    Route::post('/channel', [RegistrationController::class, 'channel'])->middleware('throttle:6,1,register-code')->name('register.channel');
    Route::post('/email', [RegistrationController::class, 'updateEmail'])->middleware('throttle:6,1,register-code')->name('register.email');
    Route::get('/ready', [RegistrationController::class, 'showReady'])->name('register.ready');
});
