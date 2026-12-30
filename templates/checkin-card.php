<?php

// Prevent direct access.
if (! defined('ABSPATH')) {
    exit;
}

$address_parts = explode(',', $checkin['address'] ?? '');
$city          = trim($address_parts[1] ?? '');
$state         = trim($address_parts[2] ?? '');
$state_abbr    = strlen($state) > 2 ? substr($state, 0, 2) : $state;
$image_urls    = jcp_checkin_image_urls($checkin);
$has_images    = ! empty($image_urls);
$has_gallery   = $has_images && count($image_urls) > 1;
$image_alts    = jcp_checkin_image_alts($checkin);
$eager_image   = $eager_image ?? false; // Set by checkins-slider.php for the cards in view on page load

?>

<article class="jcp-plugin-card swiper-slide jcp:group jcp:bg-white jcp:rounded-2xl jcp:p-2 jcp:border jcp:border-[#e5e7eb] jcp:shadow-[0_1px_3px_rgba(0,0,0,0.04),0_4px_12px_-4px_rgba(0,0,0,0.06)] jcp:transition-transform jcp:duration-200 jcp:hover:-translate-y-0.5">

    <?php if ($has_images) : ?>
    <div class="jcp-plugin-card__gallery"<?php if ($has_gallery) : ?> data-carousel<?php endif; ?>>
        <div class="jcp-plugin-card__gallery-inner">
            <?php foreach ($image_urls as $i => $url) : ?>
                <div class="jcp-plugin-card__slide <?php echo $i === 0 ? 'jcp:opacity-100 jcp:visible' : 'jcp:opacity-0 jcp:invisible'; ?>">
                    <img src="<?php echo esc_url($url); ?>"
                         alt="<?php echo esc_attr($image_alts[$i] ?? ''); ?>"
                         width="400"
                         height="260"
                         loading="<?php echo $eager_image && $i === 0 ? 'eager' : 'lazy'; ?>">
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($has_gallery) : ?>
            <button type="button" class="jcp-plugin-card__nav jcp-plugin-card__nav--prev jcp:left-2" aria-label="Previous image">
                <?php echo jcp_icon('chevron-left', 20); ?>
            </button>
            <button type="button" class="jcp-plugin-card__nav jcp-plugin-card__nav--next jcp:right-2" aria-label="Next image">
                <?php echo jcp_icon('chevron-right', 20); ?>
            </button>
            <div class="jcp-plugin-card__dots">
                <?php foreach ($image_urls as $i => $url) : ?>
                    <button type="button"
                            class="jcp-plugin-card__dot"
                            aria-label="<?php echo esc_attr('Image ' . ($i + 1)); ?>"></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="jcp-plugin-card__body jcp:p-4">
        <p class="jcp-plugin-card__description jcp:line-clamp-4 jcp:overflow-hidden" data-desc-text><?php echo nl2br(esc_html($checkin['description'] ?? '')); ?></p>
        <button type="button" class="jcp-plugin-card__toggle jcp:border-0 jcp:bg-transparent jcp:text-accent jcp:text-sm jcp:font-semibold jcp:p-0 jcp:cursor-pointer jcp:hover:underline" data-desc-toggle hidden aria-expanded="false">Read more</button>
        <hr class="jcp:border-0 jcp:border-t jcp:border-[#e5e7eb] jcp:my-4">
        <div class="jcp-plugin-card__meta">
            <span class="jcp-plugin-card__meta-item jcp-plugin-card__date">
                <?php echo jcp_icon('calendar', 14, 'jcp-plugin-card__meta-icon'); ?>
                <?php echo jcp_checkin_date_html($checkin); ?>
            </span>
            <span class="jcp-plugin-card__meta-item jcp-plugin-card__location">
                <?php echo jcp_icon('map-pin', 14, 'jcp-plugin-card__meta-icon'); ?>
                Near <?php echo esc_html($city . ', ' . $state_abbr); ?>
            </span>
        </div>
    </div>

</article>
