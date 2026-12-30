<?php

// Prevent direct access.
if (! defined('ABSPATH')) {
    exit;
}

$labels = [
    'before' => __('Before', 'jobcapturepro'),
    'after'  => __('After', 'jobcapturepro'),
];

?>

<section class="jcp-before-after jcp:mt-6 jcp:pb-4 jcp:font-['Inter','SF_Pro_Text',-apple-system,BlinkMacSystemFont,'Segoe_UI',sans-serif]" aria-label="<?php esc_attr_e('Before and after photos', 'jobcapturepro'); ?>">
    <article class="jcp-plugin-card jcp:group jcp:bg-white jcp:rounded-2xl jcp:p-2 jcp:border jcp:border-[#e5e7eb] jcp:shadow-[0_1px_3px_rgba(0,0,0,0.04),0_4px_12px_-4px_rgba(0,0,0,0.06)]">

        <div class="jcp-before-after__photos">
            <?php foreach ($labels as $phase => $label) : ?>
                <figure class="jcp-before-after__photo">
                    <figcaption class="jcp-before-after__label"><?php echo esc_html($label); ?></figcaption>
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin-controlled template output
                    echo JobCapturePro_Template::render_template('checkin-gallery', [
                        'image_urls'  => array_column($photos[$phase], 'url'),
                        'image_alts'  => array_column($photos[$phase], 'alt'),
                        'eager_image' => false,
                    ]);
                    ?>
                </figure>
            <?php endforeach; ?>
        </div>

        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin-controlled template output
        echo JobCapturePro_Template::render_template('checkin-card-body', ['checkin' => $checkin]);
        ?>

    </article>
</section>
