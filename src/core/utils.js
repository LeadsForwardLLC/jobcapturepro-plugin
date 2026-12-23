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

export function formatCheckinDate(timestamp) {
    if (!timestamp) return null;
    const date = new Date(timestamp);
    if (isNaN(date.getTime())) return null;
    return DATE_FORMAT.format(date);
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
 * Alt text for each of a check-in's photos, in the order of its imageUrls.
 * Mirrors jcp_checkin_image_alts() in includes/helpers.php: the API's alt text
 * for the photo when it has one (media[].altText, matched by URL), else
 * "Roofing Installation in Chepachet, RI – photo 2". Never empty, and never
 * the same twice in one check-in.
 */
export function checkinImageAlts(checkin) {
    const imageUrls = Array.isArray(checkin.imageUrls) ? checkin.imageUrls : [];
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
