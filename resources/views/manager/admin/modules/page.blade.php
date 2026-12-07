@extends('manager.layouts.admin')

@section('content')
@php
    $title = $meta['title'];
@endphp

<div class="heading">
    <div>
        <h1>{{ $meta['title'] }}</h1>
        <p>Laravel replacement for <strong>{{ $meta['legacy'] }}</strong>.</p>
    </div>
    <div class="toolbar">
        <span class="badge">{{ strtoupper($meta['kind']) }}</span>
        <a class="btn btn-light" href="{{ route('admin.dashboard') }}">Back</a>
    </div>
</div>

<div class="legacy-note">
    <strong>Migration status:</strong> this module is routed through Laravel, uses the application session/CSRF layer, and reads its configured database source with the Query Builder. The original source is preserved in <code>storage/legacy-source/</code> for feature-by-feature reconciliation.
</div>

@if ($key === 'investmentplan')
    <div class="card panel">
        <div class="panel-head">
            <h2>Add investment plan</h2>
        </div>
        <form method="POST" action="{{ route('admin.operation', ['operation' => 'addplan']) }}">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px">
                @foreach ($schemaColumns as $planColumn)
                    @php
                        $fieldName = $planColumn['name'];
                        $fieldType = strtolower($planColumn['type'] ?? 'string');
                        $isAuto = in_array(strtolower($fieldName), ['id', 'created_at', 'updated_at'], true) || !empty($planColumn['auto_increment']);
                        $isBoolean = str_contains($fieldType, 'bool') || $fieldType === 'tinyint(1)';
                        $isLongText = str_contains($fieldType, 'text') || str_contains($fieldType, 'json');
                        $isNumber = preg_match('/int|decimal|numeric|float|double|real/', $fieldType);
                        $isDate = str_contains($fieldType, 'date') || str_contains($fieldType, 'time');
                        $isRequired = empty($planColumn['nullable']) && ($planColumn['default'] ?? null) === null && !$isBoolean;
                        $fieldLabel = \Illuminate\Support\Str::headline($fieldName);
                    @endphp
                    @if (!$isAuto)
                        <div @if($isLongText) style="grid-column:1/-1" @endif>
                            <label for="plan_{{ $fieldName }}" style="font-size:12px;font-weight:600">{{ $fieldLabel }}</label>
                            @if ($isBoolean)
                                <input type="hidden" name="plan_fields[{{ $fieldName }}]" value="0">
                                <label style="display:flex;align-items:center;gap:9px;margin-top:10px">
                                    <input id="plan_{{ $fieldName }}" type="checkbox" name="plan_fields[{{ $fieldName }}]" value="1" @checked(old('plan_fields.'.$fieldName, $planColumn['default'] ?? false))>
                                    <span>Enabled</span>
                                </label>
                            @elseif ($isLongText)
                                <textarea id="plan_{{ $fieldName }}" name="plan_fields[{{ $fieldName }}]" rows="3" @required($isRequired) placeholder="Enter {{ strtolower($fieldLabel) }}" style="width:100%;margin-top:7px;padding:11px;border:1px solid var(--line);border-radius:10px">{{ old('plan_fields.'.$fieldName) }}</textarea>
                            @else
                                <input id="plan_{{ $fieldName }}" name="plan_fields[{{ $fieldName }}]" type="{{ $isNumber ? 'number' : ($isDate ? (str_contains($fieldType, 'time') ? 'datetime-local' : 'date') : 'text') }}" value="{{ old('plan_fields.'.$fieldName) }}" @if($isNumber) step="any" @endif @required($isRequired) placeholder="Enter {{ strtolower($fieldLabel) }}" style="width:100%;margin-top:7px;padding:11px;border:1px solid var(--line);border-radius:10px">
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            <button class="btn btn-primary" style="margin-top:16px" type="submit">Add investment plan</button>
        </form>
    </div>
@endif

@if ($key === 'mywallets')
    <div class="card panel">
        <div class="panel-head">
            <h2>Add wallet address</h2>
        </div>
        <form method="POST" action="{{ route('admin.operation', ['operation' => 'addwallet']) }}">
            @csrf
            <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px">
                <div>
                    <label for="wallet_address" style="font-size:12px;font-weight:600">Wallet address</label>
                    <input id="wallet_address" name="wallet_address" value="{{ old('wallet_address') }}" required maxlength="2048" placeholder="Enter wallet address" style="width:100%;margin-top:7px;padding:11px;border:1px solid var(--line);border-radius:10px">
                </div>
                <div>
                    <label for="wallet_type" style="font-size:12px;font-weight:600">Wallet type / Currency</label>
                    <input id="wallet_type" name="wallet_type" value="{{ old('wallet_type') }}" required maxlength="100" placeholder="e.g. BTC, USDT, ETH" style="width:100%;margin-top:7px;padding:11px;border:1px solid var(--line);border-radius:10px">
                </div>
                <div>
                    <label for="network" style="font-size:12px;font-weight:600">Network</label>
                    <input id="network" name="network" type="text" value="{{ old('network') }}" maxlength="100" placeholder="e.g. TRC20, ERC20, BEP20, or leave as No Network" style="width:100%;margin-top:7px;padding:11px;border:1px solid var(--line);border-radius:10px">
                </div>
            </div>
            <button class="btn btn-primary" style="margin-top:16px" type="submit">Add wallet address</button>
        </form>
    </div>
@endif

@if ($table)
    <div class="card panel">
        <div class="panel-head">
            <h2>Live data · {{ $table }}</h2>
            <span class="badge">{{ count($rows) }} shown</span>
        </div>

        @if (!empty($rows))
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            @foreach ($columns as $column)
                                <th>{{ $column }}</th>
                            @endforeach

                            @if (in_array($key, ['mywallets', 'investmentplan'], true))
                                <th>Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                @foreach ($columns as $column)
                                    <td title="{{ is_scalar($row[$column] ?? null) ? $row[$column] : '' }}">
                                        {{ is_scalar($row[$column] ?? null) ? \Illuminate\Support\Str::limit((string) $row[$column], 90) : '—' }}
                                    </td>
                                @endforeach

                                @if ($key === 'mywallets')
                                    <td>
                                        <form method="POST"
                                              action="{{ route('admin.operation', ['operation' => 'deletewallet']) }}"
                                              onsubmit="return confirm('Delete this wallet address? This action cannot be undone.');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $row['id'] ?? '' }}">
                                            <button class="btn btn-danger btn-sm"
                                                    type="submit"
                                                    @disabled(empty($row['id']))>
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                @endif
                                @if ($key === 'investmentplan')
                                    <td>
                                        <form method="POST"
                                              action="{{ route('admin.operation', ['operation' => 'deleteplan']) }}"
                                              onsubmit="return confirm('Delete this investment plan? Existing investment records may prevent deletion.');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $row['id'] ?? '' }}">
                                            <button class="btn btn-danger btn-sm"
                                                    type="submit"
                                                    @disabled(empty($row['id']))>
                                                Delete plan
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty">No rows are available, or the table is not present in the configured database.</div>
        @endif
    </div>
@endif

@endsection
