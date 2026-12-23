// Filter of the menu: vegetarian, vegan, halal, spicy. Vegan dishes also count as vegetarian.
document.addEventListener( 'click', function ( e ) {
	var chip = e.target.closest && e.target.closest( '[data-ebsk-filter]' );
	if ( ! chip ) {
		return;
	}
	var menu = chip.closest( '.ebsk-menu' );
	var want = chip.getAttribute( 'data-ebsk-filter' );
	menu.querySelectorAll( '[data-ebsk-filter]' ).forEach( function ( b ) {
		var on = b === chip;
		b.classList.toggle( 'is-active', on );
		b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
	} );
	menu.querySelectorAll( '.ebsk-cat' ).forEach( function ( cat ) {
		var any = false;
		cat.querySelectorAll( '.ebsk-dish' ).forEach( function ( d ) {
			var labels = ( d.getAttribute( 'data-ebsk-labels' ) || '' ).split( ' ' );
			var show = ! want || labels.indexOf( want ) !== -1 || ( want === 'vegetarisch' && labels.indexOf( 'vegan' ) !== -1 );
			d.hidden = ! show;
			any = any || show;
		} );
		cat.hidden = ! any;
	} );
} );
