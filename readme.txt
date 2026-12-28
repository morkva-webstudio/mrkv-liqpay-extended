=== morkva LiqPay – VISA/MasterCard, Apple Pay, Google Pay, Privat24 ===
Contributors: bandido, dpmine
Tags: liqpay, payment gateway, apple pay, google pay, privat24
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
WC tested up to: 11.3
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Accept LiqPay payments in WooCommerce: Visa/Mastercard, Apple Pay, Google Pay and Privat24, with holds, refunds and the block checkout.

== Description ==

**Accept payments from PrivatBank: by card, Apple Pay, Google Pay or Privat24.** The plugin connects your WooCommerce store to LiqPay; holds and refunds are managed right from the order.

= 👉 Why stores choose morkva LiqPay =

* **Works with the WooCommerce block checkout** (Checkout Blocks) and the classic checkout, and supports HPOS.
* **Holds.** Charge the money when the order ships, or release it — without opening the LiqPay account.
* **Refunds from the order screen,** full or partial.
* **Hryvnia, US dollar and euro.** LiqPay does the currency conversion. The payment page opens in Ukrainian or English, depending on the site language (Polylang and WPML supported).
* **Test mode for the administrator only.** Test on your live site while buyers do not see the method.
* **Every LiqPay callback is verified** by its signature; the buyer's personal data in the log is masked.
* **Support in Ukrainian.** Rated 5 out of 5 from 10 reviews.

[Documentation](https://docs.morkva.co.ua/uk/plugins) · [Pro version](https://morkva.co.ua/shop/woocommerce-liqpay-extended-pro/)

= 🛒 What your customers get =

* Payment by card, Apple Pay, Google Pay or Privat24 on the LiqPay payment page
* A clear payment purpose with the order number
* The National Cashback program ("Національний кешбек")
* PrivatBank installments ("Оплата частинами") — **Pro**
* Prepayment: part now, the rest on delivery; the balance is shown in the order email and in "My account" — **Pro**

= 📦 What your store gets =

**💳 Payments and orders**

* The order status after a successful payment is your choice
* A "LiqPay" box on the order screen: payment ID, payment method (card, Privat24, Apple Pay, Google Pay), card, hold
* A "Check payment status" button when a callback did not reach the site
* A payment purpose template: order number, buyer's first and last name
* The LiqPay logo at checkout: for a light or dark background, icon only, your own image, or none

**🔒 Holds**

* Finalize the full amount or less, or cancel the hold, from the order screen
* Cancel automatically when the order gets a status you choose
* Finalize automatically when the order gets a status you choose — **Pro**

**🧾 Fiscal receipts**

* Payment details (card, approval code, RRN) are saved to the order for PRRO plugins
* LiqPay PRRO: fiscal receipts by LiqPay — **Pro**
* Prepayment and postpayment statuses for morkva Checkbox receipts — **Pro**

= ⭐ Free or Pro =

**Free version** — card, Apple Pay, Google Pay and Privat24 payments through LiqPay, holds, refunds and payment status checks.

**Pro** adds: PrivatBank installments and prepayment as separate payment methods, automatic hold finalization, LiqPay PRRO and priority support.

[Pro version pricing →](https://morkva.co.ua/shop/woocommerce-liqpay-extended-pro/)

= 🛠️ For developers =

Hook: `mrkv_liqpay_language` — the payment page language when the setting is "Auto" (arguments: language code, order).

= 🔗 External services =

The plugin connects to the following services.

* **LiqPay** (www.liqpay.ua), a PrivatBank payment service — processes the payments. The buyer pays on the LiqPay payment page (www.liqpay.ua/api/3/checkout). The plugin calls the LiqPay API (www.liqpay.ua/api/request) when the payment status is checked, when a hold is finalized or cancelled, and when you refund an order. Sent: your public key and a request signature, the order number, amount, currency, the payment description (it contains the buyer's first and last name if you add them to the payment purpose template), the payment page language, and the return and callback addresses of your store. [Terms of use](https://www.liqpay.ua/uk/information/user), [privacy policy](https://privatbank.ua/personal-information).
* **morkva plugin list** (morkva.co.ua/wp-json/pluginManagement/v2) — a list of other morkva plugins on the settings screen, loaded when an administrator opens the settings and cached for 12 hours. No order, customer or settings data is sent; like every WordPress HTTP request, it carries your site address and WordPress version in the User-Agent header. [Terms of use](https://morkva.co.ua/publichna-oferta/), [privacy policy](https://morkva.co.ua/privacy-policy/).

== Installation ==

1. Install and activate the plugin. You need WooCommerce and a LiqPay merchant account.
2. Go to WooCommerce → Settings → Payments → morkva LiqPay (or "Settings" under the plugin on the Plugins screen).
3. Enter the public and private keys from your LiqPay account, choose the order status after payment and save.
4. To test first, turn on the test mode for the administrator and enter the test keys. Questions — support@morkva.co.ua

== Frequently Asked Questions ==

= Does it work with the block checkout? =

Yes, with the Cart and Checkout blocks and with the classic checkout.

= Which currencies are supported? =

UAH, USD and EUR. The order is sent to LiqPay in the store currency; LiqPay does the conversion.

= Can buyers pay in installments? =

Yes, in Pro: PrivatBank installments ("Оплата частинами") as a separate payment method, with the maximum number of payments and the minimum and maximum order amount.

= How can I test without real payments? =

Turn on the test mode for the administrator and enter the LiqPay test keys. While it is on, only administrators see the LiqPay method at checkout and pay with the test keys; buyers do not see the method.

= What is a hold and how long does it last? =

The money is reserved on the buyer's card and charged when you finalize the hold. A hold lasts 30 days; after that LiqPay finalizes it automatically.

= The payment went through, but the order is still pending =

The order is updated by the LiqPay callback. If the callback did not reach the site, press "Check payment status" in the LiqPay box on the order screen.

= Do I need to set the callback URL in the LiqPay account? =

No. The plugin sends the callback address with every payment. It must stay reachable: not blocked by a firewall or a maintenance mode.

= How do I return buyers to my site automatically after payment? =

By default LiqPay shows its result page with a button back to your site. To send buyers to your "Thank you" page automatically, ask LiqPay support to turn on auto redirect for your shop. The plugin already sends the return address.

= How do I connect the National Cashback program? =

Request the Merchant ID and Terminal ID from LiqPay support and enter them in the plugin settings.

= Are payments fiscalized? =

Pro can send the receipt data to LiqPay PRRO. The plugin also saves the payment details (card, approval code, RRN) to the order, so morkva Checkbox and other PRRO plugins can use them.

== Screenshots ==

1. Checkout block: LiqPay with its logo among the payment methods. The classic checkout is supported too.
2. Paid order: the LiqPay box with the payment method, card, approval code, RRN, commission and payment ID.
3. Payment on hold: finalize the full amount or less, or cancel the hold, right from the order.
4. Refund through LiqPay from the order screen, full or partial.
5. "Check payment status": ask LiqPay about the payment when a callback did not reach the site.
6. Settings: payment purpose template, payment page language, API keys and the order status after payment.
7. Settings: test mode, holds and the LiqPay logo at checkout.

== Changelog ==

= 1.1.1 =
* [new] кнопка «Перевірити статус» оплати на замовленні
* [new] зберігаємо ID платежу LiqPay і спосіб оплати (картка, Privat24, Apple Pay, Google Pay)
* [new] вибір мови сторінки оплати: авто, українська, англійська
* [ui] один блок «LiqPay» на замовленні: дані оплати і холд разом
* [ui] логотип LiqPay на чекауті: один вибір, висота 24 px і прев'ю
* [ui] оновили шапку й сайдбар налаштувань
* [ui] тестовий режим і холди на своїх місцях, унизу довідка про повернення на сайт, колбек і журнал
* [ux] «Налаштування» на сторінці «Плагіни» замість пункту в головному меню
* [fix] персональні дані покупця в журналі замасковані
* [fix] у блоці LiqPay сума під час холду підписана «Заблоковано», а не «Списано»
* [fix] блок LiqPay показує справді списану суму, а скасований холд не підписує «Списано»
* [fix] уточнили підказку про холд: за статусом замовлення він лише скасовується

= 1.1.0 =
* [fix] прибрали російський переклад
* [dev] перенесли завантаження платіжного шлюзу, обробників замовлень і очищення журналів на відповідні події WooCommerce та WordPress
* [dev] усунули повторну ініціалізацію платіжних шлюзів під час обробки замовлень

= 1.0.17 =
* [new] оптимізували завантаження методів оплати
* [fix] виправили зміну статусу замовлення скасованого з холдом
* [fix] виправили дублювання нотатки та листа замовлення

= 1.0.16 =
* [fix] виправили помилку старих замовленнях з вимкненим методом оплати
* [fix] виправили повернення коштів за оплачене замовлення
* [fix] виправили списання hold

= 1.0.15 =
* [dev] перевірили сумісність з WordPress 7.2

= 1.0.14 =
* [fix] виправлення приховання лого у переліку оплат

= 1.0.13 =
* [fix] виправлення безпеки запитів

= 1.0.12 =
* [new] додали Requires Plugins: woocommerce
* [new] оновили перевірку наявності woocommerce

= 1.0.11 =
* [new] додали налаштування мова сторінки оплати LiqPay 

= 1.0.10 =
* [fix] виправили посилання на отримання Callback

= 1.0.9 =
* [fix] виправили функціонал видалення файлу логу

= 1.0.8 =
* [fix] callback від LiqPay тепер криптографічно перевіряється

= 1.0.7 =
* [new] додали функціонал скасування платежу
* [new] оптимізували запити отримання даних
* [new] оптимізували налаштування

= 1.0.6 =
* [new] додавли перевірку ключів callback
* [new] додавли обробку статусів очікування callback

= 1.0.5 =
* [fix] виправили отримання callback

= 1.0.4 =
* [new] збільшили термін очищення логу

= 1.0.3 =
* [new] додали запис статуса оплати у мета

= 1.0.2 =
* [new] додали збереження логу запитів та callback від LiqPay
* [new] додали скасування холду при зміні статусу

= 1.0.1 =
* WP 7.0 - сумісний

= 1.0.0 =
* [new] додали налаштування "призначення платежу"

= 0.9.2 =
* [new] розширили тестовий режим "Тільки для адмінів" 

= 0.9.1 =
* [ui] зміни в налаштуваннях

= 0.9.0 =
* [ui] зміни в інтерфейсі

= 0.8.8 =
* [new] додали підтримку статусу Платіж на перевірці

= 0.8.7 =
* [fix] змінили метод отримання замовлення по номеру

= 0.8.6 =
* [new] додали підтримку програми "Національний кешбек"

= 0.8.5 =
* WP 6.9 - сумісний

= 0.8.4 =
* [fix] виправили переклад

= 0.8.3 =
* [fix] прибрали очищення кошику перед оплатою

= 0.8.2 =
* WP 6.8 - сумісний
* WooCommerce 9.8 - сумісний

= 0.8.1 =
* [new] додали налаштування Hold

= 0.8.0 =
* [new] додали запис параметрів rrn_debit та authcode_debit для формування чеків
* [fix] виправили deprecated-функції
* перевірили сумісність з WooCommerce 9.6

= 0.7.2 =
* [new] додали налаштування статуса замовлення після успішної оплати

= 0.7.1 =
* WP 6.7 - сумісний
* WooCommerce 9.4 - сумісний

= 0.7.0 =
* [ui] невеликі зміни в інтерфейсі
* [new] додали лого Лікпей до налаштувань

= 0.6.1 =
* WP 6.6 - сумісний

= 0.6.0 =
* [new] додали підтримку Checkout Blocks

= 0.5.2 =
* WooCommerce 8.8 - сумісний
* WP 6.5 - сумісний

= 0.5.1 =
* [new] виправили callback

= 0.5.0 =
* [new] додали запис sender_card_type

= 0.4.2 =
* [hotfix] виправили помилку callback

= 0.4.1 =
* [hotfix] виправили тестовий режим

= 0.4.0 =
* [new] додати тестовий режим лише для адмінів

= 0.3.3 =
* [new] додали збереження полів callback LiqPay

= 0.3.2 =
* [new] додали збереження полів sender_card_mask2 та sender_card_type

= 0.3.1 =
* [fix] виправили сумістність HPOS

= 0.3.0 =
* [new] додали підтримку High-Performance Order Storage (HPOS)

= 0.2.0 =
* [new] додали функціонал отримання і запису вартості замовлення в грн

= 0.0.2 =
* перевірено сумісність з WordPress 6.3