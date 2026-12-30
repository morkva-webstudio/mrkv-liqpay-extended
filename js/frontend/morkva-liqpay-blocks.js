const settings_mrkv_liqpay = window.wc.wcSettings.getSetting( 'morkva-liqpay_data', {} );
const label_mrkv_liqpay = window.wp.htmlEntities.decodeEntities( settings_mrkv_liqpay.title );

const htmlToElem_mrkv_liqpay = ( html ) => wp.element.RawHTML( { children: html } );

const Mrkv_Liqpay_Gateway = {
    name: 'morkva-liqpay',
    label: window.wp.element.createElement(() =>
      window.wp.element.createElement(
        "span",
        { style: { display: 'inline-flex', alignItems: 'center', gap: '12px' } },
        label_mrkv_liqpay,
        settings_mrkv_liqpay.icon ? window.wp.element.createElement("img", {
          src: settings_mrkv_liqpay.icon,
          alt: label_mrkv_liqpay,
          style: settings_mrkv_liqpay.icon_height ? { height: settings_mrkv_liqpay.icon_height + 'px', maxHeight: settings_mrkv_liqpay.icon_height + 'px', width: 'auto', maxWidth: '100%' } : undefined, // WooCommerce caps label images at 24px (max-height)
        }) : null
      )
    ),
    content: htmlToElem_mrkv_liqpay(settings_mrkv_liqpay.description),
    edit: htmlToElem_mrkv_liqpay(settings_mrkv_liqpay.description),
    canMakePayment: () => true,
    ariaLabel: label_mrkv_liqpay,
    supports: {
        features: settings_mrkv_liqpay.supports,
    },
};
window.wc.wcBlocksRegistry.registerPaymentMethod( Mrkv_Liqpay_Gateway );
