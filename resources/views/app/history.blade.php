@extends('app.layout')
@section('title', 'Riwayat')
@section('body')
<div class="content">
  <div class="row"><h1 class="title">Riwayat</h1><span style="font-weight:600">{{ $month->translatedFormat('F Y') }}</span></div>
  <div class="grid2">
    <div class="card"><span class="muted">Hadir</span><span class="big">{{ $summary['hadir'] }} hari</span></div>
    <div class="card"><span class="muted">Terlambat</span><span class="big">{{ $summary['terlambat'] }} kali</span></div>
  </div>
  <div class="row">
    <a href="?bulan={{ $month->copy()->subMonth()->format('Y-m') }}">‹ {{ $month->copy()->subMonth()->translatedFormat('F') }}</a>
    @if ($month->lt(now()->startOfMonth()))<a href="?bulan={{ $month->copy()->addMonth()->format('Y-m') }}">{{ $month->copy()->addMonth()->translatedFormat('F') }} ›</a>@endif
  </div>
  @forelse ($attendances as $a)
    <div class="card">
      <strong>{{ $a->work_date->translatedFormat('l, d F') }} · Shift {{ $a->shift?->name }}</strong>
      <span class="muted" style="{{ $a->late_minutes ? 'color:var(--amber)' : '' }}">Masuk {{ $a->check_in_at?->format('H.i') ?? '—' }}{{ $a->checkInLocation ? ' · '.$a->checkInLocation->name : '' }}{{ $a->late_minutes ? ' · terlambat '.$a->late_minutes.' menit' : '' }}</span>
      <span class="muted">Pulang {{ $a->check_out_at?->format('H.i') ?? '—' }}{{ $a->checkOutLocation ? ' · '.$a->checkOutLocation->name : '' }}</span>
    </div>
  @empty
    <div class="card"><span class="muted">Belum ada absensi bulan ini.</span></div>
  @endforelse
</div>
@endsection
