/*
 * UiEffects class - the selected features that use jQuery.
 * React builds the pages; jQuery adds small DOM effects on top:
 *   - scroll back to the top when the page changes
 *   - fade a new message in so the user notices it
 *   - hide a success message after a few seconds
 */
class UiEffects {
    static scrollToTop() {
        $('html, body').stop(true).animate({ scrollTop: 0 }, 250);
    }

    static highlightMessages() {
        $('.notice').hide().fadeIn(300);
        setTimeout(() => $('.notice.success').fadeOut(600), 4000);
    }
}
