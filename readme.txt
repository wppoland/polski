=== Polski for WooCommerce ===
Contributors: motylanogha
Tags: faktury, jpk, ksef, gpsr, polish
Requires at least: 6.9
Tested up to: 7.2
Stable tag: 1.60.3
Requires PHP: 8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce for Polish shops: VAT invoices, KSeF 2.0, NIP lookup, GPSR, Omnibus, withdrawals, returns and unit prices.

== Description ==

**Polski for WooCommerce** is a free WooCommerce plugin for Polish online shops. It issues numbered VAT invoices, and helps you organise GPSR product data, the Omnibus lowest-price history, GDPR consents, the right of withdrawal, VAT ID (NIP) handling, unit prices, KSeF 2.0 sending, DSA reports and storefront modules.

The plugin is modular. You can enable only the features a given shop needs, for example GPSR, Omnibus, cart consents, withdrawals, unit prices, food data, a wishlist, a product comparison or AJAX search.

Polski helps you configure the technical shop processes related to the Polish and EU market. It is not legal advice and does not guarantee regulatory compliance. Your shop configuration, terms, products and obligations always have to be verified for your specific business.

= Documentation and links =

* **Documentation** - [plogins.com/polski/docs/](https://plogins.com/polski/docs/)
* **Plugin page** - [plogins.com/polski/](https://plogins.com/polski/)
* **Source code** - [github.com/wppoland/polski](https://github.com/wppoland/polski)
* **Bug reports and feature requests** - [github.com/wppoland/polski/issues](https://github.com/wppoland/polski/issues)
* **Discussions and questions** - [github.com/wppoland/polski/discussions](https://github.com/wppoland/polski/discussions)
* **Polski PRO** - [plogins.com/polski-pro/](https://plogins.com/polski-pro/)

= Why Polski for WooCommerce? =

One free, open-source plugin with many modules, built for shops selling in Poland. PHP 8.1+, a React admin panel, REST API and WP-CLI, classic and block cart and checkout, HPOS compatible.

= Key modules =

* **GPSR product fields** - manufacturer, importer and EU responsible person with the addresses and contact art. 19 asks for, product identifiers, safety warnings and instructions, with CSV import and export.
* **Omnibus price history** - records and displays the lowest price from the last 30 days on discounted products.
* **Product markings** - per-product flags that print the statutory notice on the product page: medical device, and goods sold to adults only such as alcohol or tobacco.
* **Deposit scheme (system kaucyjny)** - adds the statutory deposit to beverages in covered packaging, untaxed and on its own checkout line.
* **KSeF 2.0** - invoices sent to KSeF as FA(3) with your certificate, with status, KSeF number, UPO, QR codes and offline mode.
* **EU VAT ID check (VIES)** - confirms a customer's EU VAT number against the European Commission's register and records the consultation number on the order.
* **VAT margin scheme** - the art. 120 annotation on invoices for second-hand goods, works of art, collectors' items and antiques.
* **GTU markings** - one of the thirteen JPK_V7 goods and services groups per product, printed against its own line on the invoice.
* **DSA reports** - a point of contact, an illegal-content report form and an admin panel.
* **Shop health monitor** - passive monitoring of frontend errors, checkout issues and sales anomalies.
* **Security incident log** - an internal log of incidents, outages, vulnerabilities and follow-up actions.
* **Product environmental fields** - a basis for green claims, certificates and expiry dates.
* **Verified purchase badge** - a badge on reviews from customers who bought the product.
* **AI-classified return reasons** - marked and filterable in the admin withdrawals list.

= Checkout, consents and returns =

* **Consent checkboxes** (beta on the block checkout) - consents at order, registration and reviews, with the option to enable only selected fields. On the block checkout labels show without links and boxes limited by category, country or payment method are hidden; service and age boxes show when the cart needs them.
* **Right of withdrawal** - withdrawal/return forms and requests from the customer account.
* **Double e-mail confirmation** (beta) - e-mail address confirmation during customer registration. An account created at checkout stays logged in for that session.
* **Shop pages** - link the terms, privacy policy and withdrawal content into WooCommerce notices.
* **Dispute resolution** - a notice about out-of-court complaint and redress options on the cart and checkout pages and as a shortcode.
* **Consent log** - logging of consents with date, context, IP address and content version.
* **InPost parcel lockers** - InPost Paczkomat and Courier shipping methods; the shopper picks a locker from a list by postcode on the classic or block checkout.

= Product data and labelling =

* **Unit prices** - price per kg, litre, metre, piece or a custom unit.
* **GTIN validation** - GS1 check-digit validation (GTIN-8/12/13/14) in the product editor and CSV import, warning without blocking saves.
* **Delivery time** - estimated delivery time on product pages and product lists.
* **Tax information** - the VAT rate notice and the small business exemption (Art. 113).
* **Price display** - configuration of how prices are presented in the shop.
* **Food data** - composition, nutrition values, allergens, origin, distributor and other fields for grocery shops.

= Storefront modules =

* **Wishlist** - save products for later.
* **Product comparison** - compare products side by side.
* **Waitlist** - back-in-stock notifications, also per variation.
* **Quick view** - preview a product without opening the product page.
* **Gallery zoom** - product image zoom.
* **Product video** - add a video on the product page.
* **Product slider** - a carousel of products and collections.
* **Infinite scroll** - automatic loading of more products.
* **Product tab manager** - configure the tabs on the product page.
* **AJAX filters** - filter products without reloading the page.
* **AJAX search** - live product search by title, SKU, category and attributes, via shortcode or block.
* **Product badges** - sale, new, featured and custom labels.
* **Promotional popups** - popup campaigns.

= Admin and developer tools =

* **React panel** - manage modules and settings.
* **REST API** - an API for settings, checkboxes, legal pages, withdrawals and search.
* **WP-CLI** - commands to manage selected features from the terminal.
* **CSV import and export** - bulk management of product data, including GPSR and GTIN validation warnings.
* **Shortcodes** - embed GPSR information, withdrawal forms, DSA reports and other elements.
* **Integration hooks** - filters and actions for KSeF, invoicing and other plugins.

= You may also like these plugins =

More free WooCommerce plugins from WPPoland:

* [Plogins Tiers](https://wordpress.org/plugins/plogins-tiers/) - quantity pricing tiers with a price table.
* [Plogins Waitlist](https://wordpress.org/plugins/plogins-waitlist/) - emails shoppers when a product is back in stock.
* [Sieve - Search & Filter](https://wordpress.org/plugins/sieve/) - fast AJAX product search and filtering.

Browse the full catalogue at [plogins.com/](https://plogins.com/) .

Reporting a security issue: email hello@wppoland.com, and under our [coordinated disclosure policy](https://wppoland.com/en/security-policy/) we confirm within 24 hours on working days, assess within five working days, and patch a critical issue within seven days of confirming it.

== Polski PRO ==

Polski PRO is a separate paid plugin.

Included in Polski for WooCommerce:

* Numbered VAT invoices
* GPSR, Omnibus, consents, withdrawals and unit prices
* NIP detection, VIES check, KSeF 2.0 sending

Polski PRO adds:

* PDF invoices, UBL/PEPPOL XML, JPK_FA report
* Live parcel tracking (InPost, DPD, DHL, Poczta Polska)
* Multi-step checkout, subscriptions and gift cards
* Fulfilment, affiliates, pre-orders, bundles, catalog mode and RFQ

The free edition is not a trial and its modules remain available without a time limit.

* **Polski PRO** - [plogins.com/polski-pro/](https://plogins.com/polski-pro/)
* **Compare editions and pricing** - [plogins.com/polski-pro/pricing/](https://plogins.com/polski-pro/pricing/)
* **PRO documentation** - [plogins.com/polski-pro/docs/](https://plogins.com/polski-pro/docs/)

== Installation ==

= Automatic installation =

1. In the WordPress dashboard go to **Plugins > Add New**.
2. Search for **Polski for WooCommerce**.
3. Click **Install**, then **Activate**.
4. Open the new **Polski** menu in the admin panel.

= Manual installation =

1. Download the plugin ZIP from WordPress.org.
2. In the WordPress dashboard go to **Plugins > Add New > Upload Plugin**.
3. Choose the ZIP file and click **Install Now**.
4. Click **Activate Plugin**.

= Getting started =

1. **Check the legal pages**: go to **Polski > Modules** and make sure the legal pages module is active. In its settings choose your terms, privacy policy and withdrawal page.
2. **Configure the checkboxes**: open the legal checkboxes module and enable the consents your shop requires.
3. **Check VAT rates**: make sure WooCommerce has the correct tax rates for your shop.
4. **Fill in unit prices**: for products sold by weight or volume, fill in the data in the **Polski** tab of the product editor.
5. **Enable Omnibus**: the module records price history and can display the lowest price from 30 days.
6. **Fill in GPSR**: for physical products add the manufacturer, importer and responsible person data and safety information.

= Configuration =

Polski works in a modular way. You can enable only the features you need:

* **Product data**: GPSR, unit prices, delivery time, food data.
* **Checkout and consents**: checkboxes, right of withdrawal, legal pages.
* **Storefront**: wishlist, comparison, search, filters and badges.

Active modules with settings appear in the **Polski** menu or have a settings link on the modules page.

== Frequently Asked Questions ==

= What data does Polski store and send? =

Polski keeps its records in your WordPress database and contacts outside services only for modules you switch on. Guest wishlist and comparison rows are deleted after 6 months, consent log rows without a user account after 12.

Full details: [plogins.com/polski/privacy/](https://plogins.com/polski/privacy/)

= Is Polski translated? =

Polski for WooCommerce is fully translatable and ships the `polski.pot` template. Translations are delivered by WordPress.org language packs from translate.wordpress.org, which is where Polish, German and Spanish are being contributed; the package itself carries no compiled translation files.

= Does Polski work with WPML or Polylang? =

Yes for the texts you type into Polski's settings: checkout labels and checkbox texts, withdrawal and email texts, notices and button texts. Polski ships a `wpml-config.xml`, so WPML and Polylang list them for translation (in WPML under String Translation, in Polylang under Languages > Translations) and the shop shows them in the visitor's language. IDs, API keys, URLs and email addresses are left out of that list. Tested with Polylang.

= Is Polski for WooCommerce free? =

Yes. Polski for WooCommerce is a free WooCommerce plugin for Polish online shops and is distributed as open source under GPLv2 or later.

= Which WooCommerce shop is Polski for? =

Polski is intended for WooCommerce stores selling in Poland or to Polish customers. It is especially useful when a shop needs modules for GPSR, Omnibus, GDPR, VAT ID (NIP), the right of withdrawal, KSeF and product data.

= Does Polski support GPSR in WooCommerce? =

Yes. Polski adds GPSR-related product fields, including manufacturer, importer and EU responsible person data, product identifiers, safety warnings and instructions. The data can be filled in the product editor and in bulk via CSV import or export.

= Can I show the manufacturer, importer and responsible person on the product page? =

Yes. The GPSR module can store and display the manufacturer, importer and EU responsible person data on the WooCommerce product page. Visibility depends on the module settings and the data filled in for the product.

= Does Polski support the Omnibus Directive and the lowest price from 30 days? =

Yes. The Omnibus module records price history and can display the lowest price from the last 30 days on discounted products. You can adjust the display settings in the module panel.

= Does Polski add GDPR consents in WooCommerce? =

Yes. The plugin lets you add configurable consent checkboxes at order, registration and reviews, and keep a consent log with date, context and technical audit information.

= Does Polski add checkboxes at checkout? =

Yes. Polski can add checkboxes for the terms, privacy policy, withdrawal information, consent for digital content, a request to start a service early, age confirmation (18+), marketing consent, delivery notifications and a review reminder.

= Does Polski add a withdrawal or return form? =

Yes. Polski can add right-of-withdrawal handling from the customer account, with request confirmation, a request log and e-mail messages. This helps organise the returns process in WooCommerce.

= Does Polski support VAT ID (NIP) in WooCommerce? =

Yes. Polski includes features and hooks related to the Polish VAT ID (NIP), including detection of orders that may require invoice or KSeF handling. Field availability and behaviour depend on the enabled modules.

= Does Polski support KSeF in WooCommerce? =

Yes. Polski sends invoices to KSeF 2.0 as FA(3) documents, signed in with your KSeF certificate: by hand from the order screen or automatically, with the status, the KSeF number, the UPO and the QR codes. Offline24 and outage mode work with an Offline certificate. Set it up under Polski > Settings > KSeF; start in the test environment.

= Does Polski issue invoices in WooCommerce? =

Yes. The Invoices module adds an Issue invoice button to the order screen and numbers VAT invoices per year (FV/1/2026). The customer opens the invoice from My Account and prints it from the browser. It can go to KSeF; it does not replace an accounting system. Invoices as PDF files, UBL/PEPPOL XML and the JPK_FA report come with Polski PRO.

= Where is the chosen InPost locker stored? =

On the order, as order meta: `_polski_inpost_locker` (the locker code, e.g. KRA01M) and `_polski_inpost_locker_address`. Order tools such as BaseLinker or Apilo can map their pickup-point field to these keys. Run only one InPost locker plugin at a time: two would each add a locker field and store the choice under different keys.

= Does Polski work with the WooCommerce block checkout? =

Yes. Polski supports the classic checkout as well as the block-based WooCommerce cart and checkout.

= Does Polski work with HPOS in WooCommerce? =

Yes. Polski declares compatibility with WooCommerce HPOS, that is High-Performance Order Storage / Custom Order Tables.

= Does Polski add unit prices in WooCommerce? =

Yes. The plugin lets you show unit prices, for example per kg, litre, metre, piece or a custom unit.

= Is Polski suitable for a WooCommerce grocery shop? =

Yes. Polski includes modules useful for grocery shops, including composition, nutrition values, allergens, origin, distributor and additional product labelling fields.

= Does Polski add a DSA report form? =

Yes. The plugin includes DSA tools, including point-of-contact settings, an illegal-content report form shortcode, a report-handling panel and e-mail notifications.

= Does Polski add a wishlist, comparison and quick view? =

Yes. The storefront modules include a wishlist, product comparison, quick view, back-in-stock notifications, AJAX filters, AJAX search and product badges.

= Can I enable only selected modules? =

Yes. Polski is modular, so you can enable only the features you need, for example GPSR, Omnibus, GDPR, returns, VAT ID, DSA or storefront modules.

= Does Polski support CSV import and export? =

Yes. Polski extends the WooCommerce CSV import and export with selected product data, including GPSR fields and other product information.

= Does Polski have shortcodes? =

Yes. The plugin provides shortcodes for selected modules, including GPSR information, withdrawal forms, DSA reports, complaint templates and shop messages.

= Does Polski guarantee legal compliance? =

No. Polski provides technical modules for WooCommerce, but it is not legal advice and does not guarantee that your shop is compliant. Your shop configuration, terms and obligations always have to be verified for your specific business.

= Is Polski ready for the Cyber Resilience Act? =

Polski follows security practices relevant to CRA readiness: updates are delivered through the official WordPress.org channel, vulnerabilities can be reported under a coordinated disclosure policy, the code uses standard WordPress security mechanisms, and external services are described in this readme. This is not a declaration of legal compliance.

= Where do I report bugs or feature requests? =

For day-to-day support use the WordPress.org forum. Technical bugs and feature requests can also be reported in the GitHub repository.

= Does the plugin have a simple feedback form? =

Yes. The admin panel includes a simple feedback form that stores messages locally in WordPress. Do not enter passwords, license keys or customer personal data there.

= What happens when the plugin is deactivated and uninstalled? =

Deactivating the plugin keeps your settings and stored data. Uninstalling removes the plugin files. Plugin data, including the social login ID and double opt-in token saved on user accounts, is removed only when you enable the "remove data on uninstall" setting.

== External Services ==

The plugin makes no external calls except the ones listed below. Each one is off until you switch on the module and enter the account, ID or address it needs. The Compliance checklist fetches your own shop's pages only.

= GUS REGON API =

With the VAT ID (NIP) lookup module on, typing a valid NIP into the NIP field fetches that company's data from the public GUS REGON registry.

* Data sent: the VAT ID (NIP).
* Service address: [https://wyszukiwarkaregon.stat.gov.pl/](https://wyszukiwarkaregon.stat.gov.pl/)
* Terms of service: [https://api.stat.gov.pl/Home/RegulaminBIR](https://api.stat.gov.pl/Home/RegulaminBIR)
* Privacy policy: [https://bip.stat.gov.pl/](https://bip.stat.gov.pl/)

= NBP exchange rates =

With the KSeF readiness module on, the limit cards convert other currencies at the NBP table A rate, fetched at most daily.

* Data sent: the currency code.
* Service address, terms: [https://api.nbp.pl/](https://api.nbp.pl/)
* Privacy policy: [https://nbp.pl/en/privacy-policy/](https://nbp.pl/en/privacy-policy/)

= KSeF (Ministry of Finance) =

With KSeF sending switched on under Polski > Settings > KSeF, invoices go to the National e-Invoice System with your KSeF certificate. The QR codes on the invoice link to the Ministry's verification page.

* Data sent: the FA(3) invoice (seller, buyer, lines, amounts), signed with your certificate; the seller NIP for the session.
* Service address: [https://api.ksef.mf.gov.pl/](https://api.ksef.mf.gov.pl/) (test: api-test.ksef.mf.gov.pl), QR links: qr.ksef.mf.gov.pl
* Terms and privacy policy: [https://ksef.podatki.gov.pl/](https://ksef.podatki.gov.pl/)

= VIES (European Commission) =

With the EU VAT ID check module on, a check started from the order screen asks the European Commission's VIES service whether a customer's EU VAT number is registered.

* Data sent: the customer's EU VAT number and, if set, your own VAT number (a qualified check with a consultation number).
* Service address: [https://ec.europa.eu/taxation_customs/vies/](https://ec.europa.eu/taxation_customs/vies/)
* Terms of use: [https://ec.europa.eu/taxation_customs/vies/#/help](https://ec.europa.eu/taxation_customs/vies/#/help)
* Privacy policy: [https://commission.europa.eu/privacy-policy-websites-managed-european-commission_en](https://commission.europa.eu/privacy-policy-websites-managed-european-commission_en)

= Swiss UID register (Federal Statistical Office) =

When the EU VAT ID check module is enabled and the number is Swiss (CHE), the same check from the order screen asks the Swiss UID register instead of VIES.

* Data sent: the customer's Swiss UID or VAT number.
* Service address: [https://www.uid-wse.admin.ch/](https://www.uid-wse.admin.ch/)
* Terms of use and data protection: [https://www.uid.admin.ch/Disclaimer.aspx](https://www.uid.admin.ch/Disclaimer.aspx)

= InPost Points API =

With the InPost shipping module on, the store server asks InPost for parcel lockers near the postcode a shopper searches and checks the chosen locker at checkout.

* Data sent: a postcode or a locker code, nothing personal.
* Service address: [https://api-pl-points.easypack24.net/](https://api-pl-points.easypack24.net/)
* Privacy policy: [https://inpost.pl/polityka-prywatnosci](https://inpost.pl/polityka-prywatnosci)

InPost and Paczkomat are trademarks of InPost sp. z o.o., used to describe the service.

= Google OAuth =

With social login on and Google configured, the continue-with-Google button signs the customer in through Google; the plugin then fetches the profile.

* Data sent: the redirect address, client ID, authorization code and access token used to fetch the profile.
* Data received: the Google account ID, e-mail address and name.
* Service address: [https://accounts.google.com/](https://accounts.google.com/)
* Terms of service: [https://policies.google.com/terms](https://policies.google.com/terms)
* Privacy policy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

= Facebook OAuth =

With social login on and Facebook configured, the continue-with-Facebook button signs the customer in through Facebook; the plugin then fetches the profile.

* Data sent: the redirect address, application ID, authorization code and access token used to fetch the profile.
* Data received: the Facebook account ID, e-mail address and name.
* Service address: [https://www.facebook.com/](https://www.facebook.com/)
* Terms of service: [https://www.facebook.com/legal/terms](https://www.facebook.com/legal/terms)
* Privacy policy: [https://www.facebook.com/privacy/policy/](https://www.facebook.com/privacy/policy/)

= Google Tag Manager / Google Analytics =

When the DataLayer module is enabled and a GTM container ID or a GA4 measurement ID is configured, the plugin can load the Google Tag Manager or Google Analytics scripts in the shop and send ecommerce events according to the configuration.

* Data sent: page views and ecommerce event data, for example product IDs, product names, prices, cart actions, checkout events and order values, depending on the configuration.
* Service address: [https://www.googletagmanager.com/](https://www.googletagmanager.com/)
* Terms of service: [https://policies.google.com/terms](https://policies.google.com/terms)
* Privacy policy: [https://policies.google.com/privacy](https://policies.google.com/privacy)

= Tracking tags (advertising and analytics) =

When the Tracking Tags module is enabled, each provider below loads only if you switch it on and enter your own ID, key or domain. Its script runs in the visitor's browser only after the matching consent in the cookie banner (marketing for pixels, analytics for measurement). Nothing is sent from your server.

* Data sent: the page address, referrer, browser and device data, the visitor's IP address and the provider's own cookie identifiers, plus a page-view event. The plugin sends no order or customer data through these tags.
* Meta Pixel: [https://connect.facebook.net/](https://connect.facebook.net/), [terms](https://www.facebook.com/legal/terms/businesstools), [privacy policy](https://www.facebook.com/privacy/policy/)
* TikTok Pixel: [https://analytics.tiktok.com/](https://analytics.tiktok.com/), [terms](https://ads.tiktok.com/i18n/official/policy/business-products-terms), [privacy policy](https://www.tiktok.com/legal/page/eea/privacy-policy/en)
* Microsoft Advertising (Bing UET): [https://bat.bing.com/](https://bat.bing.com/), [terms](https://about.ads.microsoft.com/en/resources/policies/microsoft-advertising-agreement), [privacy policy](https://privacy.microsoft.com/en-us/privacystatement)
* Microsoft Clarity: [https://www.clarity.ms/](https://www.clarity.ms/), [terms](https://clarity.microsoft.com/terms), [privacy policy](https://privacy.microsoft.com/en-us/privacystatement)
* LinkedIn Insight Tag: [https://snap.licdn.com/](https://snap.licdn.com/), [terms](https://www.linkedin.com/legal/sas-terms), [privacy policy](https://www.linkedin.com/legal/privacy-policy)
* Pinterest Tag: [https://s.pinimg.com/](https://s.pinimg.com/), [terms](https://policy.pinterest.com/en/terms-of-service), [privacy policy](https://policy.pinterest.com/en/privacy-policy)
* X (Twitter) Ads: [https://static.ads-twitter.com/](https://static.ads-twitter.com/), [terms](https://x.com/en/tos), [privacy policy](https://x.com/en/privacy)
* Google Ads: [https://www.googletagmanager.com/](https://www.googletagmanager.com/), [terms](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy)
* Matomo: the Matomo address you enter (your own server or Matomo Cloud), [terms](https://matomo.org/terms/), [privacy policy](https://matomo.org/privacy-policy/)
* Plausible: [https://plausible.io/](https://plausible.io/), [terms](https://plausible.io/terms), [privacy policy](https://plausible.io/privacy)
* PostHog: [https://app.posthog.com/](https://app.posthog.com/), [terms](https://posthog.com/terms), [privacy policy](https://posthog.com/privacy)
* Hotjar: [https://static.hotjar.com/](https://static.hotjar.com/), [terms](https://www.hotjar.com/legal/policies/terms-of-service/), [privacy policy](https://www.hotjar.com/legal/policies/privacy/)
* Inspectlet: [https://cdn.inspectlet.com/](https://cdn.inspectlet.com/), [terms and privacy policy](https://www.inspectlet.com/legal)
* Crazy Egg: [https://script.crazyegg.com/](https://script.crazyegg.com/), [terms](https://www.crazyegg.com/terms), [privacy policy](https://www.crazyegg.com/privacy)
* Simple Analytics: [https://scripts.simpleanalyticscdn.com/](https://scripts.simpleanalyticscdn.com/), [terms](https://simpleanalytics.com/terms), [privacy policy](https://simpleanalytics.com/privacy-policy)

= Google Fonts preconnect =

When the Safe Fonts module is enabled and Google Fonts are not held back until consent, the plugin adds preconnect hints for fonts.googleapis.com and fonts.gstatic.com, so the visitor's browser opens a connection to Google before your theme loads its Google Fonts. Data sent: the visitor's IP address and browser data. [Terms](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy), [Google Fonts privacy FAQ](https://developers.google.com/fonts/faq/privacy).

= Featured product video =

When the Featured Video module is enabled and you enter a video address (for example YouTube or Vimeo), WordPress fetches the embed code from that provider through its oEmbed feature, and the visitor's browser loads the player from the provider. Data sent: the video address from your server; the visitor's IP address and browser data from the player. The provider's own terms and privacy policy apply.

= AI features (WordPress AI Client) =

The optional AI features do not call a provider themselves: they hand a prompt to the WordPress AI Client, and the AI provider plugin you install and configure (for example OpenAI, Anthropic or Google) sends it to that provider. Nothing is sent when no provider is configured.

* Withdrawal reason classification (off by default, Withdrawal settings): after a declaration is filed, the customer's free-text reason is sent to classify it into a fixed category.
* GPSR safety text draft and product summary (AI Bridge module, off by default): when an admin clicks generate, the product name, short description and description are sent.
* The terms and privacy policy of the provider you configured apply.

= Webhooks you configure =

The Store health monitor and the CRA incident log (security.txt module settings) can post to a webhook address you enter. Nothing is sent unless you fill in that address.

* Store health monitor: an alert text with the store status and the failed checks, sent as JSON to your webhook URL.
* CRA incident log: the incident record you dispatch, sent as JSON to your webhook URL.
* The receiving service is the one you choose; its terms and privacy policy apply.

Admin feedback and deactivation answers stay in WordPress.

== Screenshots ==

1. The module management panel with module toggles and settings.
2. GPSR product safety fields in the product editor.
3. GDPR consent checkboxes at checkout with the consent log.
4. Omnibus Directive - the lowest price from 30 days on a discounted product.
5. The right-of-withdrawal action in the customer account.
6. The DSA illegal-content report form.
7. AJAX search and product filters in the shop.
8. Wishlist, comparison and quick view on the product list.
9. The KSeF column on the WooCommerce orders list: a dash for orders not flagged for KSeF, an amber dot for a flagged order awaiting an invoice, a green dot once an integration records the invoice as accepted.

== Changelog ==

= 1.60.3 =
* Security (low): logged-in customers could sign up an unverified account address to restock waitlists without any limit, and an expert review could be attached to a post that is not a product. Own-address signups now have a per-account cap and reviews only attach to products the user can edit.
* Security (low): restock waitlist signups from guests now have the same per-visitor and per-address caps as the standalone waitlist plugin.

= 1.60.2 =
* Security (medium): a shop manager could make the page compliance scanners (cookie banner and accessibility checks) request any address, including hosts on the server's internal network. The scanners now read only the shop's own pages.
* Security (medium): with AJAX filters on, a post author could place a link or form in a post that, once clicked by an administrator or editor, loaded content from another site into the page and ran script in the shop's origin. Filters now update the page only from the shop's own address.
* Security (low): with the cookie banner on, a post author could make the content blocker load a frame from any website for visitors who accepted marketing cookies. Only the known embed providers (YouTube, Vimeo, Google Maps, OpenStreetMap, SoundCloud) are loaded now, matched by host (and by path for Google Maps), and the frame keeps only its size, title and permission attributes, so it can no longer be styled over the page.
* Security (low): with expert reviews on, any author could publish a rated expert review on any product. Writing expert reviews now takes the product editing capabilities (shop manager or administrator).

= 1.60.1 =
* Security (high): a shop manager, or any other user who may not post unfiltered HTML, could save Custom Integrations snippets and consent scripts that then ran in the browser of every visitor, administrators included. Only users with the unfiltered_html capability can change them now.

= 1.60.0 =
* Added: a KSeF certificate without Aplikacja Podatnika (Polski, KSeF). Download a login request, sign it with Profil Zaufany on gov.pl and upload it: the shop asks KSeF for an Authentication certificate in your name and stores it with a key created on your server. A sole trader can sign with their own Profil Zaufany; in a company the signer needs KSeF permissions for the shop NIP.
* Added: "Create a test certificate" in the test environment, a self-signed certificate for the seller NIP, so a test invoice can go to KSeF TEST without any documents.

= 1.59.9 =
* Changed: the plugin description now says that invoices are sent to KSeF 2.0 in the free plugin, and no longer lists the JPK_FA report, which comes with Polski PRO.

= 1.59.8 =
* Added: a separate Omnibus message for product lists (Polski, Omnibus, "Message content on product lists"), e.g. "Lowest price: {price}" when the product page shows the full text. Empty keeps the product page text everywhere.

= 1.59.7 =
* Fixed: guest wishlist and comparison lists, saved only against a cookie, are now deleted after 6 months, and cookie banner choices with no user account after 12 months (checkout consents stay with their order; change the period with the polski/consent_log/retention_months filter). A daily job does it.

= 1.59.6 =
* Tested with WooCommerce 11.3.

= 1.59.5 =
* Fixed: WordPress personal data export and erase now also cover waitlist sign-ups, DSA report reporter name and email, consent log rows (with the anonymised IP and user agent), and wishlist and comparison lists. DSA reports are kept with the reporter name and email cleared. Removing the plugin data on uninstall now also removes the social login ID and the double opt-in token and flags saved on user accounts.

= 1.59.4 =
* Fixed: with the cookie banner on and Google Consent Mode off, the Data Layer module loaded gtag.js and the Google Tag Manager container before the visitor agreed to analytics. Both now wait for analytics consent, as the Tracking Tags module already did. With Consent Mode on, they still load early and receive the consent signals.

= 1.59.3 =
* Fixed: pressing Escape while the cookie banner is open declines consent only when focus is inside the banner. Before, Escape anywhere on the page, for example to close the site menu or a mobile drawer, rejected all optional cookies and left the menu open.

= 1.59.2 =
* Fixed: Polish translation gaps. About 300 strings had no Polish translation in the bundled language file, so a shop that loads the plugin's own translations saw English, for example the cookie settings button and the blocked map or video placeholder. Customer-facing wording for withdrawal, deposit, parcel lockers and VAT IDs was corrected along the way.
* Fixed: an embed whose closing iframe tag follows a line break no longer leaves a stray closing tag after the consent placeholder.
* Changed: the security contact paragraph now says we confirm a report within 24 hours on working days.

= 1.59.1 =
* Fixed: KSeF login with an EC (P-256) certificate, the kind KSeF issues: the XAdES signature is now declared as ECDSA-SHA256 in the XML-DSig R||S form instead of RSA, which the production API rejected.

= 1.59.0 =
* Added: "Send invoices to KSeF" bulk action on the orders list, for a backlog after an outage or after adding a certificate.
* Added: "Download XML" in the order's KSeF box: the FA(3) document as sent, or as it would be sent.
* Added: the KSeF document carries the product SKU (Indeks) and GTIN per line, and the seller's REGON and BDO from the company details in its footer (KRS through the `polski/ksef/registers` filter).
* Added: "Continue numbering from" (e.g. 120/2026) in the Invoices module, for a shop moving from another invoicing system mid-year.

= 1.58.0 =
* Added: the unit a product is invoiced in (Polski > Invoicing: kg, m, l, usł. and so on, szt. when empty), as art. 106e ust. 1 pkt 8 asks. It is printed next to the quantity on the invoice and sent to KSeF (P_8A); Polski PRO 2.0.2 uses it on its PDF too. Filter `polski/invoice/unit`.

= 1.57.0 =
* Added: corrective invoices in the free Invoices module. A refund of invoiced items gets a corrective invoice (its own series, KOR by default) with the parties of the corrected invoice, the refunded lines as negative amounts, the reason and the corrected invoice's number and KSeF number. With KSeF sending on, it goes to KSeF after that invoice. An amount-only refund is noted on the order instead.

= 1.56.1 =
* Fixed: deactivating Polski clears the KSeF queue and the daily offline digest like its other scheduled jobs; uninstalling Polski PRO no longer removes the KSeF status stored on orders (Polski owns it since 1.56).
* Fixed: with Polski PRO active, invoices from the free Invoices module are not sent to KSeF automatically, so one sale cannot end up with two invoices in KSeF.

= 1.56.0 =
* Added: KSeF 2.0 sending, moved here from Polski PRO because it is a legal duty. Under Polski > Settings > KSeF: your KSeF certificate and key, test or production, sending by hand or automatically, consumer invoices outside KSeF if you choose. Invoices go as FA(3), validated against the official schema first; the order screen shows the status, the KSeF number and the UPO; Tools > Site Health checks the NIP, the certificate and the connection. Offline24 and outage mode with an Offline certificate, technical correction, and the KSeF QR codes on the invoice.
* Added: invoices from the free Invoices module can go to KSeF.
* Fixed: the invoice link opened the checkout on sites that redirect the front page there (one-page checkout).
* Note: with a Polski PRO older than 2.0, PRO keeps sending to KSeF as before and this module stays off, so no invoice is sent twice.

= 1.55.0 =
* Added: dashboard cards for two limits (KSeF readiness module). KSeF: gross orders with a VAT ID this month against the 10 000 zł relief of art. 145m, which allows invoices outside KSeF until 31 December 2026; once exceeded it says so for good. Cash register: net consumer sales this year against 20 000 zł. Other currencies are converted at the NBP rate (see External Services).
* Added: VAT exemption basis per product (Polski > Invoicing). An exempt line at 0% prints "zw" and the basis on the invoice, and Polski PRO 1.42 files it to KSeF as "zw" instead of "0 KR".
* Added: cash accounting setting (VAT display module). Invoices then say "metoda kasowa", and Polski PRO 1.42 sets P_16 in KSeF.

= 1.54.1 =
* Tweak: the order screen reads the split payment flag stored with the order and works it out only for older orders; the Belarusian, Czech, German, Spanish, Slovak and Chinese catalogues list the 1.54 strings (untranslated until translated).

= 1.54.0 =
* Added: split payment (MPP). Mark annex 15 products under Polski > Invoicing on the product; a business invoice over 15 000 zł in PLN with such a product carries "mechanizm podzielonej płatności", the order screen says so, and Polski PRO 1.40 files it to KSeF (P_18A). Filter `polski/mpp/applies`.
* Added: the buyer's NIP can be corrected on the order screen (phone orders, typos). It is normalised, checked, kept in step in every place it is stored, and the KSeF and split payment flags are worked out again (action `polski/order/tax_id_changed`).
* Added: KSeF module setting "Orders that need a KSeF invoice": with a VAT ID (as before), with a VAT ID or when the customer asks for an invoice, or every order.

= 1.53.0 =
* Changed: Consent Manager is out of beta. Code pasted per category (analytics, marketing, preferences) runs only after that consent, as in Cookie Notice; <noscript> pixels are left out.
* Improved: accessibility of the admin screens (axe, WCAG 2 A and AA): module switches have names, the enabled and disabled labels and the report cards meet contrast, and reports of switched-off modules fold away.
* Added: "Block known trackers" (on by default): Meta Pixel, TikTok, LinkedIn, Pinterest, Hotjar, Microsoft Clarity and Google Ads scripts enqueued by other plugins or the theme wait for consent; Google Analytics and Tag Manager too when Consent Mode is off.

= 1.52.0 =
* Improved: Polski > Settings has one tab bar for module settings and extension settings screens (filter `polski/admin/settings_tabs`); Polski PRO adds Invoices and KSeF there. Extension screens can stay in the menu through `polski/admin/menu_keep`.
* Changed: Custom checkout fields and Order export moved from the WooCommerce menu to Polski (listed under Reports & Tools > More screens). Their addresses do not change.

= 1.51.0 =
* Improved: the Polski menu keeps Dashboard, Modules, Reports & Tools and Settings (plus the quote and GPSR lists). The other screens (compliance checklist, withdrawal and JPK reports) are listed under Reports & Tools > More screens and keep their addresses.
* Improved: on the Settings tabs, switched-off modules fold under one line; a link to one of them opens it.
* Improved: wider text areas in module settings.
* Added: "Legal pages on another site" (Legal pages module). With it, the dashboard counts the legal pages as published.
* Changed: the dashboard asks for shipping zones only when the shop sells physical products, and no longer says "in Poland".

= 1.50.4 =
* Improved: module settings cards. Each field's label sits once, beside the field; the description shows its first sentence with the rest under "How it works"; the module can be switched on or off in its own card.
* Improved: EU VAT ID check (VIES) uses your company NIP from the general settings as your own VAT number when that field is empty, so checks return a consultation number without extra setup.
* Translations: Polish texts for the VIES module.

= 1.50.3 =
* Readme: consent checkboxes on the block checkout, the early-service and age (18+) consents, and when the VAT ID (NIP) lookup connects to GUS REGON are described as the plugin does them. No code change.

= 1.50.2 =
* Plugins list shows shortcuts to the main Polski screens: modules, settings, reports, and withdrawals, returns and checkout fields when their module is on.

= 1.50.1 =
* Fixed: with "Accept all" on, the block checkout could show "Please fix the following error before continuing" a moment after loading, with no click. The box now reacts only to the shopper's clicks, and a required box it unticks keeps its error, so an unticked consent is never sent before the order is placed.

= 1.50.0 =
* New, off by default: the block checkout can ask "Buying as: Personal / Company" under the e-mail address. Company shows a company name field and the NIP, both required where set; Personal hides them. The answer is saved in the same order meta as the classic "Buying as a company" box, and the company name goes to the order's billing company, so invoices and KSeF read it as before. Switch it on under NIP, and set WooCommerce's own Company field to Hidden in the checkout block.
* New, off by default: an "Accept all" box above the consent boxes on the block checkout. It ticks or unticks every Polski box shown and unticks itself when one box is unticked. Each consent stays its own box, checked and logged separately; "Accept all" itself is not stored.
* New, off by default: the marketing consent box can sit right under the e-mail address on the block checkout. It stays optional and unticked, is stored and logged as before, and is not filled in again from the customer's last order.
* New: a label setting for the NIP field. Empty keeps "NIP" or "NIP or EU VAT ID".
* Changed: the NIP field on the block checkout is registered after the other contact fields, so new fields can go above it.

= 1.49.5 =
* Fixed: polski shortcodes and Elementor widgets are styled on any page, not only on WooCommerce pages. The stylesheet loads only on pages where one of them renders.
* Fixed: the FAQ accordion hover and open-icon styles are printed. Before, they were attached to the stylesheet before it existed and were dropped.
* Fixed: the social login button hover style is printed on the account and checkout pages for the same reason.

= 1.49.4 =
* Fixed: unit price, VAT and shipping notes, GPSR details and the food blocks (Nutri-Score, nutrition table) are styled on product and shop pages, not only at checkout. The VAT and shipping notes no longer run into each other.
* Fixed: the 14 allergens of Annex II are created when the food module is switched on. Before, they were never created: the seeding ran before the allergen list was registered.
* Fixed: the VIES panel on the order screen no longer prints an empty company name when VIES does not return one.
* Fixed: nutrition values use the shop's decimal separator, like the prices next to them.
* Fixed: the withdrawal forms and the complaint and GDPR training documents no longer declare Polish as their language when they show translated text.
* Changed: the admin screens load React's JSX runtime from WordPress instead of bundling their own copy, ready for React 19.

= 1.49.3 =
* Changed: dark styling follows the theme's color scheme instead of the visitor's operating system, so widgets stay light on light themes; older browsers keep the previous behaviour.
* Fixed: on Safari, confirming a word with a Japanese, Chinese or Korean keyboard no longer starts the parcel locker search early.

= 1.49.2 =
* Changed: pressing Enter to confirm a word in a Japanese, Chinese or Korean keyboard no longer starts the parcel locker search early. The AJAX search clears its results with the DOM API instead of an HTML string.

= 1.49.1 =
* Changed: the InPost parcel locker list is a native radio group: arrow keys move between lockers and screen readers announce the position in the list. The postcode field no longer autocorrects, and the phone keyboard's Enter key reads Search.

= 1.49.0 =
* New: InPost shipping module (off by default) adds InPost Paczkomat and InPost Courier shipping methods for Polish addresses, each with cost, tax status, free shipping threshold and weight limit. The shopper picks a parcel locker from a list of the nearest lockers to their postcode on the classic or block checkout; the locker is checked with InPost when the order is placed and shows on the order, in emails and in My Account. No InPost account is needed.
* Changed: the PRO shipping upsell now names what Polski PRO does for carriers: live parcel tracking.

= 1.48.0 =
* New: variable products are described as a ProductGroup with one Product per variation (own offer, SKU, GTIN, image), as Google recommends for variants. On by default under SEO; switch "Describe variable products as a product group with variants" off to keep the price range.
* New, opt-in: shipping details (rate, destination, handling and transit days) and the return policy on product offers; the return policy is also added to the Yoast SEO organization or to the Local business node.
* New: Local business module (off by default) adds a LocalBusiness node, merged into the Yoast SEO organization when Yoast is active.
* New: Delivery date estimate module (off by default) shows "Delivery by [date]" under the price, swapped for the selected variation, from a cutoff hour, lead time per product, variation or shipping class, days off and Polish public holidays. Shortcode `[polski_delivery_estimate]`.
* Fixed: product pages built with Elementor Pro or other builder templates that skip the WooCommerce summary hook had no Product structured data; Polski now adds it.
* Changed: the "Tested up to" line lives only in readme.txt, as Plugin Check now requires.

= 1.47.0 =
* New: WPML and Polylang can translate the texts you type into Polski's settings (checkout labels, checkbox texts, withdrawal and email texts, notices). Polski ships a `wpml-config.xml` for them, and reads those texts in the visitor's language. IDs, keys, URLs and email addresses are not offered for translation.

= 1.46.0 =
* Fixed: on the guest withdrawal form, an order number that also matched the internal ID of a different order found that other order on shops with their own order numbers. The ID now counts only when it is the number the shop shows.
* Fixed: items the shop already refunded by hand could still be selected for withdrawal. They now count as gone, and a refund booked for a withdrawal is not counted twice.
* Fixed: completing a withdrawal on an unpaid order (a bank transfer on hold) now puts the withdrawn items back in stock, the way a WooCommerce refund does. Paid orders are restocked by the refund, as before.
* Changed: WooCommerce's own review request email (WooCommerce 11) now respects the review reminder consent box and the opt-out link, like Polski's reminder.

= 1.45.9 =
* Fixed: the default marketing consent label is no longer saved on activation, so it now follows the site title when you rename the shop. A label you saved yourself is kept.

= 1.45.8 =
* Fixed: on shop and category pages the Omnibus "lowest price in the last 30 days" ignored a price that was already in force when the 30 days began and changed later, so a listing could show a higher prior price than the product page. Listings now open the window at the price in force, as the product page does.
* Changed: the default marketing consent label names the shop ("...the newsletter from [shop name]"). Labels you already saved are not changed. The checkout compliance check now flags a marketing label that mentions partners and asks you to name every company.

= 1.45.7 =
* Fixed: after choosing a variation with its own WooCommerce gallery, image zoom and the lightbox stopped working on the product page.

= 1.45.6 =
* Changed: tested with WooCommerce 11.2.

= 1.45.5 =
* Fixed: an expert review linked to a product variation now shows on the variable product's page.
* Fixed: the expert review's featured image is now shown, with alt text.

= 1.45.4 =
* Fixed: the energy label of a variation. A variation can now have its own energy class, scale, label and product information sheet; a variation without its own class still shows the parent's label.

= 1.45.3 =
* Added: a one-time request for a WordPress.org review, 14 days after activation and only on Polski screens. Either button removes it for good.

= 1.45.2 =
* Security (medium): stored cross-site scripting in the cookie consent content blocker. A post author or contributor could write blocker markup that, once a visitor unblocked it, loaded a javascript: address or an iframe with srcdoc or event handlers. The restore script now accepts only http and https addresses and a fixed list of iframe attributes.

= 1.45.1 =
* Changed: The consumer information module links to Durabix, which adds the harmonised notice on the legal guarantee and the GARAN label (Implementing Regulation (EU) 2025/1960). This module still prints its own plain-text reminder.

= 1.45.0 =
* Added: Energy label module. An arrow in the colour of the energy efficiency class next to the price, opening the label, and a link to the product information sheet (Regulation (EU) 2017/1369 art. 5(1)(a)). Off until enabled.

= 1.44.4 =
* Fix: the guest withdrawal form now finds an order by its custom order number on shops that store orders as posts. Before, the lookup ignored the number there and could pick the newest order in the shop.
* Fix: the "none" option in page dropdowns on the module settings screen is now escaped.

= 1.44.3 =
* Performance: the Polski admin fonts and design stylesheet now load only on Polski screens. Other wp-admin screens load just the 2 KB menu icon.

= 1.44.2 =
* Performance: Badges, AJAX Search and Product Slider load their stylesheet and script only on pages that show them. Before, an enabled module loaded them on every page, plain pages and posts included.

= 1.44.1 =
* Every card in the "What PRO adds" grid now has its own Upgrade to PRO button.

= 1.44.0 =
* New: a "Services (request to start early)" checkbox at checkout, classic and block. It shows when the cart holds a product whose category excludes it from withdrawal with the new Service reason (Article 38(1)), and the answer is saved on the order. Such a service only stops being withdrawable once the request is on the order and the order is completed.
* New: an "Age confirmation (18+)" checkbox at checkout, classic and block. It shows when the cart holds a product marked "Adults only (18+)"; the confirmation, the minimum age and an order note are saved on the order.

= 1.43.12 =
* Fixed: the cookie banner, VAT and delivery time labels and the withdrawal confirmation subject fall back to the translatable English defaults instead of Polish or outdated text, also on a network subsite that never saved its settings.

= 1.43.11 =
* Fixed: deleting the plugin now clears its scheduled events on every site, even where data removal is off. Where data removal is on, it now cleans every site of a multisite network, not only the main one, resets that site's rewrite rules and also removes the delivery time, manufacturer, unit, brand, allergen and nutrient terms it used to leave behind.

= 1.43.10 =
* Fixed: deleting the free plugin together with an add-on that shares its data, in one bulk Delete, no longer leaves that shared data behind. The uninstall now reads the installed plugins fresh instead of the list cached earlier in the same request.

= 1.43.9 =
* Fix: uninstalling the free plugin with data removal enabled no longer drops the invoices table while Polski PRO is installed. Both editions write invoices to it, so it stays until the last of the two is uninstalled; the invoice lines table now goes with it.

Only the most recent releases are listed here. The full history is on the plugin's changelog
page, [plogins.com/polski/changelog/](https://plogins.com/polski/changelog/),
and in changelog.txt inside the plugin folder. WordPress.org silently truncates
a changelog over 5000 words, which is why this one is kept short on purpose.

== Upgrade Notice ==

= 1.60.3 =
Security release. Default installs are not exposed beyond unsolicited waitlist signups; nothing beyond updating is needed.

= 1.60.2 =
Security release. Default installations are exposed only if a shop manager is not fully trusted; the other fixes apply when AJAX filters, the cookie banner or expert reviews are on. Update, nothing else to do.

= 1.60.1 =
Security release. Default installations are exposed only when someone with the Shop manager role, or another role without unfiltered HTML, is not fully trusted. Update, nothing else to do.

= 1.45.2 =
Security release. Default installations are not exposed: it matters only when the cookie consent module is on and someone you do not fully trust can publish posts. Update, nothing else to do.

= 1.43.8 =
Security release. Default installations are not exposed; it matters only when the free plugin is uninstalled with data removal on while Polski PRO stays installed. Update, nothing else to do.

= 1.43.6 =
Security release. Default installations are not exposed; it matters only when the free plugin is uninstalled with data removal on while Polski PRO stays installed. Update, nothing else to do.

= 1.43.5 =
Security release. Default installations are exposed only when a shop manager opens a CSV export in a spreadsheet; the other fixes apply to optional modules. Update, nothing else to do.

= 1.41.5 =
Adds Borlabs-style media embed content blocking, Swiss UID validation, and improves Omnibus cache key alignment.

= 1.41.4 =
Adds native administrator email notifications for customer returns and improves guest return lookup deliverability.

= 1.41.3 =
Security release. Not exposed to visitors: only a logged-in user who can write posts could read another customer's order number and date, or an unpublished product's details, through a shortcode in a post preview. Update, nothing else to do.

= 1.41.1 =
The Elementor widgets and the Google for WooCommerce integration work again, and the daily maintenance job reschedules itself.

= 1.41.0 =
Security release. Withdrawal forms for guest orders, and hidden products in Quick View, compare, wishlist and Q&A, are no longer reachable by other visitors. Update recommended.

= 1.40.1 =
Security release. Withdrawal abilities no longer expose another customer's order items. Update recommended.

= 1.37.1 =
Security release. This is the second half of 1.37.0. Default installations are not exposed: social login is off unless you enabled it and entered provider credentials. If you use it, update now.

= 1.37.0 =
Security release. Default installations are not exposed: social login is off unless you enabled the module and entered Google or Facebook credentials. If you use it, update now; nothing else to do.
