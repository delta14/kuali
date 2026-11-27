@extends('layouts.guest')

@section('title', 'Restablecer contraseña')

@section('content')
    <h1 class="auth-heading">Crea una nueva contraseña</h1>
    <p class="auth-subheading">
        Elige una contraseña nueva para tu cuenta.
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

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="auth-field">
            <label for="email" class="auth-label">Correo electrónico</label>
            <input id="email"
                   type="email"
                   name="email"
                   class="auth-input"
                   placeholder="Correo electrónico"
                   value="{{ old('email', $request->email) }}"
                   autocomplete="username"
                   required
                   autofocus>
        </div>

        <div class="auth-field">
            <label for="password" class="auth-label">Nueva contraseña</label>
            <input id="password"
                   type="password"
                   name="password"
                   class="auth-input"
                   placeholder="Nueva contraseña"
                   autocomplete="new-password"
                   required>
        </div>

        <div class="auth-field">
            <label for="password_confirmation" class="auth-label">Confirmar contraseña</label>
            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   class="auth-input"
                   placeholder="Confirmar contraseña"
                   autocomplete="new-password"
                   required>
        </div>

        <button type="submit" class="auth-primary-btn">
            Restablecer contraseña
        </button>
    </form>
@endsection
