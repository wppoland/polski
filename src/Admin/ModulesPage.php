<?php

declare(strict_types=1);
namespace Polski\Admin;

defined('ABSPATH') || exit;

use Polski\Contract\HasHooks;
use Polski\Service\CacheHelper;

/**
 * Module management page - toggleable feature groups.
 *
 * Each module corresponds to a feature set that can be enabled/disabled.
 * Modules are stored as a serialized array in polski_modules option.
 */
final class ModulesPage implements HasHooks
{
    private const OPTION = 'polski_modules';

    /**
     * Default documentation URL when a module has no dedicated article on plogins.com/pl/polski/docs yet.
     */
    private const MODULE_DOCS_FALLBACK_URL = 'https://plogins.com/pl/polski/docs/getting-started/configuration/';

    /** @var array<string, string>|null */
    private static ?array $moduleDocumentationUrls = null;

    /**
     * Unfiltered default states, memoised. The literal never varies within a
     * request, and isModuleEnabled() rebuilt it on every call.
     *
     * @var array<string, bool>|null
     */
    private static ?array $baseModuleDefaults = null;

    public function registerHooks(): void
    {
        add_action('admin_post_polski_save_module_settings', [$this, 'handleSaveModuleSettings']);
        add_action('wp_ajax_polski_toggle_module', [$this, 'ajaxToggleModule']);

        // Wishlist and Compare add My Account endpoints only while enabled, so
        // a toggle changes the rewrite rules. Dropping the stored rules makes
        // WordPress rebuild them on the next request, with the new endpoints.
        add_action('add_option_' . self::OPTION, [self::class, 'dropRewriteRules']);
        add_action('update_option_' . self::OPTION, [self::class, 'dropRewriteRules']);
    }

    public static function dropRewriteRules(): void
    {
        delete_option('rewrite_rules');
    }

    /**
     * Public documentation URL for a module on plogins.com/pl/polski/docs.
     */
    private function getModuleDocumentationUrl(string $moduleId): string
    {
        $slug = preg_replace('/[^a-z0-9_-]/', '', $moduleId);

        if (self::$moduleDocumentationUrls === null) {
            $loaded = require dirname(__DIR__, 2) . '/config/module-documentation-urls.php';
            self::$moduleDocumentationUrls = is_array($loaded) ? $loaded : [];
        }

        return self::$moduleDocumentationUrls[$slug] ?? self::MODULE_DOCS_FALLBACK_URL;
    }

    /**
     * Tooltip text: optional `tooltip` on the module, otherwise the card description.
     *
     * @param array<string, mixed> $module
     */
    private function getModuleHelpTooltip(array $module): string
    {
        // Explicit per-module help text ("what it is + what happens when enabled")
        // takes priority, then an inline tooltip override, then the description.
        $id = isset($module['id']) && is_string($module['id']) ? $module['id'] : '';
        if ($id !== '') {
            static $tips = null;
            if ($tips === null) {
                $tips = $this->getModuleTooltips();
            }
            if (isset($tips[$id]) && $tips[$id] !== '') {
                return $tips[$id];
            }
        }

        if (isset($module['tooltip']) && is_string($module['tooltip']) && $module['tooltip'] !== '') {
            return $module['tooltip'];
        }

        return (string) ($module['description'] ?? '');
    }

    /**
     * Long-form help shown in the module help tooltip: what the module is
     * and what happens once it is enabled. Keyed by module id.
     *
     * @return array<string, string>
     */
    private function getModuleTooltips(): array
    {
        return [
            'dynamic_pricing' => __('Automatic cart discounts based on spending or quantity. When enabled, shoppers get a percentage off once the cart subtotal hits a threshold, and bulk discounts when a product\'s quantity hits a threshold; applied automatically in the cart. Off by default.', 'polski'),
            'unit_price' => __('Shows the price per unit, such as per 1 kg or per 100 ml. When enabled, a per-unit price appears next to product prices on shop and product pages, helping customers compare value, in line with Polish consumer law.', 'polski'),
            'omnibus' => __('Tracks price history and shows the lowest price from the last 30 days on discounted products. When enabled, sale products display their lowest 30-day price near the price, helping you meet the EU Omnibus Directive (2019/2161).', 'polski'),
            'tax_display' => __('Adds a VAT rate notice next to prices. When enabled, shoppers see a line such as "including 23% VAT", and the small business VAT exemption (Art. 113) switches VAT off and shows the exemption text instead. Gross or net display stays a WooCommerce setting (Settings > Tax); a shop showing net prices gets no VAT notice.', 'polski'),
            'oss_observer' => __('Offers a one-click install of the One Stop Shop plugin. That plugin does the watching: it monitors your intra-EU B2C sales and flags when you approach the 10,000 EUR threshold for the year. It keeps running until you deactivate it; switching this module off does not stop it.', 'polski'),
            'delivery_time' => __('Shows an estimated delivery time on product pages. When enabled, each product page displays its delivery estimate; you can set it per product or variation, with a default used when none is specified.', 'polski'),
            'shipping_notice' => __('Adds a link to your shipping costs page near prices. When enabled, a shipping costs info link appears next to the product price, so customers can check delivery charges before buying.', 'polski'),
            'checkout_button' => __('Changes the order button wording at checkout. When enabled, the place-order button reads "Order with obligation to pay", as required by Polish law, so it\'s clear the order creates a payment obligation.', 'polski'),
            'legal_checkboxes' => __('Adds built-in consent checkboxes to checkout. When enabled, you can show up to 7 checkboxes (terms, privacy policy, right of withdrawal, digital content, delivery notifications, review reminder, marketing) for customers to accept during purchase.', 'polski'),
            'nip_lookup' => __('Adds a NIP (tax ID) field at checkout. When enabled, customers can enter a NIP that is checked for a valid checksum, and company data is fetched automatically from the GUS REGON database to fill in business details.', 'polski'),
            'inpost_shipping' => __('Adds two InPost shipping methods to your shipping zones: InPost Paczkomat (parcel locker) and InPost Courier, each with its own cost, tax status, free shipping threshold and weight limit, offered for addresses in Poland. When enabled, a shopper who chooses the parcel locker picks one from a list of the nearest lockers to their postcode on the classic or block checkout, and the locker shows on the order, in the emails and in My Account. No InPost account is needed for the list; labels and tracking are not included. Off until enabled.', 'polski'),
            'invoices' => __('Issues numbered VAT invoices for orders. When enabled, an order screen gains an Issue invoice button, the customer gets an Invoice link in My Account, and the document shows both parties, the lines, and VAT grouped by rate. Numbering runs SERIES/N/YEAR and restarts each year.', 'polski'),
            'consent_logging' => __('Keeps a record of customer consents. When enabled, every consent a customer gives at checkout or registration is stored in the database with IP address, browser (user agent), and timestamp, to support GDPR record-keeping. There is no admin screen for these records yet; cookie-banner decisions are listed under Reports.', 'polski'),
            'consent_manager' => __('A native cookie-consent banner. When enabled, visitors see a consent banner with categories, Polski\'s own tracking tags and scripts you mark with data-polski-consent wait until the matching category is granted, Google Consent Mode v2 signals are sent, and each decision is recorded. Provides tools, not legal advice.', 'polski'),
            'returns_rma' => __('Lets customers request returns or complaints (RMA). When enabled, shoppers can open a complaint or return request from My Account on eligible orders; they get a confirmation email and you manage requests in an admin queue with statuses. Provides tools, not legal advice.', 'polski'),
            'legal_pages' => __('Generates standard legal pages for you. When enabled, it can create empty draft pages for Terms and Conditions, Privacy Policy, Right of Withdrawal, and Complaints, which you fill in with your own text before publishing. Switching it off stops new pages being generated; pages you already have stay published and keep being used.', 'polski'),
            'withdrawal' => __('Handles 14-day right-of-withdrawal requests. When enabled, customers get a withdrawal form and a My Account action with a confirmation step and email; you can exclude specific products that are not eligible for withdrawal.', 'polski'),
            'dispute_resolution' => __('Shows information about out-of-court dispute resolution. When enabled, the cart and checkout pages show your notice about out-of-court complaint and redress options, such as the consumer ombudsman or the Trade Inspection (WIIH). The EU ODR platform closed on 20 July 2025, so a saved text that still links to it is not shown. Off until enabled.', 'polski'),
            'email_attachments' => __('Adds the text of your legal pages to WooCommerce customer emails, printed under the order table rather than attached as a file. Applies to the processing, completed, on-hold and invoice emails, never to admin emails. PDF files and a per-email-type document matrix are a PRO feature.', 'polski'),
            'manufacturer' => __('Adds a manufacturer taxonomy to your products. When enabled, you can assign a manufacturer to each product from the product edit screen, and its name appears for shoppers on the product page. GPSR details (responsible person, safety warnings and instructions) are entered with the GPSR module.', 'polski'),
            'food_module' => __('Adds food and supplement product details to your products. When enabled, you can enter nutrition facts, allergens, ingredients, Nutri-Score, alcohol content, country of origin, and distributor per product, which then show to shoppers on the product page.', 'polski'),
            'consumer_information' => __('Adds pre-contractual information from Directive (EU) 2024/825, which applies from 27 September 2026. When enabled, the product page carries a reminder that the statutory guarantee of conformity applies, and each product gains fields for a commercial guarantee of durability, the period of free software updates for goods with digital elements, and repair information. This module renders plain labelled rows; it is not the harmonised notice or label of Implementing Regulation (EU) 2025/1960.', 'polski'),
            'energy_label' => __('For products covered by an energy labelling delegated act. When enabled, each product gains fields for the energy efficiency class, the scale, and the label and product information sheet links from the supplier or EPREL; the product price then carries an arrow in the colour of the class that opens the label, and a "Product information sheet" link. The delegated act for your product group sets the scale. Nothing shows on a product without a class and a label. Off until enabled.', 'polski'),
            'power_supply' => __('Adds energy consumption details for electrical devices. When enabled, you can enter energy label data per product, which is then displayed to shoppers on the product page for electrical items.', 'polski'),
            'double_opt_in' => __('Verifies a customer\'s email address when they register an account. When enabled, new sign-ups receive an activation link by email, and accounts registered in My Account cannot log in until they confirm it, helping confirm real email addresses. Off until enabled.', 'polski'),
            'ajax_search' => __('Speeds up product search with instant suggestions as shoppers type. When enabled, a search box you place with the [polski_ajax_search] shortcode or the Polski AJAX Search block shows live product matches (including by SKU and category) without reloading the page. The theme\'s own search box is not replaced, but its results page gains the same SKU and category matching. Off until enabled.', 'polski'),
            'brands' => __('Adds product brands as a separate feature from the manufacturer. When enabled, you can assign brands to products using a dedicated brand taxonomy, and brand info appears for shoppers on product pages and listings. Off until enabled.', 'polski'),
            'ajax_filters' => __('Lets shoppers filter product listings without reloading the page. When enabled, customers can narrow results by category, brand, price, stock status, sale, and attributes, with the listing updating instantly. Off until enabled.', 'polski'),
            'wishlist' => __('Lets shoppers save favorite products for later. When enabled, both guests and logged-in customers can add or remove items instantly, and logged-in customers see their saved list in My Account. Off until enabled.', 'polski'),
            'compare' => __('Lets shoppers compare products side by side. When enabled, guests and logged-in customers can add products to a comparison table that highlights differences, and customers can view it in My Account. Off until enabled.', 'polski'),
            'quick_view' => __('Lets shoppers preview a product without leaving the listing. When enabled, a lightweight pop-up opens from product listings showing the price, gallery, variations, and basic purchase info. Off until enabled.', 'polski'),
            'badge_management' => __('Adds merchandising badges to your products. When enabled, badges appear on product pages and listings for shoppers, set either automatically by conditions you choose or manually per product. Off until enabled.', 'polski'),
            'tab_manager' => __('Lets you add extra tabs to product pages. When enabled, shoppers see additional tabs with content you set per product, plus global tabs for shipping, returns, and business information. Off until enabled.', 'polski'),
            'featured_video' => __('Adds a video to your product pages. When enabled, shoppers see a product video on the product page, embedded from YouTube, Vimeo, or uploaded as a local MP4 file. Off until enabled.', 'polski'),
            'gallery_zoom' => __('Adds lightweight image zoom and a simple gallery lightbox, with no heavy external slider libraries. When enabled, product image zoom and a click-to-enlarge lightbox become available to shoppers on product pages. Off until enabled.', 'polski'),
            'product_slider_carousel' => __('Adds a lightweight product slider using scroll-snap to show related, sale or featured products. When enabled, you can place a swipeable product carousel that displays to shoppers on the storefront. Off until enabled.', 'polski'),
            'waitlist' => __('Captures interest in out-of-stock products. When enabled, shoppers can enter their email on sold-out products to join a waitlist and get an automatic notification when the item is back in stock. Off until enabled.', 'polski'),
            'infinite_scroll' => __('Loads more products as shoppers browse listings. When enabled, WooCommerce archive pages load further products automatically or via a load-more button instead of paging. Off until enabled.', 'polski'),
            'popup' => __('Shows a promotional or lead-capture popup to visitors. When enabled, a lightweight popup appears based on the delay, frequency, and page locations you set. Off until enabled.', 'polski'),
            'gpsr' => __('Provides tools for displaying EU product safety (GPSR) details. When enabled, you can add manufacturer and importer data, responsible person, product identifiers, safety warnings, and instructions to products, with CSV bulk import or export.', 'polski'),
            'bdo' => __('Displays your BDO registration number (Baza Danych o Odpadach). When enabled, enter your BDO number in the module settings and show it anywhere with the [polski_bdo] shortcode or the BDO number block, for example in the footer. It only displays the number you provide. Off until enabled.', 'polski'),
            'verified_review' => __('Shows a trust badge on reviews left by real buyers. When enabled, reviews from customers who actually bought the product display a verified purchase badge on the product page, so shoppers can tell genuine buyer feedback from the rest.', 'polski'),
            'green_claims' => __('Adds product fields for backing up environmental claims. When enabled, each product gains fields for the basis of an ecological claim, a certificate link, and an expiration date, helping you prepare for the anti-greenwashing directive (September 2026).', 'polski'),
            'dsa_toolkit' => __('Provides Digital Services Act tools for your store. When enabled, you get contact point settings, a public report form for illegal content or products via the [polski_dsa_report] shortcode, and an admin screen where staff review submitted reports.', 'polski'),
            'ksef_ready' => __('Helps you spot orders that may need KSeF invoicing. When enabled, orders are checked by NIP and flagged when KSeF invoicing may apply, with integration hooks and an admin status indicator shown to your team.', 'polski'),
            'security_incidents' => __('A log for tracking security incidents. CRA duties bind manufacturers of products with digital elements, not shops, so this is an internal record, not a legal register. When enabled, staff get an admin log to record vulnerabilities, breaches, and third-party failures, track their status and follow-up, and export everything to CSV.', 'polski'),
            'store_health' => __('Quietly watches your store for problems. When enabled, it passively monitors front-end fatal errors, checkout failure rate, and sales anomalies, checking every 5 minutes and sending email or webhook alerts. It never places test orders.', 'polski'),
            'ai_bridge' => __('Lets AI assistants safely read selected store data. When enabled, read-only data like price history, product safety info, store health, page checks, and product facts is exposed to AI assistants and the Site Editor via the WordPress Abilities API. Off by default.', 'polski'),
            'schema_org' => __('Adds structured data so search engines understand your products. When enabled, advanced JSON-LD tags are injected automatically into your pages to support product indexing by Google, while preserving the plugin\'s own data.', 'polski'),
            'local_business' => __('Describes your shop or showroom to search engines as a local business. When enabled, the front page carries a LocalBusiness with address, opening hours, coordinates, service area and profiles, merged into the Yoast SEO organization when Yoast is active. Off until enabled.', 'polski'),
            'delivery_estimate' => __('Tells shoppers when an order will arrive. When enabled, the product page shows the expected delivery date under the price, worked out from the cutoff hour, the lead time of the product, variation or shipping class, and the days off. Off until enabled.', 'polski'),
            'tracking_tags' => __('A consent-gated tag manager for marketing tags. When enabled, it adds a unified place to manage tracking tags that fire only after visitor consent, so tools like GA4 and GTM load on your store in line with your consent settings.', 'polski'),
            'safe_fonts' => __('Reduces and controls external Google Fonts requests on your store. When enabled, font-display and preconnect hints are added to your pages, and the Google Fonts stylesheet can be held back until a visitor grants the matching consent, helping with privacy and load speed.', 'polski'),
            'custom_integrations' => __('Lets you add your own scripts or snippets to the page head or footer. When enabled, each snippet you add is tied to a consent category and runs only after the visitor grants that consent through the Consent Manager, so your custom code respects shoppers\' choices.', 'polski'),
            'custom_triggers' => __('Lets you push your own dataLayer events based on simple page conditions. When enabled, events fire when a visitor lands on a chosen URL or clicks a chosen element, feeding into the GA4 DataLayer module for your analytics and tag setup.', 'polski'),
            'site_audit' => __('Automatically checks your store for the most common store-setup issues. When enabled, it scans for things like missing legal pages, pre-ticked checkboxes, company data, GDPR, and Omnibus items, and shows you a report in the admin so you can fix gaps yourself.', 'polski'),
            'plugin_data' => __('Controls what happens to Polski\'s data if you remove the plugin. When enabled, you decide whether Polski deletes its database tables, settings, and stored logs on uninstall, so you can keep your data or wipe it cleanly when removing the plugin from WordPress.', 'polski'),
            'cra_readiness' => __('Publishes an RFC 9116 security.txt file with your security contact and vulnerability reporting policy, making it easier for researchers to report security issues responsibly. Not a CRA requirement for shops: the Cyber Resilience Act binds manufacturers of products with digital elements.', 'polski'),
            'dpa_tracker' => __('Helps you keep a GDPR data-processing registry for your store. When enabled, it detects third-party services that process your customers\' personal data and lets you track the status of each data processing agreement (DPA) from the admin.', 'polski'),
            'minimum_order' => __('Sets a minimum order value or item count before customers can check out. When enabled, shoppers who haven\'t reached the minimum see a notice on the cart and checkout pages, and checkout stays blocked until they add enough.', 'polski'),
            'review_requests' => __('Sends automatic emails asking customers to review what they bought. When enabled, after an order is completed buyers get an email with product images and review links, plus an opt-out option.', 'polski'),
            'from_price' => __('Shows a single from-price instead of a price range on variable products. When enabled, shop archives and product pages display the lowest price as a clean from-amount rather than a low-to-high range.', 'polski'),
            'auto_restore_stock' => __('Puts stock back automatically when orders don\'t go through. When enabled, products from orders that are cancelled, refunded or failed are returned to inventory without any manual work.', 'polski'),
            'ajax_add_to_cart' => __('Lets customers add items to the cart without reloading the page, including variable products. When enabled, products are added in the background on single product pages and a toast notification confirms success.', 'polski'),
            'datalayer' => __('Tracks ecommerce activity for Google Analytics 4 via dataLayer. When enabled, events like view_item, add_to_cart, begin_checkout and purchase are sent to your GA4 setup, working with a GTM container or gtag.js.', 'polski'),
            'stock_export' => __('Exports your WooCommerce product stock to a CSV file. When enabled, a Stock Export tool appears under Products where you can choose fields, filter by stock threshold and include variations.', 'polski'),
            'social_login' => __('Lets customers register and sign in using Google or Facebook. When enabled, branded login buttons appear on My Account, the classic (shortcode) checkout and the WordPress login form, and customer accounts are created automatically. The block checkout shows no buttons.', 'polski'),
            'product_authors' => __('Adds a custom taxonomy for product authors or creators. When enabled, you can assign authors to products and group them, useful for stores selling books or creator-made items.', 'polski'),
            'expert_reviews' => __('Lets you publish editorial, in-house reviews of products. When enabled, you get a new section to write expert reviews with ratings and verdicts, linked to products and shown on product pages with Schema.org markup that helps with SEO.', 'polski'),
            'social_proof' => __('Displays recent-purchase popups to build trust. When enabled, small floating notifications about recent orders appear to your shoppers in a position and timing you choose, loaded smoothly via AJAX and built to be privacy-aware.', 'polski'),
            'product_qa' => __('Adds a questions-and-answers section to product pages. When enabled, customers can ask questions and any logged-in user can answer, you get email alerts for new questions, answers can be voted on, and a product with exactly one answered question gets Schema.org QAPage markup.', 'polski'),
            'trust_badges' => __('Shows reassurance icons like secure payment, fast delivery, returns, and quality guarantee. When enabled, these trust signals appear to shoppers on your product, cart, and checkout pages, and you choose which of those pages show them.', 'polski'),
            'live_cart' => __('Adds a slide-in cart drawer. When enabled, a sidebar opens for the shopper whenever they add a product, showing cart items, the subtotal, a free-shipping progress bar, and a quick link to checkout.', 'polski'),
            'price_history_chart' => __('Shows how a product\'s price has changed over time. When enabled, shoppers see a small SVG price-trend chart on product pages covering the last 30, 90, or 180 days, using your Omnibus price data.', 'polski'),
            'order_export' => __('Exports your WooCommerce orders to a spreadsheet file. When enabled, you get an admin tool to download orders as CSV, choosing which fields to include and filtering by date range and order status.', 'polski'),
            'faq' => __('Lets you create a frequently-asked-questions section. When enabled, you can add FAQs with categories and place them on any page as an accordion shortcode, with Schema.org FAQPage structured data that matches the visible questions.', 'polski'),
            'custom_checkout_fields' => __('Lets you customise your checkout form. When enabled, you can add, edit, reorder, and choose types for checkout fields, and the collected values appear in the admin order, customer emails, and My Account.', 'polski'),
        ];
    }

    /**
     * Get all module definitions with their current state.
     *
     * @return list<array<string, mixed>>
     */
    public function getModules(): array
    {
        $saved = get_option(self::OPTION, []);
        $saved = is_array($saved) ? $saved : [];

        $modules = [
            // === Merchandising ===
            [
                'id' => 'dynamic_pricing',
                'name' => __('Promotions / dynamic pricing', 'polski'),
                'description' => __('Automatic cart discounts: a percentage off when the cart subtotal reaches a threshold, and a percentage off a product line when its quantity reaches a threshold (bulk discount). Off by default.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-tag',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_pricing|bulk_min_qty', 'label' => __('Bulk discount: minimum quantity per product', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('0 disables the bulk discount', 'polski')],
                    ['key' => 'polski_pricing|bulk_discount_percent', 'label' => __('Bulk discount: percent off (%)', 'polski'), 'type' => 'number', 'default' => 0],
                    ['key' => 'polski_pricing|cart_threshold', 'label' => __('Cart discount: subtotal threshold', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('0 disables the cart discount', 'polski')],
                    ['key' => 'polski_pricing|cart_discount_percent', 'label' => __('Cart discount: percent off (%)', 'polski'), 'type' => 'number', 'default' => 0],
                ],
            ],
            // === Prices and Display ===
            [
                'id' => 'unit_price',
                'name' => __('Unit price', 'polski'),
                'description' => __('Display price per unit (e.g. per 1 kg, per 100 ml) according to Polish consumer law.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => true,
                'icon' => 'dashicons-tag',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_prices|unit_price_text', 'label' => __('Display format', 'polski'), 'type' => 'text', 'default' => '{price} / {unit}', 'hint' => __('Variables: {price}, {unit}', 'polski')],
                    ['key' => 'polski_prices|unit_price_show_loop', 'label' => __('Show on product lists', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'vat_margin',
                'name' => __('VAT margin scheme (procedura marzy)', 'polski'),
                'description' => __('For second-hand goods, works of art, collectors\' items and antiques taxed on the margin under art. 120 ustawy o VAT. Mark the scheme on each product; the invoice then carries the annotation art. 106e ust. 3 requires and, where every line is under the scheme, shows no VAT. It does not compute the margin, decide whether goods qualify, or change a product\'s price or tax class: those stay your configuration. Off by default.', 'polski'),
                'group' => 'Compliance',
                'enabled' => false,
                'icon' => 'dashicons-money-alt',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'vies',
                'name' => __('EU VAT ID check (VIES)', 'polski'),
                'description' => __('Validates a customer\'s EU VAT number against the European Commission\'s VIES service, which is what an intra-EU B2B sale at 0% VAT turns on. With the NIP module on, the tax ID field at checkout and in My Account also accepts a VAT number from any EU country, with its country code (for example DE811569869); a 10-digit Polish NIP is still checked and looked up in GUS as before. Adds a check button to the order screen and records the answer on the order. Enter your own VAT number below to make it a qualified check: only then does VIES return a consultation number, which is the evidence that you checked. Off by default.', 'polski'),
                'group' => 'Compliance',
                'enabled' => false,
                'icon' => 'dashicons-yes-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_vies|requester_vat', 'label' => __('Your own VAT number', 'polski'), 'type' => 'text', 'default' => '', 'placeholder' => \Polski\Service\ViesService::companyVat(), 'hint' => \Polski\Service\ViesService::companyVat() !== ''
                        /* translators: %s: the shop's VAT number built from its company NIP, e.g. PL5260250274 */
                        ? sprintf(__('Leave empty to use %s, built from the company NIP in the general settings. Every check then returns a consultation number.', 'polski'), \Polski\Service\ViesService::companyVat())
                        : __('For example PL5260250274. With it, every check returns a consultation number; without it, VIES answers only valid or invalid.', 'polski')],
                    ['key' => 'polski_vies|cache_hours', 'label' => __('Cache answers for (hours)', 'polski'), 'type' => 'number', 'default' => 24, 'hint' => __('A check recorded on an order always calls VIES fresh, cache or not.', 'polski')],
                ],
            ],
            [
                'id' => 'deposit',
                'name' => __('Deposit scheme (system kaucyjny)', 'polski'),
                'description' => __('Charges the statutory deposit on beverages in covered packaging, in force in Poland since 1 October 2025. Mark the packaging on each product; the deposit is then added on top of the price as its own checkout line and shown on the product page. It is added untaxed on purpose: the deposit sits outside the VAT base at the point of sale. Off by default.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => false,
                'icon' => 'dashicons-portfolio',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_deposit|amount_pet', 'label' => __('PET bottle, up to 3 l', 'polski'), 'type' => 'number', 'default' => 0.5, 'hint' => __('Statutory amount at launch: 0.50', 'polski')],
                    ['key' => 'polski_deposit|amount_can', 'label' => __('Metal can, up to 1 l', 'polski'), 'type' => 'number', 'default' => 0.5, 'hint' => __('Statutory amount at launch: 0.50', 'polski')],
                    ['key' => 'polski_deposit|amount_glass', 'label' => __('Reusable glass bottle, up to 1.5 l', 'polski'), 'type' => 'number', 'default' => 1.0, 'hint' => __('Statutory amount at launch: 1.00', 'polski')],
                    ['key' => 'polski_deposit|fee_label', 'label' => __('Checkout line label', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Leave empty for "Deposit"', 'polski')],
                    ['key' => 'polski_deposit|product_notice', 'label' => __('Product page notice', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Use {amount} where the sum should appear. Leave empty for the default sentence.', 'polski')],
                ],
            ],
            [
                'id' => 'omnibus',
                'name' => __('Lowest price (Omnibus)', 'polski'),
                'description' => __('Track price history and display the lowest price from the last 30 days for products on sale. Required by the Omnibus Directive (EU 2019/2161).', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => true,
                'icon' => 'dashicons-chart-line',
                'links' => [],
                'settings' => [
                    ['key' => '_omnibus_integration_status', 'label' => '', 'type' => 'html', 'html' => $this->getOmnibusIntegrationStatus()],
                    ['key' => '_omnibus_header_1', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;">' . __('Price tracking', 'polski') . '</strong>'],
                    ['key' => 'polski_omnibus|days', 'label' => __('Tracking period (days)', 'polski'), 'type' => 'number', 'default' => 30, 'hint' => __('Art. 6a(2) Directive 98/6/EC requires at least 30 days. A shorter period only where national law allows it (art. 6a(3) and (4)).', 'polski')],
                    ['key' => '_omnibus_days_warning', 'label' => '', 'type' => 'html', 'html' => $this->getOmnibusDaysWarning()],
                    ['key' => 'polski_omnibus|prune_after_days', 'label' => __('Keep history (days)', 'polski'), 'type' => 'number', 'default' => 90, 'hint' => __('Older data will be automatically deleted', 'polski')],

                    ['key' => '_omnibus_header_2', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . __('Display', 'polski') . '</strong>'],
                    ['key' => 'polski_omnibus|display_on_sale_only', 'label' => __('Only products on sale', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Show info only when the product has a sale price', 'polski')],
                    ['key' => 'polski_omnibus|show_on_single', 'label' => __('Product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_omnibus|show_on_loop', 'label' => __('Product lists (shop, categories)', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_omnibus|show_on_cart', 'label' => __('Cart', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_omnibus|show_regular_price', 'label' => __('Show regular price (before sale)', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Display additional information about the price before the sale started', 'polski')],

                    ['key' => '_omnibus_header_3', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . __('Message template', 'polski') . '</strong>'],
                    ['key' => 'polski_omnibus|display_text', 'label' => __('Message content', 'polski'), 'type' => 'text', 'default' => 'Lowest price in the last {days} days: {price}', 'hint' => __('Variables: {price}, {days}, {date}, {regular_price}', 'polski')],
                    ['key' => 'polski_omnibus|display_text_loop', 'label' => __('Message content on product lists', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Optional shorter text for shop and category lists, e.g. "Lowest price: {price}", when the product page shows the full one. Empty: the same text as on the product page.', 'polski')],
                    ['key' => 'polski_omnibus|no_history_text', 'label' => __('No price history', 'polski'), 'type' => 'select', 'default' => 'hide', 'options' => ['hide' => __('Hide message', 'polski'), 'current' => __('Show current price (not compliant with art. 6a(2) Directive 98/6/EC)', 'polski'), 'custom' => __('Custom text', 'polski')]],
                    ['key' => 'polski_omnibus|no_history_custom_text', 'label' => __('Custom text (no history)', 'polski'), 'type' => 'text', 'default' => 'No recorded price reduction in the last {days} days'],
                    ['key' => 'polski_omnibus|price_count_from', 'label' => __('Calculated from', 'polski'), 'type' => 'select', 'default' => 'sale_start', 'options' => ['sale_start' => __('Sale start date', 'polski'), 'today' => __('Today (not compliant with art. 6a(2) Directive 98/6/EC)', 'polski')], 'hint' => __('Reference point for calculating the lowest price', 'polski')],

                ],
            ],
            [
                'id' => 'tax_display',
                'name' => __('VAT Display', 'polski'),
                'description' => __('VAT rate notice next to prices and small business exemption support (Art. 113 of the VAT Act). Whether prices show gross or net is set in WooCommerce > Settings > Tax; the notice shows only when prices are displayed including tax.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => true,
                'icon' => 'dashicons-money-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_taxes|vat_notice_text', 'label' => __('VAT notice text', 'polski'), 'type' => 'text', 'default' => 'including {rate}% VAT', 'hint' => __('Variables: {rate}', 'polski')],
                    ['key' => 'polski_general|small_business', 'label' => __('Small business exemption (Art. 113)', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_general|cash_accounting', 'label' => __('Cash accounting (metoda kasowa)', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('For a small taxpayer settling VAT on payment (art. 21 of the VAT Act). Invoices then say "metoda kasowa" (art. 106e ust. 1 pkt 16).', 'polski')],
                    ['key' => 'polski_taxes|vat_exempt_notice', 'label' => __('Exemption text', 'polski'), 'type' => 'text', 'default' => 'Exempt from VAT based on Art. 113 par. 1 of the VAT Act'],
                ],
            ],
            [
                'id' => 'oss_observer',
                'name' => __('OSS observer', 'polski'),
                'description' => __('Offers a one-click install of the One Stop Shop plugin, which watches your intra-EU B2C sales against the 10,000 EUR yearly OSS threshold. That plugin does the watching and keeps running until you deactivate it.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => false,
                'icon' => 'dashicons-chart-area',
                'links' => [
                    ['label' => __('About OSS procedure', 'polski'), 'url' => 'https://plogins.com/pl/polski/docs/prices/oss-observer/'],
                ],
                'settings' => [
                    ['key' => '_oss_integration_status', 'label' => '', 'type' => 'html', 'html' => $this->getOssStatusHtml()],
                ],
            ],
            [
                'id' => 'delivery_time',
                'name' => __('Delivery time', 'polski'),
                'description' => __('Display estimated delivery time on the product page. Configuration per product or variation with default fallback.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => true,
                'icon' => 'dashicons-clock',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_delivery|display_format', 'label' => __('Display format', 'polski'), 'type' => 'text', 'default' => 'Delivery time: {time}', 'hint' => __('Variables: {time}', 'polski')],
                    ['key' => 'polski_delivery|default_delivery_time', 'label' => __('Default delivery time', 'polski'), 'type' => 'delivery_time_select'],
                    ['key' => 'polski_delivery|show_in_loop', 'label' => __('Show on product listings', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Also display the delivery time on shop and archive product cards.', 'polski')],
                ],
            ],
            [
                'id' => 'delivery_estimate',
                'name' => __('Delivery date estimate', 'polski'),
                'description' => __('Shows the expected delivery date under the product price, updated for the selected variation. Counts working days from a daily cutoff hour and skips blocked weekdays and holidays.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => false,
                'icon' => 'dashicons-calendar-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_delivery_estimate|display_format', 'label' => __('Display format', 'polski'), 'type' => 'text', 'default' => 'Delivery by {date}', 'hint' => __('Variables: {date}', 'polski')],
                    ['key' => 'polski_delivery_estimate|date_format', 'label' => __('Date format', 'polski'), 'type' => 'text', 'default' => 'l, j F', 'hint' => __('PHP date format, e.g. l, j F for Thursday, 27 November.', 'polski')],
                    ['key' => 'polski_delivery_estimate|cutoff_time', 'label' => __('Order cutoff hour', 'polski'), 'type' => 'text', 'default' => '14:00', 'hint' => __('Orders after this hour are dispatched on the next working day. Empty: no cutoff.', 'polski')],
                    ['key' => 'polski_delivery_estimate|default_lead_days', 'label' => __('Default lead time (working days)', 'polski'), 'type' => 'number', 'default' => 2, 'hint' => __('Working days from dispatch to delivery. A product or variation can set its own in the Polski tab.', 'polski')],
                    ['key' => 'polski_delivery_estimate|class_lead_days', 'label' => __('Lead time per shipping class', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('One per line: shipping class slug: working days, e.g. pallet: 5.', 'polski')],
                    ['key' => 'polski_delivery_estimate|blocked_weekdays', 'label' => __('Non-working weekdays', 'polski'), 'type' => 'text', 'default' => '6,0', 'hint' => __('Comma separated, 0 = Sunday, 6 = Saturday. With the PRO delivery date picker on, its blocked days and dates are used instead.', 'polski')],
                    ['key' => 'polski_delivery_estimate|holidays', 'label' => __('Other days off', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Comma separated, format YYYY-MM-DD.', 'polski')],
                    ['key' => 'polski_delivery_estimate|polish_holidays', 'label' => __('Skip Polish public holidays', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'shipping_notice',
                'name' => __('Shipping costs info', 'polski'),
                'description' => __('Link to a shipping costs page displayed next to the product price.', 'polski'),
                'group' => 'Prices and Display',
                'enabled' => true,
                'icon' => 'dashicons-car',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_prices|shipping_costs_text', 'label' => __('Link text', 'polski'), 'type' => 'text', 'default' => 'plus shipping costs'],
                    ['key' => 'polski_prices|shipping_costs_page_id', 'label' => __('Shipping costs page', 'polski'), 'type' => 'page_select', 'default' => 0, 'hint' => __('Without a page the text shows without a link.', 'polski')],
                ],
            ],

            // === Checkout and Orders ===
            [
                'id' => 'checkout_button',
                'name' => __('Checkout button', 'polski'),
                'description' => __('Change order button text to "Order with obligation to pay" according to Polish law.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => true,
                'icon' => 'dashicons-cart',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_checkout|order_button_text', 'label' => __('Button text', 'polski'), 'type' => 'text', 'default' => '', 'hint' => sprintf(
                        /* translators: %s: the statutory order button wording */
                        __('Leave empty for the statutory wording: "%s"', 'polski'),
                        __('Order with an obligation to pay', 'polski'),
                    )],
                ],
            ],
            [
                'id' => 'legal_checkboxes',
                'name' => __('Legal checkboxes', 'polski'),
                'description' => __('7 built-in checkboxes: terms and conditions, privacy policy, right of withdrawal, digital content, delivery notifications, review reminder, marketing.', 'polski'),
                'beta' => __('On the block checkout the Terms and Privacy labels show as plain text without their links, and the conditional boxes (digital content waiver, category, country or payment rules) are not shown there.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => true,
                'icon' => 'dashicons-yes-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_checkout|terms_checkbox_enabled', 'label' => __('Terms and Conditions', 'polski'), 'type' => 'checkbox', 'default' => true],
                    /* translators: %s: terms page URL placeholder */
                    ['key' => 'polski_checkout|terms_checkbox_label', 'label' => __('Label - Terms', 'polski'), 'type' => 'textarea', 'default' => 'I have read and accept the <a href="%s" target="_blank">Terms and Conditions</a>.', 'hint' => __('Use %s as a placeholder for the terms page link', 'polski')],
                    ['key' => 'polski_checkout|terms_checkbox_error', 'label' => __('Error - Terms', 'polski'), 'type' => 'text', 'default' => 'You must accept the Terms and Conditions to place an order.'],
                    ['key' => 'polski_checkout|terms_checkbox_description', 'label' => __('Description - Terms', 'polski'), 'type' => 'text', 'default' => 'Acceptance of the Terms and Conditions.'],
                    ['key' => 'polski_checkout|privacy_checkbox_enabled', 'label' => __('Privacy Policy', 'polski'), 'type' => 'checkbox', 'default' => true],
                    /* translators: %s: privacy policy URL placeholder */
                    ['key' => 'polski_checkout|privacy_checkbox_label', 'label' => __('Label - Privacy Policy', 'polski'), 'type' => 'textarea', 'default' => 'I have read and accept the <a href="%s" target="_blank">Privacy Policy</a>.', 'hint' => __('Use %s as a placeholder for the privacy policy link', 'polski')],
                    ['key' => 'polski_checkout|privacy_checkbox_error', 'label' => __('Error - Privacy Policy', 'polski'), 'type' => 'text', 'default' => 'You must accept the Privacy Policy.'],
                    ['key' => 'polski_checkout|privacy_checkbox_description', 'label' => __('Description - Privacy Policy', 'polski'), 'type' => 'text', 'default' => 'Acceptance of the Privacy Policy.'],
                    ['key' => 'polski_checkout|withdrawal_checkbox_enabled', 'label' => __('Right of withdrawal', 'polski'), 'type' => 'checkbox', 'default' => true],
                    /* translators: %s: withdrawal information URL placeholder */
                    ['key' => 'polski_checkout|withdrawal_checkbox_label', 'label' => __('Label - Right of withdrawal', 'polski'), 'type' => 'textarea', 'default' => 'I confirm that I have been informed about the <a href="%s" target="_blank">right of withdrawal</a> within 14 days.', 'hint' => __('Use %s as a placeholder for the returns or withdrawal page link', 'polski')],
                    ['key' => 'polski_checkout|withdrawal_checkbox_error', 'label' => __('Error - Right of withdrawal', 'polski'), 'type' => 'text', 'default' => 'You must confirm that you have read the information about the right of withdrawal.'],
                    ['key' => 'polski_checkout|withdrawal_checkbox_description', 'label' => __('Description - Right of withdrawal', 'polski'), 'type' => 'text', 'default' => 'Confirmation of information about the 14-day right of withdrawal.'],
                    ['key' => 'polski_checkout|digital_waiver_checkbox_enabled', 'label' => __('Digital content (waiver)', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_checkout|digital_waiver_checkbox_label', 'label' => __('Label - Digital content', 'polski'), 'type' => 'textarea', 'default' => 'I agree to start the delivery of digital content before the expiry of the withdrawal period and I acknowledge the loss of the right of withdrawal.'],
                    ['key' => 'polski_checkout|digital_waiver_checkbox_error', 'label' => __('Error - Digital content', 'polski'), 'type' => 'text', 'default' => 'You must agree to the immediate delivery of digital content.'],
                    ['key' => 'polski_checkout|digital_waiver_checkbox_description', 'label' => __('Description - Digital content', 'polski'), 'type' => 'text', 'default' => 'Waiver of the right of withdrawal for digital content.'],
                    ['key' => 'polski_checkout|service_waiver_checkbox_enabled', 'label' => __('Services (request to start early)', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Shown when the cart holds a product excluded from withdrawal with the Service reason (Article 38(1)), set on its category.', 'polski')],
                    ['key' => 'polski_checkout|service_waiver_checkbox_label', 'label' => __('Label - Services', 'polski'), 'type' => 'textarea', 'default' => 'I request that the service starts before the withdrawal period ends, and I acknowledge that I lose my right of withdrawal once the service has been fully performed.'],
                    ['key' => 'polski_checkout|service_waiver_checkbox_error', 'label' => __('Error - Services', 'polski'), 'type' => 'text', 'default' => 'To order this service now, request that it starts before the withdrawal period ends.'],
                    ['key' => 'polski_checkout|service_waiver_checkbox_description', 'label' => __('Description - Services', 'polski'), 'type' => 'text', 'default' => 'Express request to start a service early.'],
                    ['key' => 'polski_checkout|age_verification_checkbox_enabled', 'label' => __('Age confirmation (18+)', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Shown when the cart holds a product marked "Adults only (18+)". The confirmation and the minimum age are saved on the order.', 'polski')],
                    ['key' => 'polski_checkout|age_verification_checkbox_label', 'label' => __('Label - Age confirmation', 'polski'), 'type' => 'textarea', 'default' => 'I confirm that I am at least 18 years old.'],
                    ['key' => 'polski_checkout|age_verification_checkbox_error', 'label' => __('Error - Age confirmation', 'polski'), 'type' => 'text', 'default' => 'Products in your cart are sold to adults only. Confirm that you are at least 18 years old.'],
                    ['key' => 'polski_checkout|age_verification_checkbox_description', 'label' => __('Description - Age confirmation', 'polski'), 'type' => 'text', 'default' => 'Age confirmation for adults-only products.'],
                    ['key' => 'polski_checkout|parcel_delivery_checkbox_enabled', 'label' => __('Delivery notifications', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_checkout|parcel_delivery_checkbox_label', 'label' => __('Label - Delivery notifications', 'polski'), 'type' => 'textarea', 'default' => 'I agree to receive SMS/email notifications about the delivery status of the shipment.'],
                    ['key' => 'polski_checkout|parcel_delivery_checkbox_description', 'label' => __('Description - Delivery notifications', 'polski'), 'type' => 'text', 'default' => 'Optional consent for delivery notifications.'],
                    ['key' => 'polski_checkout|review_reminder_checkbox_enabled', 'label' => __('Review reminder', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_checkout|review_reminder_checkbox_label', 'label' => __('Label - Review reminder', 'polski'), 'type' => 'textarea', 'default' => 'I agree to receive a reminder to leave a review via email after the purchase.'],
                    ['key' => 'polski_checkout|review_reminder_checkbox_description', 'label' => __('Description - Review reminder', 'polski'), 'type' => 'text', 'default' => 'Optional consent for review reminders.'],
                    ['key' => 'polski_checkout|marketing_checkbox_enabled', 'label' => __('Marketing consent', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_checkout|marketing_checkbox_label', 'label' => __('Label - Marketing', 'polski'), 'type' => 'textarea', 'default' => sprintf( /* translators: %s: shop name */ __('I consent to receiving marketing communication and the newsletter from %s.', 'polski'), html_entity_decode((string) get_bloginfo('name'), ENT_QUOTES), )],
                    ['key' => 'polski_checkout|marketing_checkbox_description', 'label' => __('Description - Marketing', 'polski'), 'type' => 'text', 'default' => 'Optional marketing consent.'],
                    ['key' => 'polski_checkout|marketing_checkbox_next_to_email', 'label' => __('Marketing consent next to the e-mail', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Block checkout: shows the marketing box right under the e-mail address instead of in the order section. It stays optional and unticked, and is stored as before.', 'polski')],
                    ['key' => 'polski_checkout|accept_all_checkbox_enabled', 'label' => __('"Accept all" box', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Block checkout: one box above the consent boxes that ticks or unticks all of them. Each consent is still its own box, checked and logged separately.', 'polski')],
                    ['key' => 'polski_checkout|accept_all_checkbox_label', 'label' => __('Label - Accept all', 'polski'), 'type' => 'text', 'default' => __('Accept all', 'polski')],
                ],
            ],
            [
                'id' => 'nip_lookup',
                'name' => __('NIP - Verification and Autocomplete', 'polski'),
                'description' => __('NIP field on the checkout page with checksum validation. Automatic retrieval of company data from the GUS REGON database after entering NIP.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => false,
                'pro' => false,
                'icon' => 'dashicons-building',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_nip|nip_required', 'label' => __('NIP required on checkout', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_nip|field_label', 'label' => __('NIP field label', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Leave empty for "NIP" ("NIP or EU VAT ID" with the VIES module on).', 'polski')],
                    ['key' => 'polski_b2b|block_buyer_type', 'label' => __('Ask "Buying as: Personal / Company" on the block checkout', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('A required choice under the e-mail. Company shows the company name and NIP fields, Personal hides them and does not require them. Set WooCommerce\'s own Company field to Hidden in the checkout block, or the form asks for the company twice.', 'polski')],
                    ['key' => 'polski_nip|gus_environment', 'label' => __('GUS API environment', 'polski'), 'type' => 'select', 'default' => 'test', 'options' => ['test' => __('Testing', 'polski'), 'production' => __('Production', 'polski')]],
                    ['key' => 'polski_nip|gus_api_key', 'label' => __('GUS API Key (production)', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Request a key on the stat.gov.pl website. In test mode, a test key will be used.', 'polski')],
                ],
            ],
            [
                'id' => 'inpost_shipping',
                'name' => __('InPost shipping and parcel lockers', 'polski'),
                'description' => __('InPost Paczkomat and InPost Courier shipping methods for your shipping zones, with a parcel locker picker at checkout that lists the lockers nearest to the shopper\'s postcode. Addresses in Poland only.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => false,
                'pro' => false,
                'icon' => 'dashicons-location',
                'links' => [
                    ['label' => __('Shipping zones', 'polski'), 'url' => admin_url('admin.php?page=wc-settings&tab=shipping')],
                ],
                'settings' => [],
            ],
            [
                'id' => 'invoices',
                'name' => __('VAT invoices', 'polski'),
                'description' => __('Issue a numbered VAT invoice for an order and let the customer open it from My Account. Sequential numbering per year, VAT grouped by rate, laid out for printing or saving as a PDF from the browser.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => false,
                'pro' => false,
                'icon' => 'dashicons-media-spreadsheet',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_invoices|series', 'label' => __('Number series', 'polski'), 'type' => 'text', 'default' => 'FV', 'hint' => __('Invoices are numbered SERIES/N/YEAR, restarting at 1 each year.', 'polski')],
                    ['key' => 'polski_invoices|start_number', 'label' => __('Continue numbering from', 'polski'), 'type' => 'text', 'default' => '', 'placeholder' => '120/2026', 'hint' => __('Moving from another invoicing system mid-year: the next number and the year, e.g. 120/2026. Numbering never goes below a number already issued, and starts at 1 again the next year.', 'polski')],
                    ['key' => 'polski_invoices|correction_series', 'label' => __('Correction series', 'polski'), 'type' => 'text', 'default' => 'KOR', 'hint' => __('A refund of invoiced items gets a corrective invoice numbered in this series. With KSeF sending on, it goes to KSeF after the invoice it corrects.', 'polski')],
                    ['key' => 'polski_invoices|due_days', 'label' => __('Payment terms (days)', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('0 leaves the due date off the invoice, which suits a shop that is paid before dispatch.', 'polski')],
                ],
            ],
            [
                'id' => 'consent_logging',
                'name' => __('Consent Logging (GDPR)', 'polski'),
                'description' => __('Stores the consents customers give at checkout and registration in the database, with IP address, user agent, and timestamp. There is no admin screen for these records yet; cookie-banner decisions are listed under Reports.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => true,
                'icon' => 'dashicons-shield',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'consent_manager',
                'name' => __('Consent Manager (cookie banner)', 'polski'),
                'description' => __('A cookie-consent banner with consent categories and Google Consent Mode v2. Scripts wait for the matching category: Polski\'s own tags, the code you paste below for each category, known trackers loaded by other plugins (Meta Pixel, TikTok, LinkedIn, Pinterest, Hotjar, Clarity and, without Consent Mode, Google Analytics and Ads), and scripts you mark with data-polski-consent. YouTube, Vimeo, Maps and SoundCloud embeds in content show a placeholder until consent. Visitors can change their choice with the Cookie settings button. Records each decision for your audit trail. Provides tools, not legal advice.', 'polski'),
                'group' => 'Legal & Compliance',
                'enabled' => false,
                'icon' => 'dashicons-privacy',
                'links' => [
                    ['label' => __('Consent records', 'polski'), 'url' => admin_url('admin.php?page=polski&tab=reports&view=consent')],
                ],
                'settings' => [
                    ['key' => '_consent_categories_header', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;">' . esc_html__('Enabled categories', 'polski') . '</strong><br><span class="description">' . esc_html__('Necessary cookies are always on and cannot be switched off.', 'polski') . '</span>'],
                    ['key' => 'polski_consent_manager|category_analytics', 'label' => __('Analytics', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_consent_manager|category_marketing', 'label' => __('Marketing', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_consent_manager|category_preferences', 'label' => __('Preferences', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_consent_manager|heading', 'label' => __('Banner heading', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_consent_manager|banner_text', 'label' => __('Banner text', 'polski'), 'type' => 'textarea', 'default' => __('We use cookies and similar technologies to run the site, measure traffic and personalise content. You can accept all of them, reject the optional ones, or manage your choices yourself.', 'polski')],
                    ['key' => 'polski_consent_manager|accept_label', 'label' => __('Accept all label', 'polski'), 'type' => 'text', 'default' => __('Accept all', 'polski')],
                    ['key' => 'polski_consent_manager|reject_label', 'label' => __('Reject all label', 'polski'), 'type' => 'text', 'default' => __('Reject optional', 'polski')],
                    ['key' => 'polski_consent_manager|manage_label', 'label' => __('Manage label', 'polski'), 'type' => 'text', 'default' => __('Manage', 'polski')],
                    ['key' => 'polski_consent_manager|save_label', 'label' => __('Save choices label', 'polski'), 'type' => 'text', 'default' => __('Save choices', 'polski')],
                    ['key' => 'polski_consent_manager|position', 'label' => __('Banner position', 'polski'), 'type' => 'select', 'default' => 'bottom', 'options' => [
                        'bottom' => __('Bottom', 'polski'),
                        'top' => __('Top', 'polski'),
                        'center' => __('Center', 'polski'),
                    ]],
                    ['key' => 'polski_consent_manager|google_consent_mode', 'label' => __('Google Consent Mode v2', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Sends consent signals to Google tags (gtag / GTM) before they run.', 'polski')],
                    ['key' => 'polski_consent_manager|block_known_trackers', 'label' => __('Block known trackers', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Scripts from Meta, TikTok, LinkedIn, Pinterest, Hotjar, Microsoft Clarity and Google Ads that other plugins or the theme enqueue wait for consent. Google Analytics and Tag Manager wait too when Consent Mode is off.', 'polski')],
                    ['key' => 'polski_consent_manager|scripts_analytics', 'label' => __('Scripts after analytics consent', 'polski'), 'type' => 'code', 'default' => '', 'hint' => __('Paste the tracking code (with its <script> tags). It runs only once the visitor accepts Analytics. Code outside <script> tags, such as <noscript> pixels, is left out.', 'polski')],
                    ['key' => 'polski_consent_manager|scripts_marketing', 'label' => __('Scripts after marketing consent', 'polski'), 'type' => 'code', 'default' => '', 'hint' => __('For example the Meta Pixel or a remarketing tag. Runs only once the visitor accepts Marketing.', 'polski')],
                    ['key' => 'polski_consent_manager|scripts_preferences', 'label' => __('Scripts after preferences consent', 'polski'), 'type' => 'code', 'default' => '', 'hint' => __('Runs only once the visitor accepts Preferences (for example a chat widget).', 'polski')],
                ],
            ],
            // === Consumer Rights ===
            [
                'id' => 'returns_rma',
                'name' => __('Returns & complaints (RMA)', 'polski'),
                'description' => __('Let customers open a complaint (reklamacja) or return (zwrot) request from My Account for eligible orders, with a confirmation email and an admin queue with statuses. Provides tools, not legal advice.', 'polski'),
                'group' => 'Consumer Rights',
                'enabled' => false,
                'icon' => 'dashicons-undo',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_returns|window_days', 'label' => __('Eligibility window (days from order date)', 'polski'), 'type' => 'number', 'default' => 365],
                    ['key' => 'polski_returns|notify_email', 'label' => __('Notification email (admin)', 'polski'), 'type' => 'text', 'default' => ''],
                ],
            ],
            [
                'id' => 'legal_pages',
                'name' => __('Legal Pages', 'polski'),
                'description' => __('Creates empty draft pages for Terms and Conditions, Privacy Policy, Right of Withdrawal and Complaints. The drafts carry no legal text: you write or paste your own before publishing.', 'polski'),
                'group' => 'Consumer Rights',
                'enabled' => true,
                'icon' => 'dashicons-media-document',
                'links' => [],
                'settings' => [
                    ['key' => '_legal_pages_link', 'label' => '', 'type' => 'html', 'html' => '<a href="' . admin_url('admin.php?page=polski&tab=dashboard') . '">' . __('Manage legal pages on Dashboard &rarr;', 'polski') . '</a>'],
                    ['key' => 'polski_general|legal_pages_external_url', 'label' => __('Legal pages on another site', 'polski'), 'type' => 'text', 'default' => '', 'placeholder' => 'https://example.com/legal/', 'hint' => __('When your terms and privacy policy live on another site (for example your main domain), enter where. The dashboard then counts the legal pages as published.', 'polski')],
                ],
            ],
            [
                'id' => 'withdrawal',
                'name' => __('Right of withdrawal (14 days)', 'polski'),
                'description' => __('Withdrawal request form, My Account action with confirmation step, confirmation email, and per-product exclusions.', 'polski'),
                'group' => 'Consumer Rights',
                'enabled' => true,
                'icon' => 'dashicons-undo',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_withdrawal|button_text', 'label' => __('Order action label', 'polski'), 'type' => 'text', 'default' => __('Withdraw from contract', 'polski')],
                    ['key' => 'polski_withdrawal|form_title', 'label' => __('Form title', 'polski'), 'type' => 'text', 'default' => __('Withdrawal request', 'polski')],
                    ['key' => 'polski_withdrawal|form_intro_text', 'label' => __('Form introduction', 'polski'), 'type' => 'textarea', 'default' => __('You are submitting a withdrawal request for order #{order_number} placed on {order_date}.', 'polski'), 'hint' => __('Variables: {order_number}, {order_date}', 'polski')],
                    ['key' => 'polski_withdrawal|legal_notice_text', 'label' => __('Legal notice', 'polski'), 'type' => 'textarea', 'default' => __('Under Polish consumer law, you may withdraw from the contract within 14 days without giving a reason.', 'polski')],
                    ['key' => 'polski_withdrawal|items_heading', 'label' => __('Order items heading', 'polski'), 'type' => 'text', 'default' => __('Step 1. Choose the items to withdraw from', 'polski')],
                    ['key' => 'polski_withdrawal|column_product', 'label' => __('Product column', 'polski'), 'type' => 'text', 'default' => __('Product', 'polski')],
                    ['key' => 'polski_withdrawal|column_quantity', 'label' => __('Quantity column', 'polski'), 'type' => 'text', 'default' => __('Quantity', 'polski')],
                    ['key' => 'polski_withdrawal|exempt_notice_text', 'label' => __('Exemption notice', 'polski'), 'type' => 'text', 'default' => __('(This product is excluded from the right of withdrawal)', 'polski')],
                    ['key' => 'polski_withdrawal|reason_label', 'label' => __('Reason field label', 'polski'), 'type' => 'text', 'default' => __('Reason for withdrawal (optional)', 'polski')],
                    ['key' => 'polski_withdrawal|submit_button_text', 'label' => __('Submit button text', 'polski'), 'type' => 'text', 'default' => __('Submit withdrawal request', 'polski')],
                    ['key' => 'polski_withdrawal|invalid_nonce_text', 'label' => __('Invalid nonce message', 'polski'), 'type' => 'text', 'default' => __('Something went wrong on our side. Please try again.', 'polski')],
                    ['key' => 'polski_withdrawal|order_not_found_text', 'label' => __('Order not found message', 'polski'), 'type' => 'text', 'default' => __('We could not find that order.', 'polski')],
                    ['key' => 'polski_withdrawal|permission_error_text', 'label' => __('Permission error message', 'polski'), 'type' => 'text', 'default' => __('You do not have permission to withdraw from this order.', 'polski')],
                    ['key' => 'polski_withdrawal|success_text', 'label' => __('Success message', 'polski'), 'type' => 'text', 'default' => __('Your withdrawal request has been received. We will send a confirmation email shortly.', 'polski')],
                    ['key' => 'polski_withdrawal|not_eligible_text', 'label' => __('Not eligible message', 'polski'), 'type' => 'text', 'default' => __('This order is not eligible for withdrawal.', 'polski')],
                    ['key' => 'polski_withdrawal|status_heading', 'label' => __('Status section heading', 'polski'), 'type' => 'text', 'default' => __('Withdrawal request', 'polski')],
                    ['key' => 'polski_withdrawal|status_label', 'label' => __('Status label', 'polski'), 'type' => 'text', 'default' => __('Status', 'polski')],
                    ['key' => 'polski_withdrawal|submitted_label', 'label' => __('Submitted label', 'polski'), 'type' => 'text', 'default' => __('Submitted', 'polski')],
                    ['key' => 'polski_withdrawal|requested_order_note', 'label' => __('Order note after request', 'polski'), 'type' => 'text', 'default' => __('The customer submitted a withdrawal request.', 'polski')],
                    ['key' => 'polski_withdrawal|confirmed_order_note', 'label' => __('Order note after confirmation', 'polski'), 'type' => 'text', 'default' => __('The withdrawal request has been confirmed.', 'polski')],
                    ['key' => 'polski_withdrawal|status_date_format', 'label' => __('Status date format', 'polski'), 'type' => 'text', 'default' => __('Y-m-d H:i', 'polski')],
                    ['key' => 'polski_withdrawal|email_subject', 'label' => __('Confirmation email subject', 'polski'), 'type' => 'text', 'default' => __('Your withdrawal request for order #{order_number} has been confirmed.', 'polski'), 'hint' => __('Variables: {order_number}, {order_date}, {withdrawal_date}', 'polski')],
                    ['key' => 'polski_withdrawal|email_heading', 'label' => __('Confirmation email heading', 'polski'), 'type' => 'text', 'default' => __('Withdrawal confirmed', 'polski')],
                    ['key' => 'polski_withdrawal|email_greeting', 'label' => __('Email greeting', 'polski'), 'type' => 'text', 'default' => __('Hello {name},', 'polski'), 'hint' => __('Variable: {name}', 'polski')],
                    ['key' => 'polski_withdrawal|email_intro_text', 'label' => __('Confirmation email body', 'polski'), 'type' => 'textarea', 'default' => __('Your withdrawal request for order #{order_number} has been confirmed.', 'polski'), 'hint' => __('Variable: {order_number}', 'polski')],
                    ['key' => 'polski_withdrawal|email_reason_label', 'label' => __('Reason label in email', 'polski'), 'type' => 'text', 'default' => __('Your reason', 'polski')],
                    ['key' => 'polski_withdrawal|email_return_instruction', 'label' => __('Return instruction in email', 'polski'), 'type' => 'textarea', 'default' => __('Please return the products to the address below within 14 days:', 'polski')],
                    ['key' => 'polski_withdrawal|email_additional_content', 'label' => __('Additional email content', 'polski'), 'type' => 'textarea', 'default' => __('Your refund will be processed within 14 days after the returned products are received.', 'polski')],
                ],
            ],
            [
                'id' => 'dispute_resolution',
                'name' => __('Out-of-court dispute resolution', 'polski'),
                'description' => __('A notice on the cart and checkout pages, and the [polski_complaints] shortcode, about out-of-court complaint and redress options (consumer ombudsman, Trade Inspection). The EU ODR platform closed on 20 July 2025, so a text that still links to it is not shown.', 'polski'),
                'group' => 'Consumer Rights',
                'enabled' => false,
                'icon' => 'dashicons-admin-site-alt3',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_general|dispute_resolution_text', 'label' => __('Dispute resolution notice', 'polski'), 'type' => 'textarea', 'default' => __('If you are a consumer, you can use out-of-court complaint and redress procedures, for example help from your municipal or district consumer ombudsman (Rzecznik Konsumentów) or the Provincial Inspectorate of Trade Inspection (WIIH).', 'polski')],
                    ['key' => 'polski_general|admin_pages_generated_notice', 'label' => __('Message after generating legal pages', 'polski'), 'type' => 'textarea', 'default' => 'Ready! We have created empty draft legal pages for you. Fill in your own text, then publish them.'],
                    ['key' => 'polski_general|admin_modules_saved_notice', 'label' => __('Message after saving modules', 'polski'), 'type' => 'text', 'default' => 'Modules saved.'],
                    ['key' => 'polski_general|admin_setup_note_title', 'label' => __('Onboarding note title', 'polski'), 'type' => 'text', 'default' => 'Configure Polski for your store'],
                    ['key' => 'polski_general|admin_setup_note_content', 'label' => __('Onboarding note content', 'polski'), 'type' => 'textarea', 'default' => 'Just a moment and the store will be ready. Review the modules, set up legal pages, and finish the configuration in the Polski panel.'],
                    ['key' => 'polski_general|admin_setup_note_button', 'label' => __('Onboarding note button', 'polski'), 'type' => 'text', 'default' => 'Open Polski configuration'],
                    ['key' => 'polski_general|admin_status_active', 'label' => __('Active status', 'polski'), 'type' => 'text', 'default' => 'Active'],
                    ['key' => 'polski_general|admin_status_inactive', 'label' => __('Inactive status', 'polski'), 'type' => 'text', 'default' => 'Disabled'],
                    ['key' => 'polski_general|admin_status_unconfigured', 'label' => __('Unconfigured status', 'polski'), 'type' => 'text', 'default' => 'Unconfigured'],
                    ['key' => 'polski_general|admin_legal_pages_card_title', 'label' => __('Legal pages card title', 'polski'), 'type' => 'text', 'default' => 'Legal pages'],
                    ['key' => 'polski_general|admin_legal_pages_card_progress', 'label' => __('Legal pages configuration progress', 'polski'), 'type' => 'text', 'default' => 'You already have {done} out of {total} steps behind you. Excellent!', 'hint' => __('Variables: {done}, {total}', 'polski')],
                    ['key' => 'polski_general|admin_vat_card_title', 'label' => __('VAT card title', 'polski'), 'type' => 'text', 'default' => 'Tax display'],
                    ['key' => 'polski_general|admin_vat_small_business_text', 'label' => __('Small business exemption text', 'polski'), 'type' => 'text', 'default' => 'Small business exemption (Art. 113)'],
                    ['key' => 'polski_general|admin_vat_standard_text', 'label' => __('Standard VAT text', 'polski'), 'type' => 'text', 'default' => 'Standard VAT'],
                    ['key' => 'polski_general|admin_doi_card_title', 'label' => __('DOI card title', 'polski'), 'type' => 'text', 'default' => 'Double Opt-In (DOI)'],
                    ['key' => 'polski_general|admin_legal_pages_section_title', 'label' => __('Legal pages section title', 'polski'), 'type' => 'text', 'default' => 'Legal pages'],
                    ['key' => 'polski_general|admin_legal_pages_table_page', 'label' => __('Page column header', 'polski'), 'type' => 'text', 'default' => 'Page'],
                    ['key' => 'polski_general|admin_legal_pages_table_status', 'label' => __('Status column header', 'polski'), 'type' => 'text', 'default' => 'Status'],
                    ['key' => 'polski_general|admin_legal_pages_published', 'label' => __('Published status', 'polski'), 'type' => 'text', 'default' => 'Published'],
                    ['key' => 'polski_general|admin_legal_pages_draft', 'label' => __('Draft status', 'polski'), 'type' => 'text', 'default' => 'Draft'],
                    ['key' => 'polski_general|admin_legal_pages_missing', 'label' => __('Missing status', 'polski'), 'type' => 'text', 'default' => 'Not created'],
                    ['key' => 'polski_general|admin_edit_button_text', 'label' => __('Edit button text', 'polski'), 'type' => 'text', 'default' => 'Edit'],
                    ['key' => 'polski_general|admin_generate_pages_empty_text', 'label' => __('Legal pages empty state', 'polski'), 'type' => 'text', 'default' => 'No legal pages have been created yet. Generate them to get started.'],
                    ['key' => 'polski_general|admin_generate_pages_button_text', 'label' => __('Generate pages button text', 'polski'), 'type' => 'text', 'default' => 'Generate legal pages'],
                    ['key' => 'polski_general|admin_next_steps_title', 'label' => __('Next steps title', 'polski'), 'type' => 'text', 'default' => 'Next steps'],
                    ['key' => 'polski_general|admin_next_steps_publish_pages', 'label' => __('Step - publish pages', 'polski'), 'type' => 'text', 'default' => 'Publish your legal pages: Terms and Conditions, Privacy Policy, Right of Withdrawal and Complaints.'],
                    ['key' => 'polski_general|admin_next_steps_tax', 'label' => __('Step - VAT rates', 'polski'), 'type' => 'textarea', 'default' => 'Configure <a href="%s">VAT rates</a> in WooCommerce for the Polish market: 23%%, 8%%, 5%% and 0%%.'],
                    ['key' => 'polski_general|admin_next_steps_shipping', 'label' => __('Step - shipping zones', 'polski'), 'type' => 'textarea', 'default' => 'Configure <a href="%s">shipping zones</a> for the countries you ship to.'],
                    ['key' => 'polski_general|admin_next_steps_products', 'label' => __('Step - product data', 'polski'), 'type' => 'textarea', 'default' => 'Complete product data, add unit prices and delivery times in the <a href="%s">Polski tab</a> for each product.'],
                    ['key' => 'polski_general|admin_next_steps_checkout', 'label' => __('Step - checkout test', 'polski'), 'type' => 'textarea', 'default' => 'Test the checkout, add a product to the cart and check the legal checkboxes and button text on the <a href="%s">order page</a>.'],
                    ['key' => 'polski_general|admin_omnibus_plugin_detected_text', 'label' => __('Omnibus plugin detected status', 'polski'), 'type' => 'text', 'default' => 'detected, data synchronized'],
                    ['key' => 'polski_general|admin_omnibus_plugin_missing_text', 'label' => __('Omnibus plugin missing status', 'polski'), 'type' => 'text', 'default' => 'not installed'],
                    ['key' => 'polski_general|admin_omnibus_no_external_text', 'label' => __('Communication without external Omnibus plugin', 'polski'), 'type' => 'textarea', 'default' => 'No external Omnibus plugin is installed. Polski uses the built-in price tracking system.'],
                    ['key' => 'polski_general|admin_omnibus_external_active_text', 'label' => __('Communication after external Omnibus plugin detection', 'polski'), 'type' => 'textarea', 'default' => 'External plugin detected. Polski uses its data instead of the built-in system.'],
                ],
            ],
            [
                'id' => 'email_attachments',
                'name' => __('Legal texts in emails', 'polski'),
                'description' => __('Appends the text of your legal pages (terms, privacy policy, right of withdrawal) to the bottom of WooCommerce customer emails. The text is part of the message body; no file is attached.', 'polski'),
                'group' => 'Consumer Rights',
                'enabled' => true,
                'icon' => 'dashicons-email',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_emails|attach_terms', 'label' => __('Include Terms and Conditions', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_emails|attach_privacy', 'label' => __('Include Privacy Policy', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_emails|attach_withdrawal', 'label' => __('Include Right of Withdrawal', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],

            // === Product Information ===
            [
                'id' => 'manufacturer',
                'name' => __('Manufacturer', 'polski'),
                'description' => __('Manufacturer taxonomy: assign a manufacturer to each product and show its name on the product page. GPSR details live in the GPSR module.', 'polski'),
                'group' => 'Product Information',
                'enabled' => true,
                'icon' => 'dashicons-building',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'food_module',
                'name' => __('Food and Supplements', 'polski'),
                'description' => __('Nutrition facts table, allergens, ingredients, Nutri-Score, alcohol content, country of origin, distributor.', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-carrot',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_food|show_ingredients', 'label' => __('Show ingredients', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_allergens', 'label' => __('Show allergens', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_nutrients', 'label' => __('Show nutrition facts table', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_nutri_score', 'label' => __('Show Nutri-Score', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_alcohol', 'label' => __('Show alcohol content', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_origin', 'label' => __('Show country of origin', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_distributor', 'label' => __('Show distributor', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|show_net_filling', 'label' => __('Show net content', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_food|ingredients_label', 'label' => __('Ingredients label', 'polski'), 'type' => 'text', 'default' => __('Ingredients', 'polski')],
                    ['key' => 'polski_food|allergens_label', 'label' => __('Allergens label', 'polski'), 'type' => 'text', 'default' => __('Allergens', 'polski')],
                    ['key' => 'polski_food|nutrients_caption_prefix', 'label' => __('Nutrition facts table header prefix', 'polski'), 'type' => 'text', 'default' => __('Nutrition facts per', 'polski')],
                    ['key' => 'polski_food|nutrients_reference_unit', 'label' => __('Default reference unit', 'polski'), 'type' => 'text', 'default' => '100 g'],
                    ['key' => 'polski_food|nutrients_column_name', 'label' => __('Nutrient column name', 'polski'), 'type' => 'text', 'default' => __('Nutrient', 'polski')],
                    ['key' => 'polski_food|nutrients_column_value', 'label' => __('Value column name', 'polski'), 'type' => 'text', 'default' => __('Value', 'polski')],
                    ['key' => 'polski_food|nutri_score_label', 'label' => __('Nutri-Score label', 'polski'), 'type' => 'text', 'default' => 'Nutri-Score'],
                    ['key' => 'polski_food|alcohol_label', 'label' => __('Alcohol content label', 'polski'), 'type' => 'text', 'default' => __('Alcohol content', 'polski')],
                    ['key' => 'polski_food|alcohol_suffix', 'label' => __('Alcohol suffix', 'polski'), 'type' => 'text', 'default' => '% vol.'],
                    ['key' => 'polski_food|origin_label', 'label' => __('Country of origin label', 'polski'), 'type' => 'text', 'default' => __('Country of origin', 'polski')],
                    ['key' => 'polski_food|distributor_label', 'label' => __('Distributor label', 'polski'), 'type' => 'text', 'default' => __('Distributor', 'polski')],
                    ['key' => 'polski_food|net_filling_label', 'label' => __('Net content label', 'polski'), 'type' => 'text', 'default' => __('Net content', 'polski')],
                ],
            ],
            [
                'id' => 'consumer_information',
                'name' => __('Consumer information (2024/825)', 'polski'),
                'description' => __('Plain-text reminder of the legal guarantee of conformity, guarantee of durability, free software update period and repair information on the product page (Directive (EU) 2024/825, from 27 September 2026). Not the harmonised notice or label of Implementing Regulation (EU) 2025/1960.', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-shield-alt',
                // Durabix ships the harmonised notice and the GARAN label; plugin names stay untranslated.
                'links' => [
                    ['label' => 'Durabix', 'url' => admin_url('plugin-install.php?s=durabix&tab=search&type=term')],
                ],
                'settings' => [
                    ['key' => 'polski_consumer_info|show_legal_guarantee', 'label' => __('Show the legal guarantee reminder', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_consumer_info|legal_guarantee_text', 'label' => __('Legal guarantee reminder', 'polski'), 'type' => 'textarea', 'default' => \Polski\Service\ConsumerInformationService::defaultLegalGuaranteeText()],
                ],
            ],
            [
                'id' => 'energy_label',
                'name' => __('Energy label', 'polski'),
                'description' => __('Energy class arrow next to the price and the product information sheet link (Regulation (EU) 2017/1369 art. 5(1)(a); e.g. Delegated Regulation (EU) 2019/2014 Annex VIII).', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-chart-bar',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'power_supply',
                'name' => __('Power Supply Info', 'polski'),
                'description' => __('Energy consumption data for electrical devices (energy labels).', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-lightbulb',
                'links' => [],
                'settings' => [],
            ],

            // === Customer Account ===
            [
                'id' => 'double_opt_in',
                'name' => __('Double Opt-In (DOI)', 'polski'),
                'description' => __('Email address verification during account registration. Activation link sent by email, login block for unactivated accounts.', 'polski'),
                'beta' => __('Accounts created at checkout stay logged in for that session, because WooCommerce signs them in to finish the order; only their later logins wait for the activation link.', 'polski'),
                'group' => 'Customer Account',
                'enabled' => false,
                'icon' => 'dashicons-lock',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_doi|cleanup_days', 'label' => __('Delete inactive accounts after (days)', 'polski'), 'type' => 'number', 'default' => 7],
                    ['key' => 'polski_doi|login_blocked_text', 'label' => __('Login block message', 'polski'), 'type' => 'text', 'default' => __('Your account is pending activation! Please check your email and click the activation link.', 'polski')],
                    ['key' => 'polski_doi|invalid_link_text', 'label' => __('Invalid link message', 'polski'), 'type' => 'text', 'default' => __('Invalid activation link.', 'polski')],
                    ['key' => 'polski_doi|activation_success_text', 'label' => __('Activation success message', 'polski'), 'type' => 'text', 'default' => __('Excellent! Your account has been activated. You can now log in.', 'polski')],
                    ['key' => 'polski_doi|email_subject', 'label' => __('Email subject', 'polski'), 'type' => 'text', 'default' => __('Activate your account at {site_title}', 'polski'), 'hint' => __('Variables: {site_title}', 'polski')],
                    ['key' => 'polski_doi|email_heading', 'label' => __('Email heading', 'polski'), 'type' => 'text', 'default' => __('Confirm your email address', 'polski')],
                    ['key' => 'polski_doi|email_greeting', 'label' => __('Email greeting', 'polski'), 'type' => 'text', 'default' => __('Hello {name},', 'polski'), 'hint' => __('Variables: {name}', 'polski')],
                    ['key' => 'polski_doi|email_intro_html', 'label' => __('Email content HTML', 'polski'), 'type' => 'textarea', 'default' => __('Thank you for creating an account. Click the button below to activate your account:', 'polski')],
                    ['key' => 'polski_doi|email_button_text', 'label' => __('Email button text', 'polski'), 'type' => 'text', 'default' => __('Activate account', 'polski')],
                    ['key' => 'polski_doi|email_link_intro', 'label' => __('Fallback link text', 'polski'), 'type' => 'text', 'default' => __('If you prefer, copy and paste this link into your browser:', 'polski')],
                    ['key' => 'polski_doi|email_intro_plain', 'label' => __('Email content plain text', 'polski'), 'type' => 'textarea', 'default' => __('Thank you for creating an account. Visit the link below to activate your account:', 'polski')],
                    ['key' => 'polski_doi|additional_content', 'label' => __('Additional email content', 'polski'), 'type' => 'textarea', 'default' => __('If you did not create an account with us, please ignore this email.', 'polski')],
                ],
            ],

            // === Sales and B2B ===
            [
                'id' => 'ajax_search',
                'name' => __('AJAX Search', 'polski'),
                'description' => __('Fast product suggestions while typing in the [polski_ajax_search] shortcode or the Polski AJAX Search block, with SKU support and categories.', 'polski'),
                'group' => 'Sales and B2B',
                'enabled' => false,
                'icon' => 'dashicons-search',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_search|min_chars', 'label' => __('Minimum characters', 'polski'), 'type' => 'number', 'default' => 2, 'hint' => __('Minimum number of characters before search starts. Recommended: 2-3', 'polski')],
                    ['key' => 'polski_search|limit', 'label' => __('Results limit', 'polski'), 'type' => 'number', 'default' => 6, 'hint' => __('Maximum number of products shown in dropdown. Recommended: 4-8', 'polski')],
                    ['key' => 'polski_search|debounce_ms', 'label' => __('Query debounce (ms)', 'polski'), 'type' => 'number', 'default' => 180, 'hint' => __('Delay in milliseconds before sending search request. Lower = faster but more server load', 'polski')],
                    ['key' => 'polski_search|show_submit_button', 'label' => __('Show search button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|show_image', 'label' => __('Show thumbnails', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|show_price', 'label' => __('Show prices', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|show_unit_price', 'label' => __('Show unit price', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|show_omnibus', 'label' => __('Show Omnibus lowest price', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|show_sku', 'label' => __('Show SKU', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|show_view_all_link', 'label' => __('Show view all results link', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|search_sku', 'label' => __('Search by SKU', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|search_categories', 'label' => __('Search by categories', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_search|search_attributes', 'label' => __('Search by attribute values', 'polski'), 'type' => 'attribute_multicheck', 'default' => [], 'hint' => __('Tick the global attributes whose values should be searchable, for example a colour or a material. Leave all unticked to skip attributes entirely.', 'polski')],
                    ['key' => 'polski_search|include_out_of_stock', 'label' => __('Include out of stock products', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_search|search_label', 'label' => __('Search field label', 'polski'), 'type' => 'text', 'default' => __('Search products', 'polski')],
                    ['key' => 'polski_search|results_label', 'label' => __('Results label', 'polski'), 'type' => 'text', 'default' => __('Product search results', 'polski')],
                    ['key' => 'polski_search|sku_label', 'label' => __('SKU label', 'polski'), 'type' => 'text', 'default' => 'SKU'],
                    ['key' => 'polski_search|placeholder', 'label' => __('Placeholder', 'polski'), 'type' => 'text', 'default' => __('Search products, SKU codes or categories', 'polski')],
                    ['key' => 'polski_search|submit_button_text', 'label' => __('Button text', 'polski'), 'type' => 'text', 'default' => __('Search', 'polski')],
                    ['key' => 'polski_search|no_results_text', 'label' => __('No results text', 'polski'), 'type' => 'text', 'default' => __('No results found for your query.', 'polski')],
                    ['key' => 'polski_search|view_all_text', 'label' => __('View all results text', 'polski'), 'type' => 'text', 'default' => __('View all results', 'polski')],
                ],
            ],

            // === Merchandising ===
            [
                'id' => 'brands',
                'name' => __('Brands', 'polski'),
                'description' => __('Support for product brands independent of the manufacturer, with views on product pages and listings, and its own taxonomy.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-tag',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_brand|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_brand|show_on_loop', 'label' => __('Show on product listings', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_brand|label', 'label' => __('Label', 'polski'), 'type' => 'text', 'default' => 'Brand'],
                    ['key' => 'polski_brand|show_label', 'label' => __('Show label', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_brand|separator', 'label' => __('Brand separator', 'polski'), 'type' => 'text', 'default' => ', '],
                    ['key' => 'polski_brand|link_terms', 'label' => __('Link to brand archive', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'ajax_filters',
                'name' => __('AJAX Filters', 'polski'),
                'description' => __('Filtering product listings without page reload, including categories, brands, price, stock status, sale, and attributes.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-filter',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_filters|show_on_shop', 'label' => __('Show on shop archives', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_title', 'label' => __('Show form header', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_categories', 'label' => __('Category filter', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_brands', 'label' => __('Brand filter', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_price', 'label' => __('Price filter', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_stock', 'label' => __('Availability filter', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_sale', 'label' => __('Sale filter', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_attributes', 'label' => __('Attribute filters', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_active_filters', 'label' => __('Active filters chips', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_counts', 'label' => __('Show term counts', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|show_hierarchical_categories', 'label' => __('Hierarchical categories', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|enable_taxonomy_multiselect', 'label' => __('Enable taxonomy multi-select', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|taxonomy_multi_select_relation', 'label' => __('Multi-select relation', 'polski'), 'type' => 'select', 'default' => 'or', 'options' => ['or' => __('OR - match any selected term', 'polski'), 'and' => __('AND - match all selected terms', 'polski')]],
                    ['key' => 'polski_filters|enable_mobile_panel', 'label' => __('Enable mobile filter panel', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|enable_instant_filtering', 'label' => __('Enable instant filtering', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|instant_filtering_debounce_ms', 'label' => __('Instant filtering debounce (ms)', 'polski'), 'type' => 'number', 'default' => 350, 'hint' => __('Delay before auto-submitting text and price fields', 'polski')],
                    ['key' => 'polski_filters|presets_json', 'label' => __('Named presets JSON', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('Optional JSON map for shortcode preset="...". Example: {"fashion":{"title":"Fashion filters","attribute_taxonomies":"pa_color,pa_size","show_brands":false}}', 'polski')],
                    ['key' => 'polski_filters|archive_presets_json', 'label' => __('Archive preset mapping JSON', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('Optional JSON map from archive context to preset slug. Examples: {"shop":"default","product_cat:hoodies":"fashion","taxonomy:pa_color:red":"color_red","post_type_archive:product":"catalog"}', 'polski')],
                    ['key' => 'polski_filters|attribute_taxonomies', 'label' => __('Specific attribute taxonomies', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Optional comma-separated list, e.g. pa_color,pa_size. If empty, the first N attributes are used.', 'polski')],
                    ['key' => 'polski_filters|max_attribute_taxonomies', 'label' => __('Max number of attributes', 'polski'), 'type' => 'number', 'default' => 4, 'hint' => __('How many product attributes to show as filter dropdowns', 'polski')],
                    ['key' => 'polski_filters|title', 'label' => __('Header', 'polski'), 'type' => 'text', 'default' => 'Product Filters'],
                    ['key' => 'polski_filters|active_filters_label', 'label' => __('Active filters label', 'polski'), 'type' => 'text', 'default' => 'Active filters'],
                    ['key' => 'polski_filters|mobile_toggle_text', 'label' => __('Mobile toggle button text', 'polski'), 'type' => 'text', 'default' => 'Show filters'],
                    ['key' => 'polski_filters|mobile_close_text', 'label' => __('Mobile close button text', 'polski'), 'type' => 'text', 'default' => 'Close'],
                    ['key' => 'polski_filters|mobile_panel_title', 'label' => __('Mobile panel title', 'polski'), 'type' => 'text', 'default' => 'Product Filters'],
                    ['key' => 'polski_filters|category_label', 'label' => __('Category label', 'polski'), 'type' => 'text', 'default' => 'Category'],
                    ['key' => 'polski_filters|category_all_text', 'label' => __('All categories text', 'polski'), 'type' => 'text', 'default' => 'All'],
                    ['key' => 'polski_filters|brand_label', 'label' => __('Brand label', 'polski'), 'type' => 'text', 'default' => 'Brand'],
                    ['key' => 'polski_filters|brand_all_text', 'label' => __('All brands text', 'polski'), 'type' => 'text', 'default' => 'All'],
                    ['key' => 'polski_filters|min_price_label', 'label' => __('Price from label', 'polski'), 'type' => 'text', 'default' => 'Price from'],
                    ['key' => 'polski_filters|max_price_label', 'label' => __('Price to label', 'polski'), 'type' => 'text', 'default' => 'Price to'],
                    ['key' => 'polski_filters|stock_label', 'label' => __('Availability label', 'polski'), 'type' => 'text', 'default' => 'Availability'],
                    ['key' => 'polski_filters|stock_any_text', 'label' => __('Any availability text', 'polski'), 'type' => 'text', 'default' => 'Any'],
                    ['key' => 'polski_filters|stock_instock_text', 'label' => __('Instock product text', 'polski'), 'type' => 'text', 'default' => 'Available immediately'],
                    ['key' => 'polski_filters|sale_label', 'label' => __('Sale label', 'polski'), 'type' => 'text', 'default' => 'Sales'],
                    ['key' => 'polski_filters|sale_active_text', 'label' => __('Active sale filter text', 'polski'), 'type' => 'text', 'default' => 'On sale only'],
                    ['key' => 'polski_filters|attribute_any_text', 'label' => __('Any attribute value text', 'polski'), 'type' => 'text', 'default' => 'Any'],
                    ['key' => 'polski_filters|show_reset_link', 'label' => __('Show reset link', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_filters|submit_text', 'label' => __('Button text', 'polski'), 'type' => 'text', 'default' => 'Filter'],
                    ['key' => 'polski_filters|reset_text', 'label' => __('Reset text', 'polski'), 'type' => 'text', 'default' => 'Clear filters'],
                ],
            ],
            [
                'id' => 'wishlist',
                'name' => __('Wishlist', 'polski'),
                'description' => __('Saving favorite products for guests and logged-in users, with a list in the customer account and AJAX add/remove.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-heart',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_wishlist|allow_guests', 'label' => __('Allow guests to save favorites', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_on_loop', 'label' => __('Show on listings', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_in_account', 'label' => __('Show in My Account', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_title', 'label' => __('Show list title', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_product_image', 'label' => __('Show product images', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_product_name', 'label' => __('Show product names', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_price', 'label' => __('Show price in list', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_add_to_cart', 'label' => __('Show cart button in list', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|show_remove_button', 'label' => __('Show remove button in list', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_wishlist|grid_columns', 'label' => __('Number of columns in list', 'polski'), 'type' => 'number', 'default' => 4, 'hint' => __('Number of product columns in grid layout. Recommended: 3-4', 'polski')],
                    ['key' => 'polski_wishlist|account_label', 'label' => __('Label in My Account', 'polski'), 'type' => 'text', 'default' => __('Wishlist', 'polski')],
                    ['key' => 'polski_wishlist|title', 'label' => __('List title', 'polski'), 'type' => 'text', 'default' => 'Your favorite products'],
                    ['key' => 'polski_wishlist|account_intro_text', 'label' => __('Section description', 'polski'), 'type' => 'textarea', 'default' => ''],
                    ['key' => 'polski_wishlist|button_add_text', 'label' => __('Add text', 'polski'), 'type' => 'text', 'default' => 'Add to favorites'],
                    ['key' => 'polski_wishlist|button_remove_text', 'label' => __('Remove text', 'polski'), 'type' => 'text', 'default' => 'Remove from favorites'],
                    ['key' => 'polski_wishlist|login_required_text', 'label' => __('Login message', 'polski'), 'type' => 'text', 'default' => 'Please log in to use the wishlist.'],
                    ['key' => 'polski_wishlist|product_not_found_text', 'label' => __('Product not found message', 'polski'), 'type' => 'text', 'default' => 'Product not found.'],
                    ['key' => 'polski_wishlist|empty_text', 'label' => __('Empty state', 'polski'), 'type' => 'text', 'default' => 'The favorites list is empty.'],
                ],
            ],
            [
                'id' => 'compare',
                'name' => __('Product Comparison', 'polski'),
                'description' => __('Product comparison tool with features table, highlight differences, guest and customer support, and view in My Account.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-randomize',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_compare|allow_guests', 'label' => __('Allow guests to compare products', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_on_loop', 'label' => __('Show on listings', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_in_account', 'label' => __('Show in My Account', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_product_image', 'label' => __('Show product images', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_add_to_cart', 'label' => __('Show cart button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_remove_button', 'label' => __('Show remove button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|account_label', 'label' => __('Label in My Account', 'polski'), 'type' => 'text', 'default' => 'Comparison'],
                    ['key' => 'polski_compare|title', 'label' => __('Comparison title', 'polski'), 'type' => 'text', 'default' => 'Product Comparison'],
                    ['key' => 'polski_compare|max_items', 'label' => __('Maximum number of products', 'polski'), 'type' => 'number', 'default' => 4, 'hint' => __('Maximum products that can be compared side-by-side. Recommended: 3-5', 'polski')],
                    ['key' => 'polski_compare|button_add_text', 'label' => __('Add text', 'polski'), 'type' => 'text', 'default' => 'Add to comparison'],
                    ['key' => 'polski_compare|button_remove_text', 'label' => __('Remove text', 'polski'), 'type' => 'text', 'default' => 'Remove from comparison'],
                    ['key' => 'polski_compare|compare_link_text', 'label' => __('Comparison link text', 'polski'), 'type' => 'text', 'default' => 'Compare products'],
                    ['key' => 'polski_compare|clear_text', 'label' => __('Clear text', 'polski'), 'type' => 'text', 'default' => 'Clear comparison'],
                    ['key' => 'polski_compare|feature_label', 'label' => __('Feature column header', 'polski'), 'type' => 'text', 'default' => 'Feature'],
                    ['key' => 'polski_compare|differences_toggle_text', 'label' => __('Difference filter label', 'polski'), 'type' => 'text', 'default' => 'Show only differences'],
                    ['key' => 'polski_compare|login_required_text', 'label' => __('Login message', 'polski'), 'type' => 'text', 'default' => 'Please log in to use product comparison.'],
                    ['key' => 'polski_compare|product_not_found_text', 'label' => __('Product not found message', 'polski'), 'type' => 'text', 'default' => 'Product not found.'],
                    ['key' => 'polski_compare|limit_notice_text', 'label' => __('Limit message', 'polski'), 'type' => 'text', 'default' => 'You can compare up to {limit} products at once. The oldest entry was replaced automatically.', 'hint' => __('Variable: {limit}', 'polski')],
                    ['key' => 'polski_compare|clear_error_text', 'label' => __('Clear error message', 'polski'), 'type' => 'text', 'default' => 'You cannot clear the comparison.'],
                    ['key' => 'polski_compare|intro_text', 'label' => __('Section description', 'polski'), 'type' => 'textarea', 'default' => ''],
                    ['key' => 'polski_compare|empty_text', 'label' => __('Empty state', 'polski'), 'type' => 'text', 'default' => 'The comparison list is empty.'],
                    ['key' => 'polski_compare|highlight_differences', 'label' => __('Highlight differences', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_only_differences', 'label' => __('Show only differences by default', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_compare|price_label', 'label' => __('Price label', 'polski'), 'type' => 'text', 'default' => 'Price'],
                    ['key' => 'polski_compare|unit_price_label', 'label' => __('Unit price label', 'polski'), 'type' => 'text', 'default' => 'Unit price'],
                    ['key' => 'polski_compare|sku_label', 'label' => __('SKU label', 'polski'), 'type' => 'text', 'default' => 'SKU'],
                    ['key' => 'polski_compare|availability_label', 'label' => __('Availability label', 'polski'), 'type' => 'text', 'default' => 'Availability'],
                    ['key' => 'polski_compare|delivery_time_label', 'label' => __('Delivery time label', 'polski'), 'type' => 'text', 'default' => 'Delivery time'],
                    ['key' => 'polski_compare|brand_label', 'label' => __('Brand label', 'polski'), 'type' => 'text', 'default' => 'Brand'],
                    ['key' => 'polski_compare|manufacturer_label', 'label' => __('Manufacturer label', 'polski'), 'type' => 'text', 'default' => 'Manufacturer'],
                    ['key' => 'polski_compare|gtin_label', 'label' => __('GTIN / EAN label', 'polski'), 'type' => 'text', 'default' => 'GTIN / EAN'],
                    ['key' => 'polski_compare|description_label', 'label' => __('Short description label', 'polski'), 'type' => 'text', 'default' => 'Short description'],
                    ['key' => 'polski_compare|show_description', 'label' => __('Show short description', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_compare|show_attributes', 'label' => __('Show product attributes', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'quick_view',
                'name' => __('Quick View', 'polski'),
                'description' => __('Lightweight product modal on listings, with support for variations, prices, gallery, and basic purchase information.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-visibility',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_quick_view|show_on_loop', 'label' => __('Show on listings', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|button_text', 'label' => __('Button text', 'polski'), 'type' => 'text', 'default' => 'Quick View'],
                    ['key' => 'polski_quick_view|modal_title', 'label' => __('Modal label', 'polski'), 'type' => 'text', 'default' => 'Product Quick View'],
                    ['key' => 'polski_quick_view|close_label', 'label' => __('Close label', 'polski'), 'type' => 'text', 'default' => 'Close'],
                    ['key' => 'polski_quick_view|loading_text', 'label' => __('Loading text', 'polski'), 'type' => 'text', 'default' => 'Loading product...'],
                    ['key' => 'polski_quick_view|error_text', 'label' => __('AJAX error text', 'polski'), 'type' => 'text', 'default' => 'Could not load product preview.'],
                    ['key' => 'polski_quick_view|product_not_found_text', 'label' => __('Product not found text', 'polski'), 'type' => 'text', 'default' => 'Product not found.'],
                    ['key' => 'polski_quick_view|sku_label', 'label' => __('SKU label', 'polski'), 'type' => 'text', 'default' => 'SKU'],
                    ['key' => 'polski_quick_view|show_modal_label', 'label' => __('Show modal title in content', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_close_button', 'label' => __('Show close button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_title', 'label' => __('Show product name', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_image', 'label' => __('Show main image', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_gallery', 'label' => __('Show mini gallery', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_price', 'label' => __('Show price', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_unit_price', 'label' => __('Show unit price', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_omnibus', 'label' => __('Show Omnibus lowest price', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_sku', 'label' => __('Show SKU', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_delivery_time', 'label' => __('Show delivery time', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_gpsr', 'label' => __('Show product safety (GPSR)', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_brand', 'label' => __('Show brand', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_manufacturer', 'label' => __('Show manufacturer', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_short_description', 'label' => __('Show short description', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_add_to_cart', 'label' => __('Show purchase form', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|show_view_product_link', 'label' => __('Show full product link', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_quick_view|view_product_text', 'label' => __('Link text to product', 'polski'), 'type' => 'text', 'default' => 'View full product page'],
                    ['key' => 'polski_quick_view|view_product_target', 'label' => __('How to open full page', 'polski'), 'type' => 'select', 'default' => 'same_tab', 'options' => ['same_tab' => __('In the same tab', 'polski'), 'new_tab' => __('In a new tab', 'polski')]],
                    ['key' => 'polski_quick_view|show_backdrop_close', 'label' => __('Close by clicking background', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'badge_management',
                'name' => __('Badge Management', 'polski'),
                'description' => __('Merchandising badges on product pages and listings, with automatic conditions and manual per-product highlights.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-awards',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_badges|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|show_on_loop', 'label' => __('Show on listings', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|show_manual_badge', 'label' => __('Show manual badge', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|manual_badge_style', 'label' => __('Default manual badge style', 'polski'), 'type' => 'select', 'default' => 'accent', 'options' => ['accent' => 'Accent', 'neutral' => 'Neutral', 'warning' => 'Warning', 'success' => 'Success']],
                    ['key' => 'polski_badges|show_secondary_badge', 'label' => __('Show secondary badge', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|secondary_badge_style', 'label' => __('Secondary badge style', 'polski'), 'type' => 'select', 'default' => 'neutral', 'options' => ['accent' => 'Accent', 'neutral' => 'Neutral', 'warning' => 'Warning', 'success' => 'Success']],
                    ['key' => 'polski_badges|shape', 'label' => __('Badge shape', 'polski'), 'type' => 'select', 'default' => 'pill', 'options' => ['pill' => 'Pill', 'rounded' => 'Rounded']],
                    ['key' => 'polski_badges|uppercase', 'label' => __('Uppercase', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_badges|max_badges_single', 'label' => __('Max badges on product page', 'polski'), 'type' => 'number', 'default' => 4],
                    ['key' => 'polski_badges|max_badges_loop', 'label' => __('Max badges on listings', 'polski'), 'type' => 'number', 'default' => 3],
                    ['key' => 'polski_badges|show_sale_badge', 'label' => __('Sale badge', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|sale_badge_text', 'label' => __('Sale badge text', 'polski'), 'type' => 'text', 'default' => 'Sale'],
                    ['key' => 'polski_badges|show_new_badge', 'label' => __('New badge', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|new_badge_text', 'label' => __('New badge text', 'polski'), 'type' => 'text', 'default' => 'New'],
                    ['key' => 'polski_badges|newness_days', 'label' => __('New for how many days', 'polski'), 'type' => 'number', 'default' => 30, 'hint' => __('Products published within this many days will show the "New" badge', 'polski')],
                    ['key' => 'polski_badges|show_low_stock_badge', 'label' => __('Low stock badge', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|low_stock_badge_text', 'label' => __('Low stock badge text', 'polski'), 'type' => 'text', 'default' => 'Last items'],
                    ['key' => 'polski_badges|low_stock_threshold', 'label' => __('Low stock threshold', 'polski'), 'type' => 'number', 'default' => 3, 'hint' => __('Badge appears when stock quantity is at or below this number', 'polski')],
                    ['key' => 'polski_badges|show_bestseller_badge', 'label' => __('Bestseller badge', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_badges|bestseller_badge_text', 'label' => __('Bestseller badge text', 'polski'), 'type' => 'text', 'default' => 'Bestseller'],
                    ['key' => 'polski_badges|bestseller_threshold', 'label' => __('Bestseller threshold (sales)', 'polski'), 'type' => 'number', 'default' => 25, 'hint' => __('Minimum total sales count for the "Bestseller" badge to appear', 'polski')],
                ],
            ],
            [
                'id' => 'tab_manager',
                'name' => __('Tab Manager', 'polski'),
                'description' => __('Additional product tabs with content per product and global tabs for shipping, returns, and business information.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-index-card',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_tabs|enable_global_shipping_tab', 'label' => __('Global shipping tab', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tabs|shipping_tab_title', 'label' => __('Shipping tab title', 'polski'), 'type' => 'text', 'default' => 'Shipping & Delivery'],
                    ['key' => 'polski_tabs|shipping_tab_content', 'label' => __('Shipping tab content', 'polski'), 'type' => 'textarea', 'default' => ''],
                    ['key' => 'polski_tabs|shipping_tab_priority', 'label' => __('Shipping tab priority', 'polski'), 'type' => 'number', 'default' => 47, 'hint' => __('Lower number = appears earlier. WooCommerce default: Description=10, Reviews=30', 'polski')],
                    ['key' => 'polski_tabs|enable_global_returns_tab', 'label' => __('Global returns tab', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tabs|returns_tab_title', 'label' => __('Returns tab title', 'polski'), 'type' => 'text', 'default' => 'Returns & Complaints'],
                    ['key' => 'polski_tabs|returns_tab_content', 'label' => __('Returns tab content', 'polski'), 'type' => 'textarea', 'default' => ''],
                    ['key' => 'polski_tabs|returns_tab_priority', 'label' => __('Returns tab priority', 'polski'), 'type' => 'number', 'default' => 48],
                    ['key' => 'polski_tabs|enable_product_tab_1', 'label' => __('Enable first product tab', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_tabs|product_tab_1_priority', 'label' => __('First product tab priority', 'polski'), 'type' => 'number', 'default' => 45],
                    ['key' => 'polski_tabs|enable_product_tab_2', 'label' => __('Enable second product tab', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_tabs|product_tab_2_priority', 'label' => __('Second product tab priority', 'polski'), 'type' => 'number', 'default' => 46],
                ],
            ],
            [
                'id' => 'featured_video',
                'name' => __('Featured Video', 'polski'),
                'description' => __('Product video on the product page, embedded from YouTube, Vimeo, or as a local MP4 file in the media section.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-video-alt3',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_featured_video|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_featured_video|position', 'label' => __('Position', 'polski'), 'type' => 'select', 'default' => 'after_gallery', 'options' => ['after_gallery' => __('Below gallery', 'polski'), 'before_summary' => __('Before product summary', 'polski')]],
                    ['key' => 'polski_featured_video|title', 'label' => __('Section header', 'polski'), 'type' => 'text', 'default' => 'Watch the product in action'],
                    ['key' => 'polski_featured_video|intro_text', 'label' => __('Section description', 'polski'), 'type' => 'textarea', 'default' => ''],
                    ['key' => 'polski_featured_video|show_title', 'label' => __('Show section header', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_featured_video|show_intro', 'label' => __('Show section description', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_featured_video|autoplay', 'label' => __('Autoplay for supported embeds', 'polski'), 'type' => 'checkbox', 'default' => false],
                ],
            ],
            [
                'id' => 'gallery_zoom',
                'name' => __('Gallery & Zoom', 'polski'),
                'description' => __('Lightweight image zoom and simple gallery lightbox without external slider libraries.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-format-gallery',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_gallery_zoom|enable_zoom', 'label' => __('Enable zoom on hover', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_gallery_zoom|zoom_scale', 'label' => __('Zoom scale', 'polski'), 'type' => 'number', 'default' => 1.45, 'hint' => __('Magnification factor on hover. 1.0 = no zoom, 2.0 = double size', 'polski')],
                    ['key' => 'polski_gallery_zoom|enable_lightbox', 'label' => __('Enable lightbox on click', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Used only when the theme has no WooCommerce lightbox of its own; where it has one, that lightbox is kept.', 'polski')],
                    ['key' => 'polski_gallery_zoom|dialog_label', 'label' => __('Lightbox window label', 'polski'), 'type' => 'text', 'default' => 'Product gallery preview'],
                    ['key' => 'polski_gallery_zoom|close_label', 'label' => __('Close label', 'polski'), 'type' => 'text', 'default' => 'Close gallery preview'],
                    ['key' => 'polski_gallery_zoom|show_backdrop_close', 'label' => __('Close by clicking background', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'product_slider_carousel',
                'name' => __('Product Slider Carousel', 'polski'),
                'description' => __('Lightweight product slider based on scroll-snap, with related, sale, or featured products.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-images-alt2',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_slider|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_slider|source', 'label' => __('Product source', 'polski'), 'type' => 'select', 'default' => 'related', 'options' => ['related' => __('Related', 'polski'), 'upsell' => __('Upsell', 'polski'), 'sale' => __('Sale', 'polski'), 'featured' => __('Featured', 'polski')]],
                    ['key' => 'polski_slider|title', 'label' => __('Section header', 'polski'), 'type' => 'text', 'default' => 'Recommended products'],
                    ['key' => 'polski_slider|limit', 'label' => __('Number of products', 'polski'), 'type' => 'number', 'default' => 8],
                    ['key' => 'polski_slider|show_title', 'label' => __('Show section header', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_slider|show_intro_text', 'label' => __('Show section description', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_slider|intro_text', 'label' => __('Section description', 'polski'), 'type' => 'textarea', 'default' => ''],
                    ['key' => 'polski_slider|show_image', 'label' => __('Show product images', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_slider|show_price', 'label' => __('Show prices', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_slider|show_name', 'label' => __('Show product name', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_slider|show_add_to_cart', 'label' => __('Show cart button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_slider|show_view_all_link', 'label' => __('Show "view all" link', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_slider|show_empty_state', 'label' => __('Show empty state without products', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_slider|empty_text', 'label' => __('Empty state text', 'polski'), 'type' => 'text', 'default' => 'No products to display in this section.'],
                    ['key' => 'polski_slider|view_all_text', 'label' => __('"view all" link text', 'polski'), 'type' => 'text', 'default' => 'View all results'],
                    ['key' => 'polski_slider|view_all_target', 'label' => __('How to open "view all" link', 'polski'), 'type' => 'select', 'default' => 'same_tab', 'options' => ['same_tab' => __('In the same tab', 'polski'), 'new_tab' => __('In a new tab', 'polski')]],
                ],
            ],
            [
                'id' => 'waitlist',
                'name' => __('Waitlist', 'polski'),
                'description' => __('Waitlist for out-of-stock products and variations, with email signup and automatic notifications upon restock.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-email-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_waitlist|show_on_single', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_waitlist|allow_guests', 'label' => __('Allow guests to sign up', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_waitlist|title', 'label' => __('Header', 'polski'), 'type' => 'text', 'default' => 'Notify me when available'],
                    ['key' => 'polski_waitlist|show_title', 'label' => __('Show header', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_waitlist|intro_text', 'label' => __('Description', 'polski'), 'type' => 'textarea', 'default' => 'Leave your email address and we will let you know when the product is back in stock.'],
                    ['key' => 'polski_waitlist|show_intro', 'label' => __('Show description', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_waitlist|email_label', 'label' => __('Email field label', 'polski'), 'type' => 'text', 'default' => 'Email address'],
                    ['key' => 'polski_waitlist|email_placeholder', 'label' => __('Email field placeholder', 'polski'), 'type' => 'text', 'default' => 'Your email address'],
                    ['key' => 'polski_waitlist|button_text', 'label' => __('Button text', 'polski'), 'type' => 'text', 'default' => 'Notify me'],
                    ['key' => 'polski_waitlist|success_text', 'label' => __('Success message', 'polski'), 'type' => 'text', 'default' => 'Thank you. We have added you to the waitlist.'],
                    ['key' => 'polski_waitlist|privacy_label', 'label' => __('Consent text', 'polski'), 'type' => 'text', 'default' => 'I accept email contact regarding the availability of this product.'],
                    ['key' => 'polski_waitlist|product_not_found_text', 'label' => __('Product not found error', 'polski'), 'type' => 'text', 'default' => 'Product not found.'],
                    ['key' => 'polski_waitlist|disabled_text', 'label' => __('Waitlist unavailable error', 'polski'), 'type' => 'text', 'default' => 'Waitlist is unavailable for this product.'],
                    ['key' => 'polski_waitlist|invalid_email_text', 'label' => __('Invalid email error', 'polski'), 'type' => 'text', 'default' => 'Please enter a valid email address.'],
                    ['key' => 'polski_waitlist|privacy_error_text', 'label' => __('Missing consent error', 'polski'), 'type' => 'text', 'default' => 'You must accept the consent for email contact.'],
                    ['key' => 'polski_waitlist|login_required_text', 'label' => __('Login required error', 'polski'), 'type' => 'text', 'default' => 'Log in to sign up for the waitlist.'],
                    ['key' => 'polski_waitlist|notify_subject', 'label' => __('Email subject', 'polski'), 'type' => 'text', 'default' => 'Product back in stock - {product_name}'],
                    ['key' => 'polski_waitlist|notify_intro_text', 'label' => __('Email intro text', 'polski'), 'type' => 'text', 'default' => 'Product {product_name} is back in stock.', 'hint' => 'Zmienne: {product_name}'],
                    ['key' => 'polski_waitlist|notify_outro_text', 'label' => __('Email footer text', 'polski'), 'type' => 'text', 'default' => 'If you no longer wish to receive such messages, simply ignore this email.'],
                ],
            ],
            [
                'id' => 'infinite_scroll',
                'name' => __('Infinite Scrolling', 'polski'),
                'description' => __('Lightweight loading of subsequent products on WooCommerce archives, with button mode or automatic loading.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-update-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_infinite_scroll|mode', 'label' => __('Operation mode', 'polski'), 'type' => 'select', 'default' => 'button', 'options' => ['button' => __('Button', 'polski'), 'auto' => __('Automatic scroll', 'polski')]],
                    ['key' => 'polski_infinite_scroll|button_text', 'label' => __('Button text', 'polski'), 'type' => 'text', 'default' => 'Load more products'],
                    ['key' => 'polski_infinite_scroll|loading_text', 'label' => __('Loading text', 'polski'), 'type' => 'text', 'default' => 'Loading products...'],
                    ['key' => 'polski_infinite_scroll|error_text', 'label' => __('Loading error text', 'polski'), 'type' => 'text', 'default' => 'Could not load more products.'],
                    ['key' => 'polski_infinite_scroll|end_text', 'label' => __('End of list text', 'polski'), 'type' => 'text', 'default' => 'No more products.'],
                    ['key' => 'polski_infinite_scroll|show_status', 'label' => __('Show status messages', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_infinite_scroll|show_button_in_auto_mode', 'label' => __('Show button also in auto mode', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_infinite_scroll|show_on_shop', 'label' => __('Show on shop page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_infinite_scroll|show_on_taxonomies', 'label' => __('Show on categories and tags', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_infinite_scroll|auto_after_pages', 'label' => __('How many pages to auto-load', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('0 = unlimited. After this many pages, auto-loading stops and shows a manual button', 'polski')],
                ],
            ],
            [
                'id' => 'popup',
                'name' => __('WooCommerce Popup', 'polski'),
                'description' => __('Lightweight promotional or lead popup with frequency, delay, and display location control.', 'polski'),
                'group' => 'Merchandising',
                'enabled' => false,
                'icon' => 'dashicons-megaphone',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_popup|title', 'label' => __('Header', 'polski'), 'type' => 'text', 'default' => 'Have a question about the product or commercial terms?'],
                    ['key' => 'polski_popup|content', 'label' => __('Content', 'polski'), 'type' => 'textarea', 'default' => 'Contact us if you want to get a B2B offer, wholesale discount, or help with product selection.'],
                    ['key' => 'polski_popup|cta_text', 'label' => __('CTA text', 'polski'), 'type' => 'text', 'default' => 'Go to contact'],
                    ['key' => 'polski_popup|show_title', 'label' => __('Show header', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_popup|show_close_button', 'label' => __('Show close button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_popup|close_label', 'label' => __('Close label', 'polski'), 'type' => 'text', 'default' => 'Close popup'],
                    ['key' => 'polski_popup|dialog_label', 'label' => __('Dialog box label', 'polski'), 'type' => 'text', 'default' => 'Promotional popup'],
                    ['key' => 'polski_popup|cta_url', 'label' => __('CTA URL', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_popup|fallback_cta_url', 'label' => __('CTA Fallback URL', 'polski'), 'type' => 'select', 'default' => 'account', 'options' => ['account' => __('My account', 'polski'), 'home' => __('Home page', 'polski'), 'shop' => __('Shop', 'polski')]],
                    ['key' => 'polski_popup|show_cta', 'label' => __('Show CTA button', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_popup|cta_target', 'label' => __('How to open CTA', 'polski'), 'type' => 'select', 'default' => 'same_tab', 'options' => ['same_tab' => __('In the same tab', 'polski'), 'new_tab' => __('In a new tab', 'polski')]],
                    ['key' => 'polski_popup|show_backdrop_close', 'label' => __('Close by clicking background', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_popup|show_on_home', 'label' => __('Home page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_popup|show_on_shop', 'label' => __('Shop and archives', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_popup|show_on_product', 'label' => __('Product page', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_popup|show_on_cart', 'label' => __('Cart', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_popup|show_on_checkout', 'label' => __('Checkout', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_popup|delay_seconds', 'label' => __('Delay in seconds', 'polski'), 'type' => 'number', 'default' => 4, 'hint' => __('How long to wait after page load before showing the popup', 'polski')],
                    ['key' => 'polski_popup|frequency_days', 'label' => __('Frequency of re-showing (days)', 'polski'), 'type' => 'number', 'default' => 7, 'hint' => __('After closing, the popup will not appear again for this many days (uses cookie)', 'polski')],
                ],
            ],
            // === New Compliance Modules 2026 ===
            [
                'id' => 'gpsr',
                'name' => __('GPSR - Product safety', 'polski'),
                'description' => __('GPSR product safety tools: manufacturer and importer data, responsible person, product identifiers, safety warnings, instructions, and CSV bulk import or export.', 'polski'),
                'group' => 'Product Information',
                'enabled' => true,
                'icon' => 'dashicons-shield-alt',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_gpsr|display_mode', 'label' => __('Display mode', 'polski'), 'type' => 'select', 'default' => 'accordion', 'options' => ['accordion' => __('Accordion', 'polski'), 'section' => __('Section', 'polski')]],
                    ['key' => 'polski_gpsr|section_title', 'label' => __('Section title', 'polski'), 'type' => 'text', 'default' => __('Product safety', 'polski')],
                ],
            ],
            [
                'id' => 'bdo',
                'name' => __('BDO number', 'polski'),
                'description' => __('Show your BDO registration number (Baza Danych o Odpadach) with the [polski_bdo] shortcode or block. Enter the number below; it is read from the store settings.', 'polski'),
                'group' => 'Legal & Compliance',
                'enabled' => false,
                'icon' => 'dashicons-id',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_general|bdo_number', 'label' => __('BDO number', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Shown by the [polski_bdo] shortcode and the BDO number block.', 'polski')],
                ],
            ],
            [
                'id' => 'verified_review',
                'name' => __('Verified purchase badge', 'polski'),
                'description' => __('Badge shown on reviews from customers who actually purchased the product.', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-star-filled',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_verified_review|badge_text', 'label' => __('Badge text', 'polski'), 'type' => 'text', 'default' => __('Verified purchase', 'polski')],
                ],
            ],
            [
                'id' => 'product_markings',
                'name' => __('Product markings (medical device, adults only)', 'polski'),
                'description' => __('Per-product flags that print the statutory notice on the product page: medical device (Regulation 2017/745 and the Medical Devices Act) and goods sold to adults only, such as alcohol or tobacco.', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-warning',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_product_markings|medical_device_notice', 'label' => __('Medical device notice', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('Leave empty to use the statutory wording shipped with the plugin.', 'polski')],
                    ['key' => 'polski_product_markings|adults_only_notice', 'label' => __('Adults only notice', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('Leave empty to use the default wording.', 'polski')],
                ],
            ],
            [
                'id' => 'green_claims',
                'name' => __('Anti-greenwashing', 'polski'),
                'description' => __('Fields to document environmental claims: claim basis, certificate link, expiration date. Directive (EU) 2024/825 bans generic environmental claims and uncertified sustainability labels from 27 September 2026.', 'polski'),
                'group' => 'Product Information',
                'enabled' => false,
                'icon' => 'dashicons-palmtree',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'dsa_toolkit',
                'name' => __('DSA Toolkit', 'polski'),
                'description' => __('Digital Services Act tools: contact point settings, report form for illegal content or products, and an admin reports screen. Shortcode: [polski_dsa_report].', 'polski'),
                'group' => 'Consumer rights',
                'enabled' => false,
                'icon' => 'dashicons-megaphone',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_dsa|contact_name', 'label' => __('DSA contact name', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_dsa|contact_email', 'label' => __('DSA contact email', 'polski'), 'type' => 'email', 'default' => ''],
                    ['key' => 'polski_dsa|contact_phone', 'label' => __('DSA contact phone', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_dsa|form_title', 'label' => __('Form title', 'polski'), 'type' => 'text', 'default' => 'Report illegal content'],
                    ['key' => 'polski_dsa|success_text', 'label' => __('Success message', 'polski'), 'type' => 'text', 'default' => 'Thank you for your report. We will review it within 7 business days.'],
                ],
            ],
            [
                'id' => 'ksef_ready',
                'name' => __('KSeF readiness', 'polski'),
                'description' => __('Automatic detection of orders that may require KSeF invoicing based on NIP, plus integration hooks, an admin status indicator, and dashboard cards for the 10 000 zł KSeF and 20 000 zł cash register limits.', 'polski'),
                'group' => 'Consumer rights',
                'enabled' => false,
                'icon' => 'dashicons-media-spreadsheet',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_ksef|auto_detect_nip', 'label' => __('Automatically detect based on NIP', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_ksef|invoice_trigger', 'label' => __('Orders that need a KSeF invoice', 'polski'), 'type' => 'select', 'default' => 'nip', 'options' => [
                        'nip' => __('With a VAT ID (NIP)', 'polski'),
                        'request' => __('With a VAT ID, or when the customer asks for an invoice', 'polski'),
                        'all' => __('Every order, consumers included', 'polski'),
                    ], 'hint' => __('"When the customer asks" reads the "I need a VAT invoice" box of the B2B checkout module.', 'polski')],
                ],
            ],
            [
                'id' => 'security_incidents',
                'name' => __('Security incidents', 'polski'),
                'description' => __('Incident log for vulnerabilities, breaches, third-party failures, and operational follow-up, with status tracking and CSV export. CRA duties bind manufacturers, not shops.', 'polski'),
                'group' => 'Consumer rights',
                'enabled' => true,
                'icon' => 'dashicons-shield',
                'links' => [
                    ['label' => __('Incident log', 'polski'), 'url' => admin_url('admin.php?page=polski&tab=reports&view=incidents')],
                ],
                'settings' => [
                    ['key' => 'polski_security|incident_contact_email', 'label' => __('Security contact email', 'polski'), 'type' => 'email', 'default' => 'security@example.com'],
                    ['key' => 'polski_security|default_reporter_name', 'label' => __('Default reporter name', 'polski'), 'type' => 'text', 'default' => 'Store administrator'],
                ],
            ],
            [
                'id' => 'store_health',
                'name' => __('Store health monitor', 'polski'),
                'description' => __('Continuous, passive monitoring of front-end fatal errors, the checkout failure rate, and sales anomalies ("traffic but no orders"). Sends email or webhook alerts. Checks run every 5 minutes and never place synthetic orders.', 'polski'),
                'group' => 'Consumer rights',
                'enabled' => false,
                'icon' => 'dashicons-heart',
                'links' => [
                    ['label' => __('Health dashboard', 'polski'), 'url' => admin_url('admin.php?page=polski&tab=reports&view=health')],
                ],
                'settings' => [
                    ['key' => 'polski_store_health|alert_email', 'label' => __('Alert email', 'polski'), 'type' => 'email', 'default' => (string) get_option('admin_email'), 'hint' => __('Where to send health alerts. Defaults to the site admin email.', 'polski')],
                    ['key' => 'polski_store_health|webhook_url', 'label' => __('Alert webhook URL', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Optional. Sends a JSON {"text": ...} payload (Slack/Discord-compatible).', 'polski')],
                    ['key' => 'polski_store_health|payments_fail_percent', 'label' => __('Checkout failure threshold (%)', 'polski'), 'type' => 'number', 'default' => 30, 'hint' => __('Alert when this share of checkouts fails within the last 2 hours.', 'polski')],
                    ['key' => 'polski_store_health|payments_min_sample', 'label' => __('Minimum checkout sample', 'polski'), 'type' => 'number', 'default' => 5, 'hint' => __('Ignore the failure rate until at least this many checkouts are observed.', 'polski')],
                    ['key' => 'polski_store_health|sales_min_expected', 'label' => __('Sales anomaly threshold', 'polski'), 'type' => 'number', 'default' => 3, 'hint' => __('Alert only when this many orders are typical for the hour but none arrive.', 'polski')],
                    ['key' => 'polski_store_health|cooldown_minutes', 'label' => __('Alert cooldown (minutes)', 'polski'), 'type' => 'number', 'default' => 60, 'hint' => __('Minimum time between repeat alerts for an ongoing problem.', 'polski')],
                ],
            ],
            [
                'id' => 'ai_bridge',
                'name' => __('AI Bridge', 'polski'),
                'description' => __('Exposes read-only commerce data (price history, product safety data, store health, configured-page checks, product facts) to AI assistants and the Site Editor via the WordPress Abilities API. Off by default.', 'polski'),
                'beta' => __('Tested only in part: product facts can come back empty, and the Site Editor commands and AI draft endpoints have not been verified against a live AI provider.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-rest-api',
                'links' => [],
                'settings' => [],
            ],

            // === SEO and Optimization ===
            [
                'id' => 'schema_org',
                'name' => __('Structured Data (Schema.org)', 'polski'),
                'description' => __('Automatic injection of advanced JSON-LD tags, supporting product indexing by Google with plugin-specific data preservation.', 'polski'),
                'group' => 'SEO & Optimization',
                'enabled' => true,
                'icon' => 'dashicons-search',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_seo|schema_enabled', 'label' => __('Enable structured data integration', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Main switch for Schema.org JSON-LD modifications.', 'polski')],
                    ['key' => '_schema_header', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . __('Data to include', 'polski') . '</strong>'],
                    ['key' => 'polski_seo|schema_brand', 'label' => __('Include Brand', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_seo|schema_manufacturer', 'label' => __('Include Manufacturer', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_seo|schema_gtin', 'label' => __('Include barcodes (GTIN)', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_seo|schema_unit_price', 'label' => __('Include Unit Price', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => '_schema_variants_header', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . esc_html__('Variable products', 'polski') . '</strong>'],
                    ['key' => 'polski_seo|schema_product_group', 'label' => __('Describe variable products as a product group with variants', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Each variation gets its own offer, SKU and GTIN instead of one price range.', 'polski')],
                    ['key' => 'polski_seo|variant_attribute_map', 'label' => __('Variant attribute mapping', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('One per line: attribute = color, size, material or pattern (none to skip). Without a line the name decides: length, width and size mean size, colour means color. Google has no length property, so a length is published as size.', 'polski')],
                    ['key' => '_schema_shipping_header', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . esc_html__('Shipping in Google merchant listings', 'polski') . '</strong>'],
                    ['key' => 'polski_seo|schema_shipping', 'label' => __('Publish shipping details on offers', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_seo|shipping_country', 'label' => __('Shipping country', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Two-letter code, e.g. PL. Empty: the shop\'s base country.', 'polski')],
                    ['key' => 'polski_seo|shipping_rate', 'label' => __('Standard shipping rate', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Gross amount in the shop currency, 0 for free shipping. Empty: taken from a free shipping or plain flat rate method of the WooCommerce zone; without one no shipping details are published.', 'polski')],
                    ['key' => 'polski_seo|handling_min', 'label' => __('Handling time from (days)', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Working days before dispatch. Empty: 0 to 1.', 'polski')],
                    ['key' => 'polski_seo|handling_max', 'label' => __('Handling time to (days)', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_seo|transit_min', 'label' => __('Transit time from (days)', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Days in transit. Empty: read from the product delivery time, otherwise 1 to 3.', 'polski')],
                    ['key' => 'polski_seo|transit_max', 'label' => __('Transit time to (days)', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => '_schema_returns_header', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . esc_html__('Return policy', 'polski') . '</strong>'],
                    ['key' => 'polski_seo|schema_return_policy', 'label' => __('Publish the return policy', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('On every product offer and on the organization (Yoast SEO graph or Local business module).', 'polski')],
                    ['key' => 'polski_seo|return_country', 'label' => __('Countries the policy applies to', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Comma separated two-letter codes. Empty: the shop\'s base country.', 'polski')],
                    ['key' => 'polski_seo|return_category', 'label' => __('Return window', 'polski'), 'type' => 'select', 'default' => 'finite', 'options' => ['finite' => __('Limited number of days', 'polski'), 'unlimited' => __('Unlimited', 'polski'), 'not_permitted' => __('Returns not accepted', 'polski')]],
                    ['key' => 'polski_seo|return_days', 'label' => __('Days to return', 'polski'), 'type' => 'number', 'default' => 14],
                    ['key' => 'polski_seo|return_method', 'label' => __('Return method', 'polski'), 'type' => 'select', 'default' => 'mail', 'options' => ['mail' => __('By mail', 'polski'), 'store' => __('In store', 'polski'), 'kiosk' => __('At a kiosk', 'polski')]],
                    ['key' => 'polski_seo|return_fees', 'label' => __('Return costs', 'polski'), 'type' => 'select', 'default' => 'customer', 'options' => ['customer' => __('Paid by the customer', 'polski'), 'free' => __('Free return', 'polski'), 'shipping_fee' => __('Fixed return shipping fee', 'polski')]],
                    ['key' => 'polski_seo|return_shipping_fee', 'label' => __('Return shipping fee', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Used with a fixed return shipping fee only.', 'polski')],
                ],
            ],

            [
                'id' => 'local_business',
                'name' => __('Local business (Schema.org)', 'polski'),
                'description' => __('Publishes your shop or showroom as a LocalBusiness on the front page: address, opening hours, map coordinates, service area and profiles. With Yoast SEO it extends the Yoast organization instead of adding a second one.', 'polski'),
                'group' => 'SEO & Optimization',
                'enabled' => false,
                'icon' => 'dashicons-location',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_local_business|type', 'label' => __('Business type', 'polski'), 'type' => 'select', 'default' => 'LocalBusiness', 'options' => array_combine(\Polski\Service\LocalBusinessSchema::TYPES, \Polski\Service\LocalBusinessSchema::TYPES)],
                    ['key' => 'polski_local_business|name', 'label' => __('Business name', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Empty: the company name from the setup wizard.', 'polski')],
                    ['key' => 'polski_local_business|street', 'label' => __('Street and number', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Empty fields of the address use the WooCommerce store address.', 'polski')],
                    ['key' => 'polski_local_business|postal_code', 'label' => __('Postal code', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_local_business|city', 'label' => __('City', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_local_business|region', 'label' => __('Region', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_local_business|country', 'label' => __('Country code', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_local_business|telephone', 'label' => __('Phone', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('With the country code, e.g. +48 12 345 67 89. Empty: the phone from the setup wizard.', 'polski')],
                    ['key' => 'polski_local_business|email', 'label' => __('E-mail', 'polski'), 'type' => 'email', 'default' => ''],
                    ['key' => 'polski_local_business|latitude', 'label' => __('Latitude', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('At least five decimal places, e.g. 50.06143.', 'polski')],
                    ['key' => 'polski_local_business|longitude', 'label' => __('Longitude', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('At least five decimal places, e.g. 19.93658.', 'polski')],
                    ['key' => 'polski_local_business|opening_hours', 'label' => __('Opening hours', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('One rule per line, e.g. Mo-Fr 08:00-16:00 or Pn-Pt 08:00-16:00, Sa 09:00-13:00.', 'polski')],
                    ['key' => 'polski_local_business|area_served', 'label' => __('Area served', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Comma separated places, e.g. Krakow, Wieliczka, Niepolomice.', 'polski')],
                    ['key' => 'polski_local_business|price_range', 'label' => __('Price range', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('E.g. $$ or 100-5000 PLN.', 'polski')],
                    ['key' => 'polski_local_business|same_as', 'label' => __('Profiles (sameAs)', 'polski'), 'type' => 'textarea', 'default' => '', 'hint' => __('One URL per line: Google Business Profile, Facebook, Instagram and similar.', 'polski')],
                    ['key' => 'polski_local_business|image', 'label' => __('Image URL', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Empty: the site logo or icon.', 'polski')],
                ],
            ],

            [
                'id' => 'tracking_tags',
                'name' => __('Tracking Tags', 'polski'),
                'description' => __('Unified, consent-gated tag manager for marketing pixels and analytics tools. Enter your own tracking IDs; each tag fires only after the visitor grants the matching consent category. GA4 and GTM are handled by the GA4 DataLayer module.', 'polski'),
                'group' => 'SEO & Optimization',
                'enabled' => false,
                'icon' => 'dashicons-chart-line',
                'links' => [],
                'settings' => [
                    ['key' => '_tt_requires_consent', 'label' => '', 'type' => 'html', 'html' => '<span style="font-size:12px;color:#646970;">' . esc_html__('Requires the Consent Manager module. Without it no tag is ever loaded, because every tag waits for a consent decision.', 'polski') . '</span>'],
                    ['key' => '_tt_header_marketing', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;display:block;">' . esc_html__('Marketing pixels', 'polski') . '</strong><span style="font-size:12px;color:#646970;">' . esc_html__('Gated under the Marketing consent category.', 'polski') . '</span>'],
                    ['key' => 'polski_tracking_tags|meta_pixel_enabled', 'label' => __('Meta Pixel', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|meta_pixel_id', 'label' => __('Meta Pixel ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Pixel ID', 'polski')],
                    ['key' => 'polski_tracking_tags|tiktok_enabled', 'label' => __('TikTok Pixel', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|tiktok_id', 'label' => __('TikTok Pixel ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Pixel ID', 'polski')],
                    ['key' => 'polski_tracking_tags|microsoft_ads_enabled', 'label' => __('Microsoft Advertising (Bing UET)', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|microsoft_ads_id', 'label' => __('UET Tag ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('UET Tag ID', 'polski')],
                    ['key' => 'polski_tracking_tags|linkedin_enabled', 'label' => __('LinkedIn Insight', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|linkedin_id', 'label' => __('LinkedIn Partner ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Partner ID', 'polski')],
                    ['key' => 'polski_tracking_tags|pinterest_enabled', 'label' => __('Pinterest Tag', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|pinterest_id', 'label' => __('Pinterest Tag ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Tag ID', 'polski')],
                    ['key' => 'polski_tracking_tags|twitter_enabled', 'label' => __('X / Twitter Ads', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|twitter_id', 'label' => __('X / Twitter Pixel ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Pixel ID', 'polski')],
                    ['key' => 'polski_tracking_tags|google_ads_enabled', 'label' => __('Google Ads', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|google_ads_id', 'label' => __('Google Ads Conversion ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => 'AW-XXXXXXXXX'],
                    ['key' => '_tt_header_analytics', 'label' => '', 'type' => 'html', 'html' => '<strong style="font-size:13px;margin-top:8px;display:block;">' . esc_html__('Analytics and heatmaps', 'polski') . '</strong><span style="font-size:12px;color:#646970;">' . esc_html__('Gated under the Analytics consent category.', 'polski') . '</span>'],
                    ['key' => 'polski_tracking_tags|clarity_enabled', 'label' => __('Microsoft Clarity', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|clarity_id', 'label' => __('Clarity Project ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Project ID', 'polski')],
                    ['key' => 'polski_tracking_tags|matomo_enabled', 'label' => __('Matomo', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|matomo_url', 'label' => __('Matomo URL', 'polski'), 'type' => 'text', 'default' => '', 'hint' => 'https://analytics.example.com/'],
                    ['key' => 'polski_tracking_tags|matomo_site_id', 'label' => __('Matomo Site ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Site ID', 'polski')],
                    ['key' => 'polski_tracking_tags|plausible_enabled', 'label' => __('Plausible', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|plausible_domain', 'label' => __('Plausible domain', 'polski'), 'type' => 'text', 'default' => '', 'hint' => 'example.com'],
                    ['key' => 'polski_tracking_tags|posthog_enabled', 'label' => __('PostHog', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|posthog_key', 'label' => __('PostHog project API key', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Project API key', 'polski')],
                    ['key' => 'polski_tracking_tags|hotjar_enabled', 'label' => __('Hotjar', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|hotjar_id', 'label' => __('Hotjar Site ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Site ID', 'polski')],
                    ['key' => 'polski_tracking_tags|inspectlet_enabled', 'label' => __('Inspectlet', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|inspectlet_id', 'label' => __('Inspectlet WID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('WID', 'polski')],
                    ['key' => 'polski_tracking_tags|crazy_egg_enabled', 'label' => __('Crazy Egg', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_tracking_tags|crazy_egg_id', 'label' => __('Crazy Egg Account ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Account ID', 'polski')],
                    ['key' => 'polski_tracking_tags|simple_analytics_enabled', 'label' => __('Simple Analytics', 'polski'), 'type' => 'checkbox', 'default' => false],
                ],
            ],

            [
                'id' => 'safe_fonts',
                'name' => __('Safe Fonts', 'polski'),
                'description' => __('Reduce and gate external Google Fonts requests. Adds font-display and preconnect hints, and can defer the Google Fonts stylesheet until the visitor grants consent. Self-hosting font files is out of scope; this lowers and gates the external calls.', 'polski'),
                'group' => 'SEO & Optimization',
                'enabled' => false,
                'icon' => 'dashicons-editor-textcolor',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_safe_fonts|optimize', 'label' => __('Optimise Google Fonts', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Append display=swap to the font URL and emit preconnect hints for the Google Fonts hosts. Preconnect is skipped while fonts wait for consent.', 'polski')],
                    ['key' => 'polski_safe_fonts|gate_until_consent', 'label' => __('Defer Google Fonts until consent', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Hold the Google Fonts stylesheet until the visitor grants the chosen consent category. A no-script fallback keeps fonts working when JavaScript is off.', 'polski')],
                    ['key' => 'polski_safe_fonts|consent_category', 'label' => __('Consent category', 'polski'), 'type' => 'select', 'default' => 'preferences', 'options' => [
                        'necessary' => __('Necessary', 'polski'),
                        'preferences' => __('Preferences', 'polski'),
                        'analytics' => __('Analytics', 'polski'),
                        'marketing' => __('Marketing', 'polski'),
                    ], 'hint' => __('Used only when deferring fonts until consent. Requires the Consent Manager module to be enabled.', 'polski')],
                ],
            ],

            [
                'id' => 'custom_integrations',
                'name' => __('Custom Integrations', 'polski'),
                'description' => __('Add your own scripts or snippets to the page head or footer. Each snippet is assigned a consent category and runs only after the visitor grants it, via the Consent Manager.', 'polski'),
                'group' => 'Advanced & Tools',
                'enabled' => false,
                'icon' => 'dashicons-editor-code',
                'links' => [],
                'settings' => [
                    ['key' => '_ci_intro', 'label' => '', 'type' => 'html', 'html' => '<span style="font-size:12px;color:#646970;">' . esc_html__('Necessary snippets print as they are and run on every page load, so they may hold any markup, such as a meta tag. Snippets in other categories must be scripts: they wait as consent-gated placeholders and run only once the matching category is granted, which requires the Consent Manager module.', 'polski') . '</span>'],
                    ['key' => 'polski_custom_integrations|snippets', 'label' => __('Snippets', 'polski'), 'type' => 'integration_repeater', 'default' => ''],
                ],
            ],

            [
                'id' => 'custom_triggers',
                'name' => __('Custom Triggers', 'polski'),
                'description' => __('Push your own dataLayer events on simple page conditions, such as visiting a URL or clicking an element. Integrates with the GA4 DataLayer module.', 'polski'),
                'group' => 'Advanced & Tools',
                'enabled' => false,
                'icon' => 'dashicons-randomize',
                'links' => [],
                'settings' => [
                    ['key' => '_ct_intro', 'label' => '', 'type' => 'html', 'html' => '<span style="font-size:12px;color:#646970;">' . esc_html__('Each trigger pushes an event into window.dataLayer. Assign a consent category to hold a trigger until that category is granted (necessary always fires).', 'polski') . '</span>'],
                    ['key' => 'polski_custom_triggers|triggers', 'label' => __('Triggers', 'polski'), 'type' => 'trigger_repeater', 'default' => ''],
                ],
            ],

            // === Tools ===
            [
                'id' => 'site_audit',
                'name' => __('Store Audit', 'polski'),
                'description' => __('Automatic verification of the most common issues: missing legal pages, pre-selected checkboxes, company data, GDPR, Omnibus.', 'polski'),
                'group' => 'Tools',
                'enabled' => true,
                'icon' => 'dashicons-search',
                'links' => [],
                'settings' => [
                    ['key' => '_site_audit_open', 'label' => '', 'type' => 'html', 'html' => '<a class="button button-secondary" href="' . esc_url(admin_url('admin.php?page=polski&tab=reports&view=audit')) . '">' . esc_html__('Open compliance audit report', 'polski') . '</a>'],
                ],
            ],
            [
                'id' => 'plugin_data',
                'name' => __('Plugin data on uninstall', 'polski'),
                'description' => __('Choose whether Polski deletes its database tables, settings, and stored logs when the plugin is removed from WordPress.', 'polski'),
                'group' => 'Tools',
                'enabled' => true,
                'icon' => 'dashicons-trash',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_general|remove_data_on_uninstall', 'label' => __('Delete plugin data on uninstall', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('If enabled, uninstall removes plugin tables, settings, and stored logs including deactivation feedback.', 'polski')],
                ],
            ],
            [
                'id' => 'cra_readiness',
                'name' => __('security.txt (RFC 9116)', 'polski'),
                'description' => __('RFC 9116 security.txt file, security contact and vulnerability reporting policy. Not a CRA requirement for shops; the CRA binds manufacturers.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-lock',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_cra|security_contact', 'label' => __('Security contact email', 'polski'), 'type' => 'email', 'default' => ''],
                    ['key' => 'polski_cra|security_policy_url', 'label' => __('Security policy URL', 'polski'), 'type' => 'text', 'default' => ''],
                    ['key' => 'polski_cra|incident_webhook', 'label' => __('CRA incident webhook URL', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('Dispatch notification sends the incident as JSON to this URL.', 'polski')],
                    ['key' => 'polski_cra|incident_email', 'label' => __('CRA incident notification email', 'polski'), 'type' => 'email', 'default' => ''],
                ],
            ],
            [
                'id' => 'dpa_tracker',
                'name' => __('DPA Registry (GDPR)', 'polski'),
                'description' => __('Detection of third-party services processing customers\' personal data. Tracking the status of data processing agreements.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-clipboard',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'minimum_order',
                'name' => __('Minimum Order Value / Quantity', 'polski'),
                'description' => __('Block checkout when cart does not meet minimum order value or minimum number of items. Displays a notice on cart and checkout pages.', 'polski'),
                'group' => 'Checkout and Orders',
                'enabled' => false,
                'icon' => 'dashicons-lock',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_minimum_order|min_value', 'label' => __('Minimum order value (0 = disabled)', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('Cart subtotal must reach this amount to proceed to checkout.', 'polski')],
                    ['key' => 'polski_minimum_order|min_quantity', 'label' => __('Minimum number of items (0 = disabled)', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('Total number of items in cart must reach this count.', 'polski')],
                    ['key' => 'polski_minimum_order|exclude_sale_items', 'label' => __('Exclude sale items from minimum value', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_minimum_order|min_value_message', 'label' => __('Message for minimum value', 'polski'), 'type' => 'textarea', 'default' => 'Minimum order value is {min_value}. Current cart value: {current_value}.', 'hint' => __('Tokens: {min_value}, {current_value}', 'polski')],
                    ['key' => 'polski_minimum_order|min_quantity_message', 'label' => __('Message for minimum quantity', 'polski'), 'type' => 'textarea', 'default' => 'Minimum number of items per order is {min_quantity}. Current quantity: {current_quantity}.', 'hint' => __('Tokens: {min_quantity}, {current_quantity}', 'polski')],
                ],
            ],
            [
                'id' => 'review_requests',
                'name' => __('Review Request Emails', 'polski'),
                'description' => __('Automatically send review request emails to customers after order completion. Includes product images, review links, and opt-out.', 'polski'),
                'group' => 'Email',
                'enabled' => false,
                'icon' => 'dashicons-star-filled',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_review_requests|delay_days', 'label' => __('Send after (days)', 'polski'), 'type' => 'number', 'default' => 7, 'hint' => __('Number of days after order completion before sending the review request.', 'polski')],
                    ['key' => 'polski_review_requests|email_subject', 'label' => __('Email subject', 'polski'), 'type' => 'text', 'default' => 'How was your purchase? Leave a review', 'hint' => __('Tokens: {first_name}, {order_number}', 'polski')],
                    ['key' => 'polski_review_requests|email_intro', 'label' => __('Email intro text', 'polski'), 'type' => 'textarea', 'default' => 'Hi {first_name}, thank you for your recent purchase. We would love to hear your feedback.', 'hint' => __('Tokens: {first_name}', 'polski')],
                    ['key' => 'polski_review_requests|review_cta_text', 'label' => __('Review button text', 'polski'), 'type' => 'text', 'default' => 'Leave a review'],
                ],
            ],
            [
                'id' => 'from_price',
                'name' => __('From Price for Variable Products', 'polski'),
                'description' => __('Display "from {price}" instead of a price range for variable products. Cleaner presentation on archives and product pages.', 'polski'),
                'group' => 'Prices and Omnibus',
                'enabled' => true,
                'icon' => 'dashicons-tag',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_prices|from_price_enabled', 'label' => __('Enable "from" price display', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_prices|from_price_text', 'label' => __('Price text template', 'polski'), 'type' => 'text', 'default' => 'from {price}', 'hint' => __('Token: {price}', 'polski')],
                ],
            ],

            // === Stock & Cart ===
            [
                'id' => 'auto_restore_stock',
                'name' => __('Auto Restore Stock', 'polski'),
                'description' => __('Automatically restore product stock when orders are cancelled, refunded or failed. Keeps inventory accurate without manual intervention.', 'polski'),
                'group' => 'Stock & Cart',
                'enabled' => false,
                'icon' => 'dashicons-update',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'ajax_add_to_cart',
                'name' => __('AJAX Add to Cart', 'polski'),
                'description' => __('Add products to cart without page reload, including variable products on single product pages. Shows a toast notification on success.', 'polski'),
                'group' => 'Stock & Cart',
                'enabled' => false,
                'icon' => 'dashicons-cart',
                'links' => [],
                'settings' => [],
            ],

            // === Checkout ===
            [
                'id' => 'datalayer',
                'name' => __('GA4 DataLayer / GTM', 'polski'),
                'description' => __('Google Analytics 4 ecommerce tracking via dataLayer. Tracks view_item, add_to_cart, begin_checkout, purchase events. Supports GTM container and gtag.js.', 'polski'),
                'group' => 'Analytics',
                'enabled' => false,
                'icon' => 'dashicons-chart-bar',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_datalayer|gtm_container_id', 'label' => __('GTM Container ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => 'GTM-XXXXXXX'],
                    ['key' => 'polski_datalayer|ga4_measurement_id', 'label' => __('GA4 Measurement ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => 'G-XXXXXXXXXX'],
                    ['key' => 'polski_datalayer|use_sku_as_id', 'label' => __('Use SKU as product ID', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Send SKU instead of WooCommerce product ID in ecommerce events', 'polski')],
                ],
            ],
            [
                'id' => 'stock_export',
                'name' => __('Stock Export', 'polski'),
                'description' => __('Export WooCommerce product stock data as CSV. Configurable fields, stock threshold filters, variation support. Available under Products > Stock Export.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-download',
                'links' => [
                    ['label' => __('Export stock', 'polski'), 'url' => admin_url('edit.php?post_type=product&page=polski-stock-export')],
                ],
                'settings' => [],
            ],
            [
                'id' => 'social_login',
                'name' => __('Social Login', 'polski'),
                'description' => __('Let customers register and login via Google or Facebook. Displays branded buttons on My Account, the classic (shortcode) checkout and the WordPress login form, not on the block checkout. Auto-creates WooCommerce customer accounts.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-share',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_social_login|google_enabled', 'label' => __('Enable Google login', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_social_login|google_client_id', 'label' => __('Google Client ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('From Google Cloud Console > APIs & Services > Credentials', 'polski')],
                    ['key' => 'polski_social_login|google_client_secret', 'label' => __('Google Client Secret', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('OAuth 2.0 Client Secret from the same credential', 'polski')],
                    ['key' => 'polski_social_login|facebook_enabled', 'label' => __('Enable Facebook login', 'polski'), 'type' => 'checkbox', 'default' => false],
                    ['key' => 'polski_social_login|facebook_app_id', 'label' => __('Facebook App ID', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('From Meta for Developers > App Dashboard > Settings > Basic', 'polski')],
                    ['key' => 'polski_social_login|facebook_app_secret', 'label' => __('Facebook App Secret', 'polski'), 'type' => 'text', 'default' => '', 'hint' => __('App Secret from the same page', 'polski')],
                    ['key' => 'polski_social_login|auto_register', 'label' => __('Auto-register new users', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Create WooCommerce accounts automatically on first social login', 'polski')],
                ],
            ],
            [
                'id' => 'product_authors',
                'name' => __('Product Authors', 'polski'),
                'description' => __('Custom taxonomy for product authors/creators. Adds author names on product pages and archives with Schema.org Person markup. Ideal for bookstores and publishers.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-admin-users',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'expert_reviews',
                'name' => __('Expert Reviews', 'polski'),
                'description' => __('Custom post type for editorial product reviews. Link expert reviews to products with ratings (1-10), verdicts, and Schema.org markup for SEO.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-star-filled',
                'links' => [
                    ['label' => __('Manage reviews', 'polski'), 'url' => admin_url('edit.php?post_type=expert_review')],
                ],
                'settings' => [],
            ],
            [
                'id' => 'social_proof',
                'name' => __('Social Proof Notifications', 'polski'),
                'description' => __('Floating purchase notifications showing recent orders ("Jan from Warszawa just bought..."). Privacy-aware, AJAX-loaded, configurable position and timing.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-megaphone',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_social_proof|display_interval', 'label' => __('Interval between popups (seconds)', 'polski'), 'type' => 'number', 'default' => 8, 'hint' => __('Time between showing consecutive notifications. Recommended: 6-12', 'polski')],
                    ['key' => 'polski_social_proof|display_duration', 'label' => __('Display duration (seconds)', 'polski'), 'type' => 'number', 'default' => 5, 'hint' => __('How long each notification stays visible. Recommended: 4-6', 'polski')],
                    ['key' => 'polski_social_proof|position', 'label' => __('Position', 'polski'), 'type' => 'text', 'default' => 'bottom-left', 'hint' => 'bottom-left, bottom-right, top-left, top-right'],
                    ['key' => 'polski_social_proof|anonymize_name', 'label' => __('Anonymize customer names', 'polski'), 'type' => 'checkbox', 'default' => true, 'hint' => __('Shows "J. from Warszawa" instead of full names. Recommended for GDPR', 'polski')],
                    ['key' => 'polski_social_proof|hide_on_mobile', 'label' => __('Hide on mobile devices', 'polski'), 'type' => 'checkbox', 'default' => false, 'hint' => __('Disable on small screens to avoid obstructing content', 'polski')],
                ],
            ],
            [
                'id' => 'product_qa',
                'name' => __('Product Q&A', 'polski'),
                'description' => __('Amazon-style questions and answers on product pages. Customers ask, logged-in users answer. Admin email notifications, answer voting, and Schema.org QAPage markup when a product has exactly one answered question.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-format-chat',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'trust_badges',
                'name' => __('Trust Badges', 'polski'),
                'description' => __('Trust signals on product, cart, and checkout pages (classic and block): secure payment, fast delivery, returns, quality guarantee. You choose the pages they appear on. Pure CSS + inline SVG for zero performance impact.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-shield',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_trust_badges|show_on_product', 'label' => __('Show on product page', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_trust_badges|show_on_cart', 'label' => __('Show on cart', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_trust_badges|show_on_checkout', 'label' => __('Show on checkout', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'live_cart',
                'name' => __('Live Cart Sidebar', 'polski'),
                'description' => __('Slide-in cart drawer that opens when a product is added to cart. Shows cart items, subtotal, free shipping progress bar, and quick checkout link. No page reload needed.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-cart',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_live_cart|auto_open', 'label' => __('Auto-open on add to cart', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_live_cart|show_subtotal', 'label' => __('Show subtotal', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_live_cart|show_shipping_notice', 'label' => __('Show free shipping progress', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_live_cart|free_shipping_threshold', 'label' => __('Free shipping threshold', 'polski'), 'type' => 'number', 'default' => 0, 'hint' => __('Set to 0 to disable progress bar', 'polski')],
                    ['key' => 'polski_live_cart|position', 'label' => __('Panel position', 'polski'), 'type' => 'select', 'default' => 'right', 'options' => ['right' => __('Right', 'polski'), 'left' => __('Left', 'polski')]],
                    ['key' => 'polski_live_cart|overlay', 'label' => __('Show background overlay', 'polski'), 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'id' => 'price_history_chart',
                'name' => __('Price History Chart', 'polski'),
                'description' => __('Visual SVG sparkline showing price trends over 30/90/180 days on product pages. Uses Omnibus price data. Shows lowest/highest prices. Increases trust and Omnibus transparency.', 'polski'),
                'group' => 'Prices and Omnibus',
                'enabled' => false,
                'icon' => 'dashicons-chart-area',
                'links' => [],
                'settings' => [
                    ['key' => 'polski_price_history|days', 'label' => __('History period (days)', 'polski'), 'type' => 'number', 'default' => 30, 'hint' => __('Show price data from the last N days. Options: 30, 90, or 180', 'polski')],
                    ['key' => 'polski_price_history|show_min_max', 'label' => __('Show min/max prices', 'polski'), 'type' => 'checkbox', 'default' => true],
                    ['key' => 'polski_price_history|color', 'label' => __('Line color', 'polski'), 'type' => 'text', 'default' => '#0369a1', 'hint' => __('CSS hex color for the chart line, e.g. #0369a1', 'polski')],
                ],
            ],
            [
                'id' => 'order_export',
                'name' => __('Order Export', 'polski'),
                'description' => __('Export WooCommerce orders to CSV with configurable fields, date range and status filters. 30+ exportable fields including products, customer data, and coupons.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-media-spreadsheet',
                'links' => [
                    ['label' => __('Export orders', 'polski'), 'url' => admin_url('admin.php?page=polski-order-export')],
                ],
                'settings' => [],
            ],
            [
                'id' => 'faq',
                'name' => __('FAQ', 'polski'),
                'description' => __('FAQ custom post type with categories and accordion shortcode [polski_faq]. Includes Schema.org FAQPage structured data that matches the visible questions.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-editor-help',
                'links' => [
                    ['label' => __('Manage FAQ', 'polski'), 'url' => admin_url('edit.php?post_type=polski_faq')],
                ],
                'settings' => [],
            ],
            [
                'id' => 'custom_checkout_fields',
                'name' => __('Custom Checkout Fields', 'polski'),
                'description' => __('Add, modify and reorder checkout fields. Supports text, textarea, select, checkbox, radio, number, email, date and phone types. Fields appear in admin, emails and My Account.', 'polski'),
                'beta' => __('On the block checkout, number, email, date and phone fields show as plain text fields, and display conditions (set in code, there is no screen for them) apply on the classic checkout only.', 'polski'),
                'group' => 'Checkout',
                'enabled' => false,
                'icon' => 'dashicons-forms',
                'links' => [
                    ['label' => __('Manage fields', 'polski'), 'url' => admin_url('admin.php?page=polski-checkout-fields')],
                ],
                'settings' => [],
            ],
            // === Modules whose service shipped without a card ===
            // Each of these was gated on its id with no switch anywhere, the
            // same defect the PRO cards fix. Found by
            // tests/module-ids-are-reachable-check.php.
            [
                'id' => 'page_compliance',
                'name' => __('Compliance checklist', 'polski'),
                'description' => __('Adds a Compliance checklist screen under Polski that reads your Privacy Policy and Terms pages and reports which legally expected elements it can find, plus a look at the cookie banner and accessibility. It is a keyword heuristic, not legal advice, and it changes nothing on the storefront.', 'polski'),
                'group' => 'Legal & Compliance',
                'enabled' => true,
                'icon' => 'dashicons-yes',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'business_info',
                'name' => __('Business identification block', 'polski'),
                'description' => __('Publishes the seller details from the setup wizard (name, address, NIP, e-mail, phone) as the [polski_business_info] shortcode and a Gutenberg block, for the footer identification Polish consumer law expects. Off by default: it prints your company data wherever you place it.', 'polski'),
                'group' => 'Legal & Compliance',
                'enabled' => false,
                'icon' => 'dashicons-building',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'complaint_template',
                'name' => __('Complaint form template', 'polski'),
                'description' => __('A printable complaint form (formularz reklamacyjny) following the usual UOKiK layout, with the seller section filled from the setup wizard. Available as the [polski_complaint_template] shortcode, and as an admin preview with an HTML download. A generic template, not legal advice. Off by default.', 'polski'),
                'group' => 'Consumer Rights',
                'enabled' => false,
                'icon' => 'dashicons-media-document',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'copyright_notice',
                'name' => __('Copyright and image credits', 'polski'),
                'description' => __('Adds the [polski_copyright] and [polski_image_credit] shortcodes and a Copyright notice block. The year defaults to the current one and the owner to your company name from the setup wizard. Off by default.', 'polski'),
                'group' => 'Storefront',
                'enabled' => false,
                'icon' => 'dashicons-editor-paste-text',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'sbom',
                'name' => __('SBOM (software bill of materials)', 'polski'),
                'description' => __('Adds an SBOM screen, reachable from Reports and tools, that generates a CycloneDX 1.4 JSON list of the PHP (Composer) packages shipped with the plugin (bundled JavaScript libraries are not listed yet) for a security audit or a Cyber Resilience Act file. Admin only, nothing is sent anywhere. Off by default.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-media-code',
                'links' => [],
                'settings' => [],
            ],
            [
                'id' => 'rodo_training_docs',
                'name' => __('RODO training documents', 'polski'),
                'description' => __('Adds a GDPR training screen, reachable from Reports and tools, with three printable documents pre-filled with your shop data: a training logbook, a summary of the RODO principles, and a data breach playbook with the 24 hour internal and 72 hour UODO deadlines. Starter templates, not legal advice. Off by default.', 'polski'),
                'group' => 'Tools',
                'enabled' => false,
                'icon' => 'dashicons-welcome-learn-more',
                'links' => [],
                'settings' => [],
            ],
        ];

        /**
         * Filters the module registry rendered on the Modules screen.
         *
         * An add-on (Polski PRO, or any third party) returns the array with its
         * own cards appended. Without this there is no way to reach a feature an
         * add-on gates on ModulesPage::isModuleEnabled(): the id would be off
         * with no switch anywhere.
         *
         * A card is an array with:
         *   'id'          string, the same id the add-on passes to isModuleEnabled().
         *   'name'        string, shown in the Name column.
         *   'description' string, shown in the Description column.
         *   'group'       string, one of the labels remapGroup() understands
         *                 (unknown labels fall into "Advanced & Tools").
         *   'enabled'     bool, the state used when nothing is saved yet.
         *   'icon'        string, a dashicons class.
         *   'links'       list of ['label' => string, 'url' => string].
         *   'settings'    list of fields, each with a 'key' in the
         *                 "option_name|field_key" form; an empty list when the
         *                 module has no settings of its own.
         *   'beta'        optional string, one sentence saying what does not
         *                 work yet. Shows a Beta badge and the sentence.
         *
         * Entries that are not an array with a non-empty string id are dropped,
         * and an id that already exists keeps the definition declared here. The
         * saved on/off state is applied after the filter, so a card added by an
         * add-on toggles exactly like a built-in one.
         *
         * The registry is built per call and the filter runs with it, a handful
         * of times per admin request. It is deliberately not in isModuleEnabled(),
         * which runs on every request and hundreds of times per page.
         *
         * @param list<array<string, mixed>> $modules Module cards.
         */
        $extended = apply_filters('polski/modules', $modules);
        $modules = is_array($extended) ? $this->normaliseModules($extended, $modules) : $modules;

        // Apply saved states.
        foreach ($modules as &$module) {
            if (isset($saved[$module['id']])) {
                $module['enabled'] = (bool) $saved[$module['id']];
            }
        }

        return $modules;
    }

    /**
     * Drop anything the `polski/modules` filter returned that the screen cannot
     * render, and fill the keys every renderer reads so a sparse card from an
     * add-on cannot produce a notice.
     *
     * @param array<mixed> $modules  Whatever the filter returned.
     * @param list<array<string, mixed>> $builtIn Registry as declared here, used as the fallback.
     * @return list<array<string, mixed>>
     */
    private function normaliseModules(array $modules, array $builtIn): array
    {
        $out = [];
        $seen = [];

        foreach ($modules as $module) {
            if (! is_array($module) || ! isset($module['id']) || ! is_string($module['id']) || $module['id'] === '') {
                continue;
            }

            // First definition wins, so an add-on cannot silently replace a
            // built-in card by reusing its id.
            if (isset($seen[$module['id']])) {
                continue;
            }

            $seen[$module['id']] = true;

            $out[] = [
                'id' => $module['id'],
                'name' => isset($module['name']) && is_string($module['name']) ? $module['name'] : $module['id'],
                'description' => isset($module['description']) && is_string($module['description']) ? $module['description'] : '',
                'group' => isset($module['group']) && is_string($module['group']) ? $module['group'] : '',
                'enabled' => ! empty($module['enabled']),
                'icon' => isset($module['icon']) && is_string($module['icon']) ? $module['icon'] : 'dashicons-admin-generic',
                'links' => isset($module['links']) && is_array($module['links']) ? array_values($module['links']) : [],
                'settings' => isset($module['settings']) && is_array($module['settings']) ? array_values($module['settings']) : [],
                'beta' => isset($module['beta']) && is_string($module['beta']) ? $module['beta'] : '',
            ];
        }

        // A filter that returned junk must not empty the screen.
        return $out === [] ? $builtIn : $out;
    }

    /**
     * Group modules into MoSCoW-priority buckets for both the modules table
     * and the per-bucket settings subpages. Returns a stable ordered map.
     *
     * @return array<string, array{label: string, modules: list<array<string, mixed>>}>
     */
    public function getBucketedModules(): array
    {
        $bucketed = [];
        foreach ($this->getModules() as $module) {
            $originalLabel = isset($module['group']) && is_string($module['group']) ? $module['group'] : '';
            $bucketKey = $this->remapGroup($originalLabel);
            $bucketed[$bucketKey][] = $module;
        }

        $ordered = [];
        foreach ($this->getGroupOrder() as $bucketKey) {
            if (! empty($bucketed[$bucketKey])) {
                $ordered[$bucketKey] = [
                    'label'   => $this->getGroupLabel($bucketKey),
                    'modules' => $bucketed[$bucketKey],
                ];
            }
        }

        return $ordered;
    }

    /**
     * Map a module to its bucket key so the modules table can build pencil
     * links to the correct settings subpage.
     */
    public function getBucketKeyForModule(array $module): string
    {
        $originalLabel = isset($module['group']) && is_string($module['group']) ? $module['group'] : '';
        return $this->remapGroup($originalLabel);
    }

    /**
     * Render the modules management page as a WP list-table grouped by MoSCoW-prioritised bucket.
     */
    public function render(): void
    {
        $this->renderToggleStyles();

        // Toolbar: filter modules by name or description, and re-sort the list.
        // Purely client-side (no reload) - see assets/js/admin-modules.js.
        echo '<div class="polski-modules-toolbar">';
        printf(
            '<input type="search" class="polski-modules-search" placeholder="%s" aria-label="%s" data-polski-modules-search>',
            esc_attr__('Search modules by name or description…', 'polski'),
            esc_attr__('Search modules by name or description', 'polski'),
        );
        echo '<label class="polski-modules-sort-label">';
        echo '<span>' . esc_html__('Sort', 'polski') . '</span> ';
        echo '<select class="polski-modules-sort" data-polski-modules-sort>';
        echo '<option value="default">' . esc_html__('Grouped (default)', 'polski') . '</option>';
        echo '<option value="name">' . esc_html__('Name (A, Z)', 'polski') . '</option>';
        echo '<option value="enabled">' . esc_html__('Enabled first', 'polski') . '</option>';
        echo '</select>';
        echo '</label>';
        echo '</div>';

        echo '<table class="wp-list-table widefat polski-modules-table">';
        echo '<thead><tr>';
        echo '<th class="polski-modules-col-name">' . esc_html__('Name', 'polski') . '</th>';
        echo '<th class="polski-modules-col-toggle">' . esc_html__('Enabled', 'polski') . '</th>';
        echo '<th class="polski-modules-col-desc">' . esc_html__('Description', 'polski') . '</th>';
        echo '<th class="polski-modules-col-actions"><span class="screen-reader-text">' . esc_html__('Actions', 'polski') . '</span></th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($this->getBucketedModules() as $bucketKey => $bucket) {
            echo '<tr class="polski-modules-group-header"><th colspan="4">' . esc_html($bucket['label']) . '</th></tr>';

            // Sub-group within a bucket by the module's own (finer) group label, so a
            // broad bucket like "Advanced & Tools" reads as clear sections (AI,
            // Tracking & Scripts, Data Export, Audit & Security, ...). Stable sort
            // (PHP 8.0+) keeps same-group modules contiguous.
            $modules = $bucket['modules'];
            usort($modules, static fn (array $a, array $b): int => strcasecmp(
                (string) ($a['group'] ?? ''),
                (string) ($b['group'] ?? ''),
            ));

            $lastSub = null;
            foreach ($modules as $module) {
                $sub = (string) ($module['group'] ?? '');
                $subLabel = $sub !== '' ? $this->getGroupDisplayLabel($sub) : '';
                // Skip when the sub-group label is empty, duplicates the previous one
                // (e.g. casing variants), or just repeats the bucket heading.
                if ($subLabel !== '' && $subLabel !== $bucket['label'] && $subLabel !== $lastSub) {
                    echo '<tr class="polski-modules-subgroup-header"><td colspan="4">' . esc_html($subLabel) . '</td></tr>';
                }
                $lastSub = $subLabel;
                $this->renderModuleRow($module, $bucketKey);
            }
        }

        echo '</tbody></table>';

        echo '<p class="polski-modules-empty" data-polski-modules-empty hidden>'
            . esc_html__('No modules match your search.', 'polski') . '</p>';
    }

    /**
     * "Beta" badge for a module that declares what does not work yet, or ''.
     *
     * @param array<string, mixed> $module
     */
    public static function betaBadge(array $module): string
    {
        if (empty($module['beta']) || ! is_string($module['beta'])) {
            return '';
        }

        return '<span class="polski-beta-badge" title="' . esc_attr($module['beta']) . '">' . esc_html__('Beta', 'polski') . '</span>';
    }

    /**
     * Render a single module row in the list-table, plus an optional settings details row.
     *
     * @param array<string, mixed> $module
     */
    private function renderModuleRow(array $module, string $bucketKey = ''): void
    {
        $id = $module['id'];
        $enabled = (bool) $module['enabled'];
        $hasSettings = ! empty($module['settings']);
        $rowClasses = 'polski-modules-row' . ($enabled ? ' polski-modules-row--active' : '');

        // Lowercased name + description power the client-side search ("search by
        // description"); data-name/data-enabled drive the client-side sort.
        $searchHaystack = mb_strtolower(trim($module['name'] . ' ' . (string) ($module['description'] ?? '')));
        printf(
            '<tr id="polski-module-%1$s" class="%2$s" data-polski-module-row data-name="%3$s" data-search="%4$s" data-enabled="%5$s">',
            esc_attr($id),
            esc_attr($rowClasses),
            esc_attr(mb_strtolower((string) $module['name'])),
            esc_attr($searchHaystack),
            $enabled ? '1' : '0',
        );

        // --- Name column.
        echo '<td class="polski-modules-col-name">';
        echo '<div class="polski-modules-name-inner">';

        if (! empty($module['icon'])) {
            echo '<span class="dashicons ' . esc_attr($module['icon']) . '" aria-hidden="true"></span>';
        }

        echo '<span class="polski-modules-name-text">';
        echo '<strong>' . esc_html($module['name']) . '</strong>';
        echo self::betaBadge($module); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in betaBadge().

        $helpTooltip = $this->getModuleHelpTooltip($module);
        if ($helpTooltip !== '') {
            $helpPlain = wp_strip_all_tags($helpTooltip);
            $helpSrId = 'polski-help-sr-' . $id;
            echo '<span class="sp-card__help-wrap">';
            echo '<span id="' . esc_attr($helpSrId) . '" class="screen-reader-text">' . esc_html($helpPlain) . '</span>';
            echo '<button type="button" class="sp-card__help" aria-describedby="' . esc_attr($helpSrId) . '" aria-label="' . esc_attr__('Help', 'polski') . '">';
            echo '<span class="dashicons dashicons-editor-help" aria-hidden="true"></span>';
            echo '</button>';
            echo '<span class="sp-card__help-tooltip" aria-hidden="true">' . esc_html($helpPlain) . '</span>';
            echo '</span>';
        }

        echo '</span>';
        echo '</div>';
        echo '</td>';

        // --- Toggle column.
        echo '<td class="polski-modules-col-toggle">';
        echo '<label class="sp-toggle">';
        printf(
            '<input type="checkbox" data-polski-module-id="%s" value="1" %s aria-label="%s">',
            esc_attr($id),
            checked($enabled, true, false),
            /* translators: %s: module name */
            esc_attr(sprintf(__('Enable %s', 'polski'), (string) ($module['name'] ?? $id))),
        );
        echo '<span class="sp-toggle__track"></span>';
        echo '<span class="sp-toggle__knob"></span>';
        echo '</label>';
        echo '</td>';

        // --- Description column.
        echo '<td class="polski-modules-col-desc">';
        echo '<span class="polski-modules-desc-text">' . esc_html($module['description']) . '</span>';

        if (! empty($module['beta'])) {
            echo '<span class="polski-beta-note">' . esc_html((string) $module['beta']) . '</span>';
        }

        if (! empty($module['links'])) {
            echo '<span class="polski-modules-links">';
            foreach ($module['links'] as $link) {
                if ($enabled) {
                    printf(
                        ' &middot; <a href="%s" target="_blank" rel="noopener" style="text-decoration:underline;">%s &rarr;</a>',
                        esc_url($link['url']),
                        esc_html($link['label']),
                    );
                } else {
                    // Module is off: its pages (e.g. a custom post type screen) are not
                    // registered yet, so show the action muted with a hint instead of a
                    // link that would 404.
                    printf(
                        ' &middot; <span class="polski-modules-link-disabled" title="%s">%s</span>',
                        esc_attr__('Enable this module to use this.', 'polski'),
                        esc_html($link['label']),
                    );
                }
            }
            echo '</span>';
        }

        echo '</td>';

        // --- Actions column (edit pencil + docs).
        echo '<td class="polski-modules-col-actions">';

        if ($hasSettings) {
            $bucket = $bucketKey !== '' ? $bucketKey : $this->getBucketKeyForModule($module);
            $settingsUrl = admin_url(
                'admin.php?page=polski-settings&bucket=' . $bucket . '#polski-module-' . $id
            );
            printf(
                '<a href="%s" class="button-link polski-modules-edit" aria-label="%s" title="%s"><span class="dashicons dashicons-edit" aria-hidden="true"></span></a>',
                esc_url($settingsUrl),
                esc_attr(sprintf(
                    /* translators: %s: module name */
                    __('Edit %s settings', 'polski'),
                    $module['name'],
                )),
                esc_attr__('Edit settings', 'polski'),
            );
        }

        $docsUrl = isset($module['docs_url']) && is_string($module['docs_url']) && $module['docs_url'] !== ''
            ? $module['docs_url']
            : $this->getModuleDocumentationUrl($id);
        printf(
            ' <a href="%s" target="_blank" rel="noopener noreferrer" class="button-link polski-modules-docs" aria-label="%s" title="%s"><span class="dashicons dashicons-book" aria-hidden="true"></span></a>',
            esc_url($docsUrl),
            esc_attr__('Open documentation', 'polski'),
            esc_attr__('Open documentation', 'polski'),
        );

        echo '</td>';

        echo '</tr>';
    }

    /**
     * Render a single module's settings form on a dedicated page (used by per-bucket subpages).
     *
     * @param array<string, mixed> $module
     */
    public function renderModuleSettingsForm(array $module): void
    {
        if (empty($module['settings'])) {
            return;
        }

        $id = $module['id'];
        echo '<div class="polski-modules-settings-panel">';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('polski_save_module_' . $id, '_polski_module_nonce_' . $id);
        echo '<input type="hidden" name="action" value="polski_save_module_settings" />';
        echo '<input type="hidden" name="module_id" value="' . esc_attr($id) . '" />';

        foreach ($module['settings'] as $field) {
            $this->renderSettingsField($field);
        }

        echo '<p class="submit" style="margin:12px 0 0;">';
        printf(
            '<button type="submit" class="button button-primary button-small">%s</button>',
            esc_html__('Save', 'polski'),
        );
        echo '</p>';
        echo '</form>';
        echo '</div>';
    }

    /**
     * Render a single settings field within a module card.
     *
     * @param array<string, mixed> $field
     */
    public function renderSettingsField(array $field, bool $tableRow = false): void
    {
        $type = $field['type'] ?? 'text';
        $key = $field['key'] ?? '';
        $label = $field['label'] ?? '';
        $hint = $field['hint'] ?? '';

        // HTML type - raw output.
        if ($type === 'html') {
            echo '<div class="polski-field__html">' . wp_kses_post($field['html'] ?? '') . '</div>';
            return;
        }

        // Parse key format: "option_name|field_key"
        [$optionName, $fieldKey] = explode('|', $key, 2) + ['', ''];

        // Get current value.
        $options = get_option($optionName, []);
        $options = is_array($options) ? $options : [];
        $currentValue = $options[$fieldKey] ?? ($field['default'] ?? '');
        $inputName = "polski_setting[{$optionName}][{$fieldKey}]";
        $inputId = 'polski-field-' . sanitize_html_class($optionName . '-' . $fieldKey);
        $placeholder = (string) ($field['placeholder'] ?? '');

        if ($tableRow) {
            // The row heading is the field's label, so the control below does not repeat it.
            echo '<tr>';
            echo '<th scope="row"><label for="' . esc_attr($inputId) . '">' . esc_html($label) . '</label></th>';
            echo '<td>';
        } else {
            echo '<div class="polski-field">';
        }

        if ($type === 'checkbox' && $tableRow) {
            printf(
                '<input type="checkbox" id="%s" name="%s" value="1" %s>',
                esc_attr($inputId),
                esc_attr($inputName),
                checked($currentValue, true, false),
            );
        } elseif ($type === 'checkbox') {
            echo '<label class="polski-field__label--checkbox">';
            printf(
                '<input type="checkbox" name="%s" value="1" %s>',
                esc_attr($inputName),
                checked($currentValue, true, false),
            );
            echo esc_html($label);
            echo '</label>';
        } else {
            if ($label !== '' && ! $tableRow) {
                echo '<label class="polski-field__label">' . esc_html($label) . '</label>';
            }

            if ($type === 'text') {
                printf(
                    '<input type="text" id="%s" name="%s" value="%s" placeholder="%s" class="regular-text polski-field__control polski-field__control--text">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $currentValue),
                    esc_attr($placeholder),
                );
            } elseif ($type === 'email') {
                printf(
                    '<input type="email" id="%s" name="%s" value="%s" class="regular-text polski-field__control polski-field__control--text">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $currentValue),
                );
            } elseif ($type === 'number') {
                printf(
                    '<input type="number" id="%s" name="%s" value="%s" class="small-text">',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_attr((string) $currentValue),
                );
            } elseif ($type === 'code') {
                printf(
                    '<textarea id="%s" name="%s" rows="5" class="large-text code" spellcheck="false"%s>%s</textarea>',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    current_user_can('unfiltered_html') ? '' : ' readonly',
                    esc_textarea((string) $currentValue),
                );
            } elseif ($type === 'textarea') {
                printf(
                    '<textarea id="%s" name="%s" rows="' . ($tableRow ? '4' : '3') . '" class="' . ($tableRow ? 'large-text ' : '') . 'polski-field__control polski-field__control--textarea">%s</textarea>',
                    esc_attr($inputId),
                    esc_attr($inputName),
                    esc_textarea((string) $currentValue),
                );
            } elseif ($type === 'select') {
                echo '<select id="' . esc_attr($inputId) . '" name="' . esc_attr($inputName) . '" class="polski-field__control">';
                foreach (($field['options'] ?? []) as $val => $optLabel) {
                    printf(
                        '<option value="%s" %s>%s</option>',
                        esc_attr($val),
                        selected($currentValue, $val, false),
                        esc_html($optLabel),
                    );
                }
                echo '</select>';
            } elseif ($type === 'attribute_multicheck') {
                $selected = is_array($currentValue) ? array_map('strval', $currentValue) : [];
                $taxonomies = wc_get_attribute_taxonomies();

                if ($taxonomies === []) {
                    echo '<p class="polski-field__hint">'
                        . esc_html__('No global product attributes exist yet. Create them under Products > Attributes.', 'polski')
                        . '</p>';
                } else {
                    echo '<fieldset class="polski-field__checklist">';
                    foreach ($taxonomies as $taxonomy) {
                        $slug = wc_attribute_taxonomy_name($taxonomy->attribute_name);
                        printf(
                            '<label class="polski-field__checkitem"><input type="checkbox" name="%s[]" value="%s" %s> %s</label>',
                            esc_attr($inputName),
                            esc_attr($slug),
                            checked(in_array($slug, $selected, true), true, false),
                            esc_html($taxonomy->attribute_label !== '' ? $taxonomy->attribute_label : $taxonomy->attribute_name),
                        );
                    }
                    echo '</fieldset>';
                }
            } elseif ($type === 'delivery_time_select') {
                $terms = get_terms(['taxonomy' => 'polski_delivery_time', 'hide_empty' => false]);
                echo '<select name="' . esc_attr($inputName) . '" class="polski-field__control">';
                echo '<option value="">-- ' . esc_html__('none', 'polski') . ' --</option>';
                if (is_array($terms)) {
                    foreach ($terms as $term) {
                        if ($term instanceof \WP_Term) {
                            printf(
                                '<option value="%s" %s>%s</option>',
                                esc_attr((string) $term->term_id),
                                selected($currentValue, (string) $term->term_id, false),
                                esc_html($term->name),
                            );
                        }
                    }
                }
                echo '</select>';
            } elseif ($type === 'page_select') {
                wp_dropdown_pages([
                    'name' => $inputName, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_dropdown_pages() runs the name through esc_attr() itself.
                    'selected' => (int) $currentValue,
                    // wp_dropdown_pages() prints show_option_none raw.
                    'show_option_none' => '-- ' . esc_html__('none', 'polski') . ' --',
                    'option_none_value' => '0',
                    'class' => 'polski-field__control',
                ]);
            } elseif ($type === 'integration_repeater') {
                $this->renderIntegrationRepeater($inputName, (string) $currentValue);
            } elseif ($type === 'trigger_repeater') {
                $this->renderTriggerRepeater($inputName, (string) $currentValue);
            }
        }

        if ($hint !== '') {
            echo '<p class="description">' . esc_html($hint) . '</p>';
        }

        if ($tableRow) {
            echo '</td></tr>';
        } else {
            echo '</div>';
        }
    }

    /**
     * Consent category <option> list shared by the repeater editors.
     *
     * @return array<string, string>
     */
    private function consentCategoryOptions(): array
    {
        return [
            'necessary' => __('Necessary', 'polski'),
            'analytics' => __('Analytics', 'polski'),
            'marketing' => __('Marketing', 'polski'),
            'preferences' => __('Preferences', 'polski'),
        ];
    }

    /**
     * Decode a repeater JSON string into a list of associative rows.
     *
     * @return list<array<string, mixed>>
     */
    private function decodeRepeater(string $json): array
    {
        $decoded = $json !== '' ? json_decode($json, true) : [];

        if (! is_array($decoded)) {
            return [];
        }

        $rows = [];
        foreach ($decoded as $row) {
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Render the Custom Integrations repeatable editor. Each row carries a label,
     * placement, consent category and code; the rows are serialised to a single
     * hidden JSON field on submit by an inline controller.
     */
    private function renderIntegrationRepeater(string $inputName, string $json): void
    {
        $rows = $this->decodeRepeater($json);
        $categories = $this->consentCategoryOptions();
        $uid = 'polski-ci-' . wp_rand();

        // Snippets print raw on the storefront, so only unfiltered_html users may edit them.
        echo '<fieldset' . (current_user_can('unfiltered_html') ? '' : ' disabled') . '>';
        echo '<div class="polski-repeater" data-polski-repeater="integration" id="' . esc_attr($uid) . '">';
        echo '<input type="hidden" name="' . esc_attr($inputName) . '" value="" data-polski-repeater-store>';
        echo '<div data-polski-repeater-rows>';

        if ($rows === []) {
            $rows[] = ['label' => '', 'placement' => 'head', 'category' => 'necessary', 'code' => ''];
        }

        foreach ($rows as $row) {
            $this->renderIntegrationRow($row, $categories);
        }

        echo '</div>';
        printf(
            '<button type="button" class="button button-small" data-polski-repeater-add>%s</button>',
            esc_html__('Add snippet', 'polski'),
        );
        echo '</div>';
        echo '</fieldset>';

        $this->printRepeaterScript($uid);
    }

    /**
     * @param array<string, mixed>  $row
     * @param array<string, string> $categories
     */
    private function renderIntegrationRow(array $row, array $categories): void
    {
        $label = isset($row['label']) ? (string) $row['label'] : '';
        $placement = (isset($row['placement']) && $row['placement'] === 'footer') ? 'footer' : 'head';
        $category = isset($row['category']) ? (string) $row['category'] : 'necessary';
        $code = isset($row['code']) ? (string) $row['code'] : '';

        echo '<div class="polski-repeater-row" data-polski-repeater-row style="border:1px solid #dcdcde;padding:8px;margin-bottom:8px;border-radius:4px;">';

        printf(
            '<input type="text" data-f="label" placeholder="%s" value="%s" style="width:100%%;font-size:12px;margin-bottom:4px;">',
            esc_attr__('Label', 'polski'),
            esc_attr($label),
        );

        echo '<div style="display:flex;gap:6px;margin-bottom:4px;">';

        echo '<select data-f="placement" style="font-size:12px;">';
        printf('<option value="head" %s>%s</option>', selected($placement, 'head', false), esc_html__('Head', 'polski'));
        printf('<option value="footer" %s>%s</option>', selected($placement, 'footer', false), esc_html__('Footer', 'polski'));
        echo '</select>';

        echo '<select data-f="category" style="font-size:12px;">';
        foreach ($categories as $val => $catLabel) {
            printf('<option value="%s" %s>%s</option>', esc_attr($val), selected($category, $val, false), esc_html($catLabel));
        }
        echo '</select>';

        echo '</div>';

        printf(
            '<textarea data-f="code" rows="3" placeholder="%s" style="width:100%%;font-size:12px;font-family:monospace;">%s</textarea>',
            esc_attr__('<script>...</script> or inline JS', 'polski'),
            esc_textarea($code),
        );

        printf(
            '<button type="button" class="button-link" data-polski-repeater-remove style="color:#b32d2e;font-size:12px;">%s</button>',
            esc_html__('Remove', 'polski'),
        );

        echo '</div>';
    }

    /**
     * Render the Custom Triggers repeatable editor.
     */
    private function renderTriggerRepeater(string $inputName, string $json): void
    {
        $rows = $this->decodeRepeater($json);
        $categories = $this->consentCategoryOptions();
        $uid = 'polski-ct-' . wp_rand();

        echo '<div class="polski-repeater" data-polski-repeater="trigger" id="' . esc_attr($uid) . '">';
        echo '<input type="hidden" name="' . esc_attr($inputName) . '" value="" data-polski-repeater-store>';
        echo '<div data-polski-repeater-rows>';

        if ($rows === []) {
            $rows[] = ['event' => '', 'condition' => 'page_url', 'value' => '', 'selector' => '', 'category' => 'necessary'];
        }

        foreach ($rows as $row) {
            $this->renderTriggerRow($row, $categories);
        }

        echo '</div>';
        printf(
            '<button type="button" class="button button-small" data-polski-repeater-add>%s</button>',
            esc_html__('Add trigger', 'polski'),
        );
        echo '</div>';

        $this->printRepeaterScript($uid);
    }

    /**
     * @param array<string, mixed>  $row
     * @param array<string, string> $categories
     */
    private function renderTriggerRow(array $row, array $categories): void
    {
        $event = isset($row['event']) ? (string) $row['event'] : '';
        $condition = (isset($row['condition']) && $row['condition'] === 'click') ? 'click' : 'page_url';
        $value = isset($row['value']) ? (string) $row['value'] : '';
        $selector = isset($row['selector']) ? (string) $row['selector'] : '';
        $category = isset($row['category']) ? (string) $row['category'] : 'necessary';

        echo '<div class="polski-repeater-row" data-polski-repeater-row style="border:1px solid #dcdcde;padding:8px;margin-bottom:8px;border-radius:4px;">';

        printf(
            '<input type="text" data-f="event" placeholder="%s" value="%s" style="width:100%%;font-size:12px;margin-bottom:4px;">',
            esc_attr__('Event name (e.g. cta_click)', 'polski'),
            esc_attr($event),
        );

        echo '<div style="display:flex;gap:6px;margin-bottom:4px;">';

        echo '<select data-f="condition" style="font-size:12px;">';
        printf('<option value="page_url" %s>%s</option>', selected($condition, 'page_url', false), esc_html__('URL contains', 'polski'));
        printf('<option value="click" %s>%s</option>', selected($condition, 'click', false), esc_html__('Click on selector', 'polski'));
        echo '</select>';

        echo '<select data-f="category" style="font-size:12px;">';
        foreach ($categories as $val => $catLabel) {
            printf('<option value="%s" %s>%s</option>', esc_attr($val), selected($category, $val, false), esc_html($catLabel));
        }
        echo '</select>';

        echo '</div>';

        printf(
            '<input type="text" data-f="value" placeholder="%s" value="%s" style="width:100%%;font-size:12px;margin-bottom:4px;">',
            esc_attr__('URL fragment (for URL contains)', 'polski'),
            esc_attr($value),
        );
        printf(
            '<input type="text" data-f="selector" placeholder="%s" value="%s" style="width:100%%;font-size:12px;margin-bottom:4px;">',
            esc_attr__('CSS selector (for click)', 'polski'),
            esc_attr($selector),
        );

        printf(
            '<button type="button" class="button-link" data-polski-repeater-remove style="color:#b32d2e;font-size:12px;">%s</button>',
            esc_html__('Remove', 'polski'),
        );

        echo '</div>';
    }

    /**
     * Inline controller that clones rows, removes rows, and serialises the
     * repeater into its hidden JSON field on form submit. Scoped by container id.
     */
    private function printRepeaterScript(string $uid): void
    {
        $script = "
(function(){
    var root=document.getElementById({$this->jsString($uid)});
    if(!root||root.dataset.polskiBound){return;}
    root.dataset.polskiBound='1';
    var rows=root.querySelector('[data-polski-repeater-rows]');
    var store=root.querySelector('[data-polski-repeater-store]');
    var form=root.closest('form');
    function template(){
        var first=rows.querySelector('[data-polski-repeater-row]');
        var clone=first.cloneNode(true);
        clone.querySelectorAll('[data-f]').forEach(function(el){
            if(el.tagName==='SELECT'){el.selectedIndex=0;}else{el.value='';}
        });
        return clone;
    }
    root.addEventListener('click',function(e){
        var add=e.target.closest('[data-polski-repeater-add]');
        if(add){e.preventDefault();rows.appendChild(template());return;}
        var rm=e.target.closest('[data-polski-repeater-remove]');
        if(rm){e.preventDefault();var r=rm.closest('[data-polski-repeater-row]');
            if(rows.querySelectorAll('[data-polski-repeater-row]').length>1){r.remove();}
            else{r.querySelectorAll('[data-f]').forEach(function(el){if(el.tagName==='SELECT'){el.selectedIndex=0;}else{el.value='';}});}
        }
    });
    function serialise(){
        var out=[];
        rows.querySelectorAll('[data-polski-repeater-row]').forEach(function(row){
            var o={};
            row.querySelectorAll('[data-f]').forEach(function(el){o[el.getAttribute('data-f')]=el.value;});
            var empty=Object.keys(o).every(function(k){return String(o[k]).trim()==='';});
            if(!empty){out.push(o);}
        });
        store.value=JSON.stringify(out);
    }
    if(form){form.addEventListener('submit',serialise);}
})();
";

        wp_print_inline_script_tag($script);
    }

    /**
     * JSON-encode a string for safe inlining inside a script (quotes included).
     */
    private function jsString(string $value): string
    {
        return (string) wp_json_encode($value);
    }

    /**
     * AJAX: persist a single module enabled state (toggle). No separate Save button.
     */
    public function ajaxToggleModule(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }

        check_ajax_referer('polski_modules', 'nonce');

        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $moduleId = isset($_POST['module_id']) ? sanitize_key((string) wp_unslash($_POST['module_id'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $enabled = isset($_POST['enabled']) && (string) $_POST['enabled'] === '1';

        if ($moduleId === '') {
            wp_send_json_error(['message' => 'invalid'], 400);
        }

        $modules = $this->getModules();
        $validIds = array_column($modules, 'id');
        if (! in_array($moduleId, $validIds, true)) {
            wp_send_json_error(['message' => 'invalid'], 400);
        }

        $saved = get_option(self::OPTION, []);
        $saved = is_array($saved) ? $saved : [];
        $saved[$moduleId] = $enabled;
        update_option(self::OPTION, $saved);

        CacheHelper::flush();
        // Modules add and remove taxonomies and endpoints. This request booted
        // with the old state, so drop the rules and let the next request
        // rebuild them instead of flushing a stale set.
        delete_option('rewrite_rules');

        wp_send_json_success(['enabled' => $enabled]);
    }

    /**
     * Enable a set of modules at once (non-destructive: never disables anything).
     * Unknown ids and already-enabled modules are skipped. Used by the setup
     * wizard to apply a scenario. Returns how many modules were newly enabled.
     *
     * @param list<string> $ids
     */
    public function enableModules(array $ids): int
    {
        $valid = array_column($this->getModules(), 'id');
        $saved = get_option(self::OPTION, []);
        $saved = is_array($saved) ? $saved : [];

        $count = 0;
        foreach ($ids as $id) {
            // Skip unknown ids and anything already effectively enabled (saved
            // true OR enabled-by-default), so the count matches what the wizard
            // shows via isModuleEnabled() and stays idempotent.
            if (! in_array($id, $valid, true) || self::isModuleEnabled($id)) {
                continue;
            }
            $saved[$id] = true;
            $count++;
        }

        if ($count > 0) {
            update_option(self::OPTION, $saved);
            CacheHelper::flush();
            delete_option('rewrite_rules');
        }

        return $count;
    }

    /**
     * Handle per-module settings form submission (Save button on that module card only).
     */
    public function handleSaveModuleSettings(): void
    {
        if (! current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'polski'));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $moduleId = isset($_POST['module_id']) ? sanitize_key((string) wp_unslash($_POST['module_id'])) : '';

        if ($moduleId === '') {
            wp_die(esc_html__('Invalid request.', 'polski'));
        }

        check_admin_referer('polski_save_module_' . $moduleId, '_polski_module_nonce_' . $moduleId);

        $modules = $this->getModules();
        $module = null;

        foreach ($modules as $m) {
            if ($m['id'] === $moduleId) {
                $module = $m;
                break;
            }
        }

        if ($module === null || empty($module['settings'])) {
            wp_die(esc_html__('Invalid request.', 'polski'));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $settingsData = isset($_POST['polski_setting']) ? wp_unslash($_POST['polski_setting']) : [];
        $settingsData = is_array($settingsData) ? $settingsData : [];

        // Group fields by option name; only keys defined for this module.
        $byOption = [];

        foreach ($module['settings'] as $field) {
            if (! is_array($field) || empty($field['key'])) {
                continue;
            }

            [$optName, $fKey] = explode('|', (string) $field['key'], 2) + ['', ''];

            if ($optName === '' || $fKey === '') {
                continue;
            }

            $byOption[$optName][] = ['field' => $field, 'fieldKey' => $fKey];
        }

        foreach ($byOption as $optionName => $items) {
            $existing = get_option($optionName, []);
            $existing = is_array($existing) ? $existing : [];

            foreach ($items as $item) {
                $field = $item['field'];
                $fKey = $item['fieldKey'];

                if (in_array($field['type'] ?? '', ['code', 'integration_repeater'], true) && ! current_user_can('unfiltered_html')) {
                    // The field is read-only for this user; keep the stored code.
                    continue;
                }
                if (isset($settingsData[$optionName][$fKey])) {
                    $existing[$fKey] = $this->sanitizeFieldValue($settingsData[$optionName][$fKey], $field);
                } elseif (($field['type'] ?? '') === 'checkbox') {
                    $existing[$fKey] = false;
                } elseif (($field['type'] ?? '') === 'attribute_multicheck') {
                    // Every box unticked submits nothing at all, same as a checkbox.
                    $existing[$fKey] = [];
                }
            }

            update_option($optionName, $existing);
        }

        // The settings card carries the module's on/off switch too.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
        if (isset($_POST['module_enabled_present'])) {
            $states = get_option(self::OPTION, []);
            $states = is_array($states) ? $states : [];
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
            $enabled = ! empty($_POST['module_enabled']);
            if (self::isModuleEnabled($moduleId) !== $enabled) {
                $states[$moduleId] = $enabled;
                update_option(self::OPTION, $states);
                // Same as the toggle on the modules table: modules add taxonomies and endpoints.
                delete_option('rewrite_rules');
            }
        }

        CacheHelper::flush();

        // The same form is rendered on the modules table and on the per-bucket
        // Settings tab; `group_slug` tells us which one, so the merchant lands
        // back on the screen they saved from instead of the modules list.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $groupSlug = isset($_POST['group_slug']) ? sanitize_key((string) wp_unslash($_POST['group_slug'])) : '';

        $redirect = $groupSlug !== ''
            ? admin_url('admin.php?page=polski-settings&bucket=' . $groupSlug . '&saved=1&module=' . $moduleId) . '#polski-module-' . $moduleId
            : admin_url('admin.php?page=polski&tab=modules&modules_saved=1');

        wp_safe_redirect($redirect);
        exit;
    }

    /**
     * Default on/off state per module id, used whenever nothing is saved yet.
     *
     * @return array<string, bool>
     */
    public static function getDefaultModuleStates(): array
    {
        if (self::$baseModuleDefaults === null) {
            self::$baseModuleDefaults = self::baseModuleDefaults();
        }

        // isModuleEnabled() lands here on every unsaved id, hundreds of times a
        // page. has_filter() is an isset() on the global hook map, so the whole
        // filter path costs nothing on a store with no add-on hooked in.
        if (! has_filter('polski/module_defaults')) {
            return self::$baseModuleDefaults;
        }

        /**
         * Filters the default on/off state of every module.
         *
         * An add-on returns the map with its own ids added, as
         * `'<module_id>' => bool`. Return false for anything that changes what
         * a shopper sees: a module that alters the storefront must be switched
         * on by the merchant, never by an update. Ids missing from the map are
         * treated as off.
         *
         * @param array<string, bool> $defaults Default state per module id.
         */
        $filtered = apply_filters('polski/module_defaults', self::$baseModuleDefaults);

        if (! is_array($filtered)) {
            return self::$baseModuleDefaults;
        }

        $out = [];
        foreach ($filtered as $id => $state) {
            if (is_string($id) && $id !== '') {
                $out[$id] = (bool) $state;
            }
        }

        return $out;
    }

    /**
     * @return array<string, bool>
     */
    private static function baseModuleDefaults(): array
    {
        return [
            'unit_price' => true,
            'omnibus' => true,
            'tax_display' => true,
            'oss_observer' => false,
            'delivery_time' => true,
            'shipping_notice' => true,
            'checkout_button' => true,
            'legal_checkboxes' => true,
            'consent_logging' => true,
            'consent_manager' => false,
            'legal_pages' => true,
            'withdrawal' => true,
            'dispute_resolution' => false,
            'email_attachments' => true,
            'manufacturer' => true,
            'food_module' => false,
            'consumer_information' => false,
            'power_supply' => false,
            'energy_label' => false,
            'double_opt_in' => false,
            'ajax_search' => false,
            'brands' => false,
            'ajax_filters' => false,
            'wishlist' => false,
            'compare' => false,
            'quick_view' => false,
            'badge_management' => false,
            'tab_manager' => false,
            'featured_video' => false,
            'gallery_zoom' => false,
            'product_slider_carousel' => false,
            'waitlist' => false,
            'infinite_scroll' => false,
            'popup' => false,
            'schema_org' => true,
            'local_business' => false,
            'delivery_estimate' => false,
            'gpsr' => true,
            'verified_review' => false,
            'green_claims' => false,
            'dsa_toolkit' => false,
            'ksef_ready' => false,
            'security_incidents' => true,
            'store_health' => false,
            'site_audit' => true,
            'plugin_data' => true,
            'cra_readiness' => false,
            'dpa_tracker' => false,
            'nip_lookup' => false,
            'inpost_shipping' => false,
            'invoices' => false,
            'minimum_order' => false,
            'review_requests' => false,
            'from_price' => true,
            'auto_restore_stock' => false,
            'ajax_add_to_cart' => false,
            'datalayer' => false,
            'tracking_tags' => false,
            'safe_fonts' => false,
            'custom_integrations' => false,
            'custom_triggers' => false,
            'stock_export' => false,
            'expert_reviews' => false,
            'social_login' => false,
            'product_authors' => false,
            'order_export' => false,
            'faq' => false,
            'social_proof' => false,
            'product_qa' => false,
            'trust_badges' => false,
            'live_cart' => false,
            'price_history_chart' => false,
            'custom_checkout_fields' => false,
            // Extended commerce modules.
            'fulfillment' => false,
            'delivery_date' => false,
            'abandoned_carts' => false,
            'gift_cards' => false,
            'subscriptions' => false,
            'affiliates' => false,
            'pre_order' => false,
            'product_bundles' => false,
            'product_add_ons' => false,
            'frequently_bought_together' => false,
            'catalog_mode' => false,
            'ai_descriptions' => false,
            'inventory_forecast' => false,
            'customer_insights' => false,
            'tax_rules' => false,
            'page_compliance' => true,
            'sbom' => false,
            'business_info' => false,
            'bdo' => false,
            'complaint_template' => false,
            'copyright_notice' => false,
            'rodo_training_docs' => false,
        ];
    }

    /**
     * Check if a module is enabled.
     */
    public static function isModuleEnabled(string $moduleId): bool
    {
        $saved = get_option(self::OPTION, []);

        if (! is_array($saved) || ! isset($saved[$moduleId])) {
            $defaults = self::getDefaultModuleStates();

            return $defaults[$moduleId] ?? false;
        }

        return (bool) $saved[$moduleId];
    }

    /**
     * Enqueue CSS and JS for toggle switches on the Polski Modules screen.
     */
    /**
     * MoSCoW-prioritised bucket keys in display order.
     *
     * @return list<string>
     */
    private function getGroupOrder(): array
    {
        return [
            'legal',
            'tax_pricing',
            'checkout_orders',
            'content_trust',
            'advanced_tools',
        ];
    }

    /**
     * Localised label for a bucket key.
     */
    private function getGroupLabel(string $bucketKey): string
    {
        switch ($bucketKey) {
            case 'legal':
                return __('Legal & Compliance', 'polski');
            case 'tax_pricing':
                return __('Tax & Pricing', 'polski');
            case 'checkout_orders':
                return __('Checkout & Orders', 'polski');
            case 'content_trust':
                return __('Content & Trust', 'polski');
            case 'advanced_tools':
                return __('Advanced & Tools', 'polski');
            default:
                return __('Other', 'polski');
        }
    }

    /**
     * Translate a module's (English, locale-stable) group label for display as a
     * sub-group header. Kept as explicit __() calls so the strings stay in the POT
     * even though the module definitions store the stable English key.
     */
    private function getGroupDisplayLabel(string $group): string
    {
        switch ($group) {
            case 'Prices and Display':
                return __('Prices and Display', 'polski');
            case 'Prices and Omnibus':
                return __('Prices and Omnibus', 'polski');
            case 'Checkout and Orders':
                return __('Checkout and Orders', 'polski');
            case 'Checkout':
                return __('Checkout', 'polski');
            case 'Email':
                return __('Email', 'polski');
            case 'Stock & Cart':
                return __('Stock & Cart', 'polski');
            case 'Merchandising':
                return __('Merchandising', 'polski');
            case 'Storefront':
                return __('Storefront', 'polski');
            case 'Product Information':
                return __('Product Information', 'polski');
            case 'Customer Account':
                return __('Customer Account', 'polski');
            case 'Sales and B2B':
                return __('Sales and B2B', 'polski');
            case 'Consumer Rights':
            case 'Consumer rights':
                return __('Consumer Rights', 'polski');
            case 'Legal & Compliance':
                return __('Legal & Compliance', 'polski');
            case 'Tools':
                return __('Tools', 'polski');
            case 'Analytics':
                return __('Analytics', 'polski');
            case 'SEO & Optimization':
                return __('SEO & Optimization', 'polski');
            case 'Integrations':
                return __('Integrations', 'polski');
            case 'Advanced & Tools':
                return __('Advanced & Tools', 'polski');
            default:
                return $group;
        }
    }

    /**
     * Map legacy group labels (various casings, multiple synonyms) to one of the MoSCoW buckets.
     */
    private function remapGroup(string $originalLabel): string
    {
        $normalised = strtolower(trim($originalLabel));

        $map = [
            // Legal & Compliance.
            'consumer rights'        => 'legal',
            'legal'                  => 'legal',
            'legal & compliance'     => 'legal',
            'compliance'             => 'legal',
            // Tax & Pricing.
            'prices and display'     => 'tax_pricing',
            'prices and omnibus'     => 'tax_pricing',
            'tax & pricing'          => 'tax_pricing',
            'pricing'                => 'tax_pricing',
            // Checkout & Orders.
            'checkout'               => 'checkout_orders',
            'checkout and orders'    => 'checkout_orders',
            'checkout & orders'      => 'checkout_orders',
            'email'                  => 'checkout_orders',
            'emails'                 => 'checkout_orders',
            'stock & cart'           => 'checkout_orders',
            'stock and cart'         => 'checkout_orders',
            // Content & Trust.
            'product information'    => 'content_trust',
            'storefront'             => 'content_trust',
            'merchandising'          => 'content_trust',
            'sales and b2b'          => 'content_trust',
            'sales & b2b'            => 'content_trust',
            'customer account'      => 'content_trust',
            'content & trust'        => 'content_trust',
            // Advanced & Tools.
            'analytics'              => 'advanced_tools',
            'seo & optimization'     => 'advanced_tools',
            'seo and optimization'   => 'advanced_tools',
            'integrations'           => 'advanced_tools',
            'tools'                  => 'advanced_tools',
            'advanced'               => 'advanced_tools',
            'advanced & tools'       => 'advanced_tools',
        ];

        return $map[$normalised] ?? 'advanced_tools';
    }

    private function renderToggleStyles(): void
    {
        wp_enqueue_style(
            'polski-admin-modules',
            plugins_url('assets/css/admin-modules.css', \Polski\PLUGIN_FILE),
            ['polski-brand'],
            \Polski\VERSION,
        );

        wp_enqueue_script(
            'polski-admin-modules',
            plugins_url('assets/js/admin-modules.js', \Polski\PLUGIN_FILE),
            [],
            \Polski\VERSION,
            true,
        );

        wp_localize_script('polski-admin-modules', 'polskiModules', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('polski_modules'),
            'errorGeneric' => __('Could not save module state. Please try again.', 'polski'),
        ]);
    }

    /**
     * Get HTML showing Omnibus plugin integration status.
     */
    /**
     * Red warning under the Omnibus period when the stored value is below 30
     * days. OmnibusService accepts any value of at least 1, so the screen has
     * to say when that falls short of art. 6a(2).
     */
    private function getOmnibusDaysWarning(): string
    {
        $settings = get_option('polski_omnibus', []);
        $days = is_array($settings) ? (int) ($settings['days'] ?? 30) : 30;

        if ($days < 1 || $days >= 30) {
            return '';
        }

        return '<p style="color:#b32d2e;margin:0;">' . esc_html(sprintf(
            /* translators: %d: configured number of days */
            __('The period is %d days. Art. 6a(2) Directive 98/6/EC requires a window of at least 30 days. Keep a shorter one only where national law allows it.', 'polski'),
            $days,
        )) . '</p>';
    }

    private function getOmnibusIntegrationStatus(): string
    {
        $generalSettings = get_option('polski_general', []);
        $generalSettings = is_array($generalSettings) ? $generalSettings : [];

        if (! function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = [
            ['file' => 'wc-price-history/wc-price-history.php', 'name' => __('Compatible Omnibus Extension A', 'polski')],
            ['file' => 'omnibus/omnibus.php', 'name' => __('Compatible Omnibus Extension B', 'polski')],
        ];

        $html = '<div style="font-size:12px;">';

        $anyActive = false;

        foreach ($plugins as $plugin) {
            $active = is_plugin_active($plugin['file']);
            $icon = $active ? '<span style="color:#46b450;">&#10003;</span>' : '<span style="color:#999;">, </span>';
            $status = $active
                ? (string) ($generalSettings['admin_omnibus_plugin_detected_text'] ?? __('detected, data synchronized', 'polski'))
                : (string) ($generalSettings['admin_omnibus_plugin_missing_text'] ?? __('not installed', 'polski'));

            if ($active) {
                $anyActive = true;
            }

            $html .= sprintf(
                '<div style="margin-bottom:4px;">%s %s - <em>%s</em></div>',
                $icon,
                esc_html($plugin['name']),
                esc_html($status),
            );
        }

        if (! $anyActive) {
            $html .= '<div style="margin-top:6px;color:#666;">' . esc_html((string) ($generalSettings['admin_omnibus_no_external_text'] ?? __('No external Omnibus plugin is installed. Polski uses the built-in price tracking system.', 'polski'))) . '</div>';
        } else {
            $html .= '<div style="margin-top:6px;color:#46b450;">' . esc_html((string) ($generalSettings['admin_omnibus_external_active_text'] ?? __('External plugin detected. Polski uses its data instead of the built-in system.', 'polski'))) . '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Live-status panel shown inside the OSS observer module settings row.
     *
     * Mirrors the Germanized "OSS plugin is missing" note pattern: when the
     * external plugin is inactive we render an install CTA; when active we
     * confirm detection + link to the OSS settings tab.
     */
    private function getOssStatusHtml(): string
    {
        $service = $this->getOssObserverService();

        if ($service === null) {
            return '<div style="font-size:12px;color:#666;">' . esc_html__('OSS observer service is unavailable.', 'polski') . '</div>';
        }

        $html = '<div style="font-size:13px;line-height:1.6;">';

        if ($service->needsInstall()) {
            $html .= '<p style="margin:0 0 10px;color:#1d2327;">';
            $html .= esc_html__('The One Stop Shop plugin is not installed. Install it to start observing the €10,000 intra-EU B2C threshold automatically.', 'polski');
            $html .= '</p>';

            if (current_user_can('install_plugins')) {
                $html .= '<p style="margin:0;">';
                $html .= '<a href="' . esc_url($service->getInstallUrl()) . '" class="button button-primary button-small">';
                $html .= esc_html__('Install One Stop Shop', 'polski');
                $html .= '</a>';
                $html .= '</p>';
            } else {
                $html .= '<p style="margin:0;color:#d63638;">';
                $html .= esc_html__('You need the install_plugins capability to install it from here.', 'polski');
                $html .= '</p>';
            }
        } else {
            $ossActive = $service->isOssEnabled();
            $autoObserver = $service->isAutoObserverEnabled();

            $html .= '<p style="margin:0 0 6px;color:#2271b1;">';
            $html .= '<span class="dashicons dashicons-yes-alt" style="color:#46b450;vertical-align:text-bottom;"></span> ';
            $html .= esc_html__('One Stop Shop plugin detected.', 'polski');
            $html .= '</p>';

            $html .= '<p style="margin:0 0 4px;">';
            $html .= '<strong>' . esc_html__('OSS procedure', 'polski') . ':</strong> ';
            $html .= $ossActive
                ? '<em>' . esc_html__('enabled', 'polski') . '</em>'
                : '<em style="color:#646970;">' . esc_html__('disabled', 'polski') . '</em>';
            $html .= '</p>';

            $html .= '<p style="margin:0 0 10px;">';
            $html .= '<strong>' . esc_html__('Auto observer', 'polski') . ':</strong> ';
            $html .= $autoObserver
                ? '<em>' . esc_html__('watching threshold', 'polski') . '</em>'
                : '<em style="color:#646970;">' . esc_html__('off', 'polski') . '</em>';
            $html .= '</p>';

            $html .= '<p style="margin:0;">';
            $html .= '<a href="' . esc_url($service->getSettingsUrl()) . '" class="button button-small">';
            $html .= esc_html__('Open OSS settings', 'polski');
            $html .= '</a>';
            $html .= '</p>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Resolve OssObserverService from the plugin container.
     */
    private function getOssObserverService(): ?\Polski\Service\OssObserverService
    {
        if (! class_exists(\Polski\Plugin::class) || ! class_exists(\Polski\Service\OssObserverService::class)) {
            return null;
        }

        try {
            $plugin = \Polski\Plugin::instance();
            $container = $plugin->container();
            if ($container->has(\Polski\Service\OssObserverService::class)) {
                /** @var \Polski\Service\OssObserverService $service */
                $service = $container->get(\Polski\Service\OssObserverService::class);
                return $service;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * @param mixed                     $value
     * @param array<string, mixed>|null $field
     * @return mixed
     */
    private function sanitizeFieldValue(mixed $value, ?array $field): mixed
    {
        $type = $field['type'] ?? 'text';

        return match ($type) {
            'checkbox' => (bool) $value,
            'number' => is_numeric($value) ? $value + 0 : 0,
            'page_select' => absint($value),
            'textarea' => sanitize_textarea_field((string) $value),
            // Script code: kept as typed, only for users allowed to post unfiltered HTML (admins on single sites).
            'code' => trim(str_replace("\0", '', (string) $value)),
            'email' => sanitize_email((string) $value),
            'integration_repeater' => $this->sanitizeIntegrationRepeater((string) $value),
            'trigger_repeater' => $this->sanitizeTriggerRepeater((string) $value),
            'attribute_multicheck' => $this->sanitizeAttributeTaxonomies($value),
            'select', 'delivery_time_select', 'text' => sanitize_text_field((string) $value),
            default => is_string($value) ? sanitize_text_field($value) : $value,
        };
    }

    /**
     * Keep only slugs that are real global attribute taxonomies, so a tampered
     * or stale POST cannot push an arbitrary taxonomy into a search query.
     *
     * @return list<string>
     */
    private function sanitizeAttributeTaxonomies(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $allowed = [];
        foreach (wc_get_attribute_taxonomies() as $taxonomy) {
            $allowed[] = wc_attribute_taxonomy_name($taxonomy->attribute_name);
        }

        $clean = [];
        foreach ($value as $slug) {
            $slug = sanitize_key((string) $slug);
            if (in_array($slug, $allowed, true) && ! in_array($slug, $clean, true)) {
                $clean[] = $slug;
            }
        }

        return $clean;
    }

    /**
     * Sanitise the Custom Integrations repeater JSON. Each row keeps a plain-text
     * label, a constrained placement and consent category, and merchant code.
     *
     * The code is stored verbatim (it is the snippet the merchant chose to run on
     * their own site, saved behind a capability + nonce check) but normalised
     * with wp_check_invalid_utf8 to drop invalid byte sequences. It is never
     * executed in PHP; on the front end it is emitted as a consent-gated
     * text/plain placeholder.
     */
    private function sanitizeIntegrationRepeater(string $json): string
    {
        $rows = $this->decodeRepeater($json);
        $clean = [];

        $validCategories = ['necessary', 'analytics', 'marketing', 'preferences'];

        foreach ($rows as $row) {
            $code = isset($row['code']) ? wp_check_invalid_utf8((string) $row['code']) : '';

            if (trim($code) === '') {
                continue;
            }

            $placement = (isset($row['placement']) && $row['placement'] === 'footer') ? 'footer' : 'head';
            $category = isset($row['category']) ? (string) $row['category'] : 'necessary';

            if (! in_array($category, $validCategories, true)) {
                $category = 'necessary';
            }

            $clean[] = [
                'label' => isset($row['label']) ? sanitize_text_field((string) $row['label']) : '',
                'placement' => $placement,
                'category' => $category,
                'code' => $code,
            ];
        }

        return $clean === [] ? '' : (string) wp_json_encode($clean);
    }

    /**
     * Sanitise the Custom Triggers repeater JSON. Event names, URL fragments and
     * CSS selectors are stored as plain text; condition and category are
     * constrained to known values.
     */
    private function sanitizeTriggerRepeater(string $json): string
    {
        $rows = $this->decodeRepeater($json);
        $clean = [];

        $validCategories = ['necessary', 'analytics', 'marketing', 'preferences'];

        foreach ($rows as $row) {
            $event = isset($row['event']) ? sanitize_text_field((string) $row['event']) : '';

            if (trim($event) === '') {
                continue;
            }

            $condition = (isset($row['condition']) && $row['condition'] === 'click') ? 'click' : 'page_url';
            $category = isset($row['category']) ? (string) $row['category'] : 'necessary';

            if (! in_array($category, $validCategories, true)) {
                $category = 'necessary';
            }

            $clean[] = [
                'event' => $event,
                'condition' => $condition,
                'value' => isset($row['value']) ? sanitize_text_field((string) $row['value']) : '',
                'selector' => isset($row['selector']) ? sanitize_text_field((string) $row['selector']) : '',
                'category' => $category,
            ];
        }

        return $clean === [] ? '' : (string) wp_json_encode($clean);
    }
}
