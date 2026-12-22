@php($company = \App\Models\CompanySetting::current())
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Absensi') · {{ $company->name }}</title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="apple-touch-icon" href="{{ $company->iconUrl(192) }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="stylesheet" href="/css/app.css?v=2">
<style>:root{--brand:{{ $company->color()->base() }};--brand-on:{{ $company->color()->on() }};--brand-ink:{{ $company->color()->ink() }};--brand-soft:{{ $company->color()->soft() }}}</style>
</head>
<body>
<div class="page">
@yield('body')
</div>
@auth
@unless(View::hasSection('hideNav'))
<nav class="tabs" aria-label="Menu utama">
  <a href="{{ route('app.home') }}" class="{{ request()->routeIs('app.home') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 11l9-7 9 7v9h-6v-6H9v6H3z"/></svg>Beranda</a>
  <a href="{{ route('app.history') }}" class="{{ request()->routeIs('app.history') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>Riwayat</a>
  <a href="{{ route('app.profile') }}" class="{{ request()->routeIs('app.profile') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>Profil</a>
</nav>
@endunless
@endauth
<script>
if ('serviceWorker' in navigator) { navigator.serviceWorker.register('/sw.js'); }
</script>
@stack('scripts')
</body>
</html>
