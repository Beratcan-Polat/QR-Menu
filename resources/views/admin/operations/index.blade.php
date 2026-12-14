@extends('admin.layouts.master')

@section('title', 'Masalar ve Operasyon')

@section('page-title', 'Masalar & Operasyon')

@section('content')
<div id="ops-alert" class="alert d-none" role="alert"></div>

<div class="row g-3 mb-4 d-none" id="ops-pending-sessions-wrap">
    <div class="col-12">
        <div class="card card-outline card-danger border-danger">
            <div class="card-header">
                <h3 class="card-title mb-0 text-danger fw-semibold">
                    <i class="bi bi-exclamation-triangle me-2"></i>Onay Bekleyen Yeni Masalar / İlk Siparişler
                </h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Masa</th>
                                <th>Bekleyen İlk Siparişler</th>
                                <th>Tutar</th>
                                <th>Saat</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="ops-pending-sessions-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title mb-0"><i class="bi bi-grid-1x2 me-2"></i>Masalar, PIN &amp; QR Kodlar</h3>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="ops-sound-btn">
                        <i class="bi bi-volume-up me-1"></i><span id="ops-sound-label">Sesli Uyarı: Açık</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="ops-refresh-btn">
                        <i class="bi bi-arrow-clockwise me-1"></i>Yenile
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3" id="ops-tables-container">
                    <div class="col-12 text-muted">Yükleniyor...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-outline card-warning h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-bell me-2"></i>Garson Çağrıları</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Masa</th>
                                <th>Talep</th>
                                <th>Saat</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="ops-calls-body">
                            <tr><td colspan="4" class="text-center text-muted py-3">Yükleniyor...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-success h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-cash-coin me-2"></i>Bekleyen Ödemeler (Kasa / POS)</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Masa</th>
                                <th>Yöntem</th>
                                <th>Tutar</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="ops-payments-body">
                            <tr><td colspan="4" class="text-center text-muted py-3">Yükleniyor...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-receipt me-2"></i>Mutfak &amp; Aktif Siparişler</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Masa</th>
                                <th>Kalemler</th>
                                <th>Toplam</th>
                                <th>Durum</th>
                                <th class="text-end">Durum Güncelle</th>
                            </tr>
                        </thead>
                        <tbody id="ops-orders-body">
                            <tr><td colspan="6" class="text-center text-muted py-3">Yükleniyor...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="tableQrModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tableQrModalTitle">Masa QR Kodu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body text-center">
                <img id="tableQrModalImg" src="" alt="Masa QR" class="img-fluid mb-3" style="max-width: 280px;">
                <p class="small text-muted mb-0" id="tableQrModalUrl"></p>
            </div>
            <div class="modal-footer">
                <a id="tableQrModalOpen" href="#" target="_blank" class="btn btn-outline-primary">Masa Sayfasını Aç</a>
                <a id="tableQrModalDownload" href="#" class="btn btn-primary">PNG İndir</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const alertBox = document.getElementById('ops-alert');
    const tablesContainer = document.getElementById('ops-tables-container');
    const pendingSessionsWrap = document.getElementById('ops-pending-sessions-wrap');
    const pendingSessionsBody = document.getElementById('ops-pending-sessions-body');
    const callsBody = document.getElementById('ops-calls-body');
    const paymentsBody = document.getElementById('ops-payments-body');
    const ordersBody = document.getElementById('ops-orders-body');
    const soundBtn = document.getElementById('ops-sound-btn');
    const soundLabel = document.getElementById('ops-sound-label');

    let soundEnabled = localStorage.getItem('ops_sound_enabled') !== '0';
    let audioCtx = null;
    let initialLoaded = false;
    const knownOrderIds = new Set();
    const knownCallIds = new Set();
    const knownPendingSessionIds = new Set();

    const getAudioContext = () => {
        if (!audioCtx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (Ctx) {
                audioCtx = new Ctx();
            }
        }
        if (audioCtx && audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return audioCtx;
    };

    const playTone = (frequencies, duration = 0.14) => {
        if (!soundEnabled) return;
        const ctx = getAudioContext();
        if (!ctx) return;

        frequencies.forEach((freq, index) => {
            const start = ctx.currentTime + index * (duration + 0.05);
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, start);
            gain.gain.setValueAtTime(0.001, start);
            gain.gain.exponentialRampToValueAtTime(0.18, start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(start);
            osc.stop(start + duration + 0.02);
        });
    };

    const updateSoundUi = () => {
        soundLabel.textContent = soundEnabled ? 'Sesli Uyarı: Açık' : 'Sesli Uyarı: Kapalı';
        soundBtn.className = soundEnabled ? 'btn btn-sm btn-outline-primary' : 'btn btn-sm btn-outline-secondary';
    };

    updateSoundUi();

    soundBtn.addEventListener('click', () => {
        soundEnabled = !soundEnabled;
        localStorage.setItem('ops_sound_enabled', soundEnabled ? '1' : '0');
        updateSoundUi();
        if (soundEnabled) {
            playTone([880, 1174], 0.1);
        }
    });

    document.addEventListener('pointerdown', () => {
        if (soundEnabled) {
            getAudioContext();
        }
    }, { once: true });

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

    const showAlert = (message, type = 'success') => {
        alertBox.className = `alert alert-${type}`;
        alertBox.textContent = message;
        setTimeout(() => alertBox.classList.add('d-none'), 4000);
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
            throw new Error(data.message || 'İşlem sırasında bir hata oluştu.');
        }

        return data;
    };

    const callTypeLabel = {
        call_waiter: 'Garson Çağır',
        request_bill: 'Hesap İstiyor',
        request_pos: 'Masaya POS',
        other: 'Özel Talep',
    };

    const paymentMethodLabel = {
        online_card: 'Online Kart',
        table_pos: 'Masada POS',
        cashier: 'Kasada Ödeme',
    };

    const orderStatusBadge = {
        pending: '<span class="badge text-bg-warning">Bekliyor</span>',
        preparing: '<span class="badge text-bg-info">Hazırlanıyor</span>',
        ready: '<span class="badge text-bg-success">Hazır</span>',
        served: '<span class="badge text-bg-secondary">Servis Edildi</span>',
    };

    const renderPendingSessions = (sessions) => {
        if (!sessions.length) {
            pendingSessionsWrap.classList.add('d-none');
            pendingSessionsBody.innerHTML = '';
            return;
        }

        pendingSessionsWrap.classList.remove('d-none');
        pendingSessionsBody.innerHTML = sessions.map((session) => {
            const itemsHtml = session.items.length
                ? session.items.map((item) => {
                    const opts = (item.selected_options || []).map((o) => escapeHtml(o.name)).join(', ');
                    return `<div><strong>${item.quantity}x</strong> ${escapeHtml(item.product_name)}${opts ? ` <span class="small text-muted">(${opts})</span>` : ''}</div>`;
                }).join('')
                : '<span class="small text-muted">Henüz sipariş gönderilmedi (oturum açıldı)</span>';

            return `
                <tr>
                    <td class="fw-bold">${escapeHtml(session.table_number)}</td>
                    <td>${itemsHtml}</td>
                    <td class="fw-semibold">${formatMoney(session.total_amount)}</td>
                    <td class="small text-muted">${escapeHtml(session.opened_at)}</td>
                    <td class="text-end">
                        <button type="button" class="btn btn-sm btn-success me-1" data-action="approve-session" data-session-id="${session.id}">
                            Onayla &amp; Mutfağa Gönder
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-action="reject-session" data-session-id="${session.id}">
                            Reddet (Masa Boş)
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const renderTables = (tables) => {
        if (!tables.length) {
            tablesContainer.innerHTML = '<div class="col-12 text-muted">Henüz masa bulunmuyor.</div>';
            return;
        }

        tablesContainer.innerHTML = tables.map((table) => {
            const session = table.active_session;
            const isAwaiting = session && session.status === 'awaiting_approval';
            const statusBadge = isAwaiting
                ? '<span class="badge text-bg-warning">Onay Bekliyor</span>'
                : (session ? '<span class="badge text-bg-success">Açık</span>' : '<span class="badge text-bg-secondary">Kapalı</span>');

            const sessionInfo = session
                ? `
                    ${session.pin_code ? `
                    <div class="mb-2">
                        <div class="small text-muted">Masa PIN Kodu</div>
                        <div class="fs-4 fw-bold text-primary letter-spacing-1">${escapeHtml(session.pin_code)}</div>
                    </div>` : '<div class="small text-muted mb-2">PIN\'siz oturum</div>'}
                    <div class="small text-muted mb-3">
                        Açılış: ${escapeHtml(session.opened_at)} &middot; Kalan: <strong>${formatMoney(session.remaining_amount)}</strong>
                    </div>
                `
                : '<p class="small text-muted mb-3">Aktif oturum yok. PIN modunda açabilir veya müşteri QR ile başlatabilir.</p>';

            const actionBtn = isAwaiting
                ? `<button type="button" class="btn btn-sm btn-success" data-action="approve-session" data-session-id="${session.id}">Onayla</button>
                   <button type="button" class="btn btn-sm btn-outline-danger" data-action="reject-session" data-session-id="${session.id}">Reddet</button>`
                : (session
                    ? `<button type="button" class="btn btn-sm btn-outline-danger" data-action="close-session" data-session-id="${session.id}">Oturumu Kapat</button>`
                    : `<button type="button" class="btn btn-sm btn-primary" data-action="open-session" data-table-id="${table.id}">Masayı Aç (PIN Üret)</button>`);

            return `
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 border ${isAwaiting ? 'border-warning' : (session ? 'border-success' : '')}">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h5 class="card-title mb-0 fw-semibold">${escapeHtml(table.table_number)}</h5>
                                ${statusBadge}
                            </div>
                            ${sessionInfo}
                            <div class="mt-auto d-flex flex-wrap gap-2">
                                ${actionBtn}
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                    data-action="show-qr"
                                    data-table-number="${escapeHtml(table.table_number)}"
                                    data-qr-url="${escapeHtml(table.qr_url)}"
                                    data-qr-download="${escapeHtml(table.qr_download_url)}"
                                    data-menu-url="${escapeHtml(table.menu_url)}">
                                    <i class="bi bi-qr-code"></i> QR
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    };

    const renderCalls = (calls) => {
        if (!calls.length) {
            callsBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Bekleyen garson çağrısı yok.</td></tr>';
            return;
        }

        callsBody.innerHTML = calls.map((call) => {
            const label = callTypeLabel[call.type] || call.type;
            const badge = call.status === 'acknowledged'
                ? '<span class="badge text-bg-info ms-1">Görüldü</span>'
                : '<span class="badge text-bg-warning ms-1">Yeni</span>';
            const note = call.note ? `<div class="small text-muted">${escapeHtml(call.note)}</div>` : '';

            return `
                <tr>
                    <td class="fw-semibold">${escapeHtml(call.table_number)}</td>
                    <td>${escapeHtml(label)} ${badge} ${note}</td>
                    <td class="small text-muted">${escapeHtml(call.created_at)}</td>
                    <td class="text-end">
                        ${call.status === 'pending'
                            ? `<button type="button" class="btn btn-xs btn-outline-info me-1" data-action="call-status" data-call-id="${call.id}" data-status="acknowledged">Görüldü</button>`
                            : ''}
                        <button type="button" class="btn btn-xs btn-success" data-action="call-status" data-call-id="${call.id}" data-status="resolved">Tamamlandı</button>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const renderPayments = (payments) => {
        if (!payments.length) {
            paymentsBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Onay bekleyen ödeme yok.</td></tr>';
            return;
        }

        paymentsBody.innerHTML = payments.map((payment) => `
            <tr>
                <td class="fw-semibold">${escapeHtml(payment.table_number)}</td>
                <td>${escapeHtml(paymentMethodLabel[payment.method] || payment.method)}</td>
                <td class="fw-semibold">${formatMoney(payment.amount)}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-xs btn-success" data-action="confirm-payment" data-payment-id="${payment.id}">
                        Tahsilatı Onayla
                    </button>
                </td>
            </tr>
        `).join('');
    };

    const renderOrders = (orders) => {
        if (!orders.length) {
            ordersBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Aktif mutfak siparişi yok.</td></tr>';
            return;
        }

        ordersBody.innerHTML = orders.map((order) => {
            const itemsHtml = order.items.map((item) => {
                const opts = (item.selected_options || []).map((o) => escapeHtml(o.name)).join(', ');
                return `<div><strong>${item.quantity}x</strong> ${escapeHtml(item.product_name)}${opts ? ` <span class="small text-muted">(${opts})</span>` : ''}</div>`;
            }).join('');

            return `
                <tr>
                    <td>#${order.id}<div class="small text-muted">${escapeHtml(order.created_at)}</div></td>
                    <td class="fw-semibold">${escapeHtml(order.table_number)}</td>
                    <td>${itemsHtml}</td>
                    <td class="fw-semibold">${formatMoney(order.total_amount)}</td>
                    <td>${orderStatusBadge[order.status] || escapeHtml(order.status)}</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-info" data-action="order-status" data-order-id="${order.id}" data-status="preparing">Hazırlanıyor</button>
                            <button type="button" class="btn btn-outline-success" data-action="order-status" data-order-id="${order.id}" data-status="ready">Hazır</button>
                            <button type="button" class="btn btn-outline-secondary" data-action="order-status" data-order-id="${order.id}" data-status="served">Servis Edildi</button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const loadState = async () => {
        try {
            const data = await apiRequest('{{ route('admin.operations.state') }}');
            const pendingSessions = data.pending_sessions || [];
            const orders = data.orders || [];
            const calls = data.waiter_calls || [];

            let hasNewPendingSession = false;
            let hasNewCall = false;
            let hasNewOrder = false;

            pendingSessions.forEach((ps) => {
                const key = `${ps.id}:${ps.orders_count}`;
                if (!knownPendingSessionIds.has(key)) {
                    if (initialLoaded && ps.orders_count > 0) {
                        hasNewPendingSession = true;
                    }
                    knownPendingSessionIds.add(key);
                }
            });

            calls.forEach((call) => {
                if (!knownCallIds.has(call.id)) {
                    if (initialLoaded && call.status === 'pending') {
                        hasNewCall = true;
                    }
                    knownCallIds.add(call.id);
                }
            });

            orders.forEach((order) => {
                if (!knownOrderIds.has(order.id)) {
                    if (initialLoaded && order.status === 'pending') {
                        hasNewOrder = true;
                    }
                    knownOrderIds.add(order.id);
                }
            });

            if (hasNewPendingSession || hasNewCall) {
                playTone([880, 1174, 880], 0.13);
            } else if (hasNewOrder) {
                playTone([659, 987], 0.15);
            }

            initialLoaded = true;

            renderPendingSessions(pendingSessions);
            renderTables(data.tables || []);
            renderCalls(calls);
            renderPayments(data.pending_payments || []);
            renderOrders(orders);
        } catch (err) {
            showAlert(err.message, 'danger');
        }
    };

    document.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;

        try {
            if (action === 'open-session') {
                const res = await apiRequest(`/admin/tables/${btn.dataset.tableId}/open-session`, 'POST');
                showAlert(`${res.message} PIN: ${res.session.pin_code}`, 'success');
                await loadState();
            } else if (action === 'approve-session') {
                const res = await apiRequest(`/admin/table-sessions/${btn.dataset.sessionId}/approve`, 'POST');
                showAlert(res.message, 'success');
                await loadState();
            } else if (action === 'reject-session') {
                if (!confirm('Bu masanın bekleyen oturumunu ve siparişlerini reddetmek istediğinize emin misiniz?')) return;
                const res = await apiRequest(`/admin/table-sessions/${btn.dataset.sessionId}/reject`, 'POST');
                showAlert(res.message, 'warning');
                await loadState();
            } else if (action === 'close-session') {
                try {
                    const res = await apiRequest(`/admin/table-sessions/${btn.dataset.sessionId}/close`, 'POST');
                    showAlert(res.message, 'success');
                } catch (err) {
                    if (confirm(err.message + '\nYine de zorla kapatmak istiyor musunuz?')) {
                        const res = await apiRequest(`/admin/table-sessions/${btn.dataset.sessionId}/close`, 'POST', { force: true });
                        showAlert(res.message, 'warning');
                    }
                }
                await loadState();
            } else if (action === 'call-status') {
                const res = await apiRequest(`/admin/waiter-calls/${btn.dataset.callId}/status`, 'PATCH', {
                    status: btn.dataset.status,
                });
                showAlert(res.message || res.messages || 'Çağrı güncellendi.', 'success');
                await loadState();
            } else if (action === 'confirm-payment') {
                const res = await apiRequest(`/admin/payments/${btn.dataset.paymentId}/confirm`, 'PATCH');
                showAlert(res.session_closed ? 'Ödeme onaylandı ve masa oturumu kapatıldı.' : res.message, 'success');
                await loadState();
            } else if (action === 'order-status') {
                const res = await apiRequest(`/admin/orders/${btn.dataset.orderId}/status`, 'PATCH', {
                    status: btn.dataset.status,
                });
                showAlert(res.message, 'success');
                await loadState();
            } else if (action === 'show-qr') {
                document.getElementById('tableQrModalTitle').textContent = `${btn.dataset.tableNumber} - QR Kodu`;
                document.getElementById('tableQrModalImg').src = btn.dataset.qrUrl;
                document.getElementById('tableQrModalUrl').textContent = btn.dataset.menuUrl;
                document.getElementById('tableQrModalOpen').href = btn.dataset.menuUrl;
                document.getElementById('tableQrModalDownload').href = btn.dataset.qrDownload;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('tableQrModal')).show();
            }
        } catch (err) {
            showAlert(err.message, 'danger');
        }
    });

    document.getElementById('ops-refresh-btn').addEventListener('click', loadState);

    loadState();
    setInterval(loadState, 4000);
})();
</script>
@endpush
