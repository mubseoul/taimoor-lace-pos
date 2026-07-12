@extends('layouts.guest')

@section('content')
<div class="login-page">
  <aside class="login-brand-panel">
    <h1>TAIMOOR</h1>
    <span>LACE POS</span>
    <p>Fabric lace point of sale — sold by the meter, cash only.</p>
  </aside>
  <div class="login-panel-wrap">
    <div class="login-box">
      <div class="login-brand">
        <h1>TAIMOOR</h1>
        <p class="gold">Lace POS</p>
      </div>
      <form id="login-form" method="POST" action="{{ route('login') }}">
        @csrf
        <input type="hidden" name="pin" id="pin-hidden" value="">
        <div class="field">
          <label for="cashier">Cashier</label>
          <select id="cashier" name="cashier_id" required>
            @foreach ($cashiers as $cashier)
              <option value="{{ $cashier->id }}" @selected(old('cashier_id') == $cashier->id)>{{ $cashier->name }}</option>
            @endforeach
          </select>
        </div>
        <label>PIN Code</label>
        <div class="pin-row">
          <input type="password" maxlength="1" inputmode="numeric" required aria-label="Digit 1">
          <input type="password" maxlength="1" inputmode="numeric" required aria-label="Digit 2">
          <input type="password" maxlength="1" inputmode="numeric" required aria-label="Digit 3">
          <input type="password" maxlength="1" inputmode="numeric" required aria-label="Digit 4">
        </div>
        @if ($errors->any())
          <p class="hint" style="color:var(--danger);margin-bottom:1rem">{{ $errors->first() }}</p>
        @endif
        <button type="submit" class="btn btn-blue btn-block btn-lg">Start Selling</button>
      </form>
      <p class="muted center mt-2" style="font-size:0.8125rem">Demo PINs: Taimoor 1234 · Sara 5678 · Ali 9999</p>
      <p class="center mt-2"><a href="{{ route('shop') }}" class="muted" style="font-size:0.8125rem">← Back to catalog</a></p>
    </div>
  </div>
</div>
@endsection
