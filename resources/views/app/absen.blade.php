@extends('app.layout')
@section('title', 'Absen '.$type)
@section('hideNav', true)
@section('body')
<div class="topbar">
  <a href="{{ route('app.home') }}" aria-label="Kembali"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></a>
  <h1>Absen {{ ucfirst($type) }}</h1>
  @include('brand.logo')
</div>
<div class="content" style="padding-bottom:24px">
  <div class="card" id="gps-card" aria-live="polite">
    <span class="label">Lokasi</span>
    <span id="gps-status">Mencari sinyal GPS…</span>
    <span class="muted" id="gps-detail"></span>
  </div>

  <div class="camera">
    <video id="video" autoplay playsinline muted></video>
    <img id="preview" alt="Foto selfie" hidden>
    <div class="frame" aria-hidden="true"></div>
  </div>
  <span class="muted" id="cam-status" style="text-align:center">Posisikan wajah di dalam bingkai.</span>

  <div id="message" role="alert" hidden></div>

  <button class="btn" id="submit" type="button" disabled
          data-url="{{ route('app.absen.store', $type) }}"
          data-check-url="{{ route('app.absen.check') }}">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
    Ambil Foto &amp; Kirim
  </button>
  <span class="muted" style="text-align:center">Jam absen memakai waktu server. Foto hanya dari kamera, bukan galeri.</span>
</div>
@endsection
@push('scripts')
<script src="/js/absen.js?v=1"></script>
@endpush
