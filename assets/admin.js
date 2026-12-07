/**
 * Two small conveniences on the Typewright screens: fill the key from the plural
 * name while it is still empty, confirm a removal, and copy the export.
 */
( function () {
	var source = document.querySelector( '[data-typewright-slug-source]' );
	var target = document.querySelector( '[data-typewright-slug-target]' );

	if ( source && target ) {
		var touched = target.value !== '';

		target.addEventListener( 'input', function () {
			touched = true;
		} );

		source.addEventListener( 'input', function () {
			if ( touched ) {
				return;
			}

			target.value = source.value
				.toLowerCase()
				.replace( /[^a-z0-9]+/g, '_' )
				.replace( /^_+|_+$/g, '' )
				.slice( 0, 20 );
		} );
	}

	document.querySelectorAll( '[data-typewright-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! window.confirm( form.getAttribute( 'data-typewright-confirm' ) ) ) {
				event.preventDefault();
			}
		} );
	} );

	var copy = document.querySelector( '[data-typewright-copy]' );
	if ( copy && navigator.clipboard ) {
		copy.addEventListener( 'click', function () {
			var code = document.querySelector( copy.getAttribute( 'data-typewright-copy' ) );
			if ( ! code ) {
				return;
			}

			navigator.clipboard.writeText( code.innerText ).then( function () {
				copy.textContent = 'Copied';
				setTimeout( function () {
					copy.textContent = 'Copy to clipboard';
				}, 2000 );
			} );
		} );
	}
} )();
