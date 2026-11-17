/**
 * The Field Engine: tabs and menu-icon preview on the Post Types / Taxonomies screens.
 */
( function () {
	var tabs = document.querySelectorAll( '.tfeng-ct-tabs button' );
	tabs.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			tabs.forEach( function ( b ) { b.classList.toggle( 'is-active', b === btn ); } );
			document.querySelectorAll( '.tfeng-ct-pane' ).forEach( function ( p ) { p.hidden = p.getAttribute( 'data-pane' ) !== btn.getAttribute( 'data-tab' ); } );
		} );
	} );
	// Live preview of the menu icon.
	var icon = document.getElementById( 'tfeng-ct-menu_icon' );
	if ( icon ) {
		icon.addEventListener( 'input', function () {
			icon.previousElementSibling.className = 'dashicons ' + ( icon.value.trim() || 'dashicons-admin-post' );
		} );
	}
} )();
