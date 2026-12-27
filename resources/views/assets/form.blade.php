@extends('layout')

@section('title', $asset->exists ? 'Edit asset' : 'Add asset')
@section('main-class', 'page narrow')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $asset->exists ? 'Edit asset' : 'Add asset' }}</h1>
            @if ($asset->exists)
                <p class="muted">{{ $asset->name }} {{ $asset->expiryText() }}</p>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <p class="flash flash-error" role="alert"><x-icon name="alert"/> <span>Nothing was saved. Fix the marked fields and try again.</span></p>
    @endif

    <form class="panel sections" method="post" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" data-asset-form>
        @csrf
        @if ($asset->exists)
            @method('put')
        @endif

        <section>
            <h2>Asset</h2>
            <div class="fields">
                <fieldset class="type-cards">
                    <legend>Type</legend>
                    @foreach (App\Enums\AssetType::cases() as $option)
                        <label>
                            <input type="radio" name="type" value="{{ $option->value }}" @checked(old('type', $asset->type->value) === $option->value) required>
                            <span class="type-card">
                                <x-icon :name="$option->value"/>
                                <strong>{{ $option->label() }}</strong>
                                <span class="hint">{{ $option->description() }}</span>
                            </span>
                        </label>
                    @endforeach
                    @include('partials.error', ['field' => 'type'])
                </fieldset>
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name', $asset->name) }}" maxlength="255" required>
                    @include('partials.error', ['field' => 'name'])
                </div>
                <div class="row">
                    <div class="field grow">
                        <label for="hostname">Hostname <span class="hint" data-hide-for="ssl">(optional)</span></label>
                        <input id="hostname" name="hostname" value="{{ old('hostname', $asset->hostname) }}" maxlength="253" placeholder="www.example.com" autocapitalize="none" spellcheck="false" data-required-for="ssl">
                        @include('partials.error', ['field' => 'hostname'])
                    </div>
                    <div class="field short" data-only-for="ssl">
                        <label for="port">Port</label>
                        <input id="port" name="port" type="number" min="1" max="65535" value="{{ old('port', $asset->port ?? 443) }}">
                        @include('partials.error', ['field' => 'port'])
                    </div>
                </div>
                <p class="hint" data-only-for="ssl">"Check now" and the daily check read the expiry date from the certificate.</p>
                <div class="field" data-only-for="domain subscription">
                    <label for="expires_on">Expiry date</label>
                    <input id="expires_on" name="expires_on" type="date" min="2000-01-01" max="2099-12-31" value="{{ old('expires_on', $asset->expires_at?->toDateString()) }}" data-required-for="domain subscription">
                    @include('partials.error', ['field' => 'expires_on'])
                </div>
            </div>
        </section>

        <section>
            <h2>Renewal <span class="hint">(optional)</span></h2>
            <div class="fields">
                <div class="field">
                    <label for="vendor">Vendor</label>
                    <input id="vendor" name="vendor" value="{{ old('vendor', $asset->vendor) }}" maxlength="255">
                    @include('partials.error', ['field' => 'vendor'])
                </div>
                <div class="row">
                    <div class="field grow">
                        <label for="renewal_cost">Cost</label>
                        <input id="renewal_cost" name="renewal_cost" type="number" min="0" max="9999999999.99" step="0.01" value="{{ old('renewal_cost', $asset->renewal_cost) }}">
                        @include('partials.error', ['field' => 'renewal_cost'])
                    </div>
                    <div class="field short">
                        <label for="currency">Currency</label>
                        <input id="currency" name="currency" value="{{ old('currency', $asset->currency) }}" maxlength="3" placeholder="USD" list="currencies" autocapitalize="characters">
                        <datalist id="currencies">
                            <option value="USD"><option value="EUR"><option value="GBP"><option value="IDR"><option value="SGD"><option value="AUD">
                        </datalist>
                        @include('partials.error', ['field' => 'currency'])
                    </div>
                </div>
                <div class="field">
                    <label for="renewal_cycle">Cycle</label>
                    <select id="renewal_cycle" name="renewal_cycle">
                        <option value="">Not set</option>
                        @foreach (App\Enums\RenewalCycle::cases() as $option)
                            <option value="{{ $option->value }}" @selected(old('renewal_cycle', $asset->renewal_cycle?->value) === $option->value)>{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    @include('partials.error', ['field' => 'renewal_cycle'])
                </div>
            </div>
        </section>

        <section>
            <h2>Tracking</h2>
            <div class="fields">
                <label class="switch">
                    <input type="hidden" name="is_active" value="0">
                    <input name="is_active" type="checkbox" value="1" @checked(old('is_active', $asset->is_active))>
                    <span><strong>Active</strong> <span class="hint">Inactive assets are not checked, counted or included in reminders.</span></span>
                </label>
                <div class="field">
                    <label for="notes">Notes <span class="hint">(optional)</span></label>
                    <textarea id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $asset->notes) }}</textarea>
                    @include('partials.error', ['field' => 'notes'])
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a class="button" href="{{ route('assets.index') }}">Cancel</a>
            <button class="button primary" type="submit">Save asset</button>
        </div>
    </form>
@endsection
