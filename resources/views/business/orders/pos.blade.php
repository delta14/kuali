{{-- resources/views/business/orders/pos.blade.php --}}
@extends('layouts.app')

@section('title', 'Tomar pedido en mostrador')

@section('content')
    {{-- CSS Scoped de Alta Fidelidad para POS (Toast/Shopify-style) --}}
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/pages/business-pos.css') }}">
    @endpush

    <div class="k-pos-container">
        {{-- Header Premium --}}
        <header class="k-pos-header-premium">
            <div class="k-pos-title-wrap">
                <h1>Caja Registradora POS</h1>
                <p class="k-pos-subtitle">
                    Toma y crea pedidos rápidos para mostrador o salón desde esta consola unificada.
                </p>
            </div>
            <div>
                <a href="{{ route('orders.index') }}" class="k-premium-btn-white" style="text-decoration:none; display:inline-flex; align-items:center; gap:0.4rem; padding:0.6rem 1.2rem; border-radius:99px; font-weight:600; font-size:0.82rem;">
                    <i class="ri-arrow-left-line"></i>
                    <span>Volver a Pedidos</span>
                </a>
            </div>
        </header>

        <div class="k-pos-layout-grid">
            {{-- COLUMNA IZQUIERDA: CATÁLOGO --}}
            <section class="k-pos-catalog-panel">
                {{-- Buscador Premium --}}
                <div class="k-pos-search-wrapper">
                    <input type="text" id="kPosSearch" class="k-pos-search-input" placeholder="Buscar por platillo, ingrediente o código...">
                    <i class="ri-search-2-line"></i>
                </div>

                {{-- Carrusel de Categorías --}}
                <div class="k-pos-categories-carousel">
                    @foreach ($categories as $cat)
                        @php
                            // Iconos dinámicos basados en el nombre
                            $catLower = strtolower($cat->name);
                            $catIcon = 'ri-restaurant-2-line'; // fallback
                            if (str_contains($catLower, 'bebida') || str_contains($catLower, 'toma') || str_contains($catLower, 'refresco') || str_contains($catLower, 'jugo')) {
                                $catIcon = 'ri-cup-line';
                            } elseif (str_contains($catLower, 'postre') || str_contains($catLower, 'dulce') || str_contains($catLower, 'pastel') || str_contains($catLower, 'helado')) {
                                $catIcon = 'ri-cake-3-line';
                            } elseif (str_contains($catLower, 'entrada') || str_contains($catLower, 'botana') || str_contains($catLower, 'snack')) {
                                $catIcon = 'ri-goblet-line';
                            } elseif (str_contains($catLower, 'comida') || str_contains($catLower, 'plato') || str_contains($catLower, 'fuerte') || str_contains($catLower, 'especial')) {
                                $catIcon = 'ri-restaurant-fill';
                            } elseif (str_contains($catLower, 'desayuno') || str_contains($catLower, 'huevo') || str_contains($catLower, 'pan')) {
                                $catIcon = 'ri-bread-line';
                            } elseif (str_contains($catLower, 'ensalada') || str_contains($catLower, 'bowl') || str_contains($catLower, 'verde')) {
                                $catIcon = 'ri-leaf-line';
                            }
                        @endphp
                        <button type="button" class="k-pos-cat-tab k-pos-cat-pill" data-cat-id="{{ $cat->id }}">
                            <i class="{{ $catIcon }}"></i>
                            <span>{{ $cat->name }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Grid de Platillos --}}
                <div id="kPosProducts" class="k-pos-products-layout">
                    @foreach ($categories as $cat)
                        @foreach ($cat->products as $product)
                            <article class="k-pos-dish-card k-pos-product-card" data-cat-id="{{ $cat->id }}"
                                data-product-id="{{ $product->id }}" data-name="{{ $product->name }}"
                                data-price="{{ $product->price }}">

                                {{-- Imagen del producto --}}
                                <div class="k-pos-dish-photo k-pos-product-thumb">
                                    @php
                                        // Icono placeholder dinámico basado en la categoría
                                        $catName = strtolower($cat->name);
                                        $phIcon = 'ri-restaurant-line';
                                        if (str_contains($catName, 'bebida')) {
                                            $phIcon = 'ri-cup-line';
                                        } elseif (str_contains($catName, 'postre')) {
                                            $phIcon = 'ri-cake-3-line';
                                        }
                                    @endphp
                                    @if ($product->image_path)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                            class="pos-img-loading" loading="lazy"
                                            onload="this.classList.remove('pos-img-loading')"
                                            onerror="this.classList.remove('pos-img-loading'); this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="k-pos-dish-placeholder k-pos-product-thumb-placeholder" style="display:none;">
                                            <i class="{{ $phIcon }}"></i>
                                        </div>
                                    @else
                                        <div class="k-pos-dish-placeholder k-pos-product-thumb-placeholder">
                                            <i class="{{ $phIcon }}"></i>
                                        </div>
                                    @endif
                                </div>

                                {{-- Datos Platillo --}}
                                <div class="k-pos-dish-info k-pos-product-main">
                                    <div class="k-pos-dish-title k-pos-product-name">{{ $product->name }}</div>
                                    @if ($product->description)
                                        <div class="k-pos-dish-description k-pos-product-desc">
                                            {{ \Illuminate\Support\Str::limit($product->description, 50) }}
                                        </div>
                                    @endif
                                </div>

                                <div class="k-pos-dish-footer k-pos-product-footer">
                                    <span class="k-pos-dish-price k-pos-product-price">
                                        ${{ number_format($product->price, 2) }}
                                    </span>
                                    <div class="k-pos-add-circle k-pos-product-add-btn">
                                        <i class="ri-add-line"></i>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    @endforeach

                    @if ($categories->sum(fn($c) => $c->products->count()) === 0)
                        <div class="k-pos-no-items k-pos-empty">
                            <i class="ri-restaurant-fill"></i>
                            <p>No tienes productos activos en tu menú de comercio.</p>
                            <a href="{{ route('products.index') }}" class="k-btn-primary" style="margin-top: 1rem; text-decoration: none; display: inline-flex;">
                                Crear mi Primer Platillo
                            </a>
                        </div>
                    @endif
                </div>
            </section>

            {{-- COLUMNA DERECHA: TICKET DIGITAL EN VIVO --}}
            <aside class="k-pos-ticket-sidebar k-pos-cart">
                <div class="k-pos-ticket-head">
                    <div class="k-pos-ticket-title-row">
                        <h2>Detalle del Pedido</h2>
                        <div class="k-pos-ticket-badge">
                            <span id="kPosItemsCount">0</span> Artículos
                        </div>
                    </div>
                    <div style="font-size:0.75rem; color:#9ca3af; margin-top:0.25rem; display:flex; justify-content:space-between;">
                        <span>Kuali POS terminal</span>
                        <span>{{ now()->format('H:i') }}</span>
                    </div>
                </div>

                {{-- Contenedor de Items del Ticket --}}
                <div id="kPosCartList" class="k-pos-ticket-items-list k-pos-cart-list k-pos-cart-list--empty">
                    <div class="k-pos-ticket-empty-wrap">
                        <i class="ri-receipt-line"></i>
                        <p class="k-pos-cart-empty-text">El pedido está vacío.</p>
                        <p style="font-size:0.75rem; color:#4b5563; margin-top:0.2rem;">Haz clic en cualquier platillo del menú para agregarlo.</p>
                    </div>
                </div>

                {{-- Sumario de Totales y Campos --}}
                <div class="k-pos-ticket-summary-box k-pos-cart-summary">
                    <div class="k-pos-ticket-summary-row">
                        <span>Total a Pagar</span>
                        <strong id="kPosTotal">$0.00</strong>
                    </div>

                    {{-- Notas del Pedido --}}
                    <div class="k-pos-ticket-note-container k-pos-cart-note">
                        <label for="posOrderNote" class="k-pos-cart-note-label">Notas de Cocina</label>
                        <textarea id="posOrderNote" class="k-pos-ticket-textarea k-pos-cart-note-textarea" rows="2" placeholder="Ej: Término medio, sin cebolla, salsas aparte..."></textarea>
                    </div>

                    {{-- Cliente (opcional): si se captura, el pedido se acumula en una cuenta abierta --}}
                    <div class="k-pos-ticket-fields-grid k-pos-cart-form" style="position: relative;">
                        <div class="k-pos-ticket-field k-pos-field">
                            <label for="kPosCustomerName" class="k-pos-label">Cliente (opcional)</label>
                            <input type="text" id="kPosCustomerName" class="k-pos-ticket-input k-pos-input" placeholder="Nombre del cliente" autocomplete="off">
                            <div id="kPosTabSuggestions" class="k-pos-tab-suggestions" style="display:none;"></div>
                        </div>

                        <div class="k-pos-ticket-field k-pos-field">
                            <label for="kPosCustomerPhone" class="k-pos-label">Teléfono</label>
                            <input type="tel" id="kPosCustomerPhone" class="k-pos-ticket-input k-pos-input" placeholder="55 1234 5678" autocomplete="off" inputmode="numeric" maxlength="10" pattern="[0-9]{10}">
                        </div>
                    </div>

                    <div id="kPosTabFound" class="k-pos-tab-found" style="display:none;"></div>

                    {{-- Datos del Pedido --}}
                    <div class="k-pos-ticket-fields-grid k-pos-cart-form">
                        <div class="k-pos-ticket-field k-pos-field">
                            <label for="kPosTable" class="k-pos-label">Mesa / Ref</label>
                            <input type="text" id="kPosTable" class="k-pos-ticket-input k-pos-input" placeholder="Mostrador" value="Mostrador">
                        </div>

                        <div class="k-pos-ticket-field k-pos-field">
                            <label for="kPosType" class="k-pos-label">Servicio</label>
                            <select id="kPosType" class="k-pos-ticket-select k-pos-input" name="order_type">
                                <option value="">Tipo de servicio</option>
                                <option value="dine_in">Para comer aquí</option>
                                <option value="take_away">Para llevar</option>
                            </select>
                        </div>
                    </div>

                    {{-- Botón Enviar --}}
                    <button type="button" id="kPosCreateOrder" class="k-pos-ticket-submit-btn k-pos-submit-btn">
                        <i class="ri-shield-check-line"></i>
                        <span>Generar Comanda</span>
                    </button>

                    {{-- Notificación / Mensaje --}}
                    <div id="kPosMessage" class="k-pos-feedback-msg k-pos-message" style="display:none;"></div>
                </div>
            </aside>
        </div>
    </div>

    {{-- Config para JS --}}
    <div id="kPosConfig" data-store-url="{{ route('orders.pos.store') }}" data-tabs-search-url="{{ route('orders.tabs.search') }}" data-csrf="{{ csrf_token() }}"></div>
@endsection

@push('scripts')
    <script>
        (function() {
            const cfg = document.getElementById('kPosConfig');
            if (!cfg) return;

            const storeUrl = cfg.dataset.storeUrl;
            const tabsSearchUrl = cfg.dataset.tabsSearchUrl;
            const csrfToken = cfg.dataset.csrf;

            const searchInput = document.getElementById('kPosSearch');
            const catPills = Array.from(document.querySelectorAll('.k-pos-cat-pill'));
            const productCards = Array.from(document.querySelectorAll('.k-pos-product-card'));

            const cartList = document.getElementById('kPosCartList');
            const itemsCountEl = document.getElementById('kPosItemsCount');
            const totalEl = document.getElementById('kPosTotal');
            const tableInput = document.getElementById('kPosTable');
            const typeSelect = document.getElementById('kPosType');
            const submitBtn = document.getElementById('kPosCreateOrder');
            const msgEl = document.getElementById('kPosMessage');
            const orderNoteInput = document.getElementById('posOrderNote');

            const customerNameInput = document.getElementById('kPosCustomerName');
            const customerPhoneInput = document.getElementById('kPosCustomerPhone');
            const tabSuggestionsEl = document.getElementById('kPosTabSuggestions');
            const tabFoundEl = document.getElementById('kPosTabFound');

            let activeCatId = null;
            let cart = []; // {product_id, name, price, qty}
            let tabSearchTimer = null;
            let selectedTab = null;

            // Sólo dígitos, máximo 10 (celular/teléfono mexicano).
            customerPhoneInput?.addEventListener('input', () => {
                customerPhoneInput.value = customerPhoneInput.value.replace(/\D+/g, '').slice(0, 10);
            });

            // Activar la primera categoría por defecto
            if (catPills.length) {
                const first = catPills[0];
                activeCatId = first.dataset.catId;
                first.classList.add('is-active');

                productCards.forEach(card => {
                    const cardCat = card.dataset.catId;
                    card.style.display = (cardCat === activeCatId) ? '' : 'none';
                });
            }

            function formatMoney(n) {
                return '$' + Number(n || 0).toFixed(2);
            }

            function renderCart() {
                cartList.innerHTML = '';
                if (!cart.length) {
                    cartList.classList.add('k-pos-cart-list--empty');
                    cartList.innerHTML = `
                        <div class="k-pos-ticket-empty-wrap">
                            <i class="ri-receipt-line"></i>
                            <p class="k-pos-cart-empty-text">El pedido está vacío.</p>
                            <p style="font-size:0.75rem; color:#4b5563; margin-top:0.2rem;">Haz clic en cualquier platillo del menú para agregarlo.</p>
                        </div>
                    `;
                } else {
                    cartList.classList.remove('k-pos-cart-list--empty');

                    cart.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'k-pos-cart-row k-pos-cart-item';
                        row.innerHTML = `
                            <div class="k-pos-cart-row-details k-pos-cart-item-main">
                                <div class="k-pos-cart-row-name k-pos-cart-item-name">${item.name}</div>
                                <div class="k-pos-cart-row-price k-pos-cart-item-price">${formatMoney(item.price)}</div>
                            </div>
                            <div class="k-pos-ticket-qty-box k-pos-cart-item-qty">
                                <button type="button" class="k-pos-ticket-qty-btn k-pos-qty-btn" data-action="minus">−</button>
                                <span class="k-pos-ticket-qty-val k-pos-qty-value">${item.qty}</span>
                                <button type="button" class="k-pos-ticket-qty-btn k-pos-qty-btn" data-action="plus">+</button>
                            </div>
                            <div class="k-pos-cart-row-total k-pos-cart-item-total">
                                ${formatMoney(item.price * item.qty)}
                            </div>
                        `;

                        row.querySelectorAll('.k-pos-qty-btn').forEach(btn => {
                            btn.addEventListener('click', () => {
                                const action = btn.dataset.action;
                                if (action === 'plus') {
                                    item.qty++;
                                } else if (action === 'minus') {
                                    item.qty--;
                                    if (item.qty <= 0) {
                                        cart = cart.filter(x => x.product_id !== item.product_id);
                                    }
                                }
                                renderCart();
                            });
                        });

                        cartList.appendChild(row);
                    });
                }

                const total = cart.reduce((sum, i) => sum + i.price * i.qty, 0);
                const itemsCount = cart.reduce((sum, i) => sum + i.qty, 0);

                itemsCountEl.textContent = itemsCount;
                totalEl.textContent = formatMoney(total);
            }

            function addToCart(card) {
                const id = Number(card.dataset.productId);
                const name = card.dataset.name;
                const price = Number(card.dataset.price);

                let existing = cart.find(i => i.product_id === id);
                if (!existing) {
                    existing = {
                        product_id: id,
                        name,
                        price,
                        qty: 0
                    };
                    cart.push(existing);
                }
                existing.qty++;
                renderCart();
            }

            // Click en productos
            productCards.forEach(card => {
                const btn = card.querySelector('.k-pos-product-add-btn');
                (btn || card).addEventListener('click', () => addToCart(card));
            });

            // Filtro por categoría
            catPills.forEach(pill => {
                pill.addEventListener('click', () => {
                    const id = pill.dataset.catId;

                    // Si vuelves a hacer clic en la misma, quitamos filtro
                    if (activeCatId === id) {
                        activeCatId = null;
                        catPills.forEach(p => p.classList.remove('is-active'));
                        productCards.forEach(card => {
                            card.style.display = '';
                        });
                        return;
                    }

                    activeCatId = id;
                    catPills.forEach(p => p.classList.toggle('is-active', p.dataset.catId === id));

                    productCards.forEach(card => {
                        const cardCat = card.dataset.catId;
                        card.style.display = (cardCat === id) ? '' : 'none';
                    });
                });
            });

            // Búsqueda
            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    const q = searchInput.value.trim().toLowerCase();
                    productCards.forEach(card => {
                        const name = (card.dataset.name || '').toLowerCase();
                        card.style.display = name.includes(q) ? '' : 'none';
                    });
                });
            }

            // ---------- Autocomplete de cuentas abiertas ----------
            function formatTabMeta(tab) {
                const rounds = tab.rounds_count === 1 ? '1 ronda' : `${tab.rounds_count} rondas`;
                const ago = tab.opened_ago ? ` · abierta hace ${tab.opened_ago}` : '';
                return `${rounds}${ago}`;
            }

            function hideTabSuggestions() {
                tabSuggestionsEl.style.display = 'none';
                tabSuggestionsEl.innerHTML = '';
            }

            function selectTab(tab) {
                selectedTab = tab;
                customerNameInput.value = tab.customer_name || '';
                customerPhoneInput.value = tab.customer_phone || '';
                hideTabSuggestions();

                tabFoundEl.innerHTML = `
                    <strong>Cuenta abierta encontrada</strong>
                    <span>${formatTabMeta(tab)} · ${formatMoney(tab.total)} acumulado</span>
                `;
                tabFoundEl.style.display = 'flex';
            }

            function clearTabSelection() {
                if (selectedTab) {
                    selectedTab = null;
                    tabFoundEl.style.display = 'none';
                    tabFoundEl.innerHTML = '';
                }
            }

            async function searchTabs(q) {
                if (!tabsSearchUrl || !q) {
                    hideTabSuggestions();
                    return;
                }

                try {
                    const resp = await fetch(`${tabsSearchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await resp.json();

                    if (!data.ok || !data.tabs || !data.tabs.length) {
                        hideTabSuggestions();
                        return;
                    }

                    tabSuggestionsEl.innerHTML = '';
                    data.tabs.forEach(tab => {
                        const row = document.createElement('div');
                        row.className = 'k-pos-tab-suggestion';
                        row.innerHTML = `
                            <div>
                                <div class="k-pos-tab-suggestion-name">${tab.customer_name}</div>
                                <div class="k-pos-tab-suggestion-meta">${formatTabMeta(tab)}</div>
                            </div>
                            <div class="k-pos-tab-suggestion-total">${formatMoney(tab.total)}</div>
                        `;
                        row.addEventListener('click', () => selectTab(tab));
                        tabSuggestionsEl.appendChild(row);
                    });
                    tabSuggestionsEl.style.display = 'block';
                } catch (e) {
                    console.error(e);
                    hideTabSuggestions();
                }
            }

            customerNameInput?.addEventListener('input', () => {
                clearTabSelection();
                const q = customerNameInput.value.trim();

                clearTimeout(tabSearchTimer);
                if (q.length < 2) {
                    hideTabSuggestions();
                    return;
                }

                tabSearchTimer = setTimeout(() => searchTabs(q), 250);
            });

            customerPhoneInput?.addEventListener('input', () => clearTabSelection());

            document.addEventListener('click', (ev) => {
                if (!tabSuggestionsEl.contains(ev.target) && ev.target !== customerNameInput) {
                    hideTabSuggestions();
                }
            });

            // Enviar pedido
            submitBtn.addEventListener('click', async () => {
                msgEl.style.display = 'none';
                msgEl.className = 'k-pos-feedback-msg k-pos-message';
                msgEl.textContent = '';

                if (!cart.length) {
                    msgEl.textContent = 'Agrega al menos un producto al pedido.';
                    msgEl.classList.add('error');
                    msgEl.style.display = 'block';
                    return;
                }

                const phoneDigits = customerPhoneInput ? customerPhoneInput.value.trim() : '';
                if (phoneDigits && phoneDigits.length !== 10) {
                    msgEl.textContent = 'El teléfono debe tener 10 dígitos.';
                    msgEl.classList.add('error');
                    msgEl.style.display = 'block';
                    customerPhoneInput.focus();
                    return;
                }

                const payload = {
                    table_name: tableInput.value || 'Mostrador',
                    order_type: typeSelect.value || null,
                    notes: orderNoteInput ? orderNoteInput.value.trim() || null : null,
                    customer_name: customerNameInput ? customerNameInput.value.trim() || null : null,
                    customer_phone: customerPhoneInput ? customerPhoneInput.value.trim() || null : null,
                    items: cart.map(i => ({
                        product_id: i.product_id,
                        qty: i.qty,
                        price: i.price,
                        note: i.note || null,
                    })),
                };

                try {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> <span>Guardando Pedido...</span>';

                    const resp = await fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await resp.json();

                    if (!resp.ok || !data.ok) {
                        throw new Error(data.message || 'Error al crear el pedido');
                    }

                    msgEl.textContent = data.message || 'Pedido creado correctamente.';
                    msgEl.classList.add('success');
                    msgEl.style.display = 'block';

                    // Limpiar carrito y datos de cliente
                    cart = [];
                    renderCart();
                    if (customerNameInput) customerNameInput.value = '';
                    if (customerPhoneInput) customerPhoneInput.value = '';
                    clearTabSelection();

                    // Si quieres redirigir a la lista:
                    if (data.redirect_url) {
                        setTimeout(() => {
                            window.location.href = data.redirect_url;
                        }, 1200);
                    }
                } catch (e) {
                    console.error(e);
                    msgEl.textContent = e.message || 'No se pudo crear el pedido.';
                    msgEl.classList.add('error');
                    msgEl.style.display = 'block';
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="ri-shield-check-line"></i> <span>Generar Comanda</span>';
                }
            });
        })();
    </script>
@endpush
