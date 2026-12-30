<?php

// Prevent direct access.
if (! defined('ABSPATH')) {
    exit;
}

// A set of photos, with arrows and dots when there is more than one. Shared by
// checkin-card.php and before-after.php; the callers skip it when there are none.
// Arrows and dots are wired by src/core/card-interactions.js.

$has_gallery = count($image_urls) > 1;

?>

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
