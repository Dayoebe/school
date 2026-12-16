<?php

namespace App\Http\Controllers;

use App\Models\AdmissionRegistration;
use App\Services\AdmissionPipeline;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdmissionOfferController extends Controller
{
    public function show(string $reference, string $token): View
    {
        $admission = AdmissionRegistration::query()->with(['school', 'myClass'])->where('reference_no', $reference)->firstOrFail();
        abort_unless($this->tokenMatches($admission, $token), 404);
        $valid = $this->tokenIsValid($admission, $token);

        return view('admissions.offer', compact('admission', 'token', 'valid'));
    }

    public function accept(Request $request, AdmissionPipeline $pipeline, string $reference, string $token): RedirectResponse
    {
        $admission = AdmissionRegistration::query()->where('reference_no', $reference)->firstOrFail();
        $validated = $request->validate(['accepted_by_name' => ['required', 'string', 'max:255']]);

        try {
            $pipeline->acceptOffer($admission, $token, $validated['accepted_by_name'], $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['offer' => $exception->getMessage()]);
        }

        return redirect()->route('admission.offer.show', [$reference, $token])
            ->with('success', 'The admission offer has been accepted. The school will confirm the next steps.');
    }

    private function tokenIsValid(AdmissionRegistration $admission, string $token): bool
    {
        return $admission->status === 'offered'
            && ! $admission->offer_expires_at?->isPast()
            && $this->tokenMatches($admission, $token);
    }

    private function tokenMatches(AdmissionRegistration $admission, string $token): bool
    {
        return filled($admission->acceptance_token_hash)
            && hash_equals($admission->acceptance_token_hash, hash('sha256', $token));
    }
}
