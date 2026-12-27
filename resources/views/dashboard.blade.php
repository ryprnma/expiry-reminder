@extends('layout')

@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <div>
            <h1>Dashboard</h1>
            <p class="muted">{{ today()->format('l, j F Y') }}</p>
        </div>
        <a class="button primary" href="{{ route('assets.create') }}"><x-icon name="plus"/> Add asset</a>
    </div>

    <ul class="counts">
        @foreach ([
            ['expired', 'expired', $expiredCount, 'Expired'],
            ['expiring_soon', 'clock', $soonCount, 'Within 30 days'],
            ['safe', 'check', $safeCount, 'Safe'],
            ['check_failed', 'alert', $failedCount, 'Check failed'],
        ] as [$status, $icon, $count, $label])
            <li>
                <a class="count tone-{{ $status }} @if ($count === 0) zero @endif" href="{{ route('assets.index', ['status' => $status, 'active' => 1]) }}">
                    <span class="count-icon"><x-icon :name="$icon"/></span>
                    <strong>{{ $count }}</strong>
                    <span>{{ $label }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($noDateCount > 0)
        <p class="flash flash-info">
            <x-icon name="clock"/>
            <span><a href="{{ route('assets.index', ['status' => 'no_date', 'active' => 1]) }}">{{ $noDateCount }} {{ Str::plural('asset', $noDateCount) }}</a> without an expiry date yet.</span>
        </p>
    @endif

    @if ($assets->isEmpty())
        <div class="panel empty">
            <span class="type-icon"><x-icon name="list"/></span>
            <h2>There are no active assets yet.</h2>
            <p class="muted">Add a certificate, domain or subscription to start tracking it.</p>
            <a class="button primary" href="{{ route('assets.create') }}"><x-icon name="plus"/> Add your first asset</a>
        </div>
    @else
        <div class="overview">
            @include('partials.timeline')

            <section class="panel costs" aria-labelledby="costs-title">
                <h2 id="costs-title">Renewals due in 30 days</h2>
                @if ($costs->isEmpty())
                    <p class="muted">No renewal costs due.</p>
                @else
                    <ul>
                        @foreach ($costs as $currency => $total)
                            <li>{{ App\Support\Money::format($currency, $total) }}</li>
                        @endforeach
                    </ul>
                    <p class="muted">{{ $renewalCount }} {{ Str::plural('renewal', $renewalCount) }} with a known cost</p>
                @endif
            </section>
        </div>

        <section class="panel flush" aria-labelledby="list-title">
            <div class="panel-head">
                <h2 id="list-title">Next to expire</h2>
                <a href="{{ route('assets.index') }}">All assets</a>
            </div>
            @include('partials.asset-table')
        </section>
        {{ $assets->links() }}
    @endif
@endsection
