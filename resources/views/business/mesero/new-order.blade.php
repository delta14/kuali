@extends('layouts.mesero')

@section('title', 'Nuevo pedido')

@section('content')
<div id="msConfig"
    data-store-url="{{ route('orders.pos.store') }}"
    data-tabs-search-url="{{ route('orders.tabs.search') }}"
    data-home-url="{{ route('mesero.home') }}"
    data-csrf="{{ csrf_token() }}">
</div>

<div class="ms-order">
    {{-- PANTALLA 1: CATÁLOGO --}}
    <div class="ms-screen ms-screen--catalog is-active" id="msCatalogScreen">
        <header class="ms-order-header">
            <a href="{{ route('mesero.home') }}" class="ms-icon-btn"><i class="ri-arrow-left-line"></i></a>
            <h1>Nuevo pedido</h1>
            <button type="button" class="ms-icon-btn ms-cart-btn" id="msCartButton">
                <i class="ri-shopping-bag-3-line"></i>
                <span class="ms-cart-badge" id="msCartBadge" style="display:none;">0</span>
            </button>
        </header>

        <div class="ms-search-box">
            <i class="ri-search-line"></i>
            <input type="text" id="msSearchInput" placeholder="Buscar platillo...">
        </div>

        <div class="ms-cat-scroll" id="msCatScroll">
            <button type="button" class="ms-cat-pill is-active" data-cat-id="all">Todo</button>
            @foreach ($categories as $cat)
                <button type="button" class="ms-cat-pill" data-cat-id="{{ $cat->id }}">{{ $cat->name }}</button>
            @endforeach
        </div>

        <div class="ms-product-grid" id="msProductGrid">
            @foreach ($categories as $cat)
                @foreach ($cat->products as $product)
                    <article class="ms-product-card" data-cat-id="{{ $cat->id }}"
                        data-product-id="{{ $product->id }}"
                        data-name="{{ $product->name }}"
                        data-price="{{ $product->price }}"
                        data-description="{{ $product->description }}"
                        data-image="{{ $product->image_path ? $product->image_url : '' }}">
                        <div class="ms-product-photo">
                            @if ($product->image_path)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                                    class="ms-img-loading"
                                    onload="this.classList.remove('ms-img-loading')"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="ms-product-placeholder" style="display:none;"><i class="ri-restaurant-line"></i></div>
                            @else
                                <div class="ms-product-placeholder"><i class="ri-restaurant-line"></i></div>
                            @endif
                        </div>
                        <div class="ms-product-body">
                            <div class="ms-product-name">{{ $product->name }}</div>
                            <div class="ms-product-footer">
                                <span class="ms-product-price">${{ number_format($product->price, 2) }}</span>
                                <span class="ms-product-add"><i class="ri-add-line"></i></span>
                            </div>
                        </div>
                    </article>
                @endforeach
            @endforeach

            @if ($categories->sum(fn ($c) => $c->products->count()) === 0)
                <div class="ms-empty-catalog">
                    <i class="ri-restaurant-fill"></i>
                    <p>Aún no hay productos activos en el menú.</p>
                </div>
            @endif
        </div>

        <div class="ms-empty-search" id="msEmptySearch" style="display:none;">
            <i class="ri-search-line"></i>
            <p>No encontramos platillos con ese nombre.</p>
        </div>
    </div>

    {{-- PANTALLA 2: DETALLE DE PRODUCTO (bottom sheet) --}}
    <div class="ms-sheet" id="msProductSheet">
        <div class="ms-sheet__backdrop" data-ms-close-sheet></div>
        <div class="ms-sheet__card">
            <div class="ms-sheet__handle"></div>
            <div class="ms-sheet__header">
                <h2 id="msSheetTitle">Producto</h2>
                <button type="button" class="ms-icon-btn" data-ms-close-sheet><i class="ri-close-line"></i></button>
            </div>

            <div class="ms-sheet__image" id="msSheetImageWrap">
                <img src="" alt="" id="msSheetImage" style="display:none;">
                <i class="ri-restaurant-line" id="msSheetImageFallback"></i>
            </div>

            <p class="ms-sheet__desc" id="msSheetDescription"></p>

            <div class="ms-sheet__row">
                <span class="ms-sheet__label">Cantidad</span>
                <div class="ms-stepper">
                    <button type="button" class="ms-stepper-btn" data-action="minus">−</button>
                    <span class="ms-stepper-value" id="msSheetQty">1</span>
                    <button type="button" class="ms-stepper-btn" data-action="plus">+</button>
                </div>
            </div>

            <div class="ms-sheet__row ms-sheet__row--col">
                <label class="ms-sheet__label" for="msSheetNote">Instrucciones (opcional)</label>
                <textarea id="msSheetNote" class="ms-sheet__textarea" rows="2" placeholder="Ej. sin cebolla, término medio, extra salsa..."></textarea>
            </div>

            <button type="button" class="ms-btn-primary" id="msSheetAddBtn">
                Agregar · <span id="msSheetTotal">$0.00</span>
            </button>
        </div>
    </div>

    {{-- PANTALLA 3: CARRITO --}}
    <div class="ms-screen ms-screen--cart" id="msCartScreen">
        <header class="ms-order-header">
            <button type="button" class="ms-icon-btn" id="msCartBackBtn"><i class="ri-arrow-left-line"></i></button>
            <h1>Tu pedido</h1>
            <span class="ms-header-spacer"></span>
        </header>

        <div class="ms-cart-list" id="msCartList"></div>

        <div class="ms-cart-empty" id="msCartEmpty" style="display:none;">
            <i class="ri-shopping-bag-3-line"></i>
            <p>Aún no has agregado productos.</p>
        </div>

        <div class="ms-cart-summary">
            <div class="ms-cart-summary-row">
                <span>Total</span>
                <strong id="msCartTotal">$0.00</strong>
            </div>
            <button type="button" class="ms-btn-primary" id="msCartContinueBtn" disabled>
                Continuar
            </button>
        </div>
    </div>

    {{-- PANTALLA 4: CONFIRMAR --}}
    <div class="ms-screen ms-screen--confirm" id="msConfirmScreen">
        <header class="ms-order-header">
            <button type="button" class="ms-icon-btn" id="msConfirmBackBtn"><i class="ri-arrow-left-line"></i></button>
            <h1>Confirmar</h1>
            <span class="ms-header-spacer"></span>
        </header>

        <div class="ms-confirm-body">
            <label class="ms-field-label" for="msTableInput">Mesa / referencia</label>
            <input type="text" id="msTableInput" class="ms-field-input" placeholder="Mostrador" value="Mostrador">

            <label class="ms-field-label" for="msTypeSelect">Tipo de servicio</label>
            <select id="msTypeSelect" class="ms-field-input">
                <option value="">Tipo de servicio</option>
                <option value="dine_in">Para comer aquí</option>
                <option value="take_away">Para llevar</option>
            </select>

            <label class="ms-field-label" for="msCustomerName">Cliente (cuenta abierta, opcional)</label>
            <input type="text" id="msCustomerName" class="ms-field-input" placeholder="Nombre del cliente" autocomplete="off">
            <div class="ms-tab-suggestions" id="msTabSuggestions" style="display:none;"></div>

            <label class="ms-field-label" for="msCustomerPhone">Teléfono (opcional)</label>
            <input type="tel" id="msCustomerPhone" class="ms-field-input" placeholder="55 1234 5678" inputmode="numeric" maxlength="10">

            <div class="ms-tab-found" id="msTabFound" style="display:none;"></div>

            <label class="ms-field-label" for="msOrderNote">Notas de cocina (opcional)</label>
            <textarea id="msOrderNote" class="ms-field-input ms-field-textarea" rows="2" placeholder="Ej. urgente, cliente esperando en barra..."></textarea>

            <button type="button" class="ms-btn-primary" id="msSubmitBtn">
                Enviar pedido
            </button>

            <div class="ms-feedback-msg" id="msFeedbackMsg" style="display:none;"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/mesero-order.js') }}"></script>
@endpush
