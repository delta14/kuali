@extends('layouts.guest')

@section('title', 'Confirmar contraseña')

@section('content')
    <h1 class="auth-heading">Confirma tu contraseña</h1>
    <p class="auth-subheading">
        Esta es un área segura. Confirma tu contraseña antes de continuar.
    </p>

    @if ($errors->any())
        <div class="auth-errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="auth-field">
            <label for="password" class="auth-label">Contraseña</label>
            <input id="password"
                   type="password"
                   name="password"
                   class="auth-input"
                   placeholder="Contraseña"
                   autocomplete="current-password"
                   required
                   autofocus>
        </div>

        <button type="submit" class="auth-primary-btn">
            Confirmar
        </button>
    </form>
@endsection
