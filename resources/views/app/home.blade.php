@extends('app.layout')
@section('title', 'Beranda')
@section('body')
<div class="content">
  @include('brand.logo')
  <div style="display:flex;flex-direction:column;gap:2px">
    <span class="muted">{{ now()->hour < 11 ? 'Selamat pagi' : (now()->hour < 15 ? 'Selamat siang' : (now()->hour < 19 ? 'Selamat sore' : 'Selamat malam')) }},</span>
    <span class="big">{{ $employee->full_name }}</span>
  </div>

  @if (session('status'))
    <div class="alert ok" role="status">{{ session('status') }}</div>
  @endif

  <div class="card">
    <span class="label">Shift hari ini</span>
    @if ($schedule && $schedule->shift)
      <div class="row"><span class="big">{{ $schedule->shift->name }}</span><span style="font-size:18px;font-weight:600">{{ str_replace(':', '.', substr($schedule->shift->start_time, 0, 5)) }}–{{ str_replace(':', '.', substr($schedule->shift->end_time, 0, 5)) }}</span></div>
      <span class="muted">{{ $schedule->shift->workLocation->name }} · {{ $schedule->work_date->translatedFormat('l, d F Y') }}</span>
    @elseif ($schedule)
      <span class="big">Off</span>
    @else
      <span class="muted">Belum ada jadwal untuk hari ini.</span>
    @endif
  </div>

  @if ($canCheckIn)
    <a class="btn hero" href="{{ route('app.absen', 'masuk') }}">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
      Absen Masuk<small>Ambil foto selfie di lokasi kerja</small>
    </a>
  @elseif ($canCheckOut)
    <a class="btn hero" href="{{ route('app.absen', 'pulang') }}">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
      Absen Pulang<small>Ambil foto selfie di lokasi kerja</small>
    </a>
  @elseif ($missed)
    <div class="alert bad">Waktu absen untuk shift ini sudah lewat. Jika Anda sebenarnya masuk kerja, minta HR melakukan koreksi absensi.</div>
  @elseif ($schedule && $schedule->shift && ! $attendance?->check_in_at)
    <div class="alert warn">Absen masuk dibuka {{ $schedule->shift->checkin_open_minutes }} menit sebelum shift dimulai.</div>
  @endif

  <div class="grid2">
    <div class="card"><span class="muted">Masuk</span><span class="big">{{ $attendance?->check_in_at?->format('H.i') ?? '--.--' }}</span>
      @if ($attendance?->late_minutes)<span class="chip warn">Terlambat {{ $attendance->late_minutes }} mnt</span>@endif
    </div>
    <div class="card"><span class="muted">Pulang</span><span class="big">{{ $attendance?->check_out_at?->format('H.i') ?? '--.--' }}</span></div>
  </div>

  @if ($next)
    <div class="card">
      <span class="label">Shift berikutnya</span>
      <span>{{ $next->work_date->translatedFormat('l, d M') }} · {{ $next->shift->label() }}</span>
      <span class="muted">{{ $next->shift->workLocation->name }}</span>
    </div>
  @endif
</div>
@endsection
