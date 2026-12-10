import { escapeHtml } from '../utils.js';

// Neutral copy shown to visitors whenever content cannot be loaded, so a
// backend or configuration problem never makes the host page look broken.
const UNAVAILABLE_NOTICE = 'Check back later to see recent jobs in this area!';

/**
 * Mirrors JobCaptureProShortcodes::render_error_message() (JCPWPP-50):
 * visitors always get the same neutral notice and the error code is emitted
 * as data-jcp-error. WordPress additionally shows the technical message to
 * logged-in admins; the embed has no admin session, so the message and code
 * go to the browser console instead.
 */
export function renderErrorMessage(message, errorCode = '') {
    console.error(`JobCapturePro: ${message}${errorCode ? ` (${errorCode})` : ''}`);

    return `<div class="jobcapturepro-error" role="status" data-jcp-error="${escapeHtml(errorCode)}">
                <p>${UNAVAILABLE_NOTICE}</p>
            </div>`;
}

// Mirrors JobCaptureProShortcodes::render_no_checkins_message()
export function renderNoCheckinsMessage() {
    return '<p class="jobcapturepro-no-checkins">There are no job check-ins to display</p>';
}
