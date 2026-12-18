/**
 * The Field Engine: tabs and menu-icon preview on the Post Types / Taxonomies screens.
 */
( function () {
	var tabs = document.querySelectorAll( '.fieldengine-ct-tabs button' );
	tabs.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			tabs.forEach( function ( b ) { b.classList.toggle( 'is-active', b === btn ); } );
			document.querySelectorAll( '.fieldengine-ct-pane' ).forEach( function ( p ) { p.hidden = p.getAttribute( 'data-pane' ) !== btn.getAttribute( 'data-tab' ); } );
		} );
	} );
	// Live preview of the menu icon.
	var icon = document.getElementById( 'fieldengine-ct-menu_icon' );
	if ( icon ) {
		icon.addEventListener( 'input', function () {
			icon.previousElementSibling.className = 'dashicons ' + ( icon.value.trim() || 'dashicons-admin-post' );
		} );
	}
} )();
