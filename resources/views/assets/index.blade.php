@extends('layout')

@section('title', 'Assets')

@php($filtered = $search !== '' || $type || $status || $active !== null)

@section('content')
    <div class="page-head">
        <div>
            <h1>Assets</h1>
            <p class="muted">{{ $assets->total() }} {{ Str::plural('asset', $assets->total()) }}{{ $filtered ? ' found' : '' }}</p>
        </div>
        <a class="button primary" href="{{ route('assets.create') }}"><x-icon name="plus"/> Add asset</a>
    </div>

    <form class="filters" method="get" action="{{ route('assets.index') }}" data-filters>
        <fieldset class="segments">
            <legend class="sr-only">Type</legend>
            @foreach (['' => 'All', 'ssl' => 'SSL', 'domain' => 'Domains', 'subscription' => 'Subscriptions'] as $value => $label)
                <label>
                    <input type="radio" name="type" value="{{ $value }}" @checked((string) $type === $value)>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>
        <div class="search">
            <x-icon name="search"/>
            <input name="q" type="search" value="{{ $search }}" maxlength="255" placeholder="Search assets" aria-label="Search name, hostname, vendor and notes">
        </div>
        <select name="status" aria-label="Expiry status">
            <option value="">Any status</option>
            @foreach (App\Enums\ExpiryStatus::cases() as $option)
                <option value="{{ $option->value }}" @selected($status === $option->value)>{{ $option->label() }}</option>
            @endforeach
            <option value="check_failed" @selected($status === 'check_failed')>Check failed</option>
        </select>
        <select name="active" aria-label="Active or inactive">
            <option value="">Active or not</option>
            <option value="1" @selected($active === '1')>Active only</option>
            <option value="0" @selected($active === '0')>Inactive only</option>
        </select>
        <button class="button" type="submit">Search</button>
        @if ($filtered)
            <a href="{{ route('assets.index') }}">Clear</a>
        @endif
    </form>

    @if ($assets->isEmpty())
        <div class="panel empty">
            <span class="type-icon"><x-icon name="search"/></span>
            <h2>No assets found</h2>
            @if ($filtered)
                <p class="muted">Try another search, or clear the filters.</p>
                <a class="button" href="{{ route('assets.index') }}">Clear filters</a>
            @else
                <p class="muted">Add a certificate, domain or subscription to start tracking it.</p>
            @endif
        </div>
    @else
        <section class="panel flush" aria-label="Asset list">
            @include('partials.asset-table', ['showDelete' => true])
        </section>
        {{ $assets->links() }}
    @endif

    <dialog class="dialog" data-confirm-dialog aria-labelledby="confirm-title">
        <span class="type-icon tone-expired"><x-icon name="trash"/></span>
        <h2 id="confirm-title">Delete this asset?</h2>
        <p><strong data-confirm-name></strong> and its reminder history will be removed. This cannot be undone.</p>
        <form method="dialog">
            <button class="button" value="cancel" autofocus>Keep it</button>
            <button class="button danger-solid" value="delete">Delete asset</button>
        </form>
    </dialog>
@endsection
