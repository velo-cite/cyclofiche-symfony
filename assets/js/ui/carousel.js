function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}

/**
 * Carrousel de photos léger : défilement horizontal aimanté (glisser au doigt), boutons ‹ › et points.
 * Même structure HTML que templates/_partials/carousel.html.twig.
 */
export function carouselHtml(photos, { alt = 'Photo', height = 'h-32', link = true } = {}) {
    const many = photos.length > 1;
    const slides = photos.map((photo, i) => {
        const img = `<img src="${escapeHtml(photo.url)}" alt="${escapeHtml(alt)} (${i + 1}/${photos.length})" class="carousel-img ${height}" loading="lazy">`;
        return link
            ? `<a class="carousel-slide" data-carousel-slide href="${escapeHtml(photo.url)}" target="_blank" rel="noopener">${img}</a>`
            : `<div class="carousel-slide" data-carousel-slide>${img}</div>`;
    }).join('');

    return `
        <div class="carousel" data-carousel>
            <div class="carousel-track" data-carousel-track>${slides}</div>
            ${many ? `
                <button type="button" class="carousel-btn carousel-btn--prev" data-carousel-prev aria-label="Photo précédente">‹</button>
                <button type="button" class="carousel-btn carousel-btn--next" data-carousel-next aria-label="Photo suivante">›</button>
                <div class="carousel-dots">
                    ${photos.map((_, i) => `<button type="button" class="carousel-dot${i === 0 ? ' is-active' : ''}" data-carousel-dot="${i}" aria-label="Photo ${i + 1}"></button>`).join('')}
                </div>` : ''}
        </div>`;
}

/**
 * Active les carrousels présents dans root.
 */
export function initCarousels(root = document) {
    root.querySelectorAll('[data-carousel]').forEach((carousel) => {
        if (carousel.dataset.carouselReady) return;
        carousel.dataset.carouselReady = '1';

        const track = carousel.querySelector('[data-carousel-track]');
        const slides = [...carousel.querySelectorAll('[data-carousel-slide]')];
        const dots = [...carousel.querySelectorAll('[data-carousel-dot]')];
        const prev = carousel.querySelector('[data-carousel-prev]');
        const next = carousel.querySelector('[data-carousel-next]');
        if (slides.length < 2) return;

        const current = () => Math.round(track.scrollLeft / track.clientWidth);
        const goTo = (index) => {
            const target = (index + slides.length) % slides.length;
            track.scrollTo({ left: target * track.clientWidth, behavior: 'smooth' });
        };
        const update = () => {
            const index = current();
            dots.forEach((dot, i) => dot.classList.toggle('is-active', i === index));
        };

        prev?.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); goTo(current() - 1); });
        next?.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); goTo(current() + 1); });
        dots.forEach((dot) => dot.addEventListener('click', (e) => { e.preventDefault(); e.stopPropagation(); goTo(Number(dot.dataset.carouselDot)); }));
        track.addEventListener('scroll', () => window.requestAnimationFrame(update), { passive: true });
        carousel.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') goTo(current() - 1);
            if (e.key === 'ArrowRight') goTo(current() + 1);
        });
    });
}
