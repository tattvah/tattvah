import './frontPage.scss';
import './../../src-utilities/header';
import './../../src-utilities/footer';
import Swiper from 'swiper/bundle';
import 'swiper/css/bundle';

document.addEventListener("DOMContentLoaded", function () {
    // Hero Banner Slider (Autoplay + Manual Arrows)
    if (document.querySelector('.fp-hero-slider')) {
        new Swiper('.fp-hero-slider', {
            loop: true,
            speed: 800,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            navigation: {
                nextEl: '.fp-hero__nav--next',
                prevEl: '.fp-hero__nav--prev',
            },
            pagination: {
                el: '.fp-hero__pagination',
                clickable: true,
            },
        });
    }

    // Story Video Play Overlay
    const storyVideo = document.getElementById('fp-story-video');
    const storyPlayBtn = document.getElementById('fp-video-play-btn');
    const storyFrame = document.getElementById('fp-video-frame');

    if (storyVideo && storyPlayBtn && storyFrame) {
        storyPlayBtn.addEventListener('click', () => {
            storyVideo.play();
        });
        storyVideo.addEventListener('play', () => {
            storyFrame.classList.add('is-playing');
        });
        storyVideo.addEventListener('pause', () => {
            storyFrame.classList.remove('is-playing');
        });
        storyVideo.addEventListener('ended', () => {
            storyFrame.classList.remove('is-playing');
        });
    }

    // Newsletter Form Submission Logic
    const newsletterForm = document.getElementById('tattvah-newsletter-form');
    const submitBtn = document.getElementById('tattvah-newsletter-submit');
    const statusMsg = document.getElementById('tattvah-newsletter-msg');
    
    const scriptURL = 'https://script.google.com/macros/s/AKfycbx2a-fP_tyyvKWZ-de-PClXSHAPYtcbuDWjLLtmhDmzdlMqLcbzQLhxEpKH5wnI1BCd/exec';

    if (newsletterForm) {
        newsletterForm.addEventListener('submit', e => {
            e.preventDefault();
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Submitting...';

            fetch(scriptURL, { method: 'POST', body: new FormData(newsletterForm) })
                .then(response => {
                    statusMsg.innerHTML = '<span style="color:#174C3C;">Thank you for joining the Tattvah Sanctuary circle!</span>';
                    newsletterForm.reset();
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Join Sanctuary';
                    setTimeout(() => { statusMsg.innerHTML = ''; }, 5000);
                })
                .catch(error => {
                    // Google Apps Script redirect can sometimes cause CORS error even if it succeeds
                    statusMsg.innerHTML = '<span style="color:#174C3C;">Thank you for joining the Tattvah Sanctuary circle!</span>';
                    newsletterForm.reset();
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Join Sanctuary';
                    setTimeout(() => { statusMsg.innerHTML = ''; }, 5000);
                    console.error('Newsletter Error:', error.message);
                });
        });
    }
});