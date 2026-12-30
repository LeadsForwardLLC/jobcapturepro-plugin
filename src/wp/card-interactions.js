import { initCardCarousels, initDescriptionToggles } from '../core/card-interactions.js';

/**
 * WordPress entry for cards that are not in a slider (templates/before-after.php):
 * photo arrows, dots and "Read more". Safe next to the slider bundle on the
 * same page, since both skip what is already wired.
 */
initCardCarousels(document);
initDescriptionToggles(document);
