/**
 * Shared helpers for rendering check-in content.
 * Escaping mirrors WordPress esc_html() so client-rendered markup
 * matches the server-rendered PHP templates.
 */

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[ch]));
}

export function nl2br(text) {
    return escapeHtml(text).replace(/\n/g, '<br>');
}

// UTC formatter matching PHP's gmdate('F j, Y') used in checkin-card.php,
// so cards appended client-side render the same date as server-rendered ones.
const DATE_FORMAT = new Intl.DateTimeFormat('en-US', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    timeZone: 'UTC',
});

/**
 * A check-in's date as <time datetime="2026-09-17">September 17, 2026</time>,
 * or the escaped fallback text when there is no valid date. Mirrors
 * jcp_checkin_date_html() in includes/helpers.php.
 */
export function checkinDateHtml(checkin, fallback = '') {
    const date = new Date(checkin.jobCompletedDate || checkin.createdAt || NaN);
    if (isNaN(date.getTime())) return escapeHtml(fallback);
    return `<time datetime="${date.toISOString().slice(0, 10)}">${escapeHtml(DATE_FORMAT.format(date))}</time>`;
}

// "123 Main St, Venice, FL 34285" → "Venice, FL" (mirrors checkin-card.php)
export function cityStateFromAddress(address) {
    const parts = String(address || '').split(',');
    const city = (parts[1] || '').trim();
    const state = (parts[2] || '').trim();
    const stateAbbr = state.length > 2 ? state.substring(0, 2) : state;
    return `${city}, ${stateAbbr}`;
}

/**
 * The photos a check-in shows, in their original order, each URL once (older
 * check-ins can list the same photo several times). imageUrls also lists
 * photos marked as not visible, so a check-in with any of those shows its
 * first five visible photos from media[] instead. Mirrors
 * jcp_checkin_image_urls() in includes/helpers.php.
 */
export function checkinImageUrls(checkin) {
    const media = Array.isArray(checkin.media) ? checkin.media : [];
    const photos = media.filter((item) => (item?.type ?? 'image') === 'image');

    if (photos.some((item) => item?.hidden)) {
        const visible = photos
            .filter((item) => !item?.hidden)
            .map((item) => item?.webUrl || item?.url)
            .filter(Boolean);
        return [...new Set(visible)].slice(0, 5);
    }

    return Array.isArray(checkin.imageUrls) ? [...new Set(checkin.imageUrls)] : [];
}

/**
 * Alt text for each of a check-in's photos, in the order of checkinImageUrls().
 * Mirrors jcp_checkin_image_alts() in includes/helpers.php: the API's alt text
 * for the photo when it has one (media[].altText, matched by URL), else
 * "Roofing Installation in Chepachet, RI – photo 2". Never empty, and never
 * the same twice in one check-in.
 */
export function checkinImageAlts(checkin) {
    const imageUrls = checkinImageUrls(checkin);
    const media = Array.isArray(checkin.media) ? checkin.media : [];

    const altByUrl = new Map();
    media.forEach((item) => {
        const alt = String(item?.altText ?? '').trim();
        if (!alt) return;
        [item.webUrl, item.url].forEach((url) => {
            if (url && !altByUrl.has(url)) altByUrl.set(url, alt);
        });
    });

    const parts = String(checkin.address || '').split(',');
    const city = (parts[1] || '').trim();
    const state = (parts[2] || '').trim().substring(0, 2);

    let fallback = String(checkin.tags?.[0]?.tag ?? '').trim()
        || String(checkin.industry ?? '').trim()
        || 'Completed job';
    // An address with no street holds the state where the town would be
    if (city.length > 2 && state) fallback += ` in ${city}, ${state}`;

    const alts = [];
    imageUrls.forEach((url, i) => {
        const alt = altByUrl.get(url) ?? fallback;
        const repeated = alts.includes(alt) || (!altByUrl.has(url) && imageUrls.length > 1);
        alts.push(repeated ? `${alt} – photo ${i + 1}` : alt);
    });
    return alts;
}
