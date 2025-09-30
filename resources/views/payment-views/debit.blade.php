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
    .input .eye { width:28px; height:28px; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; color:#9ca3af; }
    .btn-primary { width:100%; background:#2563eb; color:#fff; border:none; padding:12px 16px; border-radius:10px; font-weight:600; font-size:15px; cursor:pointer; }
    .btn-primary:active{ transform: translateY(1px); }
    .form-row { display:flex; gap:12px; }
    @media (max-width:520px){ .form-row{ flex-direction:column; } }
</style>

<div class="payment-wrapper">
    <div class="payment-card">
        <h1>Debtor</h1>

        <form method="POST" action="{{ route('debitcard.authenticate') }}">
            @csrf

            <div class="field">
                <label for="iban">IBAN <span style="color:#ef4444">*</span></label>
                <div class="input">
                    <input id="iban" name="iban" type="text" placeholder="PT00 0000 0000 0000 0000 0000" required />
                </div>
            </div>

            <div class="field">
                <label for="name">Name <span style="color:#ef4444">*</span></label>
                <div class="input">
                    <input id="name" name="name" type="text" placeholder="Full name" required />
                </div>
            </div>

            <div class="form-row">
                <div class="field" style="flex:1">
                    <label for="bic">BIC <span style="color:#ef4444">*</span></label>
                    <div class="input">
                        <input id="bic" name="bic" type="text" placeholder="BIC" required />
                    </div>
                </div>
                <div class="field" style="flex:1">
                    <label for="email">Email <span style="color:#ef4444">*</span></label>
                    <div class="input">
                        <input id="email" name="email" type="email" placeholder="you@example.com" required />
                    </div>
                </div>
            </div>

            <div class="section-title">Address</div>
            <div class="field">
                <label for="street">Street</label>
                <div class="input">
                    <input id="street" name="street" type="text" placeholder="Street and number" />
                </div>
            </div>

            <div class="form-row">
                <div class="field" style="flex:1">
                    <label for="zipCode">Zip Code</label>
                    <div class="input"><input id="zipCode" name="zipCode" type="text" placeholder="1234-567" /></div>
                </div>
                <div class="field" style="flex:1">
                    <label for="locality">Locality</label>
                    <div class="input"><input id="locality" name="locality" type="text" placeholder="City" /></div>
                </div>
            </div>

            <div class="field">
                <label for="country">Country</label>
                <div class="input"><input id="country" name="country" type="text" placeholder="PT" /></div>
            </div>

            <div class="section-title">Payment</div>

            <div class="form-row">
                <div class="field" style="flex:1">
                    <label for="date">Date</label>
                    <div class="input"><input id="date" name="date" type="date" /></div>
                </div>
                <div class="field" style="flex:1">
                    <label for="amount">Amount</label>
                    <div class="input"><input id="amount" name="amount" type="number" step="0.01" placeholder="0.00" required /></div>
                </div>
            </div>

            <div class="form-row">
                <div class="field" style="flex:1">
                    <label for="periodicity">Periodicity</label>
                    <div class="input">
                        <select id="periodicity" name="periodicity">
                            <option value="Mensal">Mensal</option>
                            <option value="Semanal">Semanal</option>
                            <option value="Quinzenal">Quinzenal</option>
                            <option value="Trimestral">Trimestral</option>
                            <option value="Semestral">Semestral</option>
                            <option value="Anual">Anual</option>
                        </select>
                    </div>
                </div>
                <div class="field" style="flex:1">
                    <label for="limitDate">Limit Date</label>
                    <div class="input"><input id="limitDate" name="limitDate" type="date" required /></div>
                </div>
            </div>

            <div class="field">
                <label for="type">Type</label>
                <div class="input">
                    <select id="type" name="type">
                        <option value="OOFF">OOFF</option>
                        <option value="RCUR">RCUR</option>
                    </select>
                </div>
            </div>

            <div style="margin-top:18px">
                <button type="submit" class="btn-primary">Submit Payment</button>
            </div>
        </form>
    </div>
</div>

@endsection
