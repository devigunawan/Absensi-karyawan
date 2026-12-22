@extends('app.layout')
@section('title', 'Masuk')
@section('body')
<div class="content" style="justify-content:center">
  <div style="display:flex;flex-direction:column;gap:6px">
    <div class="login-brand" style="margin-bottom:20px">@include('brand.logo')</div>
    <h1 class="title">Absensi karyawan</h1>
    <span class="muted">Masuk dengan akun yang diberikan HR.</span>
  </div>
  @if ($errors->any())
    <div class="alert bad" role="alert">{{ $errors->first() }}</div>
  @endif
  <form method="post" action="/masuk" style="display:flex;flex-direction:column;gap:16px">
    @csrf
    <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></label>
    <label class="field">Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn" type="submit">Masuk</button>
  </form>
</div>
@endsection
