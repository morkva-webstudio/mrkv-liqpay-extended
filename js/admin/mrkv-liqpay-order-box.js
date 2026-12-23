( function () {
	// LiqPay order box: finalize or cancel a hold (the page reloads to show the new order state),
	// "Check payment status" (the answer goes under the button; reload when the order changed).
	const cfg = window.MrkvLiqpayOrder || {};

	document.querySelectorAll( '.mrkv-liqpay-hold' ).forEach( ( box ) => {
		box.querySelectorAll( 'button[data-mrkv-hold]' ).forEach( ( button ) => {
			button.addEventListener( 'click', () => {
				const final = 'final' === button.dataset.mrkvHold;
				const body = new URLSearchParams( {
					action: final ? 'mrkv_liqpay_final_payment_hold' : 'mrkv_liqpay_cancel_payment_hold',
					order_id: box.dataset.mrkvOrder,
					nonce: box.dataset.mrkvNonce,
				} );
				if ( final ) {
					body.set( 'finalization_amount', box.querySelector( 'input[name="finalization_amount"]' ).value );
				}

				box.querySelectorAll( 'button' ).forEach( ( b ) => ( b.disabled = true ) );
				fetch( cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' } ).finally( () => window.location.reload() );
			} );
		} );
	} );

	document.querySelectorAll( '.mrkv-liqpay-status button' ).forEach( ( button ) => {
		const result = button.parentNode.querySelector( '.mrkv-liqpay-status__result' );

		button.addEventListener( 'click', () => {
			button.disabled = true;
			result.className = 'mrkv-liqpay-status__result';
			result.textContent = cfg.checking || '…';

			const body = new URLSearchParams( {
				action: cfg.statusAction,
				nonce: button.dataset.mrkvNonce,
				order_id: button.dataset.mrkvOrder,
			} );

			fetch( cfg.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' } )
				.then( ( r ) => r.json() )
				.then( ( res ) => {
					const tone = res.success ? res.data && res.data.tone : 'error';
					if ( tone ) {
						result.classList.add( 'is-' + tone );
					}
					result.textContent = ( res.data && res.data.message ) || '';
					if ( res.success && res.data.reload ) {
						window.location.reload();
					}
				} )
				.catch( ( e ) => {
					result.classList.add( 'is-error' );
					result.textContent = String( e );
				} )
				.finally( () => ( button.disabled = false ) );
		} );
	} );
} )();
