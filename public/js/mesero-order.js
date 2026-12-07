(function () {
    const config = document.getElementById('msConfig');
    if (!config) return;

    const storeUrl = config.dataset.storeUrl;
    const tabsSearchUrl = config.dataset.tabsSearchUrl;
    const homeUrl = config.dataset.homeUrl;
    const csrfToken = config.dataset.csrf;

    const catalogScreen = document.getElementById('msCatalogScreen');
    const cartScreen = document.getElementById('msCartScreen');
    const confirmScreen = document.getElementById('msConfirmScreen');
    const screens = [catalogScreen, cartScreen, confirmScreen];

    function showScreen(screen) {
        screens.forEach(s => s && s.classList.toggle('is-active', s === screen));
    }

    function formatMoney(n) {
        return '$' + Number(n || 0).toFixed(2);
    }

    let cart = [];

    // ---------- Catálogo ----------
    const searchInput = document.getElementById('msSearchInput');
    const catPills = document.querySelectorAll('.ms-cat-pill');
    const productCards = document.querySelectorAll('.ms-product-card');
    const productGrid = document.getElementById('msProductGrid');
    const emptySearch = document.getElementById('msEmptySearch');
    let activeCatId = 'all';

    function applyFilters() {
        const q = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        productCards.forEach(card => {
            const matchesCat = activeCatId === 'all' || card.dataset.catId === activeCatId;
            const matchesSearch = !q || (card.dataset.name || '').toLowerCase().includes(q);
            const visible = matchesCat && matchesSearch;
            card.style.display = visible ? '' : 'none';
            if (visible) visibleCount++;
        });

        if (emptySearch) {
            emptySearch.style.display = (q && visibleCount === 0) ? 'flex' : 'none';
        }
        if (productGrid) {
            productGrid.style.display = (q && visibleCount === 0) ? 'none' : 'grid';
        }
    }

    catPills.forEach(pill => {
        pill.addEventListener('click', () => {
            activeCatId = pill.dataset.catId;
            catPills.forEach(p => p.classList.toggle('is-active', p === pill));
            applyFilters();
        });
    });

    searchInput?.addEventListener('input', applyFilters);

    // ---------- Bottom sheet de producto ----------
    const sheet = document.getElementById('msProductSheet');
    const sheetTitle = document.getElementById('msSheetTitle');
    const sheetImage = document.getElementById('msSheetImage');
    const sheetImageFallback = document.getElementById('msSheetImageFallback');
    const sheetDescription = document.getElementById('msSheetDescription');
    const sheetQty = document.getElementById('msSheetQty');
    const sheetNote = document.getElementById('msSheetNote');
    const sheetTotal = document.getElementById('msSheetTotal');
    const sheetAddBtn = document.getElementById('msSheetAddBtn');

    let activeProduct = null;
    let sheetQtyValue = 1;

    function openSheet(card) {
        activeProduct = {
            product_id: Number(card.dataset.productId),
            name: card.dataset.name,
            price: Number(card.dataset.price),
            description: card.dataset.description || '',
            image: card.dataset.image || '',
        };
        sheetQtyValue = 1;

        sheetTitle.textContent = activeProduct.name;
        sheetDescription.textContent = activeProduct.description || 'Sin descripción adicional.';
        sheetNote.value = '';
        sheetQty.textContent = sheetQtyValue;

        if (activeProduct.image) {
            sheetImageFallback.style.display = 'none';
            sheetImage.classList.add('ms-img-loading');
            sheetImage.onload = () => sheetImage.classList.remove('ms-img-loading');
            sheetImage.onerror = () => {
                sheetImage.classList.remove('ms-img-loading');
                sheetImage.style.display = 'none';
                sheetImageFallback.style.display = 'block';
            };
            sheetImage.src = activeProduct.image;
            sheetImage.style.display = 'block';
        } else {
            sheetImage.classList.remove('ms-img-loading');
            sheetImage.style.display = 'none';
            sheetImageFallback.style.display = 'block';
        }

        updateSheetTotal();
        sheet.classList.add('is-active');
    }

    function closeSheet() {
        sheet.classList.remove('is-active');
        activeProduct = null;
    }

    function updateSheetTotal() {
        if (!activeProduct) return;
        sheetTotal.textContent = formatMoney(activeProduct.price * sheetQtyValue);
    }

    productCards.forEach(card => {
        card.addEventListener('click', () => openSheet(card));
    });

    document.querySelectorAll('[data-ms-close-sheet]').forEach(el => {
        el.addEventListener('click', closeSheet);
    });

    sheet.querySelectorAll('.ms-stepper-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.dataset.action === 'plus') {
                sheetQtyValue++;
            } else if (sheetQtyValue > 1) {
                sheetQtyValue--;
            }
            sheetQty.textContent = sheetQtyValue;
            updateSheetTotal();
        });
    });

    sheetAddBtn.addEventListener('click', () => {
        if (!activeProduct) return;

        cart.push({
            product_id: activeProduct.product_id,
            name: activeProduct.name,
            price: activeProduct.price,
            qty: sheetQtyValue,
            note: sheetNote.value.trim() || null,
        });

        renderCart();
        closeSheet();
    });

    // ---------- Carrito ----------
    const cartButton = document.getElementById('msCartButton');
    const cartBadge = document.getElementById('msCartBadge');
    const cartBackBtn = document.getElementById('msCartBackBtn');
    const cartList = document.getElementById('msCartList');
    const cartEmpty = document.getElementById('msCartEmpty');
    const cartTotalEl = document.getElementById('msCartTotal');
    const cartContinueBtn = document.getElementById('msCartContinueBtn');

    function renderCart() {
        const totalQty = cart.reduce((sum, i) => sum + i.qty, 0);
        const total = cart.reduce((sum, i) => sum + i.price * i.qty, 0);

        if (totalQty > 0) {
            cartBadge.textContent = totalQty;
            cartBadge.style.display = 'flex';
        } else {
            cartBadge.style.display = 'none';
        }

        cartTotalEl.textContent = formatMoney(total);
        cartContinueBtn.disabled = cart.length === 0;

        cartList.innerHTML = '';

        if (!cart.length) {
            cartEmpty.style.display = 'flex';
            return;
        }
        cartEmpty.style.display = 'none';

        cart.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'ms-cart-row';
            row.innerHTML = `
                <div class="ms-cart-row-main">
                    <div class="ms-cart-row-name">${item.name}</div>
                    ${item.note ? `<div class="ms-cart-row-note">"${item.note}"</div>` : ''}
                    <div class="ms-cart-row-price">${formatMoney(item.price)} c/u</div>
                </div>
                <div class="ms-cart-row-controls">
                    <button type="button" class="ms-stepper-btn" data-action="minus">−</button>
                    <span class="ms-stepper-value">${item.qty}</span>
                    <button type="button" class="ms-stepper-btn" data-action="plus">+</button>
                </div>
                <button type="button" class="ms-cart-row-remove"><i class="ri-delete-bin-line"></i></button>
            `;

            row.querySelectorAll('.ms-stepper-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (btn.dataset.action === 'plus') {
                        item.qty++;
                    } else {
                        item.qty--;
                        if (item.qty <= 0) {
                            cart.splice(index, 1);
                        }
                    }
                    renderCart();
                });
            });

            row.querySelector('.ms-cart-row-remove').addEventListener('click', () => {
                cart.splice(index, 1);
                renderCart();
            });

            cartList.appendChild(row);
        });
    }

    cartButton.addEventListener('click', () => showScreen(cartScreen));
    cartBackBtn.addEventListener('click', () => showScreen(catalogScreen));
    cartContinueBtn.addEventListener('click', () => {
        if (!cart.length) return;
        showScreen(confirmScreen);
    });

    // ---------- Confirmar ----------
    const confirmBackBtn = document.getElementById('msConfirmBackBtn');
    const tableInput = document.getElementById('msTableInput');
    const typeSelect = document.getElementById('msTypeSelect');
    const customerNameInput = document.getElementById('msCustomerName');
    const customerPhoneInput = document.getElementById('msCustomerPhone');
    const tabSuggestionsEl = document.getElementById('msTabSuggestions');
    const tabFoundEl = document.getElementById('msTabFound');
    const orderNoteInput = document.getElementById('msOrderNote');
    const submitBtn = document.getElementById('msSubmitBtn');
    const feedbackMsg = document.getElementById('msFeedbackMsg');

    let selectedTab = null;
    let tabSearchTimer = null;

    confirmBackBtn.addEventListener('click', () => showScreen(cartScreen));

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
            <span><strong>Cuenta encontrada:</strong> ${formatTabMeta(tab)} · ${formatMoney(tab.total)} acumulado</span>
            <button type="button" class="ms-tab-found-clear">Quitar</button>
        `;
        tabFoundEl.querySelector('.ms-tab-found-clear').addEventListener('click', clearTabSelection);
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
                headers: { Accept: 'application/json' },
            });
            const data = await resp.json();

            if (!data.ok || !data.tabs || !data.tabs.length) {
                hideTabSuggestions();
                return;
            }

            tabSuggestionsEl.innerHTML = '';
            data.tabs.forEach(tab => {
                const row = document.createElement('div');
                row.className = 'ms-tab-suggestion-item';
                row.innerHTML = `
                    <div class="ms-tab-suggestion-name">${tab.customer_name}</div>
                    <div class="ms-tab-suggestion-meta">${formatTabMeta(tab)} · ${formatMoney(tab.total)}</div>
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

    customerNameInput.addEventListener('input', () => {
        clearTabSelection();
        const q = customerNameInput.value.trim();

        clearTimeout(tabSearchTimer);
        if (q.length < 2) {
            hideTabSuggestions();
            return;
        }

        tabSearchTimer = setTimeout(() => searchTabs(q), 250);
    });

    customerPhoneInput.addEventListener('input', clearTabSelection);

    document.addEventListener('click', ev => {
        if (!tabSuggestionsEl.contains(ev.target) && ev.target !== customerNameInput) {
            hideTabSuggestions();
        }
    });

    function showFeedback(message, type) {
        feedbackMsg.textContent = message;
        feedbackMsg.className = 'ms-feedback-msg ' + (type === 'error' ? 'is-error' : 'is-success');
        feedbackMsg.style.display = 'block';
    }

    submitBtn.addEventListener('click', async () => {
        feedbackMsg.style.display = 'none';

        if (!cart.length) {
            showFeedback('Agrega al menos un producto al pedido.', 'error');
            return;
        }

        const phoneDigits = customerPhoneInput.value.trim();
        if (phoneDigits && phoneDigits.length !== 10) {
            showFeedback('El teléfono debe tener 10 dígitos.', 'error');
            customerPhoneInput.focus();
            return;
        }

        const payload = {
            table_name: tableInput.value.trim() || 'Mostrador',
            order_type: typeSelect.value || null,
            notes: orderNoteInput.value.trim() || null,
            customer_name: customerNameInput.value.trim() || null,
            customer_phone: customerPhoneInput.value.trim() || null,
            items: cart.map(i => ({
                product_id: i.product_id,
                qty: i.qty,
                price: i.price,
                note: i.note || null,
            })),
        };

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enviando...';

            const resp = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const data = await resp.json();

            if (!resp.ok || !data.ok) {
                throw new Error(data.message || 'Error al crear el pedido');
            }

            showFeedback(data.message || 'Pedido enviado correctamente.', 'success');

            cart = [];
            renderCart();

            setTimeout(() => {
                window.location.href = homeUrl;
            }, 1200);
        } catch (e) {
            console.error(e);
            showFeedback(e.message || 'No se pudo enviar el pedido.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Enviar pedido';
        }
    });

    renderCart();
})();
