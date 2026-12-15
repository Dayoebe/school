<x-mail::message>
# Personalised Learning request update

Hello {{ $recipient->name }},

The personalised learning request for **{{ $learningRequest->studentRecord?->user?->name }}** is now **{{ $learningRequest::STATUSES[$learningRequest->status] ?? str($learningRequest->status)->replace('_', ' ')->title() }}**.

@if($learningRequest->programme)
Programme: **{{ $learningRequest->programme->name }}**
@else
Learning pathway: **{{ $learningRequest->pathway?->name }}**
@endif

@if($learningRequest->status === 'awaiting_parent_consent' && $recipient->hasRole('parent'))
Please review the proposed support and record your consent decision securely in your school dashboard.
@elseif($learningRequest->status === 'approved')
The request has completed its required consent and approval stages. The school will confirm activation and scheduling.
@elseif($learningRequest->status === 'assessment_required')
The school will provide further information about the required baseline assessment.
@endif

<x-mail::button :url="route('personalised-learning.requests')">
View request
</x-mail::button>

For student privacy, confidential observations are never included in email.

Regards,  
{{ config('app.name') }}
</x-mail::message>
