<?php

namespace App\Http\Controllers;

use App\Models\ParentRecord;
use App\Models\PersonalisedLearning\Certificate;
use App\Services\AuditTrail;
use App\Services\StudentRecordAccessService;
use Barryvdh\DomPDF\Facade\Pdf;

class PersonalisedLearningCertificateController extends Controller
{
    public function verify(string $verificationId)
    {
        $certificate = Certificate::query()->with(['template', 'course', 'learningPlan.studentRecord.user', 'learningPlan.enrolment.programme'])->where('verification_id', $verificationId)->firstOrFail();

        return view('personalised-learning.certificate-verification', compact('certificate'));
    }

    public function download(Certificate $certificate, StudentRecordAccessService $access)
    {
        $certificate->load(['template', 'learningPlan.studentRecord.user', 'course']);
        $actor = auth()->user();
        $student = $certificate->learningPlan->studentRecord->user;
        $canManage = $actor->canAny(['manage personalised learning plans', 'view personalised learning reports']);
        $verifiedParent = $actor->hasRole('parent') && ParentRecord::query()->active()->where('user_id', $actor->id)->where('student_id', $student->id)->whereNotNull('verified_at')->exists();
        abort_unless((int) $actor->school_id === (int) $certificate->school_id && ($canManage || $verifiedParent || $access->canViewPortfolio($actor, $student)), 403);
        app(AuditTrail::class)->record((int) $certificate->school_id, 'personalised_learning', 'pl.certificate_downloaded', 'A controlled personalised learning certificate was downloaded.', $certificate, metadata: ['certificate_number' => $certificate->certificate_number], actor: $actor, subjectLabel: $student->name);

        return Pdf::loadView('exports.personalised-learning-certificate', compact('certificate'))->setPaper('a4', 'landscape')->download($certificate->certificate_number.'.pdf');
    }
}
