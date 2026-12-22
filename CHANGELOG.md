# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.6.12] - 2026-12-22

### Fixed
- Verify a rejected gift removal (HTTP 400) against the customer's store-specific Loyalty Engage cart. Resolve the event only when a consistent cart confirms the SKU is absent.
- Recheck previous HTTP 400 removals when the customer retries the same gift in the same cart. No manual SQL reset or repeated DELETE is needed when the gift is already gone.
- Keep pending and failed removals distinct and guard manual retries against concurrent recovery.

## [2.6.11] - 2026-12-16

### Changed
- Allow PHP 8.5 for compatible Magento versions, including Magento 2.4.9.

### Fixed
- Preserve numeric refund quantities for Magento's strict invoice credit memo validation on PHP 8.5.
- Route legacy root-relative cart and coupon POSTs to the referring store view when its path is unambiguous and on the same origin and website (#5).
- Avoid deprecated null array keys when checking redemption markers for items without order or quote item IDs.

## [2.6.10] - 2026-11-20

### Added
- Accept optional `le_contact_id` on the customer update API and store it per customer and store view. It is not a customer EAV attribute and is not used for membership checks or CSV exports.
- Add an optional, store-specific invitation link in My Account. It appears only for the signed-in customer with a contact ID in that store and a configured HTTPS destination.

### Changed
- Give account enrollment, invitations and wallet panels a responsive layout while retaining the active storefront theme's typography and native button/input styles.

### Fixed
- Resolve wallet checkout and application against Magento's current-store session cart. An unreserved selection does not carry over when switching store views.

### Verification
- Magento DI compilation, 233 PHP tests, 30 JavaScript tests, 15 customer REST checks, 292 admin configuration checks, and 54 wallet payment checks per store passed.
- Luma and Hyva browser tests covered invitation visibility and clipboard output, independent store balances, and applying/removing wallet credit after switching stores with the same cart.
- Additional regressions covered enrollment, CSV export, wallet recovery and concurrency, and 39 wallet coin checks per store with a fake Loyalty Engage transport.

## [2.6.9] - 2026-11-19

### Added
- Add a permissioned, store-view CSV download from Customers with opt-in status, enrollment source and available/reserved EUR wallet amounts.
- Allow real loyalty opt-in at storefront registration, in My Account, and through a permissioned store-specific action on the Magento customer record.

### Changed
- Place checkout enrollment with the final checkout options and save the current checkbox value during submission without a separate preference button or page reload.

### Verification
- 229 PHP unit tests and 28 JavaScript tests passed. Native Magento runtime/pricing: 59 passed, two legacy-column cases skipped.
- Repeated browser orders verified checked opt-in on Luma and unchecked opt-in on Hyva in the database. Both store CSV downloads were checked against the stored enrollment and wallet data.

## [2.6.8] - 2026-11-18

### Fixed
- Normalize an unset application area code when capturing an order source, including Magento integration-test states.
- Persist the wallet totals preview explicitly after applying/removing credit. Magento may skip the quote save event when the grand total is unchanged, which previously hid the wallet deduction row in Luma despite a correct payable total.
- Allow Magento's account authentication plugin to return null after redirecting a guest. The generated loyalty account interceptor previously threw a TypeError after logout instead of opening the login page.
- Mark the seven internal loyalty customer attributes as invisible on fresh installations and repair existing metadata with a bounded, transactional data patch. Remove non-admin form assignments without deleting attribute definitions or customer values.
- Exclude these attributes from frontend customer form metadata, including cached form metadata. Do not filter address metadata or repository custom-attribute metadata; REST, adminhtml and GraphQL do not register this frontend plugin.
- Generic EAV inputs in customer administration are also hidden. The module's read-only account/Page Builder display and store-scoped synchronization do not depend on EAV visibility.
- No schema changes, sales-table scans, deployment configuration writes or per-order database work are introduced.

### Deployment
- See the checkout attribute containment section in PRODUCTION_READINESS.md for the no-update workaround, known UI impact and merchant-specific staging acceptance.

### Verification
- Upgrade, DI compilation, 222 PHP unit tests (78,410 assertions) and 19 rollback-only native checks passed on Magento 2.4.8 / PHP 8.3.36. Native checks cover populated legacy/store balances, repeat repair and Hyva shipping/billing field mappings.
- Extended local regression: 25 JavaScript tests; 59 native runtime/pricing tests passed with two legacy-column cases skipped; 285 admin configuration checks; wallet payment/invoice/refund checks passed in both stores. See Test/Reports/2.6.8-acceptance-2026-11-18.md for exact coverage and limits.
- Admin/browser acceptance covered configurable enrollment labels, selection persistence on Luma/Hyva, member/non-member wallet visibility, zero-balance membership, store overrides, informational/disabled modes, wallet application/removal and Page Builder personalization rendering. The wallet deduction row was verified in both checkouts after the fix.
- Four full browser orders passed on Luma and Hyva Theme 1.5.3 / Hyva Checkout 1.3.15, covering guests, members, new addresses and separate billing. No internal loyalty inputs appeared; read-only account balances and store isolation remained intact.
- Fixed the guest account redirect discovered during acceptance, recompiled, retested guest redirects and authenticated account pages on both themes, and completed the Hyva guest order after that fix.
- Tests used offline check/money-order payment and fictional profiles. No new outbox events or redemption mutations were created. Online PSP callbacks, email delivery, other Hyva versions and production-volume performance are not certified by this run.

## [2.6.7] - 2026-11-11

### Added
- Store-scoped checkout enrollment for Luma and Hyva Checkout, disabled by default. Merchants can configure the checkbox label and choose informational or real opt-in mode.
- Persist explicit checkout choices in a module-owned quote table. Real opt-in queues LoyaltyEngageOptIn when the order is placed, deduplicated by store and customer identifier; Purchase delivery waits for a queued opt-in to succeed.
- Recognize existing members from populated, store-scoped Loyalty Engage fields, including zero balances. In real opt-in mode, hide wallet balances/navigation and prevent wallet use until membership is known or opt-in delivery is confirmed. Wallet accrual continues unchanged.
- See CHECKOUT_ENROLLMENT.md for setup, event timing and deployment requirements.

### Fixed
- Support both account wallet and navigation block rendering in the enrollment access plugin; prevent a storefront TypeError discovered during browser acceptance.

### Verification
- 209 PHP unit tests (78,304 assertions), 10 rollback-only native Magento enrollment checks with fake API transport, and Magento dependency injection compilation passed.
- Chrome acceptance on Luma and Hyva Checkout: checkbox selection/deselection persisted, configurable label displayed, empty-field wallet hiding, zero-point membership recognition, store isolation, account balances, EUR 5 wallet application/removal, informational mode and disabled mode passed.
- Test settings and customer metadata restored. No real coins spent or live opt-in API event sent during this browser acceptance; no new order was placed in that browser run.

## [2.6.6] - 2026-11-11

### Added
- Opt-in store-scoped coin-backed wallet payments using EUR 1, 5, 10 and 50 Loyalty Engage discount product SKUs. Whole-euro selection, durable purchase intents, reuse after failed payment, distinct redemption outbox events and prevention of duplicate coupon use.
- Confirmed purchases back existing wallet euros without minting a second balance. Unknown external outcomes are not blindly retried. Ordinary cash checkout remains available. New-order returns forfeit spent wallet credit and coins.
- Opt-in EUR wallet accrual, disabled by default: configurable name and tier percentages, store/customer isolation, historical order policy, net-merchandise basis and optional merchandise tax.
- Integer-cent policy, module-owned order snapshots, indexed balances and append-only idempotent ledger; no new sales-table columns or deployment configuration writes.
- Credit at status complete, partial-return and cancellation corrections, including partially canceled quantities and refunds before vesting. No retrospective rewards for existing orders.
- Private account overview and configurable cart/checkout wallet payment with atomic holds, native mixed/zero-cash placement, partial invoice allocation, cash/wallet refund splitting and unused-tender cancellation release.
- Native document API, sales totals/email/PDF integration, stale-document validation, wallet-only distributed locks and bounded hold recovery. No global payment/refund/lock/consumer settings are written.
- Earning, spending and coin coupling are separately disabled by default. Real PSP/custom checkout staging acceptance is required before production activation. Optional voucher top-ups are not implemented. See WALLET_2.6.6.md.

### Fixed
- Preserve collected wallet tender when an empty billing address follows shipping totals; refresh wallet presentation after shipping changes, including zero-total quotes.
- Do not queue a wallet-update success message that Luma could defer until after order placement. Error messages remain unchanged.
- Exclude wallet voucher purchases from physical-cart mutation recovery and avoid order-item loading for ordinary orders without wallet tender.

### Verification
- 202 PHP unit tests (78,270 assertions), 25 JavaScript tests and Magento dependency injection compilation passed.
- Native payment/invoice/refund/cancellation: 54 checks per store; coin funding: 39 checks per store using fake transport. Accrual, recovery and concurrent reservations passed.
- Complete Luma and Hyva Checkout browser rerun after totals fixes: full and partial wallet orders, shipping updates, payment-method changes, account balances and login/logout passed. Final message-only change verified with controller regression tests.
- Live test-tenant acceptance covered one EUR 10 and three EUR 10 voucher purchases. Real PSP callbacks, all voucher denominations and production-volume load were not certified.

## [2.6.5] - 2026-11-05

### Added
- Opt-in, store-scoped frontend personalizations using the official le-cloud.app loader. Supports validated tenant snippets, automatic page scopes, and manual CMS/Page Builder widget placement.
- Session-only private customer context, currency-aware product/cart values, storefront update bridges, and optional non-PII diagnostics.
- Responsive admin rule editor with contained horizontal scrolling and readable configuration fields.

### Verification
- 163 PHP unit tests and 25 frontend JavaScript tests pass locally.
- Real Luma homepage rendering of Public ID test-1 verified after allowing the demo domain in Loyalty Engage.
- Real Magento 2.4.8 / PHP 8.3.36 checks on Luma and Hyva Theme 1.5.3 with Hyva Checkout 1.3.15: compilation, schema status, session-only identity, login/logout, public CMS HTML isolation, manual widget rendering, cart quantity increases/decreases and checkout target rendering. Hyva checkout shipping/payment updates and navigation to the payment step were exercised in Chrome without placing an order.

### Fixed
- Recognize Hyva Checkout's native action as checkout scope and refresh private context after Magewire message processing.

## [2.6.4] - 2026-10-19

### Added
- Add a store-scoped Purchase/Return product-price tax-basis selector, defaulting to the existing exclusive-tax behavior. Inclusive mode uses historical unit prices in order currency, with an original-order fallback for creditmemos. Existing queued events and discount handling remain unchanged.

- Add an opt-in, store-scoped Purchase export filter for actually applied quantity-tier discounts. Capture the decision during quote-to-order conversion in existing product options, reuse it for partial returns, and preserve eligible lines in mixed orders. No sales-table schema changes or retrospective repricing.
- Detect configurable children through their in-memory parent during the first order save, preventing a filtered parent from leaking its child into Purchase events.

### Fixed
- Recheck store-scoped minimum spend after quote totals and before order submission, including quantity-only reductions; persist reward removals once without recursive totals checks.
- Retire only exactly matched, applied reservation cycles whose removal was confirmed sent. Uncertain attempts and competing carts remain protected; remote purchases are never blindly retried.
- Index mutation recovery/conflict queries on the module-owned table, bound recovery batches/time, and avoid forcing carrier rate collection when loyalty eligibility is unchanged.
- Remove all deployment-configuration writes from ConfigureCronConsumers and its invocation/dependency in UpgradeEventDelivery. The historical patch remains a no-op for upgrade compatibility.
- Document merchant-owned cron scheduling and legacy DB consumer management. Existing env.php settings are left untouched, including changes made by previous releases.

### Verification
- 198 automated tests passed. Live demo acceptance covered browser checkout in both stores, Purchase/partial Returns, native tier exclusion with a coupon, physical/coupon redemption, quantity-only minimum enforcement, removal/expiry, review, store-scoped updates and lost-response recovery without another POST. See LIVE_ACCEPTANCE_2026-10-19.md for scope and known limitations.

## [2.6.3] - 2026-10-05

### Fixed
- Preserve available legacy flags on first order-state writes; concurrent upserts update only intended fields.
- Keep captured order source separate from legacy columns so stale values cannot overwrite the current source.
- Persist redemption markers on the item-save event, including the first order save.
- Resolve legacy redemption items consistently in claims and automatic exports.

### Performance
- Ordinary order saves no longer load all items to persist loyalty data.
- Resolve item markers with at most two batched queries per order.
- Skip free-product delivery-state lookups on unchanged or ineligible statuses.

## [2.6.2] - 2026-10-05

### Changed
- Loyalty order, order-item and creditmemo delivery state is stored in dedicated `loyaltyshop_*_data` tables with foreign keys and unique identifiers; Magento sales tables are no longer extended or updated by the module.
- Existing installations read legacy columns lazily per entity during the transition, avoiding a full-table migration during deployment. New orders persist only loyalty-owned state in the dedicated tables.
- Removed the loyalty order-grid schema extension and its global join so standard order/grid queries remain untouched.

## [2.6.1] - 2026-09-29

### Fixed
- Documented Loyalty Engage HTTP 400 rejection reasons now return a readable customer message and a specific error type instead of a generic 502. Rejected redemptions remain visible in the journal and allow a later customer retry; timeouts, unknown responses and server failures remain protected against duplicate spends. Existing uncertain records are not automatically unlocked.
- Uncertain physical redemptions can be recovered by a read-only Loyalty cart lookup, on a later request or by the recovery cron. Only a single matching reserved item with no competing local operation is restored, without a second reservation request. Missing or ambiguous items remain protected; coupon issuance is not inferred from the physical cart.

## [2.6.0] - 2026-09-28

### Added
- Durable, store-scoped event outbox with bounded retries, delivery diagnostics and the `loyalty:events` recovery command.
- Redemption journal retaining confirmed API responses for local recovery without spending coins twice.
- Purchase Sync Order Status is now a multiselect populated with every order status configured in Magento.
- Added a store-scoped order-source allowlist for Purchase, voucher redemption and free-product exports.
- Added optional order comment markers to exclude customer-specific imported or administrative orders.
- Persist the creation source (`storefront`, `admin`, `api` or `unknown`) on every newly submitted order.
- Return exports wait for their corresponding tracked Purchase; pre-upgrade orders use a documented compatibility check.

### Security
- Loyalty REST routes now use a private ACL resource and fail closed when the Basic Auth authorizer is unavailable; invalid credentials are handled by Magento as HTTP 401 responses.
- Existing plaintext tenant IDs and bearer tokens are encrypted during upgrade, while a legacy plaintext read fallback keeps credentials usable until the patch runs.

### Fixed
- Corrected and disabled the legacy Brons free-shipping sales rule, including a repair patch for installations where the invalid `free_shipping` calculator action already exists.
- Loyalty customer sections reload only when server-rendered metadata differs from cached data, with support for both Luma customer-data and Hyva private-content events.
- The dedicated Loyalty account page is explicitly non-cacheable so fresh customer metadata can invalidate stale browser sections; ordinary storefront and Page Builder pages remain cacheable.
- Return events are persisted inside the creditmemo transaction and delivered after commit. They include `orderId`, exclude duplicate configurable rows and are deduplicated per creditmemo.
- Purchase events are idempotent per order and record their export state for symmetric Return processing.
- REST validation and service errors now return meaningful HTTP error status codes instead of HTTP 200 with `success: false`.
- Both `/loyalty/discount/claim` and the legacy `/loyaltyshop/discount/claim` route resolve to the coupon claim controller.
- Paid items sharing a SKU with a loyalty item are no longer merged, repriced or removed by loyalty cart operations.
- Only module-owned coupons trigger loyalty claim/redemption; generated rules are reused within their website and reject merchant coupon collisions.
- Shipping qualification uses the quote customer and store, including API checkout and tier changes, instead of the browser session.
- API methods and authentication cannot leak between consecutive requests; HTML, rejected responses and zero accepted events are not recorded as successful deliveries.
- Partial customer updates preserve unrelated store values. Legacy global data is not copied into other stores, and cacheable pages contain no customer snapshot.
- Hyva metadata refresh invalidates the browser cache session before reloading; the inline bootstrap is registered with Magento's secure renderer.
- Disabled fields are filtered during frontend hydration and private data is cleared after logout.

### Changed
- PHP requirements now reflect the PHP 8 syntax in the module (8.1 through 8.4); PHP 7.4 is no longer advertised.
- Composer metadata validates strictly and derives release versions from Git tags rather than a hardcoded version; corrected invalid XML schema references.
- Customer-specific loyalty conditions are offered only in cart price rules, not globally indexed catalog price rules.
- New events use the outbox cron; legacy Magento queue consumers remain available to drain existing messages. Merchant consumer-runner choices are preserved.
- See `PRODUCTION_READINESS.md` for deployment, reconciliation and the remaining merchant-specific acceptance checks. Upgrade requires `setup:upgrade` for the outbox, mutation journal and repair patches.

## [2.5.2] - 2026-08-14

### Fixed
- **Store-aware order and return queue publishing**: Purchase, return, free product purchase and voucher redeem exports geven nu de `store_id` door in de queue payload, zodat store-scoped exportinstellingen en credentials van de juiste store view worden gebruikt.
- **Store-aware queue consumers and API authentication**: Queue consumers en `ApiClient` lezen nu Loyalty Engage configuratie expliciet in de context van de juiste store, waardoor events niet meer ten onrechte worden overgeslagen of met verkeerde credentials/API-config worden verstuurd in multistore omgevingen.

## [2.5.1] - 2026-08-13

### Added
- **Store-scoped loyalty customer fields**: Loyalty metadata zoals punten, coins en aanvullende klantvelden kunnen nu per store view worden beheerd en via de API op store-niveau worden bijgewerkt in plaats van globaal.
- **Configureerbare Loyalty account-tab**: Een aparte account-tab voor loyalty gegevens toegevoegd, inclusief instelbare titel, configureerbare sorteerpositie en per veld aan/uit-opties met aanpasbare labels vanuit de moduleconfiguratie.
- **Frontend en PageBuilder beschikbaarheid voor loyalty velden**: Loyalty meta fields kunnen nu gecontroleerd beschikbaar worden gemaakt voor zowel storefront rendering als PageBuilder content, zodat merchants dit per veld kunnen inschakelen.

### Changed
- **Accountpagina layout afgestemd op standaard Magento/Hyva accountnavigatie**: De loyalty pagina rendert nu in dezelfde hoofdcontentstructuur als andere accountpagina's, met de navigatie aan de zijkant en consistente spacing/styling.
- **Hyva/Luma compatibiliteit verbeterd**: Frontend rendering is aangescherpt zodat dezelfde loyalty velden en accountweergave in beide omgevingen ondersteund blijven.

### Fixed
- **Remove-from-cart synchronisatie**: Het remove-from-cart event voor loyalty producten is verder rechtgetrokken zodat verwijderingen vanuit de cart correct richting LoyaltyEngage worden doorgezet.
- **Loyalty tab content rendering**: De loyalty account-tab toont nu daadwerkelijk de geconfigureerde meta fields in plaats van een lege pagina of afwijkende layout.

## [2.5.0] - 2026-05-27

### Added
- **Configureerbaar "loyalty product verwijderd" bericht**: Nieuw admin veld `loyalty/general/loyalty_product_removed_message` waarmee de tekst die getoond wordt bij automatisch verwijderen van loyalty producten (wanneer de cart waarde onder het minimum zakt) volledig configureerbaar is via de backend. Ondersteunt `{{minimum}}` en `{{current}}` als placeholders voor de minimale en huidige cart waarde.
  - Nieuw veld "Loyalty Product Removed Message" (textarea) toegevoegd aan *Loyalty Cart Configuration* in `etc/adminhtml/system.xml`.
  - Standaard waarde ingesteld in `etc/config.xml`.
  - Nieuwe methoden `getLoyaltyProductRemovedMessage()` en `getFormattedLoyaltyProductRemovedMessage()` toegevoegd aan `Helper/Data.php`.
  - `Observer/CartItemRemoveObserver.php` gebruikt nu de configureerbare tekst i.p.v. een hardcoded melding.

## [2.4.9] - 2026-05-18

### Removed
- **`Cron/SimpleConsumerStarter.php` verwijderd**: De `loyaltyshop_simple_consumer_starter` cron job veroorzaakte forever-running PHP processen en was redundant. Magento's eigen `consumers_runner` cron (geconfigureerd via `Setup/Patch/Data/ConfigureCronConsumers.php`) beheert de queue consumers automatisch.
- **`loyaltyshop_simple_consumer_starter` cron job verwijderd** uit `etc/crontab.xml`.
- **`Model/Config/Source/QueueFrequency.php` verwijderd**: Source model voor de verwijderde "Queue Processing Frequency" admin instelling.
- **`queue_processing_frequency` admin instelling verwijderd** uit `etc/adminhtml/system.xml` en `etc/config.xml`.
- **`consumers_runner` sectie verwijderd** uit `etc/config.xml`: Deze configuratie hoort thuis in `app/etc/env.php` (beheerd door `ConfigureCronConsumers`), niet in `config.xml`.

## [2.4.8] - 2026-05-14

### Fixed
- **Purchase en Return consumers ontbraken in SimpleConsumerStarter**: De `loyaltyshop_purchase_event_consumer` en `loyaltyshop_return_event_consumer` stonden niet in de `CONSUMERS` array van `SimpleConsumerStarter`, waardoor purchase en return events nooit verwerkt werden via de cron. Beide consumers en hun queue-namen zijn nu toegevoegd.
- **Handler ontbrak in queue_consumer.xml**: De `loyaltyshop_purchase_event_consumer` en `loyaltyshop_return_event_consumer` hadden geen `handler` attribuut in `queue_consumer.xml`, waardoor Magento niet wist welke klasse de berichten moest verwerken.
- **SimpleConsumerStarter herschreven**: De cron verwerkt nu berichten **direct** via de consumer handler (i.p.v. republishen). Leest pending berichten (status 2=new, 5=retry) uit de DB queue, roept de handler aan en zet de status op 4 (complete) of 6 (error). Dit elimineert de afhankelijkheid van een langlopend `queue:consumers:start` process.
- **"Area code is not set" fout opgelost**: `AppState` toegevoegd aan `SimpleConsumerStarter` om de Magento area code in te stellen voor queue verwerking.
- **Double-encoded JSON body**: Berichten in de DB queue zijn dubbel-encoded. De `SimpleConsumerStarter` decodeert nu correct voordat het bericht aan de consumer handler wordt doorgegeven.
- **PurchaseConsumer en ReturnConsumer stuurden verkeerd payload formaat**: De `/api/v1/events` endpoint van LoyaltyEngage verwacht een **array van events** (`[{...}]`). Beide consumers stuurden een enkel object (`{...}`), waardoor LoyaltyEngage het event wel accepteerde (HTTP 200) maar niet verwerkte (`acceptedEventCount: 0`). Fix: `$this->apiClient->post($endpoint, [$payload])` i.p.v. `$this->apiClient->post($endpoint, $payload)`. API response wordt nu ook gelogd.

## [2.4.7] - 2026-05-14

### Added
- **Max loyalty products in cart (configurable)**: New admin setting `loyalty/general/max_loyalty_products` allows merchants to configure the maximum number of different loyalty products a customer can add to the cart. Set to `0` for unlimited (default). The check is enforced in `LoyaltyCart::addProduct()` before the API call is made.
- **Configurable order status for purchase sync**: New admin setting `loyalty/export/purchase_order_status` allows merchants to configure which order status triggers the purchase sync to LoyaltyEngage. Default is `complete`. Previously this was hardcoded in `PurchaseObserver`.
- **Voucher redeem via LoyaltyEngage API**: When a customer applies a coupon code at checkout, the voucher is now also marked as redeemed in LoyaltyEngage via `PUT /api/v1/discount/:discountCode/redeem`. This is handled in both `CouponPostPlugin` (frontend cart) and `CouponManagementPlugin` (REST API/headless). New method `redeemDiscount()` added to `LoyaltyengageCart`.

### Changed
- **`PurchaseObserver`**: Replaced hardcoded `'complete'` status check with `$this->helper->getPurchaseOrderStatus()` to use the configurable admin setting.
- **`CouponPostPlugin`**: Now calls `redeemDiscount()` after `claimDiscount()` when a coupon is applied.
- **`CouponManagementPlugin`**: Now calls `redeemDiscount()` after `claimDiscount()` when a coupon is applied via API.

## [2.4.6] - 2026-05-08

### Added
- **RemoveFromCart event**: New `CartItemRemoveObserver` listens on `sales_quote_remove_item`. When a loyalty product is removed from the Magento cart, a remove event is immediately sent to the LoyaltyEngage API (`/cart/remove`).

### Changed
- **Minimum order value threshold includes tax**: `LoyaltyCart::getCartSubtotalExcludingLoyaltyProducts()` now uses `getRowTotalInclTax()` instead of `getRowTotal()`, so the minimum order value threshold is calculated including VAT/tax.
- **Loyalty product detection in subtotal**: Replaced manual loyalty product detection with the shared `isLoyaltyProduct()` helper method for consistency.

### Fixed
- **Auto-remove loyalty products when cart drops below minimum**: When a regular product is removed and the cart subtotal (incl. tax, excl. loyalty products) drops below the configured minimum order value, all loyalty products are automatically removed from the cart. The LoyaltyEngage API is notified for each removed loyalty product, and a warning message is shown to the customer.

## [2.4.5] - 2026-04-24

### Added
- Implemented new API interface file where missing and mapped existing integrations accordingly.
- Introduced centralized `ApiClient` service to handle all external API (cURL) requests.

### Changed
- Refactored all direct cURL calls across multiple files to use the centralized `ApiClient`.
- Replaced hardcoded URLs with configurable values for better environment management.
- Improved API response handling with standardized status checks across modules.
- Updated API access from anonymous to authenticated by modifying `webapi.xml`.

### Fixed
- Resolved potential security risks related to use of `unserialize()` by reviewing and securing usage.
- Replaced `shell_exec()` usage in cron/consumer scripts with Magento-native alternatives where available.
- Addressed PII exposure by replacing email usage with IDs or hashed values where applicable.

### Removed
- Eliminated duplicated code by introducing reusable utility functions and shared logic.
- Removed redundant and scattered cURL implementations.

### Security
- Strengthened API authentication and authorization mechanisms.
- Mitigated risks of PHP object injection.
- Reduced exposure of sensitive user data (PII).

### Notes
- High-risk change: cURL refactor may impact existing API flows.
- Extensive testing recommended for all API scenarios.


## [2.4.3] - 2026-04-01

### Fixed
- **Purchase/Return payload: use `identifier` instead of `email`**: LoyaltyEngage API requires `identifier` field (not `email`) for contact identification in Purchase and Return events
- **Purchase/Return payload: price as numeric string**: Price is now formatted as a numeric string (e.g. `"45.00"`) using `number_format()` instead of a PHP float, matching the API's `numeric string` type requirement
- **ReviewConsumer: payload wrapped in array**: Review event payload is now sent as an array of events (`[{...}]`) matching the API's expected format

## [2.4.2] - 2026-04-01

### Fixed
- **Queue consumers not running automatically**: `SimpleConsumerStarter` cron now processes purchase, return, and review consumers based on their respective export settings in admin
  - `loyaltyshop_purchase_event_consumer` → runs only when Purchase Export is enabled
  - `loyaltyshop_return_event_consumer` → runs only when Return Export is enabled
  - `loyaltyshop_review_event_consumer` → runs only when Review Export is enabled
  - Free product consumers always run (core functionality)
- **ConfigureCronConsumers setup patch**: All 5 consumers are now registered in `env.php` for installations using Magento's native `cron_consumers_runner`

## [2.4.1] - 2026-03-27

### Changed
- Remove debug/internal markdown documentation files (ARCHITECTURE, INSTALLATION, QUEUE_SETUP, etc.)
- Remove unused frontend layout files (catalog_category_view, catalog_product_view, checkout_cart_index, checkout_cart_item_renderers)
- Remove unused Luma cart template (`view/frontend/templates/cart/item/default.phtml`)
- Remove `Cron/ConsumerStarter.php` (superseded by `SimpleConsumerStarter`)
- Remove verbose debug logging from all Observers, Plugins, and Crons

### Fixed
- GDPR: mask customer emails in all log statements
- Replace `ObjectManager` usage in `ReviewObserver` with proper dependency injection
- Remove unused `LoggerInterface` dependencies from `CartUpdateObserver`, `CartUpdatePlugin`, `QuoteItemQtyValidatorPlugin`
- Fix typo: `XML_PATH_LOGGEER` → `XML_PATH_LOGGER` in `LoyaltyengageCart`
- Fix typo: `getTenantId()` → `getTenantID()` in `LoyaltyengageCart`
- Fix crontab.xml comment: 'every hour' → 'daily at midnight'

### Added
- `declare(strict_types=1)` to all PHP files missing it
- `debug_logging` and `queue_processing_frequency` defaults to `config.xml`
- Set `logger_enable` default to `0` (off) in `config.xml`

## [2.4.0] - 2026-03-25

### Security
- **API Token Encryption**: Tenant ID and Bearer Token are now stored encrypted in the database using Magento's `Encrypted` backend model
- **Safe Unserialize**: Replaced all `unserialize()` calls with a safe implementation using `['allowed_classes' => false]` to prevent PHP object injection attacks (8 files updated)
- **Shell Command Safety**: Replaced `shell_exec()` with Magento's `ShellInterface` for secure command execution in cron jobs
- **REST API Authentication**: Added `AuthenticationPlugin` to validate Basic Auth credentials for incoming REST API calls from LoyaltyEngage backend
- **Removed Debug Logging**: Replaced all `error_log()` calls with Magento's proper logger to prevent sensitive data exposure

### Added
- **WebApi Authentication Plugin**: New `Plugin/WebApi/AuthenticationPlugin.php` that validates Basic Auth credentials for `/V1/loyalty/` endpoints
- **Encrypted Config Support**: `Helper/Data.php` and `Model/LoyaltyengageCart.php` now properly decrypt encrypted configuration values

### Fixed
- **Credential Decryption**: Fixed issue where encrypted credentials were not being decrypted when making API calls to LoyaltyEngage, causing 401 NO_CREDENTIALS errors

### Changed
- **webapi.xml**: Removed unused anonymous REST API endpoints, keeping only the customer update endpoint which is protected by Basic Auth
- **Logging Improvements**: All shipping plugins now use Magento's logger instead of `error_log()`

### Files Modified
- `etc/adminhtml/system.xml` - Added encryption backend for tenant_id and bearer_token
- `etc/di.xml` - Registered WebApi AuthenticationPlugin
- `etc/webapi.xml` - Secured REST API endpoints
- `Helper/Data.php` - Added EncryptorInterface for credential decryption
- `Model/LoyaltyengageCart.php` - Added EncryptorInterface for credential decryption
- `Cron/ConsumerStarter.php` - Replaced shell_exec with ShellInterface
- `Cron/CartExpiry.php` - Safe unserialize implementation
- `Observer/CartProductAddObserver.php` - Safe unserialize implementation
- `Observer/CartUpdateObserver.php` - Safe unserialize implementation
- `Observer/CartPageViewObserver.php` - Safe unserialize implementation
- `Plugin/CheckoutCartItemRendererPlugin.php` - Safe unserialize implementation
- `Plugin/CartUpdatePlugin.php` - Safe unserialize implementation
- `Plugin/QuoteItemQtyValidatorPlugin.php` - Safe unserialize implementation
- `ViewModel/CartItemHelper.php` - Safe unserialize implementation
- `Plugin/ShippingMethodPlugin.php` - Replaced error_log with logger
- `Plugin/Shipping/FlatratePlugin.php` - Replaced error_log with logger
- `Plugin/Shipping/TableratePlugin.php` - Replaced error_log with logger
- `Plugin/Quote/AddressPlugin.php` - Replaced error_log with logger
- `Setup/Patch/Data/CreateLoyaltyFreeShippingRule.php` - Replaced error_log with logger

## [2.3.0] - 2026-03-20

### Added
- Minimum order value feature for loyalty products
- Configurable error messages with styling options

## [2.2.0] - 2026-02-15

### Added
- Discount code purchase functionality
- Cart rule reuse optimization

## [2.1.0] - 2026-01-27

### Added
- **Automatic Queue Consumer Configuration**: New setup patch that automatically configures `cron_consumers_runner` in `env.php` when the module is installed
- **Queue Setup Documentation**: Added `QUEUE_SETUP.md` with detailed instructions for queue processing setup and troubleshooting
- **Hyvä Compatibility**: Module is now fully compatible with Hyvä themes (backend-only, no frontend templates)

### Fixed
- **Queue Processing Bug**: Fixed `SimpleConsumerStarter` cron job to process BOTH queue consumers:
  - `loyaltyshop_free_product_purchase_event_consumer` (was working)
  - `loyaltyshop_free_product_remove_event_consumer` (was missing - now fixed)
- **Cart Remove Events**: Cart remove events are now properly sent to LoyaltyEngage API

### Changed
- **Improved Logging**: Reduced excessive logging and added email masking for privacy
  - Customer emails are now masked in logs (e.g., `j***@e***.com`)
  - Debug-level logging only when debug mode is enabled
  - Removed redundant log entries

### Security
- **Email Privacy**: Customer email addresses are now masked in all log files

## [2.0.0] - 2026-01-06

### Added
- Customer loyalty tier attributes
- Catalog and Sales rule conditions for loyalty tiers
- Free shipping for loyalty tiers
- REST API for customer loyalty management
- Review export to LoyaltyEngage
- Queue-based event processing

## [1.0.0] - 2025-12-01

### Added
- Initial release
- Add products to cart via LoyaltyEngage API
- Free product purchase tracking
- Basic loyalty integration
