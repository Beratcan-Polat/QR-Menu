(() => {
    const root = document.getElementById('table-order-app');
    if (!root) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const verifyUrl = root.dataset.verifyUrl;
    const joinUrl = root.dataset.joinUrl;
    const pendingCartKey = `pending_cart_item:${joinUrl || ''}`;
    const securityMode = root.dataset.securityMode || 'first_order_approval';
    const requireHostApproval = root.dataset.requireHostApproval === '1';
    const hasActiveSession = root.dataset.hasActiveSession === '1';
    let isVerified = root.dataset.verified === '1';
    let approvalStatus = root.dataset.approvalStatus || '';
    const trustedWifiMatched = root.dataset.trustedWifi === '1';
    const restaurantLat = root.dataset.restaurantLat;
    const restaurantLng = root.dataset.restaurantLng;

    const toastBox = document.getElementById('table-toast-box');

    const formatMoney = (kurus) => {
        return (Number(kurus || 0) / 100).toLocaleString('tr-TR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' TL';
    };

    const escapeHtml = (value) => {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const showToast = (message, type = 'success') => {
        if (!toastBox) return;
        const el = document.createElement('div');
        el.className = `alert alert-${type} shadow-sm py-2 px-3 mb-2`;
        el.textContent = message;
        toastBox.appendChild(el);
        setTimeout(() => el.remove(), 4000);
    };

    const apiRequest = async (url, method = 'GET', body = null) => {
        const options = {
            method,
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
        };

        if (body !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const res = await fetch(url, options);
        const data = await res.json().catch(() => ({}));

        if (!res.ok) {
            const firstValidationError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(firstValidationError || data.message || 'Bir hata oluştu.');
        }

        return data;
    };

    const getBrowserPosition = () => {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Tarayıcınız konum özelliğini desteklemiyor.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => resolve({
                    latitude: Number(pos.coords.latitude.toFixed(7)),
                    longitude: Number(pos.coords.longitude.toFixed(7)),
                }),
                () => reject(new Error('Konum bilgisi alınamadı. Lütfen konum izni veriniz.')),
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    };

    const verifyForm = document.getElementById('table-verify-form');
    if (verifyForm) {
        const latInput = document.getElementById('verify-lat');
        const lngInput = document.getElementById('verify-lng');
        const geoStatus = document.getElementById('geo-status');
        const detectBtn = document.getElementById('detect-location-btn');
        const testLocBtn = document.getElementById('use-test-location-btn');

        const detectLocation = async () => {
            if (trustedWifiMatched || !geoStatus) return;
            geoStatus.textContent = 'Konum alınıyor...';
            try {
                const pos = await getBrowserPosition();
                latInput.value = String(pos.latitude);
                lngInput.value = String(pos.longitude);
                geoStatus.textContent = 'Konum doğrulandı.';
            } catch (err) {
                geoStatus.textContent = err.message;
            }
        };

        if (detectBtn) detectBtn.addEventListener('click', detectLocation);
        if (testLocBtn) {
            testLocBtn.addEventListener('click', () => {
                latInput.value = restaurantLat;
                lngInput.value = restaurantLng;
                if (geoStatus) geoStatus.textContent = 'Restoran test konumu uygulandı.';
            });
        }

        detectLocation();

        verifyForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const pinCode = document.getElementById('verify-pin').value.trim();
            const nickname = document.getElementById('verify-nickname').value.trim();
            const lat = latInput.value;
            const lng = lngInput.value;

            if (!trustedWifiMatched && (!lat || !lng)) {
                showToast('Lütfen önce konum izni veriniz.', 'warning');
                return;
            }

            try {
                await apiRequest(verifyUrl, 'POST', {
                    pin_code: pinCode,
                    nickname: nickname || null,
                    latitude: lat ? Number(lat) : null,
                    longitude: lng ? Number(lng) : null,
                });
                window.location.reload();
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    }

    const canBrowseMenu = isVerified || securityMode !== 'pin_required';
    if (!canBrowseMenu) return;

    document.body.classList.add('has-table-bar');

    const tagFilterBar = document.getElementById('tag-filter-bar');
    if (tagFilterBar) {
        tagFilterBar.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-filter-tag]');
            if (!btn) return;
            const selectedTag = btn.dataset.filterTag;

            tagFilterBar.querySelectorAll('[data-filter-tag]').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
            });

            document.querySelectorAll('.menu-category').forEach((section) => {
                let visibleCount = 0;
                section.querySelectorAll('.menu-product-item').forEach((item) => {
                    const tags = (item.dataset.productTags || '').split(',').filter(Boolean);
                    const matches = selectedTag === 'all' || tags.includes(selectedTag);
                    item.hidden = !matches;
                    if (matches) visibleCount++;
                });
                section.hidden = visibleCount === 0;
            });
        });
    }

    let currentProduct = null;
    let pendingOnlinePaymentId = null;
    let pendingAfterJoin = null;

    const orderModalEl = document.getElementById('table-product-modal');
    const orderModal = orderModalEl ? bootstrap.Modal.getOrCreateInstance(orderModalEl) : null;
    const joinModalEl = document.getElementById('table-join-modal');
    const joinModal = joinModalEl ? bootstrap.Modal.getOrCreateInstance(joinModalEl) : null;
    const cartBadge = document.getElementById('bottom-cart-count');
    const billBadge = document.getElementById('bottom-bill-amount');
    const cartListEl = document.getElementById('shared-cart-list');
    const ordersListEl = document.getElementById('table-orders-list');
    const billSummaryEl = document.getElementById('bill-summary-box');
    const billItemsEl = document.getElementById('bill-items-selector');
    const hostBoxEl = document.getElementById('host-approval-box');
    const hostListEl = document.getElementById('host-pending-list');

    const completeJoin = async (coords, nickname = null) => {
        const res = await apiRequest(joinUrl, 'POST', {
            latitude: coords ? coords.latitude : null,
            longitude: coords ? coords.longitude : null,
            nickname: nickname || null,
        });

        approvalStatus = res.approval_status || '';
        isVerified = approvalStatus === 'approved';

        if (approvalStatus === 'pending') {
            showToast(res.message, 'warning');
            if (joinModal) joinModal.hide();
            window.location.reload();
            return false;
        }

        if (joinModal) joinModal.hide();
        showToast(res.message, 'success');
        await loadSessionState();
        return true;
    };

    const needsNicknameForHost = () => requireHostApproval && hasActiveSession;

    const openQuickJoinModal = (onReady, statusText = '') => {
        pendingAfterJoin = onReady;
        const titleEl = document.getElementById('quick-join-title');
        const descEl = document.getElementById('quick-join-desc');
        const labelEl = document.getElementById('quick-join-nickname-label');
        const statusEl = document.getElementById('quick-join-status');

        if (needsNicknameForHost()) {
            if (titleEl) titleEl.textContent = 'Masaya Katılım İsteği';
            if (descEl) descEl.textContent = 'Masa sahibinin sizi tanıyabilmesi için adınızı girerek katılım isteği gönderiniz.';
            if (labelEl) labelEl.textContent = 'Adınız (Zorunlu)';
        } else {
            if (titleEl) titleEl.textContent = 'Konum Doğrulaması';
            if (descEl) descEl.textContent = 'Sipariş verebilmek için restoranda bulunduğunuzu doğrulamanız gerekmektedir.';
            if (labelEl) labelEl.textContent = 'Adınız (İsteğe Bağlı)';
        }

        if (statusEl) statusEl.textContent = statusText;

        const openModalEl = document.querySelector('.modal.show');
        if (openModalEl && openModalEl.id !== 'table-join-modal') {
            openModalEl.addEventListener('hidden.bs.modal', () => {
                if (joinModal) joinModal.show();
            }, { once: true });
            bootstrap.Modal.getOrCreateInstance(openModalEl).hide();
            return;
        }

        if (joinModal) joinModal.show();
    };

    const ensureJoined = async (onReady) => {
        if (isVerified) {
            await onReady();
            return;
        }

        if (approvalStatus === 'pending') {
            showToast('Masa sahibinin katılım onayını bekliyorsunuz.', 'warning');
            return;
        }

        if (approvalStatus === 'rejected') {
            showToast('Masaya katılım isteğiniz reddedildi.', 'danger');
            return;
        }

        if (needsNicknameForHost()) {
            openQuickJoinModal(onReady);
            return;
        }

        if (trustedWifiMatched) {
            try {
                const ok = await completeJoin(null);
                if (ok) await onReady();
            } catch (err) {
                showToast(err.message, 'danger');
            }
            return;
        }

        try {
            const coords = await getBrowserPosition();
            const ok = await completeJoin(coords);
            if (ok) await onReady();
        } catch {
            openQuickJoinModal(onReady, 'Tarayıcıdan konum alınamadı. Aşağıdan doğrulamayı seçebilirsiniz.');
        }
    };

    const validateQuickJoinNickname = () => {
        const nickname = document.getElementById('quick-join-nickname')?.value.trim() || '';
        if (needsNicknameForHost() && !nickname) {
            showToast('Lütfen adınızı giriniz.', 'warning');
            document.getElementById('quick-join-nickname')?.focus();
            return null;
        }
        return nickname || null;
    };

    const quickWifiBtn = document.getElementById('quick-join-wifi-btn');
    if (quickWifiBtn) {
        quickWifiBtn.addEventListener('click', async () => {
            const nickname = validateQuickJoinNickname();
            if (needsNicknameForHost() && !nickname) return;
            try {
                const ok = await completeJoin(null, nickname);
                if (ok && pendingAfterJoin) {
                    const cb = pendingAfterJoin;
                    pendingAfterJoin = null;
                    await cb();
                }
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    }

    const quickGpsBtn = document.getElementById('quick-join-gps-btn');
    if (quickGpsBtn) {
        quickGpsBtn.addEventListener('click', async () => {
            const nickname = validateQuickJoinNickname();
            if (needsNicknameForHost() && !nickname) return;
            const statusEl = document.getElementById('quick-join-status');
            try {
                if (statusEl) statusEl.textContent = 'Konum alınıyor...';
                const coords = await getBrowserPosition();
                const ok = await completeJoin(coords, nickname);
                if (ok && pendingAfterJoin) {
                    const cb = pendingAfterJoin;
                    pendingAfterJoin = null;
                    await cb();
                }
            } catch (err) {
                if (statusEl) statusEl.textContent = err.message;
                showToast(err.message, 'danger');
            }
        });
    }

    const quickTestBtn = document.getElementById('quick-join-test-btn');
    if (quickTestBtn) {
        quickTestBtn.addEventListener('click', async () => {
            const nickname = validateQuickJoinNickname();
            if (needsNicknameForHost() && !nickname) return;
            try {
                const ok = await completeJoin({
                    latitude: Number(restaurantLat),
                    longitude: Number(restaurantLng),
                }, nickname);
                if (ok && pendingAfterJoin) {
                    const cb = pendingAfterJoin;
                    pendingAfterJoin = null;
                    await cb();
                }
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    }

    const updateModalPrice = () => {
        if (!currentProduct) return;
        const qty = Math.max(1, Number(document.getElementById('modal-product-qty').value || 1));
        let extra = 0;
        document.querySelectorAll('#modal-product-options input:checked').forEach((input) => {
            extra += Number(input.dataset.extraPrice || 0);
        });
        const total = (currentProduct.basePriceKurus + extra) * qty;
        document.getElementById('modal-add-cart-price').textContent = formatMoney(total);
    };

    document.querySelectorAll('.table-product-trigger').forEach((btn) => {
        btn.addEventListener('click', () => {
            const options = JSON.parse(btn.dataset.productOptions || '[]');
            currentProduct = {
                id: Number(btn.dataset.productId),
                name: btn.dataset.productName,
                description: btn.dataset.productDescription || '',
                category: btn.dataset.productCategory || '',
                image: btn.dataset.productImage,
                available: btn.dataset.productAvailable === '1',
                basePriceKurus: Number(btn.dataset.productPriceKurus || 0),
                options,
            };

            document.getElementById('modal-product-title').textContent = currentProduct.name;
            document.getElementById('modal-product-category').textContent = currentProduct.category;
            document.getElementById('modal-product-price').textContent = formatMoney(currentProduct.basePriceKurus);
            const descEl = document.getElementById('modal-product-description');
            descEl.textContent = currentProduct.description;
            descEl.hidden = !currentProduct.description;
            const imgEl = document.getElementById('modal-product-image');
            imgEl.src = currentProduct.image;
            imgEl.alt = currentProduct.name;

            document.getElementById('modal-product-qty').value = '1';
            document.getElementById('modal-product-note').value = '';

            const optionsContainer = document.getElementById('modal-product-options');
            if (!options.length) {
                optionsContainer.innerHTML = '';
            } else {
                const grouped = options.reduce((acc, opt) => {
                    acc[opt.group_name] = acc[opt.group_name] || [];
                    acc[opt.group_name].push(opt);
                    return acc;
                }, {});

                optionsContainer.innerHTML = Object.entries(grouped).map(([groupName, opts]) => `
                    <div class="option-group-box">
                        <div class="option-group-title">${escapeHtml(groupName)}</div>
                        ${opts.map((opt) => `
                            <div class="form-check mb-1">
                                <input class="form-check-input modal-opt-input" type="checkbox" value="${opt.id}" id="opt-${opt.id}" data-extra-price="${opt.extra_price}">
                                <label class="form-check-label d-flex justify-content-between w-100" for="opt-${opt.id}">
                                    <span>${escapeHtml(opt.name)}</span>
                                    ${opt.extra_price > 0 ? `<span class="text-muted small">+${formatMoney(opt.extra_price)}</span>` : ''}
                                </label>
                            </div>
                        `).join('')}
                    </div>
                `).join('');
            }

            const addBtn = document.getElementById('modal-add-cart-btn');
            addBtn.disabled = !currentProduct.available;
            updateModalPrice();
            orderModal.show();
        });
    });

    if (orderModalEl) {
        orderModalEl.addEventListener('change', (event) => {
            if (event.target.matches('.modal-opt-input, #modal-product-qty')) {
                updateModalPrice();
            }
        });

        document.getElementById('modal-qty-minus').addEventListener('click', () => {
            const input = document.getElementById('modal-product-qty');
            input.value = String(Math.max(1, Number(input.value || 1) - 1));
            updateModalPrice();
        });

        document.getElementById('modal-qty-plus').addEventListener('click', () => {
            const input = document.getElementById('modal-product-qty');
            input.value = String(Math.min(50, Number(input.value || 1) + 1));
            updateModalPrice();
        });

        document.getElementById('modal-add-cart-btn').addEventListener('click', async () => {
            if (!currentProduct) return;
            const selectedOptions = Array.from(document.querySelectorAll('#modal-product-options input:checked'))
                .map((input) => Number(input.value));
            const quantity = Number(document.getElementById('modal-product-qty').value || 1);
            const note = document.getElementById('modal-product-note').value.trim();
            const payload = {
                product_id: currentProduct.id,
                quantity,
                selected_options: selectedOptions,
                note: note || null,
            };

            if (!isVerified) {
                try {
                    sessionStorage.setItem(pendingCartKey, JSON.stringify(payload));
                } catch {}
            }

            await ensureJoined(async () => {
                try {
                    const res = await apiRequest('/api/cart/items', 'POST', payload);
                    try {
                        sessionStorage.removeItem(pendingCartKey);
                    } catch {}
                    showToast(res.message, 'success');
                    orderModal.hide();
                    await loadSessionState();
                } catch (err) {
                    showToast(err.message, 'danger');
                }
            });
        });
    }

    const orderStatusText = {
        awaiting_approval: 'Personel Onayı Bekliyor',
        pending: 'Mutfağa İletildi',
        preparing: 'Hazırlanıyor',
        ready: 'Hazır',
        served: 'Servis Edildi',
        cancelled: 'İptal Edildi',
    };

    const renderHostPendingGuests = (pendingGuests) => {
        if (!hostBoxEl || !hostListEl) return;
        if (!pendingGuests || !pendingGuests.length) {
            hostBoxEl.hidden = true;
            hostListEl.innerHTML = '';
            return;
        }

        hostBoxEl.hidden = false;
        hostListEl.innerHTML = pendingGuests.map((guest) => `
            <div class="d-flex justify-content-between align-items-center bg-white rounded p-2 border">
                <span class="small fw-semibold">${escapeHtml(guest.nickname || 'Yeni Misafir')} masaya katılmak istiyor</span>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-success py-0" data-host-decision="approve" data-guest-id="${guest.id}">Kabul Et</button>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0" data-host-decision="reject" data-guest-id="${guest.id}">Reddet</button>
                </div>
            </div>
        `).join('');
    };

    if (hostListEl) {
        hostListEl.addEventListener('click', async (event) => {
            const btn = event.target.closest('[data-host-decision]');
            if (!btn) return;
            try {
                const res = await apiRequest(`/api/host/guests/${btn.dataset.guestId}/decide`, 'POST', {
                    decision: btn.dataset.hostDecision,
                });
                showToast(res.message, 'success');
                await loadSessionState();
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    }

    const renderSessionState = (state) => {
        renderHostPendingGuests(state.pending_guests || []);

        const items = state.cart_items || [];
        const totalQty = items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
        cartBadge.textContent = String(totalQty);
        billBadge.textContent = formatMoney(state.bill?.remaining_amount || 0);

        if (!items.length) {
            cartListEl.innerHTML = '<p class="text-muted text-center py-3 mb-0">Sipariş sepetinizde henüz ürün bulunmamaktadır.</p>';
            document.getElementById('submit-order-btn').disabled = true;
        } else {
            document.getElementById('submit-order-btn').disabled = false;
            cartListEl.innerHTML = items.map((item) => `
                <div class="cart-item-row d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">${escapeHtml(item.product_name)}</div>
                        <div class="small text-muted">Ekleyen: ${escapeHtml(item.added_by_nickname || 'Misafir')}</div>
                        ${item.note ? `<div class="small text-muted">Not: ${escapeHtml(item.note)}</div>` : ''}
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cart-action="dec" data-id="${item.id}" data-qty="${item.quantity}">-</button>
                        <span class="px-2 fw-semibold">${item.quantity}</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-cart-action="inc" data-id="${item.id}" data-qty="${item.quantity}">+</button>
                        <button type="button" class="btn btn-sm btn-outline-danger ms-1" data-cart-action="del" data-id="${item.id}">&times;</button>
                    </div>
                </div>
            `).join('');
        }

        const orders = state.orders || [];
        if (!orders.length) {
            ordersListEl.innerHTML = '<p class="text-muted small mb-0">Henüz gönderilmiş sipariş bulunmamaktadır.</p>';
        } else {
            const nowMs = Date.now();
            ordersListEl.innerHTML = orders.map((order) => {
                const cancellableUntilMs = order.cancellable_until ? Date.parse(order.cancellable_until) : 0;
                const canCancel = (order.status === 'pending' || order.status === 'awaiting_approval') && cancellableUntilMs > nowMs;
                const itemsHtml = (order.items || []).map((i) => `<div>${i.quantity}x ${escapeHtml(i.product_name)} - ${formatMoney(i.unit_price * i.quantity)}</div>`).join('');
                const badgeClass = order.status === 'awaiting_approval' ? 'text-bg-warning' : 'text-bg-secondary';

                return `
                    <div class="border rounded p-2 mb-2 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong>Sipariş #${order.id}</strong>
                            <span class="badge ${badgeClass}">${escapeHtml(orderStatusText[order.status] || order.status)}</span>
                        </div>
                        <div class="small mb-1">${itemsHtml}</div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold small">Toplam: ${formatMoney(order.total_amount)}</span>
                            ${canCancel ? `<button type="button" class="btn btn-sm btn-outline-danger py-0" data-cancel-order="${order.id}">İptal Et</button>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }
    };

    const loadSessionState = async () => {
        if (!isVerified) {
            cartListEl.innerHTML = '<p class="text-muted text-center py-3 mb-0">Sipariş sepetinizde henüz ürün bulunmamaktadır.</p>';
            document.getElementById('submit-order-btn').disabled = true;
            return;
        }

        try {
            const state = await apiRequest('/api/session/state');
            renderSessionState(state);
        } catch (err) {
            if (err.message.includes('kapanmış') || err.message.includes('sonlandırılmıştır')) {
                window.location.reload();
            }
        }
    };

    const pollJoinStatusIfPending = async () => {
        if (approvalStatus !== 'pending') return;
        try {
            const res = await apiRequest('/api/session/join-status');
            if (res.approval_status === 'approved' || res.approval_status === 'rejected' || !res.active) {
                window.location.reload();
            }
        } catch {}
    };

    const loadBillSummary = async () => {
        if (!isVerified) {
            billSummaryEl.innerHTML = '<div class="small text-muted">Henüz aktif sipariş bulunmamaktadır.</div>';
            billItemsEl.innerHTML = '';
            return;
        }

        try {
            const summary = await apiRequest('/api/bill/summary');
            billSummaryEl.innerHTML = `
                <div class="d-flex justify-content-between"><span>Sipariş Toplamı:</span><strong>${formatMoney(summary.orders_total)}</strong></div>
                <div class="d-flex justify-content-between"><span>Ödenen:</span><strong class="text-success">${formatMoney(summary.paid_total)}</strong></div>
                <div class="d-flex justify-content-between border-top pt-2 mt-2"><span>Kalan Tutar:</span><strong class="text-primary fs-5">${formatMoney(summary.remaining_amount)}</strong></div>
            `;

            const payableItems = (summary.items || []).filter((i) => i.remaining_quantity > 0);
            if (!payableItems.length) {
                billItemsEl.innerHTML = '<p class="text-muted small mb-0">Ödenecek kalan ürün bulunmamaktadır.</p>';
            } else {
                billItemsEl.innerHTML = payableItems.map((item) => `
                    <div class="bill-item-row d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">${escapeHtml(item.product_name)}</div>
                            <div class="small text-muted">Birim: ${formatMoney(item.unit_price)} &middot; Kalan: ${item.remaining_quantity} adet</div>
                            ${item.is_locked_by_other ? '<span class="badge text-bg-warning">Ödeme işleminde</span>' : ''}
                        </div>
                        <input type="number"
                            class="form-control form-control-sm bill-item-qty"
                            style="width: 78px;"
                            min="0"
                            max="${item.remaining_quantity}"
                            value="0"
                            data-item-id="${item.id}"
                            ${item.is_locked_by_other ? 'disabled' : ''}>
                    </div>
                `).join('');
            }
        } catch (err) {
            showToast(err.message, 'danger');
        }
    };

    cartListEl.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-cart-action]');
        if (!btn) return;
        const id = btn.dataset.id;
        const action = btn.dataset.cartAction;
        const qty = Number(btn.dataset.qty || 1);

        try {
            if (action === 'del' || (action === 'dec' && qty <= 1)) {
                await apiRequest(`/api/cart/items/${id}`, 'DELETE');
            } else if (action === 'dec') {
                await apiRequest(`/api/cart/items/${id}`, 'PATCH', { quantity: qty - 1 });
            } else if (action === 'inc') {
                await apiRequest(`/api/cart/items/${id}`, 'PATCH', { quantity: qty + 1 });
            }
            await loadSessionState();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    });

    document.getElementById('submit-order-btn').addEventListener('click', async () => {
        try {
            const res = await apiRequest('/api/orders', 'POST');
            showToast(res.message, 'success');
            await loadSessionState();
            await loadBillSummary();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    });

    ordersListEl.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-cancel-order]');
        if (!btn) return;
        try {
            const res = await apiRequest(`/api/orders/${btn.dataset.cancelOrder}/cancel`, 'POST');
            showToast(res.message, 'warning');
            await loadSessionState();
            await loadBillSummary();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    });

    const billModalEl = document.getElementById('table-bill-modal');
    if (billModalEl) {
        billModalEl.addEventListener('show.bs.modal', loadBillSummary);
    }

    const splitTypeSelect = document.getElementById('payment-split-type');
    const equalCountWrap = document.getElementById('equal-split-wrap');
    const byItemsWrap = document.getElementById('by-items-split-wrap');

    const toggleSplitInputs = () => {
        const type = splitTypeSelect.value;
        equalCountWrap.hidden = type !== 'equal';
        byItemsWrap.hidden = type !== 'by_items';
    };

    splitTypeSelect.addEventListener('change', toggleSplitInputs);
    toggleSplitInputs();

    const onlineBox = document.getElementById('online-checkout-box');

    document.getElementById('initiate-payment-btn').addEventListener('click', async () => {
        await ensureJoined(async () => {
            const splitType = splitTypeSelect.value;
            const method = document.getElementById('payment-method').value;
            const payload = { split_type: splitType, method };

            if (splitType === 'equal') {
                payload.split_count = Number(document.getElementById('equal-split-count').value || 2);
            } else if (splitType === 'by_items') {
                const selected = [];
                document.querySelectorAll('.bill-item-qty').forEach((input) => {
                    const q = Number(input.value || 0);
                    if (q > 0) {
                        selected.push({ order_item_id: Number(input.dataset.itemId), quantity: q });
                    }
                });
                payload.items = selected;
            }

            try {
                const res = await apiRequest('/api/payments/initiate', 'POST', payload);
                if (res.checkout && res.checkout.provider === 'iyzico' && res.checkout.checkout_url) {
                    window.location.href = res.checkout.checkout_url;
                    return;
                }

                showToast(res.message, 'success');

                if (res.checkout) {
                    pendingOnlinePaymentId = res.payment.id;
                    document.getElementById('online-checkout-amount').textContent = formatMoney(res.payment.amount);
                    onlineBox.hidden = false;
                } else {
                    onlineBox.hidden = true;
                }

                await loadSessionState();
                await loadBillSummary();
            } catch (err) {
                showToast(err.message, 'danger');
            }
        });
    });

    document.querySelectorAll('[data-online-result]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!pendingOnlinePaymentId) return;
            try {
                const res = await apiRequest(`/api/payments/${pendingOnlinePaymentId}/callback`, 'POST', {
                    result: btn.dataset.onlineResult,
                });
                showToast(res.message, 'success');
                onlineBox.hidden = true;
                pendingOnlinePaymentId = null;
                if (res.session_closed) {
                    window.location.reload();
                    return;
                }
                await loadSessionState();
                await loadBillSummary();
            } catch (err) {
                showToast(err.message, 'danger');
                onlineBox.hidden = true;
                pendingOnlinePaymentId = null;
                await loadBillSummary();
            }
        });
    });

    document.querySelectorAll('[data-waiter-type]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const type = btn.dataset.waiterType;
            const note = document.getElementById('waiter-call-note').value.trim();

            await ensureJoined(async () => {
                try {
                    const res = await apiRequest('/api/waiter-calls', 'POST', {
                        type,
                        note: note || null,
                    });
                    showToast(res.message, 'success');
                    document.getElementById('waiter-call-note').value = '';
                    await loadSessionState();
                } catch (err) {
                    showToast(err.message, 'warning');
                }
            });
        });
    });

    const flushPendingCartItem = async () => {
        if (approvalStatus === 'rejected') {
            try {
                sessionStorage.removeItem(pendingCartKey);
            } catch {}
            return;
        }

        if (!isVerified) return;

        let raw = null;
        try {
            raw = sessionStorage.getItem(pendingCartKey);
            if (raw) sessionStorage.removeItem(pendingCartKey);
        } catch {
            return;
        }

        if (!raw) return;

        try {
            const payload = JSON.parse(raw);
            await apiRequest('/api/cart/items', 'POST', payload);
            showToast('Seçtiğiniz ürün sipariş sepetine otomatik eklendi.', 'success');
            await loadSessionState();
        } catch (err) {
            showToast(err.message, 'danger');
        }
    };

    (async () => {
        await loadSessionState();
        await flushPendingCartItem();
    })();

    setInterval(() => {
        loadSessionState();
        pollJoinStatusIfPending();
    }, 4000);
})();
