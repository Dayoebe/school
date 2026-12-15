<?php

use Illuminate\Support\Facades\Route;

// Livewire Components
use App\Livewire\{
    Subjects\ManageSubjects,
    Subjects\SubjectDetail,
    Subjects\AssignTeacher,
    Teachers\ManageTeachers,
    Teachers\TeacherDetail
};
use App\Livewire\AcademicYears\{
    ManageAcademicYears,
    ShowAcademicYear,
    ManageSemesters
};
use App\Livewire\Cbt\{
    CbtExamSelection,
    CbtExamInterface,
    CbtViewer,
    CbtManagement
};
use App\Livewire\Fees\{
    ManageFeeCategories,
    ManageFees,
    ManageFeeInvoices,
    FeeInvoiceDetail
};

use App\Livewire\AccountApplications\ManageAccountApplications;
use App\Livewire\Sections\{ManageSections, SectionDetail};
use App\Livewire\Students\{ManageStudents, StudentDetail, PromoteStudents, GraduateStudents};
use App\Livewire\Classes\{ManageClassGroups, ManageClasses};
use App\Livewire\Admissions\ManageAdmissionRegistrations;
use App\Livewire\Contacts\ManageContactMessages;
use App\Livewire\Dashboard\TeacherResponsibilities;
use App\Livewire\Gallery\ManageGallery;
use App\Livewire\Syllabi\ManageSyllabi;
use App\Livewire\Schemes\SchemeOfWorkHub;
use App\Livewire\Behaviour\BehaviourReportHub;
use App\Livewire\Support\StudentSupportHub;
use App\Livewire\Students\GrowthTimeline;
use App\Livewire\Students\PortfolioHub;
use App\Livewire\ClassPilot\Workspace as ClassPilotWorkspace;
use App\Livewire\OpenLearning\Workspace as OpenLearningWorkspace;
use App\Livewire\Assignments\AssignmentHub;
use App\Livewire\Staff\ManageStaffDirectory;
use App\Livewire\Resources\ManageSchoolResources;
use App\Livewire\Events\ManageEvents;
use App\Livewire\Events\FamilyEvents;
use App\Livewire\Events\SchoolCalendar;
use App\Livewire\Administration\AuditLog;
use App\Livewire\Appointments\AppointmentHub;
use App\Livewire\Birthdays\BirthdayDirectory;
use App\Livewire\Birthdays\ManageBirthdaySettings;
use App\Livewire\Calendar\SchoolCalendar as AcademicCalendar;
use App\Livewire\Clubs\ClubHub;
use App\Livewire\Dojo\DojoHub;
use App\Livewire\Fees\ManageFeePayments;
use App\Livewire\Houses\HousePointsHub;
use App\Livewire\MemoryBooks\MemoryBookStudio;
use App\Livewire\Operations\OperationsHealthCentre;
use App\Livewire\Parents\ManageWeeklyDigest;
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
use App\Livewire\Recognitions\PublicRecognitions;
use App\Livewire\Resources\LibraryBorrowing;
use App\Livewire\Subjects\FamilySubjects;
use App\Livewire\Students\StudentCredentialReadiness;
use App\Livewire\Teachers\FamilyTeachers;
use App\Livewire\Transport\TransportHub;
use App\Http\Controllers\FeePaymentReceiptController;
use App\Http\Controllers\FlutterwaveCallbackController;
use App\Http\Controllers\FlutterwavePaymentController;
use App\Http\Controllers\PaystackCallbackController;
use App\Http\Controllers\PaystackPaymentController;
use App\Http\Controllers\PersonalisedLearningCertificateController;
use App\Http\Middleware\EnsureAcademicYearIsSet;
use App\Http\Middleware\EnsureSemesterIsSet;
use App\Http\Controllers\OperationalHealthController;
use App\Http\Controllers\OperationalReadinessController;

// Controllers 
use App\Http\Controllers\{
    PageController,
    PwaController,
    SeoController,
    AuthController,
    DashboardController,
    DatabaseBackupController,
    CbtResultController,
    ProfileController,
    FeeInvoiceController,
    MyClassController,
    NoticeController,
    ResultController,
    ExamController,
    ExamRecordController,
    ExamSlotController,
    GradeSystemController,
    LockUserAccountController,
    ExamPaperController,
    ExamPaperPortalController,
    AdmissionDocumentController,
    AdmissionOfferController
};

/*
|--------------------------------------------------------------------------
| MIDDLEWARE GROUPS
|--------------------------------------------------------------------------
*/

$dashboardMiddleware = [
    'auth:sanctum',
    'verified',
    'restrict.teacher.portal',
    'App\Http\Middleware\PreventLockAccountAccess',
    'App\Http\Middleware\EnsureDefaultPasswordIsChanged',
    'App\Http\Middleware\PreventGraduatedStudent',
    'App\Http\Middleware\EnsureSuperAdminHasSchoolId'
];

$adminMiddleware = [
    'auth:sanctum',
    'verified',
    'restrict.teacher.portal',
    'App\Http\Middleware\PreventLockAccountAccess',
    'App\Http\Middleware\EnsureDefaultPasswordIsChanged',
    'App\Http\Middleware\PreventGraduatedStudent'
];

Route::pattern('exam', '[0-9]+');

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

$statelessPublicFileMiddleware = [
    \App\Http\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \App\Http\Middleware\VerifyCsrfToken::class,
];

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

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/academics', [PageController::class, 'academics'])->name('academics');
Route::get('/why-elites', [PageController::class, 'whyElites'])->name('why-elites');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/admission', [PageController::class, 'admission'])->name('admission');
Route::get('/admission/offer/{reference}/{token}', [AdmissionOfferController::class, 'show'])
    ->middleware('throttle:30,1')->name('admission.offer.show');
Route::post('/admission/offer/{reference}/{token}', [AdmissionOfferController::class, 'accept'])
    ->middleware('throttle:10,1')->name('admission.offer.accept');
Route::get('/gallery', [PageController::class, 'gallery'])->name('gallery');
Route::get('/team', [PageController::class, 'team'])->name('team');
Route::get('/team/{staffProfile}', [PageController::class, 'staffProfile'])
    ->whereNumber('staffProfile')->name('team.profile');
Route::get('/recognitions', PublicRecognitions::class)->name('recognitions.public');
Route::get('/personalised-learning/certificates/verify/{verificationId}', [PersonalisedLearningCertificateController::class, 'verify'])
    ->middleware('throttle:60,1')
    ->name('personalised-learning.certificates.verify');
Route::get('/open-learning', OpenLearningWorkspace::class)
    ->middleware('throttle:120,1')
    ->name('open-learning');

/*
|--------------------------------------------------------------------------
| AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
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
Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId', 'permission:read applicant'])
    ->group(function () {
        Route::get('account-applications', ManageAccountApplications::class)
            ->name('account-applications.index')
            ->can('viewAny', [App\Models\User::class, 'applicant']);

        Route::get('account-applications/rejected', ManageAccountApplications::class)
            ->name('account-applications.rejected-applications')
            ->can('viewAny', [App\Models\User::class, 'applicant']);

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
    ->middleware('auth')
    ->name('logout');

Route::get('/payments/paystack/callback', PaystackCallbackController::class)
    ->middleware('throttle:30,1')
    ->name('fee-payments.paystack.callback');
Route::get('/payments/flutterwave/callback', FlutterwaveCallbackController::class)
    ->middleware('throttle:30,1')
    ->name('fee-payments.flutterwave.callback');

Route::middleware(['auth', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {
    Route::match(['GET', 'POST'], '/database/download', [DatabaseBackupController::class, 'download'])
        ->middleware('role:super-admin|super_admin')
        ->name('database.download');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:view dashboard')
        ->name('dashboard');

    Route::get('/dashboard/responsibilities', TeacherResponsibilities::class)
        ->middleware('permission:view dashboard')
        ->name('dashboard.responsibilities');

    Route::get('/dashboard/class-pilot', ClassPilotWorkspace::class)
        ->middleware('permission:access classpilot')
        ->name('class-pilot.workspace');

    Route::get('/dashboard/assignments', AssignmentHub::class)
        ->middleware([
            'permission:view assignment',
            EnsureAcademicYearIsSet::class,
            EnsureSemesterIsSet::class,
        ])
        ->name('assignments.index');

    Route::get('/dashboard/analytics', \App\Livewire\Dashboard\AnalyticsDashboard::class)
        ->middleware('permission:read analytics dashboard')
        ->name('analytics.index');

    Route::get('/dashboard/executive-report', \App\Livewire\Dashboard\ExecutiveReport::class)
        ->middleware('permission:read analytics dashboard')
        ->name('reports.executive');

    Route::get('/dashboard/enrollment-analytics', \App\Livewire\Dashboard\EnrollmentAnalytics::class)
        ->middleware('permission:read analytics dashboard')
        ->name('reports.enrollment-analytics');

    Route::get('/dashboard/performance-trends', \App\Livewire\Dashboard\PerformanceTrends::class)
        ->middleware('permission:read analytics dashboard')
        ->name('reports.performance-trends');

    Route::get('/dashboard/portal-notices', \App\Livewire\Broadcasts\MyBroadcastInbox::class)
        ->middleware('permission:view own broadcasts')
        ->name('broadcasts.inbox');

    Route::get('/dashboard/parent/student-welfare', \App\Livewire\Attendance\ParentStudentWelfare::class)
        ->middleware('permission:read own child attendance|read own child discipline')
        ->name('parent.student-welfare');

    Route::get('/dashboard/behaviour-reports', BehaviourReportHub::class)
        ->middleware('permission:access behavioural reports')
        ->name('behaviour-reports.index');

    Route::get('/dashboard/student-support', StudentSupportHub::class)
        ->middleware('permission:access student support')
        ->name('student-support.index');

    Route::get('/students/growth-timeline', GrowthTimeline::class)
        ->middleware('permission:view student growth timeline|view own growth timeline|view child growth timeline')
        ->name('students.growth-timeline');

    Route::get('/students/portfolio', PortfolioHub::class)
        ->middleware('permission:manage student portfolio|view own portfolio|view child portfolio')
        ->name('students.portfolio');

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
    Route::get('/dashboard/calendar', AcademicCalendar::class)
        ->middleware('permission:read school calendar')
        ->name('calendar.index');
    Route::get('/dashboard/subjects', FamilySubjects::class)
        ->middleware('permission:view dashboard')
        ->name('subjects.family');
    Route::get('/dashboard/teachers', FamilyTeachers::class)
        ->middleware('permission:view dashboard')
        ->name('teachers.family');
    Route::get('/dashboard/library', LibraryBorrowing::class)
        ->middleware('permission:read school resources')
        ->name('library.borrowing');
    Route::get('/dashboard/appointments', AppointmentHub::class)
        ->middleware('permission:manage parent teacher appointments|book parent teacher appointment')
        ->name('appointments.index');
    Route::get('/dashboard/transport', TransportHub::class)
        ->middleware('permission:manage school transport|view child transport')
        ->name('transport.index');
    Route::get('/clubs', ClubHub::class)
        ->middleware('permission:view clubs')
        ->name('clubs.index');
    Route::get('/student-life/house-points', HousePointsHub::class)
        ->middleware('permission:view house points')
        ->name('house-points.index');
    Route::get('/student-life/dojo', DojoHub::class)
        ->middleware('permission:view dojo')
        ->name('dojo.index');
    Route::get('/school-memory-book', MemoryBookStudio::class)
        ->middleware('permission:view memory book')
        ->name('memory-books.index');
    Route::get('/dashboard/operations-health', OperationsHealthCentre::class)
        ->middleware('permission:view operations health centre')
        ->name('operations-health.index');
    Route::get('/recognitions/face-of-the-week', ManageRecognitions::class)
        ->middleware('permission:read student recognition')
        ->name('recognitions.index');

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
    Route::get('/subjects/teacher/assign', \App\Livewire\Subjects\AssignTeacher::class)
        ->middleware('permission:update subject')
        ->name('subjects.assign-teacher');
    // Route::get('/subjects/assign-teacher', AssignTeacher::class)->name('subjects.assign-teacher');
});
/*
|--------------------------------------------------------------------------
| PARENT MANAGEMENT (Full Livewire)
|--------------------------------------------------------------------------
*/

use App\Livewire\Parents\{ManageParents, ParentDetail, AssignStudentsToParent};

Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {
    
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

Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->prefix('fees')->group(function () {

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
    Route::get('/', ManageFees::class)
        ->middleware('permission:read fee')
        ->name('fees.index');
    Route::get('/create', ManageFees::class)
        ->middleware('permission:create fee')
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
    Route::get('/fee-payments', ManageFeePayments::class)
        ->middleware('permission:read fee invoice')
        ->name('fee-payments.index');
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

Route::prefix('teacher')->middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId', 'permission:upload result'])->group(function () {
    Route::get('results', fn () => redirect()->route('result.upload.individual'))->name('results.index');
});

/*
|--------------------------------------------------------------------------
| CBT ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->prefix('cbt')->name('cbt.')->group(function () {
    Route::get('/exams', CbtExamSelection::class)
        ->middleware('permission:take cbt exam')
        ->name('exams');
    Route::get('/exam/{assessment}', CbtExamInterface::class)
        ->middleware('permission:take cbt exam')
        ->name('exam.take');
    Route::get('/results', CbtViewer::class)
        ->middleware('permission:view cbt result')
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

Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {
    Route::get('/staff-directory', ManageStaffDirectory::class)
        ->middleware('permission:manage staff directory')
        ->name('staff-directory.index');

    Route::get('/school-resources', ManageSchoolResources::class)
        ->middleware('permission:read school resources')
        ->name('school-resources.index');

    Route::get('/school-events', ManageEvents::class)
        ->middleware('permission:manage school events')
        ->name('events.manage');

    Route::get('/family-events', FamilyEvents::class)
        ->middleware('permission:view family events')
        ->name('events.family');

    Route::get('/school-calendar', SchoolCalendar::class)
        ->middleware('permission:view school events')
        ->name('events.calendar');
    Route::get('/audit-log', AuditLog::class)
        ->middleware('permission:view audit log')
        ->name('audit-log.index');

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
        ->middleware('permission:read admission registration')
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

Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {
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

Route::prefix('results')->middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {
    Route::get('/', \App\Livewire\Result\Index::class)->name('result')->can('upload result');

    Route::get('/upload/individual', \App\Livewire\Result\Upload\IndividualUpload::class)
        ->name('result.upload.individual')->can('upload result');
    Route::get('/upload/bulk', \App\Livewire\Result\Upload\BulkUpload::class)
        ->name('result.upload.bulk')->can('upload result');

    Route::get('/view/class', \App\Livewire\Result\View\ClassResults::class)
        ->name('result.view.class')->can('view result');
    Route::get('/view/subject', \App\Livewire\Result\View\SubjectResults::class)
        ->name('result.view.subject')->can('view result');
    Route::get('/view/student', \App\Livewire\Result\View\StudentResults::class)
        ->name('result.view.student')->can('view result');

    Route::get('/history', \App\Livewire\Result\StudentHistory::class)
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

Route::middleware(['auth', 'verified', 'restrict.teacher.portal'])->group(function () {
    
    // Schools list
    Route::get('/schools', \App\Livewire\Schools\ManageSchools::class)
        ->middleware('permission:read school|create school|update school|delete school|manage school settings')
        ->name('schools.index');
    
    // Website and school-specific public content settings.
    Route::get('/schools/settings', \App\Livewire\Schools\ManageSiteSettings::class)
        ->middleware('permission:manage school settings')
        ->name('schools.settings');
    
    // School detail - comes LAST
    Route::get('/schools/{schoolId}', \App\Livewire\Schools\SchoolDetail::class)
        ->middleware('permission:read school')
        ->name('schools.show');
});

/*
|--------------------------------------------------------------------------
| ADMIN MANAGEMENT (Full Livewire)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {

    Route::get('/users/roles', \App\Livewire\Users\ManageUserRoles::class)
        ->middleware('permission:manage user roles')
        ->name('users.roles');

    Route::get('/admins', \App\Livewire\Admins\ManageAdmins::class)
        ->middleware('permission:read admin|create admin|update admin|delete admin')
        ->name('admins.index');
    Route::get('/admins/{adminId}', \App\Livewire\Admins\AdminDetail::class)
        ->middleware('permission:read admin')
        ->name('admins.show');
        
    // Convenience routes for create/edit (they'll be handled by ManageAdmins component)
    Route::get('/admins/create', function() {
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

    // Semester Management
    Route::middleware('App\Http\Middleware\EnsureAcademicYearIsSet')->group(function () {
        Route::get('semesters', ManageSemesters::class)
            ->middleware('permission:read semester')
            ->name('semesters.index')
            ->can('viewAny', 'App\Models\Semester');
    });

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

Route::middleware(['auth', 'restrict.teacher.portal', 'App\Http\Middleware\EnsureSuperAdminHasSchoolId'])->group(function () {
    Route::get('/timetables', \App\Livewire\Timetable\ManageTimetables::class)
        ->middleware('permission:read timetable')
        ->name('timetables.index');

    Route::get('/timetables/create', \App\Livewire\Timetable\ManageTimetables::class)
        ->middleware('permission:create timetable')
        ->name('timetables.create');

    Route::get('/custom-timetable-items', \App\Livewire\Timetable\ManageTimetables::class)
        ->middleware('permission:read custom timetable item')
        ->name('custom-timetable-items.index');

    Route::get('/custom-timetable-items/create', \App\Livewire\Timetable\ManageTimetables::class)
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
        Route::get('attendance', \App\Livewire\Attendance\ManageAttendance::class)
            ->middleware('permission:read attendance')
            ->name('attendance.index');

        Route::get('discipline', \App\Livewire\Discipline\ManageDisciplineIncidents::class)
            ->middleware('permission:read discipline incident')
            ->name('discipline.index');

        Route::get('intervention-alerts', \App\Livewire\Interventions\SmartInterventionHub::class)
            ->middleware('permission:access intervention alerts')
            ->name('interventions.index');

        // Broadcast Messaging
        Route::get('broadcasts', \App\Livewire\Broadcasts\ManageBroadcastMessages::class)
            ->middleware('permission:read broadcast message')
            ->name('broadcasts.manage');

        // Media Library
        Route::get('media-library', \App\Livewire\Media\ManageMediaLibrary::class)
            ->middleware('permission:manage media library')
            ->name('media-library.index');

        // Academic Year Dependent Routes
        Route::middleware([
            'App\Http\Middleware\EnsureAcademicYearIsSet',
            'App\Http\Middleware\CreateCurrentAcademicYearRecord'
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
                Route::post('exams/{exam}/set-publish-result-status', [ExamController::class, 'setPublishResultStatus'])
                    ->middleware('permission:update exam')
                    ->name('exams.set-publish-result-status');

                Route::resource('exams/exam-records', ExamRecordController::class)
                    ->only(['index'])
                    ->middleware('permission:read exam record');
                Route::resource('exams/exam-records', ExamRecordController::class)
                    ->only(['create', 'store'])
                    ->middleware('permission:create exam record');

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
                    ->middleware('permission:view exam paper')
                    ->name('exam-papers.viewer');
                Route::get('exam-papers/{examPaper}/print', [ExamPaperController::class, 'print'])
                    ->middleware('permission:read exam paper|view exam paper')
                    ->name('exam-papers.print');

                // Exam Reports
                Route::get('exams/tabulation-sheet', [ExamController::class, 'examTabulation'])
                    ->middleware('permission:read exam')
                    ->name('exams.tabulation');
                Route::get('exams/semester-result-tabulation', [ExamController::class, 'semesterResultTabulation'])
                    ->middleware('permission:read exam')
                    ->name('exams.semester-result-tabulation');
                Route::get('exams/academic-year-result-tabulation', [ExamController::class, 'academicYearResultTabulation'])
                    ->middleware('permission:read exam')
                    ->name('exams.academic-year-result-tabulation');
                Route::get('exams/result-checker', [ExamController::class, 'resultChecker'])
                    ->middleware('permission:check result')
                    ->name('exams.result-checker');

                // Grade Systems
                Route::resource('grade-systems', GradeSystemController::class)
                    ->only(['index', 'show'])
                    ->middleware('permission:read grade system');
                Route::resource('grade-systems', GradeSystemController::class)
                    ->only(['create', 'store'])
                    ->middleware('permission:create grade system');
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
