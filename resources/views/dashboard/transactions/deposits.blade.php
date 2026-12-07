@extends('layouts.dashboard')
@section('title', 'Deposit History')

@section('content')
<div class="dashboard-heading">
    <div>
        <div class="eyebrow"><span class="live-pulse"></span>Cash flow</div>
        <h1>Deposit history</h1>
        <p>Review every deposit credited to your trading account.</p>
    </div>
    <a href="{{ route('deposit') }}" class="btn dashboard-primary-btn">
        <i class="bi bi-plus-lg me-2"></i>Make a deposit
    </a>
</div>

<div class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <div class="section-kicker">Transaction ledger</div>
            <h2>All deposits</h2>
        </div>
        <span class="trade-status positive">{{ $deposits->total() }} records</span>
    </div>

    <div class="table-responsive mt-3">
        <table class="table trading-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Transaction</th>
                    <th>Amount</th>
                    <th>Network / TxID</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deposits as $item)
                    @php
                        $depositStatus = (int) $item->Status;
                    @endphp
                    <tr>
                        <td>
                            <div class="asset-cell">
                                <span class="asset-icon positive"><i class="bi bi-currency-bitcoin"></i></span>
                                <div>
                                    <strong>{{ $item->Payment_Method ?? 'Deposit' }}</strong>
                                    <small>{{ $item->Wallet_Address ? 'Crypto transfer' : 'Account transaction' }}</small>
                                </div>
                            </div>
                        </td>
                        <td class="fw-semibold">
                            {{ $investor->curAbbr ?? '$' }}{{ number_format((float) $item->Amount_Deposited * (float) ($investor->exchangerate ?? 1), 2) }}
                        </td>
                        <td>
                            <small>{{ $item->Network ?? '—' }}</small><br>
                            <small class="text-muted">
                                {{ $item->Transaction_Hash ? \Illuminate\Support\Str::limit($item->Transaction_Hash, 22) : '—' }}
                            </small>
                        </td>
                        <td>{{ $item->Date ?? '—' }}</td>
                        <td>
                            @if($depositStatus === 1)
                                <span class="trade-status positive">Approved</span>
                            @elseif($depositStatus === 2)
                                <span class="trade-status negative">Rejected</span>
                            @else
                                <span class="trade-status pending">Pending review</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="bi bi-receipt"></i>
                                <strong>No deposits yet</strong>
                                <span>Your deposits will appear here when available.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $deposits->links() }}</div>
</div>
@endsection
