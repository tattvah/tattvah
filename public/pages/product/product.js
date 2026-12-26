import './product.scss';
import '../../src-utilities/header';
import '../../src-utilities/footer';
import gsap, { ScrollTrigger } from 'gsap/all';
import Swiper from 'swiper/bundle';
import 'swiper/css/bundle';

gsap.registerPlugin(ScrollTrigger);
document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Swiper for Thumbnails
    const thumbSliderEl = document.querySelector('.sp-thumb-slider');
    const mainImg = document.getElementById('mainProductImg');
    let thumbSlider = null;

    if (thumbSliderEl) {
        thumbSlider = new Swiper('.sp-thumb-slider', {
            spaceBetween: 12,
            slidesPerView: 4,
            freeMode: true,
            watchSlidesProgress: true,
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
            breakpoints: {
                320: { slidesPerView: 3, spaceBetween: 8 },
                768: { slidesPerView: 4, spaceBetween: 12 }
            }
        });

        // 2. Handle Thumbnail Click (delegated so variant gallery swaps work seamlessly)
        thumbSliderEl.addEventListener('click', (e) => {
            const clickedImg = e.target.closest('.sp-thumb-item img');
            if (!clickedImg) return;
            if (mainImg) {
                mainImg.src = clickedImg.src;
            }
            thumbSliderEl.querySelectorAll('.swiper-slide').forEach(s => {
                s.style.opacity = '0.6';
                s.style.borderColor = 'transparent';
            });
            const slide = clickedImg.closest('.swiper-slide');
            if (slide) {
                slide.style.opacity = '1';
                slide.style.borderColor = '#111';
            }
        });

        const initialSlides = thumbSliderEl.querySelectorAll('.swiper-slide');
        if (initialSlides.length > 0) {
            initialSlides[0].style.opacity = '1';
            initialSlides[0].style.borderColor = '#111';
        }
    }

    // 3. Quantity Selector Logic
    const qtyInput = document.querySelector('input[type="number"]');
    const btnMinus = document.querySelector('.qty-minus');
    const btnPlus = document.querySelector('.qty-plus');

    if (qtyInput && btnMinus && btnPlus) {
        const getMaxStock = () => {
            const rawMax = qtyInput.getAttribute('max');
            const parsed = rawMax ? parseInt(rawMax, 10) : NaN;
            return Number.isFinite(parsed) && parsed > 0 ? parsed : null;
        };

        btnMinus.addEventListener('click', () => {
            let val = parseInt(qtyInput.value, 10) || 1;
            if (val > 1) {
                qtyInput.value = val - 1;
            }
        });

        btnPlus.addEventListener('click', () => {
            let val = parseInt(qtyInput.value, 10) || 1;
            const maxStock = getMaxStock();
            if (maxStock !== null && val >= maxStock) {
                qtyInput.value = maxStock;
                return;
            }
            qtyInput.value = val + 1;
        });

        qtyInput.addEventListener('change', () => {
            let val = parseInt(qtyInput.value, 10) || 1;
            if (val < 1) val = 1;
            const maxStock = getMaxStock();
            if (maxStock !== null && val > maxStock) val = maxStock;
            qtyInput.value = val;
        });
    }

    // 3B. Weight / Packaging Variations Selector (Image, Price, MRP, SKU & Cart)
    const varCards = document.querySelectorAll('.sp-var-card');
    const addToCartBtn = document.getElementById('sp-add-to-cart-btn');
    const buyNowBtn = document.getElementById('sp-buy-now-btn');
    const spSellingPriceEl = document.querySelector('.sp-selling-price');
    const spMrpEl = document.querySelector('.sp-mrp');
    const spSkuWrapEl = document.getElementById('sp-sku');
    const spSkuValEl = document.getElementById('sp-sku-value');
    const mainImgEl = document.getElementById('mainProductImg');

    if (varCards.length > 0) {
        varCards.forEach(card => {
            card.addEventListener('click', () => {
                varCards.forEach(c => c.classList.remove('is-active'));
                card.classList.add('is-active');

                const varPrice = parseFloat(card.dataset.varPrice) || 0;
                const varMrp = parseFloat(card.dataset.varMrp) || 0;
                const varLabel = card.dataset.varLabel || '';
                const varSlug = card.dataset.varSlug || '';
                const varSku = card.dataset.varSku || '';
                const varImage = card.dataset.varImage || '';

                if (spSellingPriceEl) {
                    spSellingPriceEl.textContent = 'Rs. ' + varPrice.toLocaleString();
                }
                if (spMrpEl) {
                    if (varMrp > varPrice) {
                        spMrpEl.textContent = 'Rs. ' + varMrp.toLocaleString();
                        spMrpEl.style.display = '';
                    } else {
                        spMrpEl.style.display = 'none';
                    }
                }

                // Update SKU
                const defaultSku = spSkuWrapEl ? (spSkuWrapEl.dataset.defaultSku || '') : '';
                const nextSku = varSku || defaultSku;
                if (spSkuWrapEl && spSkuValEl) {
                    if (nextSku) {
                        spSkuValEl.textContent = nextSku;
                        spSkuWrapEl.style.display = '';
                    } else {
                        spSkuWrapEl.style.display = 'none';
                    }
                }

                // Update Main Image & Variant Gallery Thumbnails
                let varImages = [];
                try {
                    const parsed = JSON.parse(card.dataset.varImages || '[]');
                    if (Array.isArray(parsed)) varImages = parsed.filter(Boolean);
                } catch (e) {}

                let defaultImages = [];
                if (thumbSliderEl) {
                    try {
                        const parsedDef = JSON.parse(thumbSliderEl.dataset.defaultImages || '[]');
                        if (Array.isArray(parsedDef)) defaultImages = parsedDef.filter(Boolean);
                    } catch (e) {}
                }

                const galleryToUse = varImages.length > 0 ? varImages : (defaultImages.length > 0 ? defaultImages : (varImage ? [varImage] : []));
                const defaultImg = mainImgEl ? (mainImgEl.dataset.defaultSrc || '') : '';
                const nextImg = galleryToUse[0] || varImage || defaultImg;

                if (mainImgEl && nextImg) {
                    mainImgEl.src = nextImg;
                }

                if (thumbSliderEl) {
                    const wrapper = thumbSliderEl.querySelector('.swiper-wrapper');
                    if (wrapper) {
                        wrapper.innerHTML = '';
                        galleryToUse.forEach((url, idx) => {
                            const slide = document.createElement('div');
                            slide.className = 'swiper-slide sp-thumb-item';
                            slide.style.opacity = idx === 0 ? '1' : '0.6';
                            slide.style.borderColor = idx === 0 ? '#111' : 'transparent';
                            const img = document.createElement('img');
                            img.src = url;
                            img.alt = 'Thumbnail';
                            slide.appendChild(img);
                            wrapper.appendChild(slide);
                        });
                    }
                    thumbSliderEl.style.display = galleryToUse.length > 1 ? '' : 'none';
                    if (thumbSlider) {
                        thumbSlider.update();
                        thumbSlider.slideTo(0, 0);
                    }
                }

                [addToCartBtn, buyNowBtn].forEach(btn => {
                    if (!btn) return;
                    const fallbackImg = btn.dataset.baseImage || '';
                    btn.dataset.price = String(varPrice);
                    btn.dataset.image = varImage || fallbackImg;
                    btn.dataset.sku = nextSku;
                    btn.dataset.varLabel = varLabel;
                    btn.dataset.varSlug = varSlug;
                });
            });
        });
    }

    function addProductFromButton(btn, openCheckout) {
        if (!btn) return;
        const maxStock = qtyInput && qtyInput.getAttribute('max') ? parseInt(qtyInput.getAttribute('max'), 10) : null;
        let qty = Math.max(1, parseInt(qtyInput ? qtyInput.value : '1', 10) || 1);
        if (maxStock !== null && qty > maxStock) qty = maxStock;

        const baseId = btn.dataset.baseId || '';
        const baseTitle = btn.dataset.baseTitle || '';
        const price = parseFloat(btn.dataset.price) || 0;
        const image = btn.dataset.image || btn.dataset.baseImage || '';
        const sku = btn.dataset.sku || '';
        const varLabel = btn.dataset.varLabel || '';
        const varSlug = btn.dataset.varSlug || '';

        const cartId = varSlug ? `${baseId}__${varSlug}` : baseId;
        const cartTitle = varLabel ? `${baseTitle} (${varLabel})` : baseTitle;

        if (!openCheckout && typeof window.addToCart === 'function') {
            window.addToCart(cartId, cartTitle, price, image, qty, maxStock);
            const updatedCart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
            const item = updatedCart.find(i => String(i.id) === String(cartId));
            if (item) {
                if (varLabel) item.variation = varLabel;
                if (sku) item.sku = sku;
                item.image = image;
                localStorage.setItem('tattvah_cart', JSON.stringify(updatedCart));
            }
            return;
        }

        const cart = JSON.parse(localStorage.getItem('tattvah_cart')) || [];
        const existing = cart.find(item => String(item.id) === String(cartId));
        if (existing) {
            existing.quantity = maxStock !== null ? Math.min(maxStock, existing.quantity + qty) : (existing.quantity + qty);
            existing.price = price;
            existing.image = image;
            if (varLabel) existing.variation = varLabel;
            if (sku) existing.sku = sku;
        } else {
            const entry = { id: cartId, title: cartTitle, price, image, quantity: qty };
            if (varLabel) entry.variation = varLabel;
            if (sku) entry.sku = sku;
            cart.push(entry);
        }
        localStorage.setItem('tattvah_cart', JSON.stringify(cart));
        if (openCheckout) {
            window.location.href = '/checkout/';
        }
    }

    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', () => addProductFromButton(addToCartBtn, false));
    }
    if (buyNowBtn) {
        buyNowBtn.addEventListener('click', () => addProductFromButton(buyNowBtn, true));
    }

    // 4. Initialize Other Products Slider
    if (document.querySelector('.other-products-slider')) {
        const otherProdSlider = new Swiper('.other-products-slider', {
            slidesPerView: 4,
            spaceBetween: 30,
            navigation: {
                nextEl: '.op-next',
                prevEl: '.op-prev',
            },
            breakpoints: {
                // Mobile
                320: { slidesPerView: 1, spaceBetween: 20 },
                // Tablet
                768: { slidesPerView: 2, spaceBetween: 20 },
                // Desktop
                1024: { slidesPerView: 4, spaceBetween: 30 }
            }
        });
    }

    // 5. GSAP Animations for Product Page
    // A. Main Product Layout Fade In
    const spMedia = document.querySelector('.sp-media');
    const spDetails = document.querySelector('.sp-details');
    
    if (spMedia && spDetails) {
        gsap.fromTo(spMedia, 
            { y: 30, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.8, ease: "power2.out", delay: 0.1 }
        );
        gsap.fromTo(spDetails, 
            { y: 30, opacity: 0 },
            { y: 0, opacity: 1, duration: 0.8, ease: "power2.out", delay: 0.3 }
        );
    }

    // B. Main Product Image Subtle Zoom
    const spMainImg = document.querySelector('.sp-main-image-wrapper img');
    if (spMainImg) {
        gsap.fromTo(spMainImg,
            { scale: 1.05 },
            { scale: 1, duration: 1.5, ease: "power2.out" }
        );
    }

    // C. Other Products Staggered Fade-in
    const opCards = document.querySelectorAll('.op-card');
    if (opCards.length > 0) {
        gsap.fromTo(opCards,
            { y: 50, opacity: 0 },
            {
                y: 0,
                opacity: 1,
                duration: 0.8,
                stagger: 0.15,
                ease: "power2.out",
                scrollTrigger: {
                    trigger: ".other-products-section",
                    start: "top 80%",
                }
            }
        );
    }
});


