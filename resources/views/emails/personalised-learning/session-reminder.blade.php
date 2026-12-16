<x-mail::message>
# Personalised learning session reminder

Hello {{ $recipient->name }},

This is a reminder that **{{ $session->course->title }}** is scheduled for {{ $session->starts_at->timezone($session->timezone)->format('l, j F Y \a\t g:i A') }}.

Delivery: {{ str($session->delivery_method)->replace('_', ' ')->title() }}

@if($session->venue)
Venue: {{ $session->venue }}
@endif

For privacy, online meeting details are available only after signing in to the authorised learning-delivery page.

<x-mail::button :url="route('personalised-learning.delivery')">
Open learning delivery
</x-mail::button>

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
