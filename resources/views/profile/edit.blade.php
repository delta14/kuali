@extends('layouts.app')

@section('title', 'Mi Cuenta')

@section('content')
    <div class="k-main-inner k-premium-container">
        <header class="k-premium-header" style="border-bottom: none; margin-bottom: 0;">
            <div class="k-premium-title-wrap">
                <h1 style="font-size: 2rem;">Mi Cuenta</h1>
                <p class="k-premium-subtitle">
                    Administra tu información personal, tu contraseña y la seguridad de tu cuenta.
                </p>
            </div>
        </header>

        <div style="max-width: 640px; display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="k-premium-card">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="k-premium-card">
                @include('profile.partials.update-password-form')
            </div>

            <div class="k-premium-card">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
@endsection
