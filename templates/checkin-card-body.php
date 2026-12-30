<?php

// Prevent direct access.
if (! defined('ABSPATH')) {
    exit;
}

// The text under a check-in's photos. Shared by checkin-card.php and before-after.php.

$address_parts = explode(',', $checkin['address'] ?? '');
$city          = trim($address_parts[1] ?? '');
$state         = trim($address_parts[2] ?? '');
$state_abbr    = strlen($state) > 2 ? substr($state, 0, 2) : $state;

?>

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
