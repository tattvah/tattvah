import './trackOrder.scss';
import '../../src-utilities/header';
import '../../src-utilities/footer';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('tattvah-track-form');
    const input = document.getElementById('tattvah-track-input');
    const submitBtn = document.getElementById('tattvah-track-btn');
    const errorBox = document.getElementById('tattvah-track-error');
    const resultBox = document.getElementById('tattvah-track-result');

    if (!form || !input || !submitBtn || !errorBox || !resultBox) return;

    const createRow = (label, value) => {
        const row = document.createElement('div');
        row.className = 'flex justify-between items-center py-3 border-b border-gray-100 text-lg gap-4';
        const labelEl = document.createElement('span');
        labelEl.className = 'text-gray-500 font-medium';
        labelEl.textContent = label;
        const valEl = document.createElement('span');
        valEl.className = 'text-gray-900 font-semibold text-right';
        valEl.textContent = value;
        row.appendChild(labelEl);
        row.appendChild(valEl);
        return row;
    };

    const renderTrackingResult = (data) => {
        resultBox.innerHTML = '';

        const header = document.createElement('div');
        header.className = 'flex flex-wrap justify-between items-center gap-4 mb-6';

        const title = document.createElement('h2');
        title.className = 'text-2xl font-lora font-semibold text-brand-primary';
        title.textContent = data.type === 'awb'
            ? `AWB #${data.awb}`
            : `Order ${data.order_num}`;

        const badge = document.createElement('span');
        badge.className = 'px-4 py-1.5 rounded-full bg-bg-cream text-brand-primary border border-tattvah-peach font-semibold text-sm uppercase tracking-wider';
        badge.textContent = data.order_status || 'Processing';

        header.appendChild(title);
        header.appendChild(badge);
        resultBox.appendChild(header);

        const card = document.createElement('div');
        card.className = 'bg-[#faf9f8] rounded-lg border border-gray-200 p-6 mb-6';
        card.appendChild(createRow('Status Summary', data.message || data.order_status || 'Processing'));
        if (data.payment_status) {
            card.appendChild(createRow('Payment Status', data.payment_status));
        }
        if (data.awb) {
            card.appendChild(createRow('AWB Tracking Code', data.awb));
        }
        if (data.shipment_id) {
            card.appendChild(createRow('Shipment Reference', data.shipment_id));
        }
        if (data.courier_name) {
            card.appendChild(createRow('Courier Partner', data.courier_name));
        }
        if (data.edd) {
            card.appendChild(createRow('Estimated Delivery', data.edd));
        }
        resultBox.appendChild(card);

        if (Array.isArray(data.activities) && data.activities.length > 0) {
            const timelineWrap = document.createElement('div');
            timelineWrap.className = 'mb-6';

            const timelineHeading = document.createElement('h3');
            timelineHeading.className = 'text-xl font-lora font-semibold text-gray-800 mb-4';
            timelineHeading.textContent = 'Shipment Updates';
            timelineWrap.appendChild(timelineHeading);

            const list = document.createElement('ul');
            list.className = 'space-y-3 border-l-2 border-brand-primary pl-5';
            data.activities.forEach((act) => {
                const li = document.createElement('li');
                li.className = 'text-base';

                const lineTitle = document.createElement('div');
                lineTitle.className = 'font-semibold text-gray-900';
                lineTitle.textContent = act.activity || act.status || 'Shipment Update';

                const lineMeta = document.createElement('div');
                lineMeta.className = 'text-gray-500 text-sm';
                const parts = [act.date, act.location].filter(Boolean);
                lineMeta.textContent = parts.join(' • ');

                li.appendChild(lineTitle);
                if (parts.length > 0) {
                    li.appendChild(lineMeta);
                }
                list.appendChild(li);
            });
            timelineWrap.appendChild(list);
            resultBox.appendChild(timelineWrap);
        }

        if (data.tracking_url) {
            const ctaWrap = document.createElement('div');
            ctaWrap.className = 'text-center pt-2';

            const link = document.createElement('a');
            link.href = data.tracking_url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.className = 'inline-block px-8 py-4 bg-brand-primary text-white font-semibold uppercase tracking-widest text-sm rounded hover:bg-brand-secondary transition-colors';
            link.textContent = 'View Live Courier Journey on Shiprocket';
            ctaWrap.appendChild(link);
            resultBox.appendChild(ctaWrap);
        }

        resultBox.classList.remove('hidden');
    };

    const runLookup = async (query) => {
        const cleanQuery = query.trim();
        if (!cleanQuery) return;

        const config = window.tattvahTrackConfig || {};
        const ajaxUrl = config.ajax_url || '/wp-admin/admin-ajax.php';
        const nonce = config.nonce || '';

        errorBox.classList.add('hidden');
        resultBox.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Tracking...';

        try {
            const payload = new URLSearchParams();
            payload.append('action', 'tattvah_track_order');
            payload.append('nonce', nonce);
            payload.append('order_query', cleanQuery);

            const res = await fetch(ajaxUrl, {
                method: 'POST',
                body: payload,
            });
            const json = await res.json();

            if (json.success && json.data) {
                renderTrackingResult(json.data);
            } else {
                errorBox.textContent = (json.data && json.data.message) || 'No shipment found for that reference.';
                errorBox.classList.remove('hidden');
            }
        } catch (err) {
            errorBox.textContent = 'Unable to connect to the tracking service. Please try again.';
            errorBox.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Track Order';
        }
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        runLookup(input.value);
    });

    if (input.value.trim() !== '') {
        runLookup(input.value);
    }
});
