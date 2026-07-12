@extends('layouts.app')

@section('title', 'Customers')

@section('content')
<div class="page-head">
  <h1>Customer List</h1>
  <button type="button" class="btn btn-blue" id="open-add-customer">Add Customer</button>
</div>
<div class="card">
  <div class="card-body" style="padding:0">
    <div class="table-wrap"><table>
      <thead><tr><th>Name</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Last Visit</th></tr></thead>
      <tbody id="customers-table-body">
        @forelse ($customers as $customer)
        <tr>
          <td>{{ $customer->name }}</td>
          <td>{{ $customer->phone ?? '—' }}</td>
          <td>{{ $customer->orders_count }}</td>
          <td>Rs {{ number_format($customer->total_spent) }}</td>
          <td>{{ $customer->last_visit_at?->isToday() ? 'Today' : ($customer->last_visit_at?->isYesterday() ? 'Yesterday' : $customer->last_visit_at?->diffForHumans()) }}</td>
        </tr>
        @empty
        <tr><td colspan="5" class="table-empty muted">No customers yet.</td></tr>
        @endforelse
      </tbody>
    </table></div>
  </div>
  @include('partials.pagination', ['paginator' => $customers])
</div>
@endsection
