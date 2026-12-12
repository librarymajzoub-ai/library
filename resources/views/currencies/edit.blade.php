@extends('layouts.app')

@section('content')
<div class="currency-page">
    <div class="background-image"></div>
    <div class="overlay"></div>

    <div class="container py-5 position-relative page-wrap" style="max-width: 980px;">
        <div class="currency-edit-shell">
            <header class="currency-header currency-edit-header">
                <div>
                    <div class="currency-edit-kicker">Focused Edit</div>
                    <h1 class="currency-edit-title">Edit {{ $currency->name }}</h1>
                    <p class="currency-edit-copy mb-0">Tune the conversion rate for this currency and keep pricing behavior predictable across invoices.</p>
                    <div class="currency-header-badge">
                        Selected currency
                        <strong>{{ $currency->name }}</strong>
                    </div>
                </div>

                <div class="currency-toolbar">
                    <a href="{{ route('currencies.index') }}" class="currency-edit-back">Back to Currency Workspace</a>
                </div>
            </header>

            <section class="currency-edit-layout">
                <article class="currency-edit-card">
                    <div class="currency-edit-summary">
                        <div class="currency-edit-label">Current Value</div>
                        <strong class="currency-edit-summary-number">{{ number_format($currency->rate_to_lbp, 3) }}</strong>
                        <div class="currency-edit-summary-meta">LBP per 1 {{ $currency->name }}</div>
                    </div>

                    <div class="currency-edit-insight">
                        <div class="currency-edit-insight-card">
                            <strong>Focused update</strong>
                            <span>Use this screen when you want one deliberate change without touching the other live rate cards.</span>
                        </div>
                        <div class="currency-edit-insight-card">
                            <strong>Operational reminder</strong>
                            <span>Big rate changes will immediately affect invoice calculations that rely on this currency.</span>
                        </div>
                    </div>
                </article>

                <article class="currency-edit-card">
                    <div class="currency-panel-head">
                        <div>
                            <div class="currency-section-kicker">Update</div>
                            <h2 class="currency-panel-title">Adjust Exchange Rate</h2>
                            <p class="currency-panel-caption mb-0">Set the amount of Lebanese pounds represented by one unit of {{ $currency->name }}.</p>
                        </div>
                        <span class="currency-chip">{{ $currency->name }}</span>
                    </div>

                    <form action="{{ route('currencies.update', $currency->id) }}" method="POST" class="currency-edit-form">
                        @csrf
                        @method('PUT')

                        <div class="currency-form-field">
                            <label for="rate_to_lbp" class="currency-edit-label">Rate To LBP <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                step="0.001"
                                min="0"
                                name="rate_to_lbp"
                                id="rate_to_lbp"
                                class="currency-edit-input @error('rate_to_lbp') is-invalid @enderror"
                                value="{{ old('rate_to_lbp', $currency->rate_to_lbp) }}"
                                placeholder="Enter rate to LBP"
                                required
                            >
                            @error('rate_to_lbp')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                        </div>

                        <button type="submit" class="currency-edit-btn w-100">Update Rate</button>
                    </form>
                </article>
            </section>
        </div>
    </div>
</div>
@endsection
