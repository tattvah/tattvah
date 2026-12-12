import './../../src-utilities/header';
import './../../src-utilities/footer';

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function ensureRazorpayLoaded() {
    if (typeof window.Razorpay !== 'undefined') {
        return Promise.resolve(true);
    }

    const existing = document.querySelector('script[src*="checkout.razorpay.com/v1/checkout.js"]');
    if (existing) {
        return new Promise((resolve) => {
            existing.addEventListener('load', () => resolve(typeof window.Razorpay !== 'undefined'));
            existing.addEventListener('error', () => resolve(false));
            setTimeout(() => resolve(typeof window.Razorpay !== 'undefined'), 5000);
        });
    }

    return new Promise((resolve) => {
        const script = document.createElement('script');
        script.src = 'https://checkout.razorpay.com/v1/checkout.js';
        script.async = true;
        script.onload = () => resolve(typeof window.Razorpay !== 'undefined');
        script.onerror = () => resolve(false);
        document.head.appendChild(script);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    let cart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
    const itemsContainer = document.getElementById('checkout-cart-items');
    const subtotalEl = document.getElementById('checkout-subtotal');
    const shippingEl = document.getElementById('checkout-shipping');
    const shippingNoteEl = document.getElementById('checkout-shipping-note');
    const totalEl = document.getElementById('checkout-total');
    const placeOrderBtn = document.getElementById('place-order-btn');
    const checkoutForm = document.getElementById('checkout-form');
    const msgEl = document.getElementById('checkout-message');

    if (!itemsContainer) return;

    const config = window.tattvahCheckoutConfig || {};
    const ajaxUrl = config.ajax_url || '/wp-admin/admin-ajax.php';
    const nonce = config.nonce || '';
    let freeShippingThreshold = Number.isFinite(Number(config.free_shipping_threshold))
        ? Number(config.free_shipping_threshold)
        : 700;
    let flatShippingFee = Number.isFinite(Number(config.flat_shipping_fee))
        ? Number(config.flat_shipping_fee)
        : 70;

    const showMessage = (text, isSuccess = false) => {
        if (!msgEl) return;
        msgEl.textContent = text;
        msgEl.className = isSuccess
            ? 'mt-6 text-center text-lg font-semibold text-green-700 block p-4 bg-green-50 border border-green-200 rounded'
            : 'mt-6 text-center text-lg font-semibold text-red-600 block p-4 bg-red-50 border border-red-200 rounded';
    };

    const clearMessage = () => {
        if (!msgEl) return;
        msgEl.className = 'mt-6 text-center text-lg font-semibold hidden';
        msgEl.textContent = '';
    };

    const setSubmitting = (submitting, label = 'Place Order') => {
        if (!placeOrderBtn) return;
        placeOrderBtn.disabled = submitting;
        placeOrderBtn.textContent = label;
    };

    const overlayEl = document.getElementById('tattvah-payment-overlay');
    const loaderTitleEl = document.getElementById('tattvah-loader-title');
    const loaderSubEl = document.getElementById('tattvah-loader-subtitle');

    const showLoader = (title, subtitle) => {
        if (!overlayEl) return;
        if (loaderTitleEl && title) loaderTitleEl.textContent = title;
        if (loaderSubEl && subtitle) loaderSubEl.textContent = subtitle;
        overlayEl.classList.remove('hidden');
        overlayEl.classList.add('flex');
    };

    const hideLoader = () => {
        if (!overlayEl) return;
        overlayEl.classList.add('hidden');
        overlayEl.classList.remove('flex');
    };

    const updateShippingSummary = (subtotal, serverShippingFee = null, serverTotal = null) => {
        const cleanSubtotal = Math.max(0, Number(subtotal) || 0);
        const shippingFee = cleanSubtotal <= 0
            ? 0
            : (serverShippingFee !== null ? Number(serverShippingFee) : (cleanSubtotal >= freeShippingThreshold ? 0 : flatShippingFee));
        const grandTotal = serverTotal !== null ? Number(serverTotal) : (cleanSubtotal + shippingFee);

        if (subtotalEl) subtotalEl.innerText = 'Rs. ' + cleanSubtotal.toLocaleString();
        if (shippingEl) {
            if (cleanSubtotal <= 0) {
                shippingEl.innerText = 'Rs. 0';
                shippingEl.className = 'font-semibold text-gray-700';
            } else if (shippingFee > 0) {
                shippingEl.innerText = 'Rs. ' + shippingFee.toLocaleString();
                shippingEl.className = 'font-semibold text-gray-900';
            } else {
                shippingEl.innerText = 'Free';
                shippingEl.className = 'font-semibold text-green-700';
            }
        }
        if (shippingNoteEl) {
            if (cleanSubtotal > 0 && shippingFee > 0 && freeShippingThreshold > cleanSubtotal) {
                const remaining = Math.ceil(freeShippingThreshold - cleanSubtotal);
                shippingNoteEl.textContent = `Add Rs. ${remaining.toLocaleString()} more for free shipping (orders Rs. ${freeShippingThreshold.toLocaleString()}+).`;
                shippingNoteEl.classList.remove('hidden');
            } else {
                shippingNoteEl.textContent = '';
                shippingNoteEl.classList.add('hidden');
            }
        }
        if (totalEl) totalEl.innerText = 'Rs. ' + grandTotal.toLocaleString();
    };

    const renderCheckoutCart = (serverSummary = null) => {
        itemsContainer.innerHTML = '';
        if (cart.length === 0) {
            itemsContainer.innerHTML = '<p class="text-gray-500 text-lg">Your cart is empty.</p>';
            updateShippingSummary(0, 0, 0);
            if (placeOrderBtn) {
                placeOrderBtn.disabled = true;
                placeOrderBtn.classList.add('opacity-50', 'cursor-not-allowed');
            }
            return;
        }

        if (placeOrderBtn) {
            placeOrderBtn.disabled = false;
            placeOrderBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }

        let subtotal = 0;
        cart.forEach((item) => {
            const qty = parseInt(item.quantity, 10) || 1;
            const price = parseFloat(item.price) || 0;
            subtotal += price * qty;
            itemsContainer.innerHTML += `
                <div class="flex justify-between items-center text-2xl border-b border-gray-100 pb-6">
                    <div class="flex items-center gap-6">
                        <img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" class="w-24 h-24 object-cover rounded-md shadow-sm border border-gray-200">
                        <div>
                            <span class="text-gray-800 font-semibold block text-2xl mb-1">${escapeHtml(item.title)}</span>
                            <span class="text-gray-500 text-xl">Qty: ${qty}</span>
                        </div>
                    </div>
                    <span class="font-bold text-gray-900 text-2xl">Rs. ${(price * qty).toLocaleString()}</span>
                </div>
            `;
        });

        if (serverSummary) {
            updateShippingSummary(serverSummary.subtotal, serverSummary.shipping_fee, serverSummary.total);
        } else {
            updateShippingSummary(subtotal);
        }
    };

    renderCheckoutCart();

    let serverSyncTimer = null;
    let isSyncingServer = false;

    const syncCheckoutCartWithServer = () => {
        if (!nonce || cart.length === 0 || isSyncingServer) return;
        isSyncingServer = true;

        const syncPayload = new URLSearchParams();
        syncPayload.append('action', 'tattvah_validate_cart');
        syncPayload.append('nonce', nonce);
        syncPayload.append('cart', JSON.stringify(cart));

        fetch(ajaxUrl, { method: 'POST', body: syncPayload })
            .then((res) => res.json())
            .then((json) => {
                if (!json || !json.success || !json.data) return;
                const validItems = Array.isArray(json.data.valid_items) ? json.data.valid_items : [];
                const removedItems = Array.isArray(json.data.removed_items) ? json.data.removed_items : [];
                const adjustedItems = Array.isArray(json.data.adjusted_items) ? json.data.adjusted_items : [];

                if (Number.isFinite(Number(json.data.free_shipping_threshold))) {
                    freeShippingThreshold = Number(json.data.free_shipping_threshold);
                }
                if (Number.isFinite(Number(json.data.flat_shipping_fee))) {
                    flatShippingFee = Number(json.data.flat_shipping_fee);
                }

                cart = validItems;
                localStorage.setItem('tattvah_cart', JSON.stringify(cart));
                renderCheckoutCart({
                    subtotal: json.data.subtotal,
                    shipping_fee: json.data.shipping_fee,
                    total: json.data.total,
                });
                window.dispatchEvent(new CustomEvent('tattvah:sync-cart-drawer'));

                const notices = [];
                if (removedItems.length > 0) {
                    const names = removedItems.map((r) => r.title).join(', ');
                    notices.push(`Removed out-of-stock / unavailable item(s): ${names}`);
                }
                if (adjustedItems.length > 0) {
                    const adj = adjustedItems.map((a) => `${a.title} (only ${a.stock_qty} left)`).join(', ');
                    notices.push(`Adjusted quantity to available stock: ${adj}`);
                }
                if (notices.length > 0) {
                    showMessage(notices.join(' '));
                }
            })
            .catch(() => {})
            .finally(() => {
                isSyncingServer = false;
            });
    };

    if (cart.length > 0) {
        syncCheckoutCartWithServer();
    }

    const handleExternalCartChange = (updatedCart) => {
        cart = Array.isArray(updatedCart) ? updatedCart : (JSON.parse(localStorage.getItem('tattvah_cart')) || []);
        clearMessage();
        renderCheckoutCart();
        if (serverSyncTimer) clearTimeout(serverSyncTimer);
        if (cart.length > 0) {
            serverSyncTimer = setTimeout(syncCheckoutCartWithServer, 250);
        }
    };

    window.addEventListener('tattvah:cart-updated', (e) => {
        const nextCart = (e && e.detail && Array.isArray(e.detail.cart)) ? e.detail.cart : null;
        handleExternalCartChange(nextCart);
    });

    window.addEventListener('storage', (e) => {
        if (e && e.key === 'tattvah_cart') {
            handleExternalCartChange(null);
            window.dispatchEvent(new CustomEvent('tattvah:sync-cart-drawer'));
        }
    });

    if (cart.length === 0 && !checkoutForm) return;

    const shipDifferentCheckbox = document.getElementById('ship_to_different');
    const shippingFields = document.getElementById('shipping_fields');
    const billingPinInput = document.getElementById('billing_postcode');
    const billingPinStatus = document.getElementById('billing-pincode-status');
    const billingStateSelect = document.getElementById('billing_state');
    const billingCityInput = document.getElementById('billing_city');
    const shippingPinInput = document.getElementById('shipping_postcode');
    const shippingPinStatus = document.getElementById('shipping-pincode-status');
    const shippingStateSelect = document.getElementById('shipping_state');
    const shippingCityInput = document.getElementById('shipping_city');

    // Client-side cache & in-flight deduplication: prevents duplicate/tab-switch/submit re-calls
    const pinCache = new Map();
    const inFlightPins = new Map();

    // Error-only PIN code feedback (never shows green "verified" message)
    const setPinError = (el, errorText) => {
        if (!el) return;
        if (!errorText) {
            el.className = 'mt-2 text-base font-medium hidden';
            el.textContent = '';
            return;
        }
        el.textContent = errorText;
        el.className = 'mt-2 text-base font-medium text-red-600 block';
    };

    const maybeAutofillLocation = (stateEl, cityEl, data) => {
        if (!data) return;
        if (stateEl && !stateEl.value && data.state) {
            const stateAliases = {
                'nct of delhi': 'delhi',
                'puducherry': 'pondicherry',
                'dadra and nagar haveli and daman and diu': 'dadra and nagar haveli',
                'jammu & kashmir': 'jammu and kashmir',
                'andaman & nicobar islands': 'andaman and nicobar islands',
            };
            const rawState = String(data.state).trim().toLowerCase();
            const normalizedTarget = stateAliases[rawState] || rawState;
            const match = Array.from(stateEl.options).find((opt) => {
                const optVal = opt.value.toLowerCase();
                return optVal === rawState || optVal === normalizedTarget;
            });
            if (match) stateEl.value = match.value;
        }
        if (cityEl && !cityEl.value.trim() && data.district) {
            cityEl.value = data.district;
        }
    };

    const verifyPincodeOnce = async (pinInput, statusEl, stateEl, cityEl) => {
        if (!pinInput) return true;
        const cleanPin = pinInput.value.replace(/\D+/g, '').trim();
        if (pinInput.value !== cleanPin) {
            pinInput.value = cleanPin;
        }

        if (cleanPin.length !== 6) {
            setPinError(statusEl, '');
            return false;
        }

        if (pinCache.has(cleanPin)) {
            const cached = pinCache.get(cleanPin);
            setPinError(statusEl, cached.serviceable ? '' : cached.message);
            if (cached.serviceable) {
                maybeAutofillLocation(stateEl, cityEl, cached);
            }
            return cached.serviceable;
        }

        if (inFlightPins.has(cleanPin)) {
            const pendingResult = await inFlightPins.get(cleanPin);
            setPinError(statusEl, pendingResult.serviceable ? '' : pendingResult.message);
            if (pendingResult.serviceable) {
                maybeAutofillLocation(stateEl, cityEl, pendingResult);
            }
            return pendingResult.serviceable;
        }

        setPinError(statusEl, '');

        const requestPromise = (async () => {
            try {
                const payload = new URLSearchParams();
                payload.append('action', 'tattvah_check_pincode');
                payload.append('nonce', nonce);
                payload.append('pincode', cleanPin);

                const res = await fetch(ajaxUrl, { method: 'POST', body: payload });
                const json = await res.json();
                const data = (json && json.data) || {};
                const result = {
                    serviceable: Boolean(json && json.success),
                    message: data.message || 'PIN code is not valid.',
                    district: data.district || '',
                    state: data.state || '',
                };
                pinCache.set(cleanPin, result);
                return result;
            } catch (err) {
                return {
                    serviceable: true,
                    message: '',
                    district: '',
                    state: '',
                };
            } finally {
                inFlightPins.delete(cleanPin);
            }
        })();

        inFlightPins.set(cleanPin, requestPromise);
        const result = await requestPromise;

        setPinError(statusEl, result.serviceable ? '' : result.message);
        if (result.serviceable) {
            maybeAutofillLocation(stateEl, cityEl, result);
        }
        return result.serviceable;
    };

    const bindPincodeField = (pinInput, statusEl, stateEl, cityEl) => {
        if (!pinInput) return;
        const onPinUpdate = () => {
            const digits = pinInput.value.replace(/\D+/g, '');
            if (digits.length === 6) {
                verifyPincodeOnce(pinInput, statusEl, stateEl, cityEl);
            } else {
                setPinError(statusEl, '');
            }
        };
        pinInput.addEventListener('input', onPinUpdate);
        pinInput.addEventListener('change', onPinUpdate);
    };

    bindPincodeField(billingPinInput, billingPinStatus, billingStateSelect, billingCityInput);
    bindPincodeField(shippingPinInput, shippingPinStatus, shippingStateSelect, shippingCityInput);

    if (shipDifferentCheckbox && shippingFields) {
        shipDifferentCheckbox.addEventListener('change', (e) => {
            if (e.target.checked) {
                shippingFields.classList.remove('hidden');
                shippingFields.querySelectorAll('input, textarea, select').forEach((el) => {
                    el.required = true;
                });
            } else {
                shippingFields.classList.add('hidden');
                shippingFields.querySelectorAll('input, textarea, select').forEach((el) => {
                    el.required = false;
                });
                setPinError(shippingPinStatus, '');
            }
        });
    }

    if (!placeOrderBtn || !checkoutForm) return;

    placeOrderBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        clearMessage();

        if (!checkoutForm.checkValidity()) {
            checkoutForm.reportValidity();
            return;
        }

        if (cart.length === 0) {
            showMessage('Your cart is empty.');
            return;
        }

        const shipDifferent = Boolean(shipDifferentCheckbox && shipDifferentCheckbox.checked);
        const activePinInput = shipDifferent ? shippingPinInput : billingPinInput;
        const activePinStatus = shipDifferent ? shippingPinStatus : billingPinStatus;
        const cleanActivePin = activePinInput ? activePinInput.value.replace(/\D+/g, '').trim() : '';

        // If already cached as invalid, fail fast without an extra request
        if (pinCache.has(cleanActivePin) && !pinCache.get(cleanActivePin).serviceable) {
            const invalidMsg = pinCache.get(cleanActivePin).message;
            setPinError(activePinStatus, invalidMsg);
            showMessage(invalidMsg);
            return;
        }

        const formData = new FormData(checkoutForm);
        const paymentMethodInput = document.querySelector('input[name="payment_method"]:checked');
        const paymentMethod = paymentMethodInput ? paymentMethodInput.value : 'upi';

        if (paymentMethod !== 'upi' && paymentMethod !== 'online') {
            showMessage('Please select an online payment method (UPI, Card, or NetBanking).');
            return;
        }

        // Immediate button + full-screen loader feedback; backend verifies PIN + cart + creates Razorpay order in 1 call
        setSubmitting(true, 'Preparing Payment...');
        showLoader('Preparing Secure Checkout...', 'Validating your order details and connecting to Razorpay.');

        const razorpayReady = await ensureRazorpayLoaded();
        if (!razorpayReady || typeof window.Razorpay === 'undefined') {
            hideLoader();
            showMessage('Payment gateway script could not load. Please check your internet connection and try again.');
            setSubmitting(false, 'Place Order');
            return;
        }

        const cartPayload = cart.map((item) => ({
            id: parseInt(item.id, 10) || 0,
            title: item.title || '',
            quantity: parseInt(item.quantity, 10) || 1,
        }));

        const data = new URLSearchParams();
        data.append('action', 'tattvah_create_razorpay_order');
        data.append('nonce', nonce);
        data.append('billing_first_name', formData.get('billing_first_name') || '');
        data.append('billing_last_name', formData.get('billing_last_name') || '');
        data.append('billing_email', formData.get('billing_email') || '');
        data.append('billing_phone', formData.get('billing_phone') || '');
        data.append('billing_address', formData.get('billing_address') || '');
        data.append('billing_city', formData.get('billing_city') || '');
        data.append('billing_state', formData.get('billing_state') || '');
        data.append('billing_postcode', formData.get('billing_postcode') || '');
        data.append('ship_to_different', shipDifferent ? '1' : '0');
        if (shipDifferent) {
            data.append('shipping_first_name', formData.get('shipping_first_name') || '');
            data.append('shipping_last_name', formData.get('shipping_last_name') || '');
            data.append('shipping_address', formData.get('shipping_address') || '');
            data.append('shipping_city', formData.get('shipping_city') || '');
            data.append('shipping_state', formData.get('shipping_state') || '');
            data.append('shipping_postcode', formData.get('shipping_postcode') || '');
        }
        data.append('order_notes', formData.get('order_notes') || '');
        data.append('payment_method', paymentMethod);
        data.append('cart', JSON.stringify(cartPayload));

        try {
            const createRes = await fetch(ajaxUrl, {
                method: 'POST',
                body: data,
            });
            const createResult = await createRes.json();

            if (!createResult.success || !createResult.data || !createResult.data.razorpay_order_id) {
                hideLoader();
                showMessage((createResult.data && createResult.data.message) || 'Unable to initiate payment.');
                setSubmitting(false, 'Place Order');
                return;
            }

            const rzpData = createResult.data;
            const fullName = `${formData.get('billing_first_name') || ''} ${formData.get('billing_last_name') || ''}`.trim();

            const reportPaymentAbandoned = (eventType, extra = {}) => {
                try {
                    const logData = new URLSearchParams();
                    logData.append('action', 'tattvah_mark_payment_abandoned');
                    logData.append('nonce', nonce);
                    logData.append('wp_order_id', String(rzpData.wp_order_id));
                    logData.append('order_key', rzpData.order_key);
                    logData.append('event_type', eventType);
                    if (extra.error_description) logData.append('error_description', extra.error_description);
                    if (extra.error_code) logData.append('error_code', extra.error_code);
                    if (extra.razorpay_payment_id) logData.append('razorpay_payment_id', extra.razorpay_payment_id);
                    fetch(ajaxUrl, { method: 'POST', body: logData, keepalive: true }).catch(() => {});
                } catch (err) {
                    // Non-blocking audit call
                }
            };

            let paymentFailedReported = false;
            const options = {
                key: rzpData.key_id || config.razorpay_key_id,
                amount: rzpData.amount,
                currency: rzpData.currency || 'INR',
                name: config.store_name || 'Tattvah',
                description: rzpData.is_penny_test
                    ? `Order ${rzpData.order_num} (Penny Test)`
                    : `Order ${rzpData.order_num}`,
                order_id: rzpData.razorpay_order_id,
                prefill: {
                    name: fullName,
                    email: formData.get('billing_email') || '',
                    contact: formData.get('billing_phone') || '',
                },
                theme: {
                    color: config.brand_color || '#174C3C',
                },
                handler: async (rzpResponse) => {
                    setSubmitting(true, 'Verifying Payment...');
                    showLoader(
                        'Verifying Payment & Confirming Order...',
                        'Please wait a moment while we confirm your transaction and prepare your receipt. Do not refresh or close this window.'
                    );
                    try {
                        const verifyData = new URLSearchParams();
                        verifyData.append('action', 'tattvah_verify_razorpay_payment');
                        verifyData.append('nonce', nonce);
                        verifyData.append('wp_order_id', String(rzpData.wp_order_id));
                        verifyData.append('order_key', rzpData.order_key);
                        verifyData.append('razorpay_order_id', rzpResponse.razorpay_order_id || rzpData.razorpay_order_id);
                        verifyData.append('razorpay_payment_id', rzpResponse.razorpay_payment_id || '');
                        verifyData.append('razorpay_signature', rzpResponse.razorpay_signature || '');

                        const verifyRes = await fetch(ajaxUrl, {
                            method: 'POST',
                            body: verifyData,
                        });
                        const verifyResult = await verifyRes.json();

                        if (verifyResult.success) {
                            cart = [];
                            localStorage.removeItem('tattvah_cart');
                            itemsContainer.innerHTML = '';
                            updateShippingSummary(0, 0, 0);
                            window.dispatchEvent(new CustomEvent('tattvah:sync-cart-drawer'));
                            showLoader('Order Confirmed!', 'Redirecting you to your order confirmation...');
                            setSubmitting(true, 'Order Placed');
                            if (verifyResult.data.redirect_url) {
                                window.location.href = verifyResult.data.redirect_url;
                            } else {
                                hideLoader();
                                showMessage('Order placed successfully!', true);
                            }
                        } else {
                            hideLoader();
                            showMessage((verifyResult.data && verifyResult.data.message) || 'Payment verification failed. Please contact support.');
                            setSubmitting(false, 'Place Order');
                        }
                    } catch (verifyErr) {
                        hideLoader();
                        showMessage('Unable to verify payment right now. If debited, please check with support for Order ' + rzpData.order_num);
                        setSubmitting(false, 'Place Order');
                    }
                },
                modal: {
                    ondismiss: () => {
                        hideLoader();
                        if (!paymentFailedReported) {
                            reportPaymentAbandoned('modal_dismissed');
                            showMessage('Payment cancelled. Your order was not placed — you can retry anytime.');
                        }
                        setSubmitting(false, 'Place Order');
                    },
                },
            };

            const rzp = new window.Razorpay(options);
            rzp.on('payment.failed', (failure) => {
                hideLoader();
                paymentFailedReported = true;
                const errObj = (failure && failure.error) || {};
                const desc = errObj.description || 'Payment failed. Please try another payment method.';
                reportPaymentAbandoned('payment_failed', {
                    error_description: desc,
                    error_code: errObj.code || '',
                    razorpay_payment_id: (errObj.metadata && errObj.metadata.payment_id) || '',
                });
                showMessage('Payment Failed: ' + desc);
                setSubmitting(false, 'Place Order');
            });
            hideLoader();
            rzp.open();
        } catch (err) {
            hideLoader();
            showMessage('Error connecting to payment gateway. Please try again.');
            setSubmitting(false, 'Place Order');
        }
    });
});
