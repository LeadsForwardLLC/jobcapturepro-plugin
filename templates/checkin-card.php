<?php

// Prevent direct access.
if (! defined('ABSPATH')) {
    exit;
}

$image_urls = jcp_checkin_image_urls($checkin);

?>

<article class="jcp-plugin-card swiper-slide jcp:group jcp:bg-white jcp:rounded-2xl jcp:p-2 jcp:border jcp:border-[#e5e7eb] jcp:shadow-[0_1px_3px_rgba(0,0,0,0.04),0_4px_12px_-4px_rgba(0,0,0,0.06)] jcp:transition-transform jcp:duration-200 jcp:hover:-translate-y-0.5">

    <?php
    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin-controlled template output
    if (! empty($image_urls)) {
        echo JobCapturePro_Template::render_template('checkin-gallery', [
            'image_urls'  => $image_urls,
            'image_alts'  => jcp_checkin_image_alts($checkin),
            'eager_image' => $eager_image ?? false, // Set by checkins-slider.php for the cards in view on page load
        ]);
    }

    echo JobCapturePro_Template::render_template('checkin-card-body', ['checkin' => $checkin]);
    // phpcs:enable
    ?>

</article>
