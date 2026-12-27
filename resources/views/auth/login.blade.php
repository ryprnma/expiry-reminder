@extends('layout')

@section('title', 'Log in')
@section('main-class', 'login')

@section('content')
    <div class="login-brand">
        <p class="brand">
            <img src="{{ asset('favicon.svg') }}" alt="" width="32" height="32">
            <span>{{ config('app.name') }}</span>
        </p>
        <p class="login-line">Renew it before anyone notices.</p>
        <ul class="login-types">
            @foreach (App\Enums\AssetType::cases() as $type)
                <li><x-icon :name="$type->value"/> {{ ['ssl' => 'SSL certificates', 'domain' => 'Domains', 'subscription' => 'Subscriptions'][$type->value] }}</li>
            @endforeach
        </ul>
    </div>

    <form class="login-form" method="post" action="{{ route('login.store') }}">
        @csrf
        <h1>Log in</h1>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            @include('partials.error', ['field' => 'email'])
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @include('partials.error', ['field' => 'password'])
        </div>
        <button class="button primary" type="submit">Log in</button>
    </form>
@endsection
