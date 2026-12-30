import Swiper from 'swiper';
import { Navigation, Autoplay } from 'swiper/modules';
import { initCardCarousels, initDescriptionToggles } from './card-interactions.js';

/**
 * Initialize the check-ins Swiper slider within a root element.
 * Returns { swiper, refresh } or null when no slider markup is present.
 */
export function initCheckinsSlider(root, { onReachEnd } = {}) {
    const sliderEl = root.querySelector('.jcp-plugin-slider .swiper');
    if (!sliderEl) return null;

    const sliderWrap = root.querySelector('.jcp-plugin-slider');

    // Cards out of view have lazy photos, which browsers may only request once
    // the card is already sliding in. Request the next set of cards' first
    // photos ahead of that, when the slider is on screen and being used.
    const loadUpcomingPhotos = (swiper) => {
        if (sliderEl.getBoundingClientRect().top > window.innerHeight) return;
        const end = swiper.activeIndex + 2 * swiper.params.slidesPerView;
        [...swiper.slides].slice(0, end).forEach((slide) => {
            const photo = slide.querySelector('.jcp-plugin-card__slide img');
            if (photo) photo.setAttribute('loading', 'eager');
        });
    };

    const swiper = new Swiper(sliderEl, {
        modules: [Navigation, Autoplay],
        slidesPerView: 1,
        spaceBetween: 24,
        autoplay: {
            delay: 5000,
            disableOnInteraction: false,
            pauseOnMouseEnter: true,
        },
        breakpoints: {
            640: { slidesPerView: 2 },
            1280: { slidesPerView: 3 },
        },
        navigation: {
            nextEl: sliderWrap.querySelector('.jcp-plugin-slider__btn--next'),
            prevEl: sliderWrap.querySelector('.jcp-plugin-slider__btn--prev'),
        },
        on: {
            slideChange: loadUpcomingPhotos,
            reachEnd: () => {
                if (typeof onReachEnd === 'function') onReachEnd();
            },
        },
    });

    // Before the first move too: a mouse over the slider, or a finger on it
    sliderWrap.addEventListener('pointerenter', () => loadUpcomingPhotos(swiper));

    // Recount cards, recalculate widths, init new carousels/toggles
    const refresh = () => {
        swiper.update();
        initCardCarousels(root);
        initDescriptionToggles(root);
    };

    initCardCarousels(root);
    initDescriptionToggles(root);

    return { swiper, refresh };
}
