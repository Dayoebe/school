<?php

namespace App\Livewire\Layouts;

use App\Traits\RestrictsTeacherPortalAccess;
use App\Traits\RestrictsTeacherResultViewing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Component;

class Menu extends Component
{
    use RestrictsTeacherPortalAccess;
    use RestrictsTeacherResultViewing;

    public array $menu = [];

    public function mount(): void
    {
        $this->menu = array_merge(
            $this->overviewMenu(),
            $this->learningMenu(),
            $this->schoolManagementMenu(),
            $this->academicsMenu(),
            $this->assessmentMenu(),
            $this->financeMenu(),
            $this->engagementMenu(),
            $this->studentLifeMenu(),
            $this->plannedFeaturesMenu(),
            $this->accountMenu(),
        );
    }

    protected function overviewMenu(): array
    {
        return [
            ['header' => 'Overview'],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-tachometer-alt',
                'text' => 'Dashboard',
                'route' => 'dashboard',
                'permissions' => ['view dashboard'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-briefcase',
                'text' => 'Responsibilities',
                'route' => 'dashboard.responsibilities',
                'permissions' => ['view dashboard'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-chart-bar',
                'text' => 'Analytics',
                'route' => 'analytics.index',
                'permissions' => ['read analytics dashboard'],
            ],
        ];
    }

    protected function learningMenu(): array
    {
        return [
            ['header' => 'Learning'],
            [
                'type' => 'menu-item',
                'text' => 'Assignments',
                'icon' => 'fas fa-clipboard-list',
                'route' => 'assignments.index',
                'permissions' => ['view assignment'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'ClassPilot AI',
                'icon' => 'fas fa-wand-magic-sparkles',
                'route' => 'class-pilot.workspace',
                'permissions' => ['access classpilot'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Family Events',
                'icon' => 'fas fa-calendar-check',
                'route' => 'events.family',
                'permissions' => ['view family events'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'School Calendar',
                'icon' => 'fas fa-calendar-days',
                'route' => 'events.calendar',
                'permissions' => ['view school events'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'My Learning',
                'icon' => 'fas fa-graduation-cap',
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Student Results',
                        'route' => 'result.view.student',
                        'roles' => ['student', 'parent'],
                        'permissions' => ['view result'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Academic History',
                        'route' => 'result.history',
                        'roles' => ['student', 'parent'],
                        'permissions' => ['view result'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Portal Notices',
                        'route' => 'broadcasts.inbox',
                        'permissions' => ['view own broadcasts'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Child Attendance & Discipline',
                        'route' => 'parent.student-welfare',
                        'roles' => ['parent'],
                        'permissions' => ['read own child attendance', 'read own child discipline'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Weekly Family Digest',
                        'route' => 'parent-digest.index',
                        'permissions' => ['view parent digest'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Appointments',
                        'route' => 'appointments.index',
                        'permissions' => ['manage parent teacher appointments', 'book parent teacher appointment'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Personalised Learning',
                'icon' => 'fas fa-route',
                'route' => 'personalised-learning.index',
                'permissions' => ['view personalised learning', 'manage personalised learning programmes', 'coordinate personalised learning'],
            ],
        ];
    }

    protected function schoolManagementMenu(): array
    {
        return [
            ['header' => 'School Management'],
            [
                'type' => 'menu-item',
                'text' => 'Schools',
                'icon' => 'fas fa-school',
                'permissions' => ['read school', 'create school', 'manage school settings'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Schools',
                        'route' => 'schools.index',
                        'permissions' => ['read school'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create School',
                        'route' => 'schools.index',
                        'params' => ['mode' => 'create'],
                        'permissions' => ['create school'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Website Settings',
                'icon' => 'fas fa-sliders-h',
                'route' => 'schools.settings',
                'permissions' => ['manage school settings'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Admins',
                'icon' => 'fas fa-user-shield',
                'permissions' => ['read admin', 'create admin'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Admins',
                        'route' => 'admins.index',
                        'permissions' => ['read admin'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Admin',
                        'route' => 'admins.index',
                        'params' => ['mode' => 'create'],
                        'permissions' => ['create admin'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Users & Roles',
                'icon' => 'fas fa-users-gear',
                'route' => 'users.roles',
                'permissions' => ['manage user roles'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Teachers',
                'icon' => 'fas fa-chalkboard-teacher',
                'permissions' => ['read teacher', 'create teacher'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Teachers',
                        'route' => 'teachers.index',
                        'permissions' => ['read teacher'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Teacher',
                        'route' => 'teachers.create',
                        'permissions' => ['create teacher'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Staff Directory',
                'icon' => 'fas fa-address-card',
                'route' => 'staff-directory.index',
                'permissions' => ['manage staff directory'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Resources & Assets',
                'icon' => 'fas fa-boxes-stacked',
                'route' => 'school-resources.index',
                'permissions' => ['read school resources'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'School Events',
                'icon' => 'fas fa-calendar-check',
                'route' => 'events.manage',
                'permissions' => ['manage school events'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Students',
                'icon' => 'fas fa-user-graduate',
                'permissions' => ['read student', 'create student', 'promote student', 'read promotion'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Registered Students',
                        'route' => 'students.index',
                        'permissions' => ['read student'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Admission Registrations',
                        'route' => 'admissions.registrations.index',
                        'permissions' => ['read admission registration'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Student',
                        'route' => 'students.create',
                        'permissions' => ['create student'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Promote Students',
                        'route' => 'students.promote',
                        'permissions' => ['promote student', 'read promotion'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Graduate Students',
                        'route' => 'students.graduate',
                        'permissions' => ['graduate student'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Graduation History',
                        'route' => 'students.graduations',
                        'permissions' => ['view graduations'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Student Login Readiness',
                        'route' => 'students.credentials',
                        'permissions' => ['update student'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Parents',
                'icon' => 'fas fa-users',
                'permissions' => ['read parent', 'create parent'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Parents',
                        'route' => 'parents.index',
                        'permissions' => ['read parent'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Add Parent',
                        'route' => 'parents.index',
                        'params' => ['mode' => 'create'],
                        'permissions' => ['create parent'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Account Applications',
                'icon' => 'fas fa-user-plus',
                'permissions' => ['read applicant'],
                'can' => ['viewAny', [\App\Models\User::class, 'applicant']],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Pending Applications',
                        'route' => 'account-applications.index',
                        'permissions' => ['read applicant'],
                        'can' => ['viewAny', [\App\Models\User::class, 'applicant']],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Rejected Applications',
                        'route' => 'account-applications.rejected-applications',
                        'permissions' => ['read applicant'],
                        'can' => ['viewAny', [\App\Models\User::class, 'applicant']],
                    ],
                ],
            ],
        ];
    }

    protected function academicsMenu(): array
    {
        $canAccessClassOnlyResultTools = $this->currentUserCanAccessClassOnlyResultTools();
        $canAccessSubjectResultTools = $this->currentUserCanAccessSubjectResultTools();

        return [
            ['header' => 'Academics'],
            [
                'type' => 'menu-item',
                'text' => 'Academic Calendar',
                'icon' => 'fas fa-calendar-alt',
                'permissions' => ['read academic year', 'read semester'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Academic Years',
                        'route' => 'academic-years.index',
                        'permissions' => ['read academic year'],
                        'can' => ['viewAny', \App\Models\AcademicYear::class],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Terms',
                        'route' => 'semesters.index',
                        'permissions' => ['read semester'],
                        'can' => ['viewAny', \App\Models\Semester::class],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Classes',
                'icon' => 'fas fa-chalkboard',
                'permissions' => ['read class', 'read class group'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'All Classes',
                        'route' => 'classes.index',
                        'permissions' => ['read class'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Class Groups',
                        'route' => 'class-groups.index',
                        'permissions' => ['read class group'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Sections',
                        'route' => 'sections.index',
                        'permissions' => ['read section', 'create section'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Subjects',
                'icon' => 'fas fa-book-open',
                'permissions' => ['read subject', 'create subject', 'update subject'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Subjects',
                        'route' => 'subjects.index',
                        'permissions' => ['read subject'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Subject',
                        'route' => 'subjects.create',
                        'permissions' => ['create subject'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Assign Teacher',
                        'route' => 'subjects.assign-teacher',
                        'permissions' => ['update subject'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Syllabi',
                'icon' => 'fas fa-list-check',
                'route' => 'syllabi.index',
                'permissions' => ['read syllabus', 'create syllabus'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Schemes of Work',
                'icon' => 'fas fa-book-open-reader',
                'route' => 'schemes.index',
                'permissions' => ['view schemes of work'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Timetables',
                'icon' => 'fas fa-clock',
                'permissions' => ['read timetable', 'read custom timetable item'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'View Timetables',
                        'route' => 'timetables.index',
                        'permissions' => ['read timetable'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Timetable',
                        'route' => 'timetables.create',
                        'permissions' => ['create timetable'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Custom Items',
                        'route' => 'custom-timetable-items.index',
                        'permissions' => ['read custom timetable item'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Custom Item',
                        'route' => 'custom-timetable-items.create',
                        'permissions' => ['create custom timetable item'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Attendance & Discipline',
                'icon' => 'fas fa-user-check',
                'permissions' => ['read attendance', 'read discipline incident', 'read own child attendance', 'read own child discipline'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Daily Attendance',
                        'route' => 'attendance.index',
                        'permissions' => ['read attendance'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Discipline Incidents',
                        'route' => 'discipline.index',
                        'permissions' => ['read discipline incident'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Child Welfare View',
                        'route' => 'parent.student-welfare',
                        'permissions' => ['read own child attendance', 'read own child discipline'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Smart Intervention Alerts',
                'icon' => 'fas fa-hands-helping',
                'route' => 'interventions.index',
                'permissions' => ['access intervention alerts'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Behaviour Reports',
                'icon' => 'fas fa-comments',
                'route' => 'behaviour-reports.index',
                'permissions' => ['access behavioural reports'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Student Support',
                'icon' => 'fas fa-hands-holding-child',
                'route' => 'student-support.index',
                'permissions' => ['access student support'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Growth Timeline',
                'icon' => 'fas fa-chart-line',
                'route' => 'students.growth-timeline',
                'permissions' => ['view student growth timeline', 'view own growth timeline', 'view child growth timeline'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Student Portfolio',
                'icon' => 'fas fa-folder-open',
                'route' => 'students.portfolio',
                'permissions' => ['manage student portfolio', 'view own portfolio', 'view child portfolio'],
            ],
        ];
    }

    protected function assessmentMenu(): array
    {
        $canAccessClassOnlyResultTools = $this->currentUserCanAccessClassOnlyResultTools();
        $canAccessSubjectResultTools = $this->currentUserCanAccessSubjectResultTools();

        return [
            ['header' => 'Assessment & Results'],
            [
                'type' => 'menu-item',
                'text' => 'CBT',
                'icon' => 'fas fa-laptop-code',
                'permissions' => ['take cbt exam', 'view cbt result', 'manage cbt'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Take CBT Exams',
                        'route' => 'cbt.exams',
                        'roles' => ['student'],
                        'permissions' => ['take cbt exam'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'CBT Results',
                        'route' => 'cbt.viewer',
                        'roles' => ['student'],
                        'permissions' => ['view cbt result'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Manage CBT',
                        'route' => 'cbt.manage',
                        'roles' => ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'],
                        'permissions' => ['manage cbt'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Exams',
                'icon' => 'fas fa-file-signature',
                'permissions' => ['read exam', 'read exam record', 'check result', 'view exam paper', 'read grade system'],
                'submenu' => array_values(array_filter([
                    [
                        'type' => 'menu-item',
                        'text' => 'Manage Exams',
                        'route' => 'exams.index',
                        'roles' => ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'],
                        'permissions' => ['read exam'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Exam Records',
                        'route' => 'exam-records.index',
                        'roles' => ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'],
                        'permissions' => ['read exam record'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Result Checker',
                        'route' => 'exams.result-checker',
                        'roles' => ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'],
                        'permissions' => ['check result'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Grade Systems',
                        'route' => 'grade-systems.index',
                        'roles' => ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'],
                        'permissions' => ['read grade system', 'create grade system'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Exam Papers',
                        'route' => 'exam-papers.viewer',
                        'roles' => ['student', 'parent'],
                        'permissions' => ['view exam paper'],
                    ],
                ])),
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-chart-line',
                'text' => 'Results',
                'roles' => ['teacher', 'principal', 'admin', 'super-admin', 'super_admin'],
                'permissions' => ['upload result', 'view result'],
                'submenu' => array_values(array_filter([
                    [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-tachometer-alt',
                        'text' => 'Results Dashboard',
                        'route' => 'result',
                        'permissions' => ['upload result'],
                    ],
                    [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-user-edit',
                        'text' => 'Individual Upload',
                        'route' => 'result.upload.individual',
                        'permissions' => ['upload result'],
                    ],
                    [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-users-cog',
                        'text' => 'Bulk Upload',
                        'route' => 'result.upload.bulk',
                        'permissions' => ['upload result'],
                    ],
                    $canAccessClassOnlyResultTools ? [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-users',
                        'text' => 'Class Results',
                        'route' => 'result.view.class',
                        'permissions' => ['view result'],
                    ] : null,
                    $canAccessSubjectResultTools ? [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-book',
                        'text' => 'Subject Results',
                        'route' => 'result.view.subject',
                        'permissions' => ['view result'],
                    ] : null,
                    $canAccessClassOnlyResultTools ? [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-user-graduate',
                        'text' => 'Student Results',
                        'route' => 'result.view.student',
                        'permissions' => ['view result'],
                    ] : null,
                    $canAccessClassOnlyResultTools ? [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-history',
                        'text' => 'Student History',
                        'route' => 'result.history',
                        'permissions' => ['view result'],
                    ] : null,
                    $canAccessClassOnlyResultTools ? [
                        'type' => 'menu-item',
                        'icon' => 'fas fa-calendar-alt',
                        'text' => 'Annual Class Results',
                        'route' => 'result.annual',
                        'permissions' => ['view result'],
                    ] : null,
                ])),
            ],
            [
                'type' => 'menu-item',
                'text' => 'Teacher Result Entry',
                'icon' => 'fas fa-pen',
                'route' => 'results.index',
                'permissions' => ['upload result'],
            ],
        ];
    }

    protected function financeMenu(): array
    {
        return [
            ['header' => 'Finance'],
            [
                'type' => 'menu-item',
                'text' => 'Fees',
                'icon' => 'fas fa-dollar-sign',
                'permissions' => ['read fee', 'read fee invoice', 'read fee category'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Fee Invoices',
                        'route' => 'fee-invoices.index',
                        'permissions' => ['read fee invoice'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Fee Invoice',
                        'route' => 'fee-invoices.create',
                        'permissions' => ['create fee invoice'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Fees',
                        'route' => 'fees.index',
                        'permissions' => ['read fee'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Fee',
                        'route' => 'fees.create',
                        'permissions' => ['create fee'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Fee Categories',
                        'route' => 'fee-categories.index',
                        'permissions' => ['read fee category'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Create Fee Category',
                        'route' => 'fee-categories.create',
                        'permissions' => ['create fee category'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Payment Collections',
                'icon' => 'fas fa-receipt',
                'route' => 'fee-payments.index',
                'permissions' => ['read fee invoice'],
            ],
        ];
    }

    protected function engagementMenu(): array
    {
        return [
            ['header' => 'Communication & Media'],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-bullhorn',
                'text' => 'Notices',
                'route' => 'notices.index',
                'permissions' => ['read notice', 'create notice', 'update notice'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-envelope',
                'text' => 'Contact Messages',
                'route' => 'contacts.messages.index',
                'permissions' => ['read contact message'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-paper-plane',
                'text' => 'Broadcast Messaging',
                'route' => 'broadcasts.manage',
                'permissions' => ['read broadcast message', 'create broadcast message'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-images',
                'text' => 'Gallery Manager',
                'route' => 'gallery.manage',
                'permissions' => ['manage gallery'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-photo-video',
                'text' => 'Media Library',
                'route' => 'media-library.index',
                'permissions' => ['manage media library'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-cake-candles',
                'text' => 'Birthdays',
                'route' => 'birthdays.index',
                'permissions' => ['view birthdays'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-award',
                'text' => 'Student Recognition',
                'route' => 'recognitions.index',
                'permissions' => ['read student recognition'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-envelope-circle-check',
                'text' => 'Weekly Digest Delivery',
                'route' => 'parent-digest.manage',
                'permissions' => ['manage parent digest'],
            ],
        ];
    }

    protected function studentLifeMenu(): array
    {
        return [
            ['header' => 'Student Life & Enrichment'],
            [
                'type' => 'menu-item',
                'text' => 'Clubs & Activities',
                'icon' => 'fas fa-people-group',
                'route' => 'clubs.index',
                'permissions' => ['view clubs'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'House Points',
                'icon' => 'fas fa-flag',
                'route' => 'house-points.index',
                'permissions' => ['view house points'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Dojo Points & Awards',
                'icon' => 'fas fa-star',
                'route' => 'dojo.index',
                'permissions' => ['view dojo'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'School Memory Book',
                'icon' => 'fas fa-book-open',
                'route' => 'memory-books.index',
                'permissions' => ['view memory book'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Transport & Pickup',
                'icon' => 'fas fa-bus',
                'route' => 'transport.index',
                'permissions' => ['manage school transport', 'view child transport'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Operations Health',
                'icon' => 'fas fa-heart-pulse',
                'route' => 'operations-health.index',
                'permissions' => ['view operations health centre'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Audit Log',
                'icon' => 'fas fa-clipboard-list',
                'route' => 'audit-log.index',
                'permissions' => ['view audit log'],
            ],
        ];
    }

    protected function plannedFeaturesMenu(): array
    {
        return [
            ['header' => 'Learning & Reports'],
            [
                'type' => 'menu-item',
                'text' => 'Personalised Learning Workspace',
                'icon' => 'fas fa-graduation-cap',
                'route' => 'personalised-learning.index',
                'permissions' => ['view personalised learning', 'manage personalised learning programmes', 'coordinate personalised learning'],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Reports & Insights',
                'icon' => 'fas fa-chart-pie',
                'permissions' => ['read analytics dashboard'],
                'submenu' => [
                    [
                        'type' => 'menu-item',
                        'text' => 'Executive Report',
                        'route' => 'reports.executive',
                        'permissions' => ['read analytics dashboard'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Enrollment Analytics',
                        'route' => 'reports.enrollment-analytics',
                        'permissions' => ['read analytics dashboard'],
                    ],
                    [
                        'type' => 'menu-item',
                        'text' => 'Performance Trends',
                        'route' => 'reports.performance-trends',
                        'permissions' => ['read analytics dashboard'],
                    ],
                ],
            ],
            [
                'type' => 'menu-item',
                'text' => 'Academic Calendar',
                'icon' => 'fas fa-calendar-days',
                'route' => 'calendar.index',
                'permissions' => ['read school calendar'],
            ],
        ];
    }

    protected function accountMenu(): array
    {
        return [
            ['header' => 'Account'],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-user',
                'text' => 'Profile',
                'route' => 'profile.edit',
                'permissions' => ['manage own profile'],
            ],
            [
                'type' => 'menu-item',
                'icon' => 'fas fa-key',
                'text' => 'Change Password',
                'route' => 'password.change',
                'permissions' => ['change own password'],
            ],
        ];
    }

    public function isVisible(array $item): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        if (empty($item['coming_soon']) && !empty($item['route']) && !Route::has($item['route'])) {
            return false;
        }

        if ($this->isRestrictedTeacherPortalUser($user)) {
            if (!empty($item['coming_soon'])) {
                return false;
            }

            if (!empty($item['route']) && !$this->restrictedTeacherCanAccessRoute($item['route'], $user)) {
                return false;
            }
        }

        if (!empty($item['permissions']) && is_array($item['permissions']) && !$this->hasAnyPermission($item['permissions'])) {
            return false;
        }

        if (!empty($item['roles']) && is_array($item['roles']) && !$user->hasAnyRole($item['roles'])) {
            return false;
        }

        if (array_key_exists('can', $item) && !$this->passesCanCheck($item['can'])) {
            return false;
        }

        if (!empty($item['can_any']) && is_array($item['can_any']) && !$this->passesAnyCanChecks($item['can_any'])) {
            return false;
        }

        if (!empty($item['submenu']) && is_array($item['submenu']) && $this->visibleSubmenu($item['submenu']) === []) {
            return false;
        }

        return true;
    }

    public function visibleSubmenu(array $submenu): array
    {
        return array_values(array_filter($submenu, fn (array $item): bool => $this->isVisible($item)));
    }

    protected function hasAnyPermission(array $permissions): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        foreach ($permissions as $permission) {
            if (is_string($permission) && $user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    protected function passesCanCheck(mixed $can): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        if (is_string($can)) {
            return $user->can($can);
        }

        if (is_array($can) && array_is_list($can) && isset($can[0]) && is_string($can[0])) {
            $ability = $can[0];
            $arguments = $can[1] ?? [];

            return $user->can($ability, $arguments);
        }

        return false;
    }

    protected function passesAnyCanChecks(array $canChecks): bool
    {
        foreach ($canChecks as $canCheck) {
            if ($this->passesCanCheck($canCheck)) {
                return true;
            }
        }

        return false;
    }

    public function render()
    {
        return view('livewire.layouts.menu');
    }
}
