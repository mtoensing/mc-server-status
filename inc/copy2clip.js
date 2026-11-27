/* eslint-disable no-alert */
async function copyToClipboard( text ) {
	if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
		try {
			await window.navigator.clipboard.writeText( text );
			window.alert(
				wp.i18n.sprintf(
					/* translators: %s: Minecraft server address including port. */
					wp.i18n.__( 'Copied to clipboard: %s', 'mc-server-status' ),
					text
				)
			);
			return;
		} catch {
			// Clipboard access can be denied; offer manual copying below.
		}
	}

	window.prompt(
		wp.i18n.__( 'Copy this server address:', 'mc-server-status' ),
		text
	);
}

document.addEventListener( 'DOMContentLoaded', function () {
	document.addEventListener( 'click', function ( event ) {
		if ( ! event.target.classList.contains( 'mcsi-copy-address' ) ) {
			return;
		}

		event.preventDefault();

		const address = event.target.getAttribute( 'data-address' );
		if ( ! address ) {
			return;
		}

		const port = event.target.getAttribute( 'data-port' );
		copyToClipboard( port ? address + ':' + port : address );
	} );
} );
