@extends('layouts.pos')

@section('content')
<div class="pos-workspace">
  @include('partials.pos-main')
</div>
@endsection

@push('modals')
@include('partials.checkout-modal')
@endpush
