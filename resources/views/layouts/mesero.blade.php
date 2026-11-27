<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ config('app.name', 'Kuali') }} · @yield('title', 'Mesero')</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="stylesheet" href="{{ asset('vendor/fonts/poppins.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/remixicon/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mesero.css') }}">
    <link rel="stylesheet" href="{{ asset('css/toast-notifications.css') }}">
    @stack('styles')
</head>
<body class="ms-body">
    <div class="ms-app">
        <main class="ms-main">
            @yield('content')
        </main>

        <nav class="ms-bottom-nav">
            <a href="{{ route('mesero.home') }}" class="ms-nav-item {{ request()->routeIs('mesero.home') ? 'is-active' : '' }}">
                <span class="ms-nav-icon"><i class="ri-home-5-line"></i></span>
                <span class="ms-nav-label">Inicio</span>
            </a>

            <a href="{{ route('mesero.order.create') }}" class="ms-nav-item {{ request()->routeIs('mesero.order.create') ? 'is-active' : '' }}">
                <span class="ms-nav-icon"><i class="ri-file-list-3-line"></i></span>
                <span class="ms-nav-label">Pedido</span>
            </a>

            <a href="{{ route('mesero.orders') }}" class="ms-nav-item {{ request()->routeIs('mesero.orders') ? 'is-active' : '' }}">
                <span class="ms-nav-icon"><i class="ri-bill-line"></i></span>
                <span class="ms-nav-label">Cuentas</span>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="ms-nav-logout-form">
                @csrf
                <button type="submit" class="ms-nav-item ms-nav-item-btn">
                    <span class="ms-nav-icon"><i class="ri-logout-box-r-line"></i></span>
                    <span class="ms-nav-label">Salir</span>
                </button>
            </form>
        </nav>
    </div>

    <div id="k-notification-container" class="k-notification-container"></div>

    @stack('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let lastSince = null;
            let lastLateCheckedAt = null;
            const checkIntervalMs = 15000; // 15 segundos
            const container = document.getElementById('k-notification-container');
            const checkUrl = "{{ route('orders.check-new') }}?mine=1";

            function playNotificationChime() {
                try {
                    const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

                    const osc1 = audioCtx.createOscillator();
                    const gain1 = audioCtx.createGain();
                    osc1.type = 'sine';
                    osc1.frequency.setValueAtTime(659.25, audioCtx.currentTime);
                    gain1.gain.setValueAtTime(0.08, audioCtx.currentTime);
                    gain1.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.6);
                    osc1.connect(gain1);
                    gain1.connect(audioCtx.destination);
                    osc1.start();
                    osc1.stop(audioCtx.currentTime + 0.6);

                    setTimeout(() => {
                        const osc2 = audioCtx.createOscillator();
                        const gain2 = audioCtx.createGain();
                        osc2.type = 'sine';
                        osc2.frequency.setValueAtTime(880, audioCtx.currentTime);
                        gain2.gain.setValueAtTime(0.12, audioCtx.currentTime);
                        gain2.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.8);
                        osc2.connect(gain2);
                        gain2.connect(audioCtx.destination);
                        osc2.start();
                        osc2.stop(audioCtx.currentTime + 0.8);
                    }, 150);
                } catch (e) {
                    console.warn('AudioContext blocked or not supported:', e);
                }
            }

            function showLateOrderToast(order) {
                if (!container) return;

                const toast = document.createElement('div');
                toast.className = 'k-toast k-toast--late';

                toast.innerHTML = `
                    <div class="k-toast-icon-wrap k-toast-icon-pulse">
                        <i class="ri-alarm-warning-line"></i>
                    </div>
                    <div class="k-toast-body">
                        <h4 class="k-toast-header">¡Pedido atrasado!</h4>
                        <p class="k-toast-desc">
                            <strong>${order.table_name}</strong> · ${order.customer_name}<br>
                            Lleva más de 10 min sin completarse · $${Number(order.total).toFixed(2)}
                        </p>
                        <a href="{{ route('mesero.orders') }}" class="k-toast-action">
                            <i class="ri-receipt-line"></i>
                            <span>Ver mis pedidos</span>
                        </a>
                    </div>
                    <button type="button" class="k-toast-close">
                        <i class="ri-close-line"></i>
                    </button>
                    <div class="k-toast-progress"></div>
                `;

                container.appendChild(toast);

                setTimeout(() => {
                    toast.classList.add('k-toast--visible');
                }, 50);

                playNotificationChime();

                toast.querySelector('.k-toast-close').addEventListener('click', () => dismissToast(toast));
                setTimeout(() => dismissToast(toast), 7500);

                function dismissToast(el) {
                    el.classList.remove('k-toast--visible');
                    setTimeout(() => el.remove(), 500);
                }
            }

            function showClosedTabToast(tab) {
                if (!container) return;

                const toast = document.createElement('div');
                toast.className = 'k-toast k-toast--closed';

                toast.innerHTML = `
                    <div class="k-toast-icon-wrap k-toast-icon-pulse">
                        <i class="ri-checkbox-circle-line"></i>
                    </div>
                    <div class="k-toast-body">
                        <h4 class="k-toast-header">¡Cuenta cerrada!</h4>
                        <p class="k-toast-desc">
                            <strong>${tab.customer_name}</strong><br>
                            Total: $${Number(tab.total).toFixed(2)}
                        </p>
                        <a href="{{ route('mesero.orders') }}" class="k-toast-action">
                            <i class="ri-receipt-line"></i>
                            <span>Ver mis pedidos</span>
                        </a>
                    </div>
                    <button type="button" class="k-toast-close">
                        <i class="ri-close-line"></i>
                    </button>
                    <div class="k-toast-progress"></div>
                `;

                container.appendChild(toast);

                setTimeout(() => {
                    toast.classList.add('k-toast--visible');
                }, 50);

                playNotificationChime();

                toast.querySelector('.k-toast-close').addEventListener('click', () => dismissToast(toast));
                setTimeout(() => dismissToast(toast), 7500);

                function dismissToast(el) {
                    el.classList.remove('k-toast--visible');
                    setTimeout(() => el.remove(), 500);
                }
            }

            // Sólo recargamos si estamos viendo "Mis pedidos"; nunca en la
            // pantalla de nuevo pedido, donde se perdería el carrito en curso.
            function refreshOrdersListIfVisible() {
                if (!document.getElementById('msOrderList')) return;
                setTimeout(() => window.location.reload(), 2500);
            }

            async function pollLateOrders() {
                try {
                    const params = new URLSearchParams();
                    if (lastSince) params.set('since', lastSince);
                    if (lastLateCheckedAt) params.set('late_checked_at', lastLateCheckedAt);
                    const url = params.toString() ? `${checkUrl}&${params.toString()}` : checkUrl;

                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    });

                    if (!response.ok) return;

                    const data = await response.json();
                    if (data && data.ok) {
                        if (lastSince === null) {
                            lastSince = data.since;
                            lastLateCheckedAt = data.late_checked_at;
                            return;
                        }

                        if (data.late_orders && data.late_orders.length > 0) {
                            data.late_orders.forEach(order => showLateOrderToast(order));
                        }

                        if (data.closed_tabs && data.closed_tabs.length > 0) {
                            data.closed_tabs.forEach(tab => showClosedTabToast(tab));
                            refreshOrdersListIfVisible();
                        }

                        lastSince = data.since;
                        lastLateCheckedAt = data.late_checked_at;
                    }
                } catch (error) {
                    console.error('Error polling late orders:', error);
                }
            }

            pollLateOrders();
            setInterval(pollLateOrders, checkIntervalMs);
        });
    </script>
</body>
</html>
