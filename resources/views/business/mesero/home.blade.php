@extends('layouts.mesero')

@section('title', 'Inicio')

@section('content')
<div class="ms-home">
    <header class="ms-home-header">
        <div class="ms-home-header-text">
            <p class="ms-home-eyebrow">Hola,</p>
            <h1 class="ms-home-name">{{ explode(' ', $mesero->name)[0] }}</h1>
            <p class="ms-home-business"><i class="ri-store-2-line"></i> {{ $business->name }}</p>
        </div>
        <div class="ms-avatar">{{ strtoupper(mb_substr($mesero->name, 0, 1)) }}</div>
    </header>

    <a href="{{ route('mesero.order.create') }}" class="ms-cta-card">
        <div class="ms-cta-icon"><i class="ri-add-circle-line"></i></div>
        <div class="ms-cta-text">
            <strong>Nuevo pedido</strong>
            <span>Levanta un pedido para mesa o mostrador</span>
        </div>
        <i class="ri-arrow-right-s-line ms-cta-arrow"></i>
    </a>

    <a href="{{ route('mesero.orders') }}" class="ms-stat-card">
        <div class="ms-stat-icon"><i class="ri-timer-flash-line"></i></div>
        <div class="ms-stat-text">
            <strong>{{ $pendingCount }}</strong>
            <span>{{ $pendingCount === 1 ? 'pedido pendiente tuyo' : 'pedidos pendientes tuyos' }}</span>
        </div>
        <i class="ri-arrow-right-s-line ms-stat-arrow"></i>
    </a>

    <a href="{{ route('mesero.orders') }}" class="ms-stat-card">
        <div class="ms-stat-icon ms-stat-icon--orange"><i class="ri-receipt-line"></i></div>
        <div class="ms-stat-text">
            <strong>Mis pedidos</strong>
            <span>Ver el historial de lo que has levantado</span>
        </div>
        <i class="ri-arrow-right-s-line ms-stat-arrow"></i>
    </a>
</div>
@endsection
