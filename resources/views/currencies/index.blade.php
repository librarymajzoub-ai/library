@extends('layouts.app')

@section('content')
<div class="currency-page">
    <div class="background-image"></div>
    <div class="overlay"></div>

    <div class="container py-5 position-relative page-wrap" style="max-width: 1180px;">
        @php
            $usd = $currencies->firstWhere('name', 'USD');
            $lbp = $currencies->firstWhere('name', 'LBP');
        @endphp

        <div class="page-shell">
            <header class="currency-header">
                <div>
                    <div class="currency-kicker">Finance Control</div>
                    <h1 class="currency-title">Currency Workspace</h1>
                    <p class="currency-copy mb-0">Create currencies, maintain conversion rates, and keep invoice pricing aligned from one control surface.</p>
                    <div class="currency-header-badge">
                        Market anchor
                        <strong>{{ $usd ? number_format($usd->rate_to_lbp, 3) . ' LBP' : 'USD Missing' }}</strong>
                    </div>
                </div>

                <div class="currency-toolbar">
                    <a href="{{ route('dashboard') }}" class="currency-action-btn currency-action-btn-soft">Back to Dashboard</a>
                    <form action="{{ route('currencies.seed-defaults') }}" method="POST">
                        @csrf
                        <button type="submit" class="currency-action-btn currency-action-btn-outline">Restore USD + LBP</button>
                    </form>
                </div>
            </header>

            @if(session('success'))
                <div class="alert alert-success currency-alert mb-0">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger currency-alert mb-0">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="currency-stats">
                <article class="currency-stat-card">
                    <span class="currency-stat-label">Configured</span>
                    <strong class="currency-stat-value">{{ $currencies->count() }}</strong>
                    <span class="currency-stat-meta">currencies ready for operations</span>
                </article>
                <article class="currency-stat-card">
                    <span class="currency-stat-label">USD To LBP</span>
                    <strong class="currency-stat-value">{{ $usd ? number_format($usd->rate_to_lbp, 3) : 'Missing' }}</strong>
                    <span class="currency-stat-meta">primary invoice conversion rate</span>
                </article>
                <article class="currency-stat-card">
                    <span class="currency-stat-label">Base Currency</span>
                    <strong class="currency-stat-value">{{ $lbp ? 'LBP Ready' : 'LBP Missing' }}</strong>
                    <span class="currency-stat-meta">local settlement reference</span>
                </article>
            </section>

            <section class="currency-grid">
                <article class="currency-panel-card currency-panel-card--hero">
                    <div class="currency-panel-head">
                        <div>
                            <div class="currency-section-kicker">Create</div>
                            <h2 class="currency-panel-title">Add A New Currency</h2>
                            <p class="currency-panel-caption mb-0">Keep the registry clean, short, and consistent so the rest of the system can rely on it.</p>
                        </div>
                        <span class="currency-badge">Quick Setup</span>
                    </div>

                    <p class="currency-panel-copy">Add a currency once, then manage its value directly from the live rate cards without leaving this page.</p>

                    <form action="{{ route('currencies.store') }}" method="POST" class="currency-create-form">
                        @csrf

                        <div class="currency-form-grid">
                            <div class="currency-form-field">
                                <label for="name" class="currency-field-label">Currency Code</label>
                                <input type="text" name="name" id="name" class="currency-form-control" maxlength="10" value="{{ old('name') }}" placeholder="USD" required>
                            </div>

                            <div class="currency-form-field">
                                <label for="rate_to_lbp" class="currency-field-label">Rate To LBP</label>
                                <input type="number" step="0.001" min="0" name="rate_to_lbp" id="rate_to_lbp" class="currency-form-control" value="{{ old('rate_to_lbp') }}" placeholder="90000" required>
                            </div>
                        </div>

                        <div class="currency-form-actions">
                            <button type="submit" class="currency-action-btn currency-action-btn-primary">Create Currency</button>
                            <span class="currency-rate-help">Use short codes like `USD`, `LBP`, or `EUR` for cleaner invoice selection.</span>
                        </div>

                        <div class="currency-form-note">
                            <span class="currency-mini-chip">Use uppercase codes</span>
                            <span class="currency-mini-chip">Set exact live rates</span>
                            <span class="currency-mini-chip">Avoid duplicate names</span>
                        </div>
                    </form>
                </article>

                <article class="currency-panel-card">
                    <div class="currency-panel-head">
                        <div>
                            <div class="currency-section-kicker">Overview</div>
                            <h2 class="currency-panel-title">Exchange Health</h2>
                            <p class="currency-panel-caption mb-0">A quick operational snapshot so you can tell whether the module is ready for invoicing.</p>
                        </div>
                        <span class="currency-chip">{{ $currencies->count() }} active</span>
                    </div>

                    <div class="currency-rate-display">
                        <div class="currency-rate-label">System Focus</div>
                        <div class="currency-rate-number">{{ $usd ? $usd->name : 'USD' }}</div>
                        <div class="currency-rate-help">
                            {{ $usd ? number_format($usd->rate_to_lbp, 3) . ' LBP per 1 USD' : 'Add or restore USD to stabilize invoice calculations.' }}
                        </div>
                    </div>

                    <p class="currency-panel-copy mb-0">This module feeds pricing and invoice conversion. Keep `USD` and `LBP` available to avoid broken assumptions in sales workflows.</p>
                </article>
            </section>

            <section class="currency-management-banner">
                <div>
                    <strong>Live rates are now your working control panel</strong>
                    <span>Update directly from the cards below for speed, or open the focused edit page when you want a single precise change.</span>
                </div>
                <span class="currency-badge">{{ $currencies->count() }} tracked</span>
            </section>

            <section class="currency-panel-card">
                <div class="currency-panel-head">
                    <div>
                        <div class="currency-section-kicker">Manage</div>
                        <h2 class="currency-panel-title">Live Rate Cards</h2>
                        <p class="currency-panel-caption mb-0">Each card shows the active value and gives you a one-step rate update path.</p>
                    </div>
                    <span class="currency-badge">{{ $currencies->count() }} item{{ $currencies->count() === 1 ? '' : 's' }}</span>
                </div>

                @if($currencies->isEmpty())
                    <div class="currency-empty-state currency-empty-state--center">
                        <h6 class="mb-2">No currencies configured yet.</h6>
                        <p class="mb-0">Create one above or restore the default USD and LBP records to start immediately.</p>
                    </div>
                @else
                    <div class="currency-card-grid">
                        @foreach($currencies as $currency)
                            <article class="currency-rate-card {{ $currency->name === 'USD' ? 'currency-rate-card--priority' : ($currency->name === 'LBP' ? 'currency-rate-card--base' : '') }}">
                                <div class="currency-rate-topline">
                                    <div>
                                        <div class="currency-rate-code">{{ $currency->name }}</div>
                                        <div class="currency-rate-context">
                                            @if($currency->name === 'USD')
                                                Primary invoice conversion currency
                                            @elseif($currency->name === 'LBP')
                                                Local base settlement currency
                                            @else
                                                Additional configured currency
                                            @endif
                                        </div>
                                        <div class="currency-rate-flag">
                                            {{ $currency->name === 'USD' ? 'Invoice Priority' : ($currency->name === 'LBP' ? 'Base Currency' : 'Custom Currency') }}
                                        </div>
                                    </div>
                                    <span class="currency-chip {{ $currency->name === 'USD' ? 'currency-chip--priority' : ($currency->name === 'LBP' ? 'currency-chip--base' : '') }}">
                                        {{ $currency->name === 'USD' ? 'Priority' : ($currency->name === 'LBP' ? 'Base' : 'Saved') }}
                                    </span>
                                </div>

                                <div class="currency-rate-display">
                                    <div class="currency-rate-label">Current Rate</div>
                                    <div class="currency-rate-number">{{ number_format($currency->rate_to_lbp, 3) }}</div>
                                    <div class="currency-rate-help">LBP per 1 {{ $currency->name }}</div>
                                </div>

                                <form action="{{ route('currencies.update', $currency->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <label for="quick_rate_{{ $currency->id }}" class="currency-field-label">Quick Update</label>
                                    <div class="currency-inline-edit">
                                        <input type="number" step="0.001" min="0" name="rate_to_lbp" id="quick_rate_{{ $currency->id }}" class="currency-form-control" value="{{ $currency->rate_to_lbp }}" required>
                                        <button type="submit" class="currency-action-btn currency-action-btn-primary">Save</button>
                                    </div>
                                </form>

                                <a href="{{ route('currencies.edit', $currency->id) }}" class="currency-detail-link crud-icon-action" title="Edit" aria-label="Edit">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i><span class="visually-hidden">Edit</span>
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
