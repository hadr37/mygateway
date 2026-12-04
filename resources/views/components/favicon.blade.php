{{-- Tab icon: the admin's uploaded logo, or the default favicon. --}}
@if ($logoUrl = \App\Support\Branding::logoUrl())
    <link rel="icon" href="{{ $logoUrl }}">
@else
    <link rel="icon" href="{{ asset('favicon.ico') }}">
@endif
