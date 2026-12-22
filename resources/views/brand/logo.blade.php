@php($company = \App\Models\CompanySetting::current())
@if ($url = $company->logoUrl())
<img class="brand-logo" src="{{ $url }}" alt="{{ $company->name }}">
@else
<span class="brand-name">{{ $company->name }}</span>
@endif
