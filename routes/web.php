<?php

use App\Http\Controllers\AdmissionDocumentController;
// Livewire Components
use App\Http\Controllers\AdmissionOfferController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CbtResultController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamPaperController;
use App\Http\Controllers\ExamPaperPortalController;
use App\Http\Controllers\ExamSlotController;
use App\Http\Controllers\FeeInvoiceController;
use App\Http\Controllers\FeePaymentReceiptController;
use App\Http\Controllers\FlutterwaveCallbackController;
use App\Http\Controllers\FlutterwavePaymentController;
use App\Http\Controllers\GradeSystemController;
use App\Http\Controllers\LockUserAccountController;
use App\Http\Controllers\MediaAssetController;
use App\Http\Controllers\MyClassController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\OperationalHealthController;
use App\Http\Controllers\OperationalReadinessController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaystackCallbackController;
use App\Http\Controllers\PaystackPaymentController;
use App\Http\Controllers\PersonalisedLearningCertificateController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\EnsureAcademicPeriodIsSet;
use App\Http\Middleware\PreventBrowserCaching;
use App\Http\Middleware\PreventPendingAccountAccess;
use App\Http\Middleware\VerifyCsrfToken;
use App\Livewire\AcademicYears\ManageAcademicYears;
use App\Livewire\AcademicYears\ManageSemesters;
use App\Livewire\AcademicYears\ShowAcademicYear;
use App\Livewire\AccountApplications\ManageAccountApplications;
use App\Livewire\Administration\AuditLog;
use App\Livewire\Admins\AdminDetail;
use App\Livewire\Admins\ManageAdmins;
use App\Livewire\Admissions\ManageAdmissionRegistrations;
use App\Livewire\Appointments\AppointmentHub;
use App\Livewire\Assignments\AssignmentHub;
use App\Livewire\Attendance\ManageAttendance;
use App\Livewire\Attendance\ParentStudentWelfare;
use App\Livewire\Behaviour\BehaviourReportHub;
use App\Livewire\Birthdays\BirthdayDirectory;
use App\Livewire\Birthdays\ManageBirthdaySettings;
use App\Livewire\Broadcasts\ManageBroadcastMessages;
use App\Livewire\Broadcasts\MyBroadcastInbox;
use App\Livewire\Calendar\SchoolCalendar;
use App\Livewire\Cbt\CbtExamInterface;
use App\Livewire\Cbt\CbtExamSelection;
use App\Livewire\Cbt\CbtManagement;
use App\Livewire\Cbt\CbtViewer;
use App\Livewire\Classes\ManageClasses;
use App\Livewire\Classes\ManageClassGroups;
use App\Livewire\ClassPilot\Workspace;
use App\Livewire\Clubs\ClubHub;
use App\Livewire\Contacts\ManageContactMessages;
use App\Livewire\Dashboard\AnalyticsDashboard;
use App\Livewire\Dashboard\EnrollmentAnalytics;
use App\Livewire\Dashboard\ExecutiveReport;
use App\Livewire\Dashboard\PerformanceTrends;
use App\Livewire\Dashboard\TeacherResponsibilities;
use App\Livewire\Discipline\ManageDisciplineIncidents;
use App\Livewire\Dojo\DojoHub;
use App\Livewire\Events\FamilyEvents;
use App\Livewire\Events\ManageEvents;
use App\Livewire\Fees\FeeInvoiceDetail;
use App\Livewire\Fees\ManageFeeCategories;
use App\Livewire\Fees\ManageFeeInvoices;
use App\Livewire\Fees\ManageFees;
use App\Livewire\Gallery\ManageGallery;
use App\Livewire\Interventions\SmartInterventionHub;
use App\Livewire\Media\ManageMediaLibrary;
use App\Livewire\MemoryBooks\MemoryBookStudio;
use App\Livewire\Operations\OperationsHealthCentre;
use App\Livewire\Parents\AssignStudentsToParent;
use App\Livewire\Parents\ManageParents;
use App\Livewire\Parents\ManageWeeklyDigest;
use App\Livewire\Parents\ParentDetail;
use App\Livewire\Parents\WeeklyDigest;
use App\Livewire\PersonalisedLearning\AiLearningHub as PersonalisedLearningAi;
use App\Livewire\PersonalisedLearning\AssessmentProgressHub as PersonalisedLearningProgress;
use App\Livewire\PersonalisedLearning\CourseStudio as PersonalisedLearningCourses;
use App\Livewire\PersonalisedLearning\DeliveryHub as PersonalisedLearningDelivery;
use App\Livewire\PersonalisedLearning\LearningPlans as PersonalisedLearningPlans;
use App\Livewire\PersonalisedLearning\OperationsHub as PersonalisedLearningOperations;
use App\Livewire\PersonalisedLearning\Requests as PersonalisedLearningRequests;
use App\Livewire\PersonalisedLearning\TutorDirectory as PersonalisedLearningTutors;
use App\Livewire\PersonalisedLearning\Workspace as PersonalisedLearningWorkspace;
use App\Livewire\Recognitions\ManageRecognitions;
use App\Livewire\Resources\LibraryBorrowing;
use App\Livewire\Resources\ManageSchoolResources;
use App\Livewire\Result\Index;
use App\Livewire\Result\StudentHistory;
use App\Livewire\Result\Upload\BulkUpload;
use App\Livewire\Result\Upload\IndividualUpload;
use App\Livewire\Result\View\ClassResults;
use App\Livewire\Result\View\StudentResults;
use App\Livewire\Result\View\SubjectResults;
use App\Livewire\Schemes\SchemeOfWorkHub;
use App\Livewire\Schools\ManageSchools;
use App\Livewire\Schools\ManageSiteSettings;
use App\Livewire\Schools\SchoolDetail;
use App\Livewire\Sections\ManageSections;
use App\Livewire\Sections\SectionDetail;
use App\Livewire\Staff\ManageStaffDirectory;
use App\Livewire\Students\GraduateStudents;
use App\Livewire\Students\FormerStudents;
use App\Livewire\Students\GrowthTimeline;
use App\Livewire\Students\ManageStudents;
use App\Livewire\Students\PortfolioHub;
use App\Livewire\Students\PromoteStudents;
use App\Livewire\Students\StudentCredentialReadiness;
use App\Livewire\Students\StudentDetail;
use App\Livewire\Subjects\AssignTeacher;
use App\Livewire\Subjects\FamilySubjects;
use App\Livewire\Subjects\ManageSubjects;
use App\Livewire\Subjects\SubjectDetail;
use App\Livewire\Support\StudentSupportHub;
use App\Livewire\Syllabi\ManageSyllabi;
use App\Livewire\Teachers\FamilyTeachers;
use App\Livewire\Teachers\ManageTeachers;
use App\Livewire\Teachers\TeacherDetail;
use App\Livewire\Timetable\ManageTimetables;
use App\Livewire\Transport\TransportHub;
use App\Livewire\Users\ManageUserRoles;
use App\Models\User;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| MIDDLEWARE GROUPS
|--------------------------------------------------------------------------
*/

$accountSecurityMiddleware = [
    PreventBrowserCaching::class,
    'auth',
    PreventPendingAccountAccess::class,
    'App\Http\Middleware\PreventLockAccountAccess',
    'App\Http\Middleware\EnsureDefaultPasswordIsChanged',
    'App\Http\Middleware\PreventGraduatedStudent',
    'restrict.teacher.portal',
];

$schoolContextMiddleware = [
    ...$accountSecurityMiddleware,
    'App\Http\Middleware\EnsureSuperAdminHasSchoolId',
];

$dashboardMiddleware = $schoolContextMiddleware;
$adminMiddleware = $schoolContextMiddleware;

Route::pattern('exam', '[0-9]+');

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

$statelessPublicFileMiddleware = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    VerifyCsrfToken::class,
];

Route::redirect('/images/Elites/logo.png', '/logo.png', 301)
    ->withoutMiddleware($statelessPublicFileMiddleware)
    ->name('assets.elites-logo');

Route::redirect('/favicon.ico', '/logo.png', 301)
    ->withoutMiddleware($statelessPublicFileMiddleware)
    ->name('assets.favicon');

Route::redirect('/favicon/favicon.ico', '/logo.png', 301)
    ->withoutMiddleware($statelessPublicFileMiddleware)
    ->name('assets.legacy-favicon');

Route::get('/health', OperationalHealthController::class)
    ->withoutMiddleware($statelessPublicFileMiddleware)
    ->name('health');

Route::get('/health/ready', OperationalReadinessController::class)
    ->middleware('throttle:60,1')
    ->withoutMiddleware($statelessPublicFileMiddleware)
    ->name('health.ready');

Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/service-worker.js', [PwaController::class, 'serviceWorker'])->name('pwa.service-worker')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/sitemap-pages.xml', [SeoController::class, 'sitemapPages'])->name('seo.sitemap.pages')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/sitemap-images.xml', [SeoController::class, 'sitemapImages'])->name('seo.sitemap.images')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/llms-full.txt', [SeoController::class, 'llmsFull'])->name('seo.llms-full')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/ai.txt', [SeoController::class, 'ai'])->name('seo.ai')->withoutMiddleware($statelessPublicFileMiddleware);
Route::get('/media/{mediaAsset}', MediaAssetController::class)
    ->whereNumber('mediaAsset')
    ->middleware('throttle:120,1')
    ->name('media-assets.show');

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/academics', [PageController::class, 'academics'])->name('academics');
Route::get('/open-learning', [PageController::class, 'openLearning'])
    ->middleware('throttle:120,1')
    ->name('open-learning');
Route::get('/why-elites', [PageController::class, 'whyElites'])->name('why-elites');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/admission', [PageController::class, 'admission'])->name('admission');
Route::get('/admission/offer/{reference}/{token}', [AdmissionOfferController::class, 'show'])
    ->middleware('throttle:30,1')->name('admission.offer.show');
Route::post('/admission/offer/{reference}/{token}', [AdmissionOfferController::class, 'accept'])
    ->middleware('throttle:10,1')->name('admission.offer.accept');
Route::get('/prospectus', [PageController::class, 'prospectus'])->name('prospectus');
Route::get('/gallery', [PageController::class, 'gallery'])->name('gallery');
Route::get('/face-of-the-week', [PageController::class, 'faceOfTheWeek'])->name('face-of-the-week');
Route::get('/team', [PageController::class, 'team'])->name('team');
Route::get('/team/{staffProfile}', [PageController::class, 'staffProfile'])->whereNumber('staffProfile')->name('team.show');
Route::get('/payments/paystack/callback', PaystackCallbackController::class)
    ->middleware([PreventBrowserCaching::class, 'throttle:30,1'])
    ->name('fee-payments.paystack.callback');
Route::get('/payments/flutterwave/callback', FlutterwaveCallbackController::class)
    ->middleware([PreventBrowserCaching::class, 'throttle:30,1'])
    ->name('fee-payments.flutterwave.callback');

/*
|--------------------------------------------------------------------------
| AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware([PreventBrowserCaching::class, 'guest'])->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:registration');

    Route::get('forgot-password', [AuthController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset')->name('password.update');
});

// Account Applications (Full Livewire)
Route::middleware([...$schoolContextMiddleware, 'permission:read applicant'])
    ->group(function () {
        Route::get('account-applications', ManageAccountApplications::class)
            ->name('account-applications.index')
            ->can('viewAny', [User::class, 'applicant']);

        Route::get('account-applications/rejected', ManageAccountApplications::class)
            ->name('account-applications.rejected-applications')
            ->can('viewAny', [User::class, 'applicant']);

        Route::get('account-applications/{applicant}', ManageAccountApplications::class)
            ->name('account-applications.show')
            ->can('view', 'applicant');

        Route::get('account-applications/{applicant}/change-status', ManageAccountApplications::class)
            ->name('account-applications.change-status')
            ->middleware('permission:update applicant')
            ->can('update', 'applicant');
    });
/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::post('logout', [AuthController::class, 'logout'])
    ->middleware([PreventBrowserCaching::class, 'auth'])
    ->name('logout');

Route::get('/personalised-learning/certificates/verify/{verificationId}', [PersonalisedLearningCertificateController::class, 'verify'])
    ->middleware('throttle:60,1')
    ->name('personalised-learning.certificates.verify');

Route::middleware($schoolContextMiddleware)->group(function () {
    Route::get('/birthdays', BirthdayDirectory::class)
        ->middleware('permission:view birthdays')
        ->name('birthdays.index');

    Route::get('/dashboard/birthdays/settings', ManageBirthdaySettings::class)
        ->middleware('permission:manage birthday settings')
        ->name('birthdays.settings');

    Route::get('/family/weekly-digest', WeeklyDigest::class)
        ->middleware('permission:view parent digest')
        ->name('parent-digest.index');

    Route::get('/dashboard/communications/weekly-digest', ManageWeeklyDigest::class)
        ->middleware('permission:manage parent digest')
        ->name('parent-digest.manage');

    Route::get('/family/events', FamilyEvents::class)
        ->middleware('permission:respond school event')
        ->name('family-events.index');

    Route::get('/dashboard/events', ManageEvents::class)
        ->middleware('permission:manage school events')
        ->name('events.manage');

    Route::get('/students/growth-timeline', GrowthTimeline::class)
        ->middleware('permission:view student growth timeline|view own growth timeline|view child growth timeline')
        ->name('students.growth-timeline');

    Route::get('/students/portfolio', PortfolioHub::class)
        ->middleware('permission:manage student portfolio|view own portfolio|view child portfolio')
        ->name('students.portfolio');

    Route::get('/student-life/house-points', fn () => redirect()->route('dojo.index'))
        ->middleware('permission:view dojo');

    Route::get('/student-life/dojo', DojoHub::class)
        ->middleware('permission:view dojo')
        ->name('dojo.index');

    Route::get('/dashboard/intervention-alerts', SmartInterventionHub::class)
        ->middleware('permission:access intervention alerts')
        ->name('interventions.index');

    Route::get('/school-memory-book', MemoryBookStudio::class)
        ->middleware('permission:view memory book')
        ->name('memory-books.index');

    Route::get('/dashboard/operations-health', OperationsHealthCentre::class)
        ->middleware('permission:view operations health centre')
        ->name('operations-health.index');

    Route::get('/recognitions/face-of-the-week', ManageRecognitions::class)
        ->middleware('permission:read student recognition')
        ->name('recognitions.index');

    Route::match(['GET', 'POST'], '/database/download', [DatabaseBackupController::class, 'download'])
        ->middleware('role:super-admin|super_admin')
        ->name('database.download');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:view dashboard')
        ->name('dashboard');

    Route::get('/dashboard/responsibilities', TeacherResponsibilities::class)
        ->middleware('permission:view dashboard')
        ->name('dashboard.responsibilities');

    Route::get('/dashboard/class-pilot', Workspace::class)
        ->middleware('permission:access classpilot')
        ->name('class-pilot.workspace');

    Route::get('/dashboard/personalised-learning', PersonalisedLearningWorkspace::class)
        ->middleware('permission:view personalised learning|manage personalised learning programmes|coordinate personalised learning')
        ->name('personalised-learning.index');

    Route::get('/dashboard/personalised-learning/requests', PersonalisedLearningRequests::class)
        ->middleware('permission:view personalised learning|request personalised learning|recommend personalised learning|review personalised learning requests|approve personalised learning|coordinate personalised learning')
        ->name('personalised-learning.requests');

    Route::get('/dashboard/personalised-learning/plans', PersonalisedLearningPlans::class)
        ->middleware('permission:view personalised learning|manage personalised learning plans|manage assigned learning plans')
        ->name('personalised-learning.plans');

    Route::get('/dashboard/personalised-learning/tutors', PersonalisedLearningTutors::class)
        ->middleware('permission:manage personalised learning tutors|manage personalised learning plans')
        ->name('personalised-learning.tutors');

    Route::get('/dashboard/personalised-learning/courses', PersonalisedLearningCourses::class)
        ->middleware('permission:view personalised learning|manage personalised learning courses|deliver personalised learning')
        ->name('personalised-learning.courses');

    Route::get('/dashboard/personalised-learning/delivery', PersonalisedLearningDelivery::class)
        ->middleware('permission:view personalised learning|manage personalised learning courses|deliver personalised learning')
        ->name('personalised-learning.delivery');

    Route::get('/dashboard/personalised-learning/progress', PersonalisedLearningProgress::class)
        ->middleware('permission:view personalised learning|manage personalised learning courses|deliver personalised learning|manage personalised learning plans|manage assigned learning plans|view personalised learning reports')
        ->name('personalised-learning.progress');

    Route::get('/dashboard/personalised-learning/ai', PersonalisedLearningAi::class)
        ->middleware('permission:use personalised learning ai tutor|manage personalised learning resources|manage personalised learning plans|manage assigned learning plans|deliver personalised learning')
        ->name('personalised-learning.ai');

    Route::get('/dashboard/personalised-learning/operations', PersonalisedLearningOperations::class)
        ->middleware('permission:view personalised learning|manage personalised learning finance|view personalised learning reports')
        ->name('personalised-learning.operations');

    Route::get('/dashboard/personalised-learning/certificates/{certificate}/download', [PersonalisedLearningCertificateController::class, 'download'])
        ->middleware('permission:view personalised learning|manage personalised learning plans|view personalised learning reports')
        ->name('personalised-learning.certificates.download');

    Route::get('/dashboard/assignments', AssignmentHub::class)
        ->middleware([
            'permission:view assignment',
            EnsureAcademicPeriodIsSet::class,
        ])
        ->name('assignments.index');

    Route::get('/dashboard/calendar', SchoolCalendar::class)
        ->middleware('permission:read school calendar')
        ->name('calendar.index');

    Route::get('/dashboard/subjects', FamilySubjects::class)
        ->middleware('permission:view dashboard')
        ->name('subjects.family');

    Route::get('/dashboard/teachers', FamilyTeachers::class)
        ->middleware('permission:view dashboard')
        ->name('teachers.family');

    Route::get('/dashboard/resources', ManageSchoolResources::class)
        ->middleware('permission:read school resources')
        ->name('resources.index');

    Route::get('/dashboard/library', LibraryBorrowing::class)
        ->middleware('permission:read school resources')
        ->name('library.borrowing');

    Route::get('/dashboard/staff', ManageStaffDirectory::class)
        ->middleware('permission:manage staff directory')
        ->name('staff.index');

    Route::get('/dashboard/analytics', AnalyticsDashboard::class)
        ->middleware('permission:read analytics dashboard')
        ->name('analytics.index');

    Route::get('/dashboard/executive-report', ExecutiveReport::class)
        ->middleware('permission:read analytics dashboard')
        ->name('reports.executive');

    Route::get('/dashboard/enrollment-analytics', EnrollmentAnalytics::class)
        ->middleware('permission:read analytics dashboard')
        ->name('reports.enrollment-analytics');

    Route::get('/dashboard/performance-trends', PerformanceTrends::class)
        ->middleware('permission:read analytics dashboard')
        ->name('reports.performance-trends');

    Route::get('/dashboard/portal-notices', MyBroadcastInbox::class)
        ->middleware('permission:view own broadcasts')
        ->name('broadcasts.inbox');

    Route::get('/dashboard/parent/student-welfare', ParentStudentWelfare::class)
        ->middleware('permission:read own child attendance|read own child discipline')
        ->name('parent.student-welfare');

    Route::get('/dashboard/behaviour-reports', BehaviourReportHub::class)
        ->middleware('permission:access behavioural reports')
        ->name('behaviour-reports.index');

    Route::get('/dashboard/student-support', StudentSupportHub::class)
        ->middleware('permission:access student support')
        ->name('student-support.index');

    Route::get('/dashboard/appointments', AppointmentHub::class)
        ->middleware('permission:manage parent teacher appointments|book parent teacher appointment')
        ->name('appointments.index');

    Route::get('/dashboard/transport', TransportHub::class)
        ->middleware('permission:manage school transport|view child transport')
        ->name('transport.index');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('permission:manage own profile')
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('permission:manage own profile')
        ->name('profile.update');
    Route::get('/change-password', [ProfileController::class, 'showChangePasswordForm'])
        ->middleware('permission:change own password')
        ->name('password.change');
    Route::post('/change-password', [ProfileController::class, 'changePassword'])
        ->middleware('permission:change own password')
        ->name('password.change.update');

    /*
    |--------------------------------------------------------------------------
    | TEACHER ROUTES
    |--------------------------------------------------------------------------
    */

    Route::get('/teachers', ManageTeachers::class)
        ->middleware('permission:read teacher')
        ->name('teachers.index');
    Route::get('/teachers/create', ManageTeachers::class)
        ->middleware('permission:create teacher')
        ->name('teachers.create');
    Route::get('/teachers/{teacher}/edit', ManageTeachers::class)
        ->middleware('permission:update teacher')
        ->name('teachers.edit');
    Route::get('/teachers/{teacherId}', TeacherDetail::class)
        ->middleware('permission:read teacher')
        ->name('teachers.show');

    /*
    |--------------------------------------------------------------------------
    | SUBJECT ROUTES
    |--------------------------------------------------------------------------
    */

    Route::get('/subjects', ManageSubjects::class)
        ->middleware('permission:read subject')
        ->name('subjects.index');
    Route::get('/subjects/create', ManageSubjects::class)
        ->middleware('permission:create subject')
        ->name('subjects.create');
    Route::get('/subjects/{subject}/edit', ManageSubjects::class)
        ->middleware('permission:update subject')
        ->name('subjects.edit');
    Route::get('/subjects/{subjectId}', SubjectDetail::class)
        ->middleware('permission:read subject')
        ->name('subjects.show');
    Route::get('/subjects/teacher/assign', AssignTeacher::class)
        ->middleware('permission:update subject')
        ->name('subjects.assign-teacher');
    // Route::get('/subjects/assign-teacher', AssignTeacher::class)->name('subjects.assign-teacher');
});
/*
|--------------------------------------------------------------------------
| PARENT MANAGEMENT (Full Livewire)
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->group(function () {

    Route::prefix('parents')->group(function () {
        // Main parents page (list/create/edit all in one component)
        Route::get('/', ManageParents::class)
            ->middleware('permission:read parent')
            ->name('parents.index');

        // Assign students - IMPORTANT: This must come BEFORE {parentId}
        Route::get('/{parent}/assign-students', AssignStudentsToParent::class)
            ->middleware('permission:update parent')
            ->name('parents.assign-student');

        // View parent profile - This catches any ID that doesn't match above routes
        Route::get('/{parentId}', ParentDetail::class)
            ->middleware('permission:read parent')
            ->name('parents.show');
    });
});

/*
|--------------------------------------------------------------------------
| FEE MANAGEMENT (Full Livewire)
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->prefix('fees')->group(function () {

    // Fee Categories
    Route::get('/fee-categories', ManageFeeCategories::class)
        ->middleware('permission:read fee category')
        ->name('fee-categories.index');
    Route::get('/fee-categories/create', ManageFeeCategories::class)
        ->middleware('permission:create fee category')
        ->name('fee-categories.create');
    Route::get('/fee-categories/{feeCategory}/edit', ManageFeeCategories::class)
        ->middleware('permission:update fee category')
        ->name('fee-categories.edit');

    // Fees
    Route::get('/', ManageFeeInvoices::class)
        ->middleware('permission:read fee|read fee invoice')
        ->name('fees.index');
    Route::get('/create', ManageFeeInvoices::class)
        ->middleware(['permission:create fee', 'permission:create fee invoice'])
        ->name('fees.create');
    Route::get('/{fee}/edit', ManageFees::class)
        ->middleware('permission:update fee')
        ->name('fees.edit');

    // Fee Invoices
    Route::get('/fee-invoices', ManageFeeInvoices::class)
        ->middleware('permission:read fee invoice')
        ->name('fee-invoices.index');
    Route::get('/fee-invoices/create', ManageFeeInvoices::class)
        ->middleware('permission:create fee invoice')
        ->name('fee-invoices.create');
    Route::get('/fee-invoices/{feeInvoice}/edit', ManageFeeInvoices::class)
        ->middleware('permission:update fee invoice')
        ->name('fee-invoices.edit');
    Route::get('/fee-invoices/{feeInvoiceId}', FeeInvoiceDetail::class)
        ->middleware('permission:read fee invoice')
        ->name('fee-invoices.show');

    // Print invoice (keeping this as controller since it generates PDF)
    Route::get('/fee-invoices/{fee_invoice}/print', [FeeInvoiceController::class, 'print'])
        ->middleware('permission:read fee invoice')
        ->name('fee-invoices.print');
    Route::get('/fee-payments/{transaction}/receipt', [FeePaymentReceiptController::class, 'show'])
        ->middleware('permission:read fee invoice')
        ->name('fee-payments.receipt');
    Route::post('/fee-invoices/{feeInvoice}/items/{record}/paystack', [PaystackPaymentController::class, 'initialize'])
        ->middleware(['permission:read fee invoice', 'throttle:10,1'])
        ->name('fee-payments.paystack.initialize');
    Route::post('/fee-invoices/{feeInvoice}/items/{record}/flutterwave', [FlutterwavePaymentController::class, 'initialize'])
        ->middleware(['permission:read fee invoice', 'throttle:10,1'])
        ->name('fee-payments.flutterwave.initialize');
});

/*
|--------------------------------------------------------------------------
| TEACHER RESULT ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('teacher')->middleware([...$schoolContextMiddleware, 'permission:upload result'])->group(function () {
    Route::get('results', fn () => redirect()->route('result.upload.individual'))->name('results.index');
});

/*
|--------------------------------------------------------------------------
| CBT ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->prefix('cbt')->name('cbt.')->group(function () {
    Route::get('/exams', CbtExamSelection::class)
        ->middleware(['role:student', 'permission:take cbt exam'])
        ->name('exams');
    Route::get('/exam/{assessment}', CbtExamInterface::class)
        ->middleware(['role:student', 'permission:take cbt exam'])
        ->name('exam.take');
    Route::get('/results', CbtViewer::class)
        ->middleware(['role:student', 'permission:view cbt result'])
        ->name('viewer');

    Route::get('/manage', CbtManagement::class)
        ->middleware('permission:manage cbt')
        ->name('manage');

    Route::get('/results/{assessment}/print/class', [CbtResultController::class, 'printClassResults'])
        ->middleware('permission:manage cbt')
        ->name('results.print.class');
    Route::get('/results/{assessment}/print/subject', [CbtResultController::class, 'printSubjectResults'])
        ->middleware('permission:manage cbt')
        ->name('results.print.subject');
    Route::get('/results/{assessment}/students/{student}/attempts/{attemptNumber}/print', [CbtResultController::class, 'print'])
        ->middleware('permission:manage cbt')
        ->name('results.print');
});

/*
|--------------------------------------------------------------------------
| STUDENT MANAGEMENT
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->group(function () {
    Route::get('/clubs', ClubHub::class)
        ->middleware('permission:view clubs')
        ->name('clubs.index');

    Route::get('/students', ManageStudents::class)
        ->middleware('permission:read student')
        ->name('students.index');
    Route::get('/students/create', ManageStudents::class)
        ->middleware('permission:create student')
        ->name('students.create');
    Route::get('/students/login-readiness', StudentCredentialReadiness::class)
        ->middleware('permission:update student')
        ->name('students.credentials');
    Route::get('/students/{studentId}/edit', ManageStudents::class)
        ->middleware('permission:update student')
        ->name('students.edit');
    Route::get('/students/{studentId}', StudentDetail::class)
        ->middleware('permission:read student')
        ->name('students.show');

    Route::get('/admissions/registrations', ManageAdmissionRegistrations::class)
        ->name('admissions.registrations.index')
        ->middleware('permission:read admission registration');
    Route::get('/admissions/documents/{document}', AdmissionDocumentController::class)
        ->whereNumber('document')
        ->name('admissions.documents.download');

    Route::get('/contacts/messages', ManageContactMessages::class)
        ->name('contacts.messages.index')
        ->middleware('permission:read contact message');

    Route::get('/gallery/manage', ManageGallery::class)
        ->name('gallery.manage')
        ->middleware('permission:manage gallery');

    // Graduation routes
    Route::get('/students/graduations/manage', GraduateStudents::class)
        ->name('students.graduate')
        ->middleware('permission:graduate student');

    Route::get('/students/graduations/history', GraduateStudents::class)
        ->name('students.graduations')
        ->middleware('permission:view graduations');

    Route::get('/students/former/archive', FormerStudents::class)
        ->name('students.former')
        ->middleware('permission:read student|view graduations');

    // Promotion routes
    Route::get('/students/promotions/manage', PromoteStudents::class)
        ->name('students.promote')
        ->middleware('permission:promote student|read promotion');
});

/*
|--------------------------------------------------------------------------
| SECTION MANAGEMENT
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->group(function () {
    Route::get('/sections', ManageSections::class)
        ->middleware('permission:read section')
        ->name('sections.index');
    Route::get('/sections/{sectionId}', SectionDetail::class)
        ->middleware('permission:read section')
        ->name('sections.show');
});

/*
|--------------------------------------------------------------------------
| RESULT MANAGEMENT
|--------------------------------------------------------------------------
*/

Route::prefix('results')->middleware($schoolContextMiddleware)->group(function () {
    Route::get('/', Index::class)->name('result')->can('upload result');

    Route::get('/upload/individual', IndividualUpload::class)
        ->name('result.upload.individual')->can('upload result');
    Route::get('/upload/bulk', BulkUpload::class)
        ->name('result.upload.bulk')->can('upload result');

    Route::get('/view/class', ClassResults::class)
        ->name('result.view.class')->can('view result');
    Route::get('/view/subject', SubjectResults::class)
        ->name('result.view.subject')->can('view result');
    Route::get('/view/student', StudentResults::class)
        ->name('result.view.student')->can('view result');

    Route::get('/history', StudentHistory::class)
        ->name('result.history')->can('view result');
    Route::get('/annual', [ResultController::class, 'annualClassResult'])
        ->name('result.annual')->can('view result');
    Route::get('/annual/export', [ResultController::class, 'exportAnnualResult'])
        ->name('result.annual.export')->can('view result');
    Route::get('/annual/export/pdf', [ResultController::class, 'exportAnnualPdf'])
        ->name('result.annual.export.pdf')->can('view result');
    Route::get('/annual/student/{studentId}/{academicYearId}', [ResultController::class, 'showStudentAnnualResult'])
        ->name('result.student.annual')->can('view result');

    Route::get('/print/{student}', [ResultController::class, 'print'])
        ->name('result.print')->can('view result');
    Route::get('/print-class/{academicYearId}/{semesterId}/{classId}', [ResultController::class, 'printClassResults'])
        ->name('result.print-class')->can('view result');
});

/*
|--------------------------------------------------------------------------
| SCHOOL MANAGEMENT (Full Livewire)
|--------------------------------------------------------------------------
*/

Route::middleware($accountSecurityMiddleware)->group(function () {

    // Schools list
    Route::get('/schools', ManageSchools::class)
        ->middleware('permission:read school|create school|update school|delete school|manage school settings')
        ->name('schools.index');

    // Website and school-specific public content settings.
    Route::get('/schools/settings', ManageSiteSettings::class)
        ->middleware('permission:manage school settings')
        ->name('schools.settings');

    // School detail - comes LAST
    Route::get('/schools/{schoolId}', SchoolDetail::class)
        ->middleware('permission:read school')
        ->name('schools.show');
});

/*
|--------------------------------------------------------------------------
| ADMIN MANAGEMENT (Full Livewire)
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->group(function () {

    Route::get('/users/roles', ManageUserRoles::class)
        ->middleware('permission:manage user roles')
        ->name('users.roles');

    Route::get('/audit-log', AuditLog::class)
        ->middleware('permission:view audit log')
        ->name('audit-log.index');

    Route::get('/admins', ManageAdmins::class)
        ->middleware('permission:read admin|create admin|update admin|delete admin')
        ->name('admins.index');
    Route::get('/admins/{adminId}', AdminDetail::class)
        ->whereNumber('adminId')
        ->middleware('permission:read admin')
        ->name('admins.show');

    // Convenience routes for create/edit (they'll be handled by ManageAdmins component)
    Route::get('/admins/create', function () {
        return redirect()->route('admins.index', ['mode' => 'create']);
    })->middleware('permission:create admin')->name('admins.create');
});
/*
|--------------------------------------------------------------------------
| DASHBOARD ADMINISTRATIVE ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware($dashboardMiddleware)->prefix('dashboard')->group(function () {

    // Academic Year Management
    Route::get('academic-years', ManageAcademicYears::class)
        ->middleware('permission:read academic year')
        ->name('academic-years.index')
        ->can('viewAny', 'App\Models\AcademicYear');

    Route::get('academic-years/{academicYear}', ShowAcademicYear::class)
        ->middleware('permission:read academic year')
        ->name('academic-years.show')
        ->can('view', 'academicYear');

    // Term Management
    // Keep this page accessible before an academic year is selected so the
    // menu does not silently redirect users away from the Terms screen.
    Route::get('semesters', ManageSemesters::class)
        ->middleware('permission:read semester')
        ->name('semesters.index')
        ->can('viewAny', 'App\Models\Semester');

    // Class Groups & Classes
    Route::get('class-groups', ManageClassGroups::class)
        ->middleware('permission:read class group')
        ->name('class-groups.index');
    Route::get('classes', ManageClasses::class)
        ->middleware('permission:read class')
        ->name('classes.index');
    Route::post('classes/{class}/assign-subjects', [MyClassController::class, 'assignSubjects'])
        ->middleware('permission:update class');
});

/*
|--------------------------------------------------------------------------
| SCHOOL Timetable ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware($schoolContextMiddleware)->group(function () {
    Route::get('/timetables', ManageTimetables::class)
        ->middleware('permission:read timetable')
        ->name('timetables.index');

    Route::get('/timetables/create', ManageTimetables::class)
        ->middleware('permission:create timetable')
        ->name('timetables.create');

    Route::get('/custom-timetable-items', ManageTimetables::class)
        ->middleware('permission:read custom timetable item')
        ->name('custom-timetable-items.index');

    Route::get('/custom-timetable-items/create', ManageTimetables::class)
        ->middleware('permission:create custom timetable item')
        ->name('custom-timetable-items.create');

});

/*
|--------------------------------------------------------------------------
| SCHOOL ADMINISTRATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware($adminMiddleware)->prefix('dashboard')->group(function () {

    Route::middleware('App\Http\Middleware\EnsureSuperAdminHasSchoolId')->group(function () {

        // User Management
        Route::post('users/lock-account/{user}', LockUserAccountController::class)
            ->middleware('permission:lock user')
            ->name('user.lock-account');

        // Notices
        Route::resource('notices', NoticeController::class)
            ->whereNumber('notice');

        // Attendance & Discipline
        Route::get('attendance', ManageAttendance::class)
            ->middleware('permission:read attendance')
            ->name('attendance.index');

        Route::get('discipline', ManageDisciplineIncidents::class)
            ->middleware('permission:read discipline incident')
            ->name('discipline.index');

        // Broadcast Messaging
        Route::get('broadcasts', ManageBroadcastMessages::class)
            ->middleware('permission:read broadcast message')
            ->name('broadcasts.manage');

        // Media Library
        Route::get('media-library', ManageMediaLibrary::class)
            ->middleware('permission:manage media library')
            ->name('media-library.index');

        // Academic Year Dependent Routes
        Route::middleware([
            'App\Http\Middleware\EnsureAcademicYearIsSet',
            'App\Http\Middleware\CreateCurrentAcademicYearRecord',
        ])->group(function () {

            // Semester Dependent Routes
            Route::middleware('App\Http\Middleware\EnsureSemesterIsSet')->group(function () {

                // Syllabi (Full Livewire)
                Route::get('syllabi', ManageSyllabi::class)
                    ->middleware('permission:read syllabus')
                    ->name('syllabi.index');
                Route::get('syllabi/create', ManageSyllabi::class)
                    ->middleware('permission:create syllabus')
                    ->name('syllabi.create');
                Route::get('syllabi/{syllabus}', ManageSyllabi::class)
                    ->middleware('permission:read syllabus')
                    ->name('syllabi.show');

                Route::get('schemes-of-work', SchemeOfWorkHub::class)
                    ->middleware('permission:view schemes of work')
                    ->name('schemes.index');

                // Exams
                Route::resource('exams', ExamController::class)
                    ->only(['index', 'show'])
                    ->middleware('permission:read exam');
                Route::get('exams/create', [ExamPaperController::class, 'createForCurrentTerm'])
                    ->middleware('permission:create exam paper')
                    ->name('exams.create');
                Route::post('exams/upload', [ExamPaperController::class, 'storeForCurrentTerm'])
                    ->middleware('permission:create exam paper')
                    ->name('exams.store');
                Route::get('exams/setup/create', [ExamController::class, 'create'])
                    ->middleware('permission:create exam')
                    ->name('exams.setup.create');
                Route::post('exams/setup', [ExamController::class, 'store'])
                    ->middleware('permission:create exam')
                    ->name('exams.setup.store');
                Route::resource('exams', ExamController::class)
                    ->only(['edit', 'update'])
                    ->middleware('permission:update exam');
                Route::resource('exams', ExamController::class)
                    ->only(['destroy'])
                    ->middleware('permission:delete exam');
                Route::post('exams/{exam}/set-active-status', [ExamController::class, 'setExamActiveStatus'])
                    ->middleware('permission:update exam')
                    ->name('exams.set-active-status');
                Route::scopeBindings()->group(function () {
                    Route::resource('exams/{exam}/manage/exam-slots', ExamSlotController::class)
                        ->only(['index', 'show'])
                        ->middleware('permission:read exam slot');
                    Route::resource('exams/{exam}/manage/exam-slots', ExamSlotController::class)
                        ->only(['create', 'store'])
                        ->middleware('permission:create exam slot');
                    Route::resource('exams/{exam}/manage/exam-slots', ExamSlotController::class)
                        ->only(['edit', 'update'])
                        ->middleware('permission:update exam slot');
                    Route::resource('exams/{exam}/manage/exam-slots', ExamSlotController::class)
                        ->only(['destroy'])
                        ->middleware('permission:delete exam slot');

                    Route::get('exams/{exam}/papers', [ExamPaperController::class, 'index'])
                        ->middleware('permission:read exam paper')
                        ->name('exam-papers.index');
                    Route::get('exams/{exam}/papers/create', [ExamPaperController::class, 'create'])
                        ->middleware('permission:create exam paper')
                        ->name('exam-papers.create');
                    Route::post('exams/{exam}/papers', [ExamPaperController::class, 'store'])
                        ->middleware('permission:create exam paper')
                        ->name('exam-papers.store');
                    Route::get('exams/{exam}/papers/{examPaper}/edit', [ExamPaperController::class, 'edit'])
                        ->middleware('permission:update exam paper')
                        ->name('exam-papers.edit');
                    Route::put('exams/{exam}/papers/{examPaper}', [ExamPaperController::class, 'update'])
                        ->middleware('permission:update exam paper')
                        ->name('exam-papers.update');
                    Route::delete('exams/{exam}/papers/{examPaper}', [ExamPaperController::class, 'destroy'])
                        ->middleware('permission:delete exam paper')
                        ->name('exam-papers.destroy');
                    Route::post('exams/{exam}/papers/{examPaper}/publish', [ExamPaperController::class, 'togglePublish'])
                        ->middleware('permission:publish exam paper')
                        ->name('exam-papers.publish');
                    Route::post('exams/{exam}/papers/{examPaper}/seal', [ExamPaperController::class, 'toggleSeal'])
                        ->middleware('permission:seal exam paper')
                        ->name('exam-papers.seal');
                });

                Route::get('exam-papers', [ExamPaperPortalController::class, 'index'])
                    ->middleware(['role:student|parent', 'permission:view exam paper'])
                    ->name('exam-papers.viewer');
                Route::get('exam-papers/{examPaper}/print', [ExamPaperController::class, 'print'])
                    ->middleware('permission:read exam paper|view exam paper')
                    ->name('exam-papers.print');

                Route::get('exams/academic-year-result-tabulation', [ExamController::class, 'academicYearResultTabulation'])
                    ->middleware('permission:read exam')
                    ->name('exams.academic-year-result-tabulation');

                // Grade Systems
                Route::resource('grade-systems', GradeSystemController::class)
                    ->only(['create', 'store'])
                    ->middleware('permission:create grade system');
                Route::resource('grade-systems', GradeSystemController::class)
                    ->only(['index', 'show'])
                    ->middleware('permission:read grade system');
                Route::resource('grade-systems', GradeSystemController::class)
                    ->only(['edit', 'update'])
                    ->middleware('permission:update grade system');
                Route::resource('grade-systems', GradeSystemController::class)
                    ->only(['destroy'])
                    ->middleware('permission:delete grade system');
            });
        });
    });
});
