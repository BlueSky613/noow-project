@extends('payment-views.layouts.master')


@section('content')
<style>
    body { background: #f3f6f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial; }
    .payment-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 16px; }
    .payment-card { width: 100%; max-width: 520px; background: #ffffff; border-radius: 14px; box-shadow: 0 6px 18px rgba(20,30,40,0.06); padding: 22px; }
    .payment-card h1 { font-size: 20px; margin: 0 0 18px 0; color: #111827; }
    .section-title { font-size: 14px; color: #374151; margin: 22px 0 8px; font-weight: 600; }
    .field { margin-bottom: 14px; }
    .field label { display:block; font-size: 13px; color: #374151; margin-bottom: 8px; }
    .input { display:flex; align-items:center; background: #f8fafc; border: 1px solid #eef2f7; border-radius: 10px; padding: 12px 14px; }
    .input input, .input select { border: none; background: transparent; outline: none; width:100%; font-size: 15px; color:#111827; }
    .btn-primary { width:100%; background:#2563eb; color:#fff; border:none; padding:12px 16px; border-radius:10px; font-weight:600; font-size:15px; cursor:pointer; }
    .btn-primary:active{ transform: translateY(1px); }
    .form-row { display:flex; gap:12px; }
    @media (max-width:520px){ .form-row{ flex-direction:column; } }
</style>

<div class="payment-wrapper">
    <div class="payment-card">
        <h1>Confirm Direct Debit Payment</h1>

        <form method="POST" action="{{ route('debitcard.confirm') }}">
            @csrf

            <div class="field">
                <label>Reference</label>
                <div class="input"><div style="flex:1; color:#111827">{{ $reference ?? '' }}</div></div>
                <input type="hidden" id="reference" name="reference" value="{{ $reference ?? '' }}" />
            </div>

            <div class="form-row">
                <div class="field" style="flex:1">
                    <label for="date">Date</label>
                    <div class="input"><input id="date" name="date" type="date" required /></div>
                </div>
                <div class="field" style="flex:1">
                    <label for="amount">Amount</label>
                    <div class="input"><input id="amount" name="amount" type="number" step="0.01" placeholder="0.00" required /></div>
                </div>
            </div>

            <div class="field">
                <label for="type">Type</label>
                <div class="input">
                    <select id="type" name="type">
                        <option value="RCUR">RCUR</option>
                        <option value="FNAL">FNAL</option>
                    </select>
                </div>
            </div>

            <div style="margin-top:18px">
                <button type="submit" class="btn-primary">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>

@endsection

