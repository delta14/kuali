@extends('layouts.guest')

@section('title', 'Recuperar acceso')

@section('content')
    <h1 class="auth-heading">¿Olvidaste tu contraseña?</h1>
    <p class="auth-subheading">
        Escribe tu correo y te enviaremos un enlace para crear una nueva contraseña.
    </p>

    @if (session('status'))
        <div class="auth-status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="auth-errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="auth-field">
            <label for="email" class="auth-label">Correo electrónico</label>
            <input id="email"
                   type="email"
                   name="email"
                   class="auth-input"
                   placeholder="Correo electrónico"
                   value="{{ old('email') }}"
                   autocomplete="username"
                   required
                   autofocus>
        </div>

        <button type="submit" class="auth-primary-btn">
            Enviar enlace de recuperación
        </button>
    </form>

    <p class="auth-bottom-text">
        <a href="{{ route('login') }}">Volver a iniciar sesión</a>
    </p>
@endsection
