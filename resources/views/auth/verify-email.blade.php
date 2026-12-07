@extends('layouts.guest')

@section('title', 'Verifica tu correo')

@section('content')
    <h1 class="auth-heading">Verifica tu correo</h1>
    <p class="auth-subheading">
        ¡Gracias por registrarte! Antes de empezar, confirma tu correo dando clic en el enlace que te enviamos.
        Si no te llegó, con gusto te enviamos otro.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="auth-status">
            Te enviamos un nuevo enlace de verificación al correo que registraste.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="auth-primary-btn">
            Reenviar enlace de verificación
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="auth-link-btn">
            Cerrar sesión
        </button>
    </form>
@endsection
