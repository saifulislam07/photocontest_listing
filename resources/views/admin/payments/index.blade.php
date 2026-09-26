@extends('adminlte::page')

@section('title', 'Payments')

@section('css')
    @include('admin.partials.responsive-css')
@endsection

@section('content_header')
    <div class="admin-page-heading">
        <h1>Payments</h1>
    </div>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form class="row" method="get" action="{{ route('admin.payments.index') }}">
                <div class="col-md-5">
                    <x-adminlte-input name="q" label="Search" placeholder="Transaction ID, member name or email" value="{{ request('q') }}" />
                </div>
                <div class="col-md-4">
                    <x-adminlte-select name="status" label="Status">
                        @foreach (['pending' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </x-adminlte-select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-group w-100 admin-filter-actions">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.payments.index') }}">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Plan</th>
                        <th>Method</th>
                        <th>Transaction ID</th>
                        <th class="text-right">Amount</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>
                                <strong>{{ $payment->user?->name ?? 'Deleted member' }}</strong>
                                <div class="text-muted small">{{ $payment->user?->email }}</div>
                            </td>
                            <td>{{ $payment->subscription?->package?->name ?? '—' }}</td>
                            <td>{{ $methods[$payment->gateway] ?? $payment->gateway }}</td>
                            <td><code>{{ $payment->transaction_id ?? '—' }}</code></td>
                            <td class="text-right">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                            <td>
                                @php
                                    $badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'refunded' => 'secondary'][$payment->status] ?? 'secondary';
                                    $label = ['pending' => 'Awaiting review'][$payment->status] ?? ucfirst($payment->status);
                                @endphp
                                <span class="badge badge-{{ $badge }}">{{ $label }}</span>
                            </td>
                            <td>{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="text-right text-nowrap">
                                @if ($payment->status === 'pending')
                                    <form class="d-inline" method="post" action="{{ route('admin.payments.approve', $payment) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                    </form>
                                    <form class="d-inline" method="post" action="{{ route('admin.payments.reject', $payment) }}"
                                        onsubmit="return confirm('Reject this payment? The member will be asked to submit it again.')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-center text-muted py-4" colspan="8">No payments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="admin-pagination-footer">
                <div class="text-muted small">
                    Showing {{ $payments->firstItem() ?? 0 }}-{{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} payments
                </div>
                {{ $payments->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
