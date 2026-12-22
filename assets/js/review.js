/**
 * The "leave a review" notice.
 *
 * Both buttons are real links to admin-post.php, so the notice still works with scripts off. With scripts on,
 * "Dismiss" is sent in the background and the notice fades away without reloading the page, and "Leave a review"
 * opens WordPress.org in a new tab while the notice closes.
 */
( function () {
	'use strict';

	var notice = document.getElementById( 'fieldengine-review' );
	if ( ! notice ) {
		return;
	}

	var closing = false;

	function close() {
		if ( closing ) {
			return;
		}
		closing = true;
		notice.classList.add( 'is-hiding' );
		window.setTimeout( function () {
			if ( notice.parentNode ) {
				notice.parentNode.removeChild( notice );
			}
		}, 320 );
	}

	notice.addEventListener( 'click', function ( event ) {
		var link = event.target.closest ? event.target.closest( '[data-fieldengine-review]' ) : null;
		if ( ! link || ! notice.contains( link ) ) {
			return;
		}

		if ( 'dismiss' === link.getAttribute( 'data-fieldengine-review' ) ) {
			event.preventDefault();
			if ( ! window.fetch ) {
				window.location.href = link.href;
				return;
			}
			// The request is answered with a redirect back to the admin; only that it was received matters.
			window.fetch( link.href, { credentials: 'same-origin', redirect: 'manual' } ).then( close, function () {
				window.location.href = link.href;
			} );
			return;
		}

		// "Leave a review": the link opens in a new tab and records the choice; the notice just goes away.
		close();
	} );
}() );
