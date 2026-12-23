( function () {
	// Live preview of the checkout logo next to its select: variant, background and width.
	const cfg = window.MrkvLiqpayAdmin || {};
	const logoSelect = document.getElementById( 'woocommerce_morkva-liqpay_logo' );
	const logoWidth = document.getElementById( 'woocommerce_morkva-liqpay_logo_width' );

	if ( ! logoSelect || ! cfg.logos ) {
		return;
	}

	const preview = document.createElement( 'span' );
	preview.className = 'mrkv-liqpay-logo-preview';
	const img = document.createElement( 'img' );
	img.alt = 'LiqPay';
	preview.appendChild( img );
	logoSelect.insertAdjacentElement( 'afterend', preview );

	const update = () => {
		const variant = logoSelect.value;
		const width = Math.min( 200, Math.max( 16, parseInt( logoWidth && logoWidth.value, 10 ) || 100 ) );
		preview.hidden = ! cfg.logos[ variant ];
		preview.classList.toggle( 'is-dark', 'dark' === variant );
		if ( cfg.logos[ variant ] ) {
			img.src = cfg.logos[ variant ];
			img.style.width = width + 'px';
		}
	};

	logoSelect.addEventListener( 'change', update );
	if ( logoWidth ) {
		logoWidth.addEventListener( 'input', update );
	}
	update();
} )();
