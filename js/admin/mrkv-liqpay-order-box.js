( function () {
	// LiqPay order box: finalize or cancel a hold (the page reloads to show the new order state).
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
} )();
