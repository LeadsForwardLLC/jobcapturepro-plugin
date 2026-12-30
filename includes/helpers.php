<?php

// Prevent direct access.
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Render a Lucide icon as an inline SVG.
 * Paths are sourced directly from lucide npm v0.575.0 node_modules.
 *
 * @param string $name   Icon name (e.g. 'calendar', 'map-pin').
 * @param int    $size   Width and height in pixels.
 * @param string $class  Additional CSS classes.
 * @return string        SVG HTML string.
 */
function jcp_icon($name, $size = 16, $class = '')
{
    // Icon inner SVG markup — extracted verbatim from lucide/dist/esm/icons/*.js
    $icons = [
        'calendar' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
        'map-pin'  => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'chevron-left'  => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'star'     => '<path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/>',
        'user'     => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'zap'      => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
        'circle-check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'credit-card'  => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>',
        'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
    ];

    if (! isset($icons[$name])) {
        return '';
    }

    $class_attr = $class !== '' ? ' class="' . esc_attr($class) . '"' : '';

    return sprintf(
        '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"%2$s aria-hidden="true">%3$s</svg>',
        (int) $size,
        $class_attr,
        $icons[$name]
    );
}

/**
 * The photos a check-in shows, in their original order, each URL once.
 *
 * The API's imageUrls (at most five) also lists photos marked as not visible.
 * When a check-in has any of those, its photos come from media[] instead: the
 * first five visible ones, using the web-sized copy when there is one.
 * Older check-ins can list the same photo several times. Everything that shows
 * photos reads this list, so photos, dots and alt text always line up.
 * Mirrored by checkinImageUrls() in src/core/utils.js.
 *
 * @param array $checkin The checkin data
 * @return string[]      Unescaped image URLs
 */
function jcp_checkin_image_urls($checkin)
{
    $media      = isset($checkin['media']) && is_array($checkin['media']) ? $checkin['media'] : [];
    $has_hidden = false;
    $visible    = [];

    foreach ($media as $item) {
        if (($item['type'] ?? 'image') !== 'image') {
            continue;
        }
        if (! empty($item['hidden'])) {
            $has_hidden = true;
            continue;
        }
        $visible[] = ! empty($item['webUrl']) ? $item['webUrl'] : ($item['url'] ?? '');
    }

    if ($has_hidden) {
        return array_slice(array_values(array_unique(array_filter($visible))), 0, 5);
    }

    $image_urls = $checkin['imageUrls'] ?? [];

    return is_array($image_urls) ? array_values(array_unique($image_urls)) : [];
}

/**
 * A check-in's date as <time datetime="2026-09-17">September 17, 2026</time>.
 *
 * Uses the job's completion date, else the date the check-in was created. Both
 * the datetime attribute and the text are in UTC, so they name the same day.
 * Mirrored by checkinDateHtml() in src/core/utils.js.
 *
 * @param array  $checkin  The checkin data
 * @param string $fallback Text to show, without the element, when there is no valid date
 * @return string          Escaped HTML
 */
function jcp_checkin_date_html($checkin, $fallback = '')
{
    $date      = ! empty($checkin['jobCompletedDate']) ? $checkin['jobCompletedDate'] : ($checkin['createdAt'] ?? '');
    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return esc_html($fallback);
    }

    return sprintf(
        '<time datetime="%s">%s</time>',
        esc_attr(gmdate('Y-m-d', $timestamp)),
        esc_html(gmdate('F j, Y', $timestamp))
    );
}

/**
 * Alt text for each of a check-in's photos, in the order of jcp_checkin_image_urls().
 *
 * Uses the alt text the API has for the photo (media[].altText, matched by
 * URL because the two lists can differ in order and length). A photo without
 * one gets "Roofing Installation in Chepachet, RI – photo 2", built from the
 * check-in's first tag, town and state. Never empty, and never the same twice
 * in one check-in. Mirrored by checkinImageAlts() in src/core/utils.js.
 *
 * @param array $checkin The checkin data
 * @return string[]      Unescaped alt text, one per image URL
 */
function jcp_checkin_image_alts($checkin)
{
    $image_urls = jcp_checkin_image_urls($checkin);
    $media      = isset($checkin['media']) && is_array($checkin['media']) ? $checkin['media'] : [];

    $alt_by_url = [];
    foreach ($media as $item) {
        $alt = trim((string) ($item['altText'] ?? ''));
        if ($alt === '') {
            continue;
        }
        foreach (['webUrl', 'url'] as $key) {
            if (! empty($item[$key]) && ! isset($alt_by_url[$item[$key]])) {
                $alt_by_url[$item[$key]] = $alt;
            }
        }
    }

    // Same town and state as the "Near ..." line on the card
    $address_parts = explode(',', $checkin['address'] ?? '');
    $city          = trim($address_parts[1] ?? '');
    $state         = substr(trim($address_parts[2] ?? ''), 0, 2);

    $fallback = trim((string) ($checkin['tags'][0]['tag'] ?? ''));
    if ($fallback === '') {
        $fallback = trim((string) ($checkin['industry'] ?? ''));
    }
    if ($fallback === '') {
        $fallback = 'Completed job';
    }
    // An address with no street holds the state where the town would be
    if (strlen($city) > 2 && $state !== '') {
        $fallback .= ' in ' . $city . ', ' . $state;
    }

    $alts = [];
    foreach ($image_urls as $i => $url) {
        $alt      = $alt_by_url[$url] ?? $fallback;
        $repeated = in_array($alt, $alts, true) || (! isset($alt_by_url[$url]) && count($image_urls) > 1);
        $alts[]   = $repeated ? $alt . ' – photo ' . ($i + 1) : $alt;
    }

    return $alts;
}

/**
 * A check-in's before and after photos, by the tag each photo has in JobCapturePro.
 *
 * Reads media[].phase from the API, which is "before", "during", "after" or
 * null. Leaves out photos marked as not visible, videos, and repeats of the
 * same photo. Uses the web-sized copy of a photo when there is one, like the
 * cards do.
 *
 * @param array $checkin The checkin data
 * @return array[]       ['before' => [...], 'after' => [...]], each a list of
 *                       ['url' => ..., 'alt' => ...] with unescaped values, or
 *                       an empty array unless there is at least one of each
 */
function jcp_checkin_before_after_photos($checkin)
{
    $media = isset($checkin['media']) && is_array($checkin['media']) ? $checkin['media'] : [];
    $media = array_filter($media, function ($item) {
        return empty($item['hidden']);
    });
    $urls  = ['before' => [], 'after' => []];

    foreach ($media as $item) {
        $phase = $item['phase'] ?? '';
        $url   = ! empty($item['webUrl']) ? $item['webUrl'] : ($item['url'] ?? '');

        if (! isset($urls[$phase]) || ($item['type'] ?? 'image') !== 'image' || $url === '') {
            continue;
        }
        if (! in_array($url, $urls[$phase], true)) {
            $urls[$phase][] = $url;
        }
    }

    if (empty($urls['before']) || empty($urls['after'])) {
        return [];
    }

    // Alt text for both sets together, so that no two photos share it
    $shown      = ['imageUrls' => array_merge($urls['before'], $urls['after']), 'media' => $media] + $checkin;
    $alt_by_url = array_combine(jcp_checkin_image_urls($shown), jcp_checkin_image_alts($shown));

    return array_map(function ($phase_urls) use ($alt_by_url) {
        return array_map(function ($url) use ($alt_by_url) {
            return ['url' => $url, 'alt' => $alt_by_url[$url]];
        }, $phase_urls);
    }, $urls);
}
