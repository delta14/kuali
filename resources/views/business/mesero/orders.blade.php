@extends('layouts.mesero')

@section('title', 'Mis pedidos')

@section('content')
<div class="ms-list-screen">
    <header class="ms-order-header">
        <a href="{{ route('mesero.home') }}" class="ms-icon-btn"><i class="ri-arrow-left-line"></i></a>
        <h1>Mis pedidos</h1>
        <span class="ms-header-spacer"></span>
    </header>

    <div class="ms-order-list" id="msOrderList">
        @forelse ($orders as $order)
            <div class="ms-order-card"
                data-placed-at="{{ optional($order->placed_at)->toIso8601String() }}"
                data-status="{{ $order->status }}">
                <div class="ms-order-card-top">
                    <span class="ms-status-pill ms-status-pill--{{ $order->status }}">
                        {{ $order->status_label ?: ucfirst($order->status) }}
                    </span>
                    <span class="ms-late-flag">⚠ Atrasado</span>
                </div>
                <div class="ms-order-card-title">
                    {{ $order->customer_name ?: ($order->table_name ?: 'Mostrador') }}
                </div>
                <div class="ms-order-card-meta">
                    <span>#{{ $order->order_number }}</span>
                    <span>·</span>
                    <span class="ms-order-card-time">{{ optional($order->placed_at)->diffForHumans() }}</span>
                    <span class="ms-order-card-total">${{ number_format($order->total, 2) }}</span>
                </div>
            </div>
        @empty
            <div class="ms-empty-catalog">
                <i class="ri-receipt-line"></i>
                <p>Aún no has levantado pedidos.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
    <script>
        (function () {
            function timeAgoEs(date) {
                var diffSeconds = Math.floor((Date.now() - date.getTime()) / 1000);
                if (diffSeconds < 45) return 'hace un momento';

                var diffMinutes = Math.floor(diffSeconds / 60);
                if (diffMinutes < 60) return 'hace ' + diffMinutes + (diffMinutes === 1 ? ' minuto' : ' minutos');

                var diffHours = Math.floor(diffMinutes / 60);
                if (diffHours < 24) return 'hace ' + diffHours + (diffHours === 1 ? ' hora' : ' horas');

                var diffDays = Math.floor(diffHours / 24);
                return 'hace ' + diffDays + (diffDays === 1 ? ' día' : ' días');
            }

            function updateCards() {
                var now = Date.now();
                document.querySelectorAll('#msOrderList [data-placed-at]').forEach(function (el) {
                    var placedAt = el.dataset.placedAt;
                    var status = el.dataset.status;

                    if (!placedAt) return;

                    var timeEl = el.querySelector('.ms-order-card-time');
                    if (timeEl) {
                        timeEl.textContent = timeAgoEs(new Date(placedAt));
                    }

                    if (status === 'completed' || status === 'cancelled') {
                        el.classList.remove('is-late');
                        return;
                    }

                    var diffMinutes = (now - new Date(placedAt).getTime()) / 60000;
                    el.classList.toggle('is-late', diffMinutes >= 10);
                });
            }

            updateCards();
            setInterval(updateCards, 30000);
        })();
    </script>
@endpush
