@extends('layouts.dashboard')
@section('title','Make a Crypto Deposit')
@section('content')
<div class="dashboard-heading">
    <div>
        <div class="eyebrow"><span class="live-pulse"></span>Crypto funding</div>
        <h1>Make a deposit</h1>
        <p>Send cryptocurrency to one of the verified wallet addresses below, then submit your transaction for review.</p>
    </div>
    <a href="{{ route('deposits') }}" class="btn dashboard-primary-btn"><i class="bi bi-clock-history me-2"></i>Deposit history</a>
</div>

@if($wallets->isEmpty())
    <div class="dashboard-panel">
        <div class="empty-state"><i class="bi bi-wallet2"></i><strong>No crypto wallets are available yet</strong><span>Please check back later. The platform has not configured a receiving wallet.</span></div>
    </div>
@else
<div class="row g-3">
    <div class="col-lg-5">
        <div class="dashboard-panel h-100">
            <div class="section-kicker">1. Choose a payment network</div>
            <h2 class="mb-3">Receiving wallets</h2>
            @foreach($wallets as $wallet)
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                        <strong>{{ $wallet->Wallet_Type }}</strong>
                        <span class="trade-status positive">{{ $wallet->Network }}</span>
                    </div>
                    <div class="small text-muted mb-2">Send only {{ $wallet->Wallet_Type }} using the {{ $wallet->Network }} network.</div>
                    <div class="d-flex align-items-start gap-2">
                        <code class="text-break flex-grow-1">{{ $wallet->WalletAddress }}</code>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(@js($wallet->WalletAddress)).then(()=>alert('Wallet address copied.'))" aria-label="Copy wallet address"><i class="bi bi-copy"></i></button>
                    </div>
                </div>
            @endforeach
            <div class="info-callout mt-2"><i class="bi bi-exclamation-triangle"></i><div><strong>Network warning</strong><span>Choose the exact network shown. Sending funds through a different network may result in permanent loss.</span></div></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="dashboard-panel">
            <div class="section-kicker">2. Submit your transaction</div>
            <h2>Deposit details</h2>
            <p class="text-muted small mt-2">After sending your crypto, provide the transaction hash and a screenshot of the transfer confirmation.</p>
            <form method="POST" action="{{ route('deposit.store') }}" enctype="multipart/form-data" class="modern-form mt-3">
                @csrf
                <div class="form-group">
                    <label for="wallet_id">Coin / network</label>
                    <select class="form-select" id="wallet_id" name="wallet_id" required>
                        <option value="">Select receiving wallet</option>
                        @foreach($wallets as $wallet)
                            <option value="{{ $wallet->id }}" @selected(old('wallet_id') == $wallet->id)>{{ $wallet->Wallet_Type }} — {{ $wallet->Network }}</option>
                        @endforeach
                    </select>
                    @error('wallet_id')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group">
                    <label for="amount">Amount sent (USD)</label>
                    <input class="form-control" id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" placeholder="e.g. 100" required>
                    @error('amount')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group">
                    <label for="transaction_hash">Transaction hash / TxID</label>
                    <input class="form-control" id="transaction_hash" name="transaction_hash" type="text" value="{{ old('transaction_hash') }}" maxlength="255" placeholder="Paste your blockchain transaction ID" required>
                    @error('transaction_hash')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group">
                    <label for="proof_image">Payment screenshot</label>
                    <input class="form-control" id="proof_image" name="proof_image" type="file" accept=".jpg,.jpeg,.png,.webp" required>
                    <small class="text-muted">JPG, PNG or WEBP; maximum 5 MB.</small>
                    @error('proof_image')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <button type="submit" class="btn dashboard-primary-btn w-100"><i class="bi bi-shield-check me-2"></i>Submit deposit for verification</button>
            </form>
        </div>
    </div>
</div>
@endif
@endsection