@extends('app.layout')
@section('title', 'Profil')
@section('body')
<div class="content">
  <div style="display:flex;flex-direction:column;gap:2px">
    <span class="big">{{ $employee->full_name }}</span>
    <span class="muted">{{ $employee->employee_number }} · {{ $employee->position?->name }} · {{ $employee->primaryLocation?->name }}</span>
  </div>
  <div class="list">
    <div><span class="muted">Departemen</span><span>{{ $employee->department?->name ?? '—' }}</span></div>
    <div><span class="muted">Atasan langsung</span><span>{{ $employee->supervisor?->full_name ?? '—' }}</span></div>
    <div><span class="muted">No. HP</span><span>{{ $employee->phone ?? '—' }}</span></div>
    <div><span class="muted">Kontak darurat</span><span>{{ $employee->emergency_name ? $employee->emergency_name.' ('.$employee->emergency_relation.')' : '—' }}</span></div>
  </div>
  <span class="muted">Perubahan data diri lewat aplikasi menyusul di Tahap 3. Untuk sementara hubungi HR.</span>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn secondary" type="submit" style="color:var(--red)">Keluar</button></form>
</div>
@endsection
