# HireMe Magic Box

Implemented inside the existing PHP / MySQL application. No new app or Supabase project. Existing PDO connector, private `.env` loader, admin session and CSRF helpers are reused. Existing LinkedIn Chariow webhook is untouched. Three.js 0.180.0 is the only added runtime dependency; its browser modules and MIT license are vendored locally.

## Routes

- `/magic-box/` landing and lead modal
- `/magic-box/success` session-protected order confirmation
- `/magic-box/privacy` privacy notice
- `/admin/magic-box` existing administrator authentication
- `/api/magic-box` POST and session CSRF required

## Setup

1. Run `php tools/migrate-magic-box.php` against the existing database. Additive, rerunnable tables only.
2. Add `CHARIOW_API_KEY` to the private environment. It needs product read, checkout write and sale read scopes; never use the Pulse signing secret as an API key. Keep the existing `MONCV_BASE_URL` pointing to the production HTTPS origin.
3. In Chariow create a downloadable product or bundle for each month, **5,000 XAF one-time**, published, quantity **10**, automatic replenishment disabled, no discount that changes the checkout total. Confirm distribution rights and arrange digital file delivery. The MCP is read-only; it cannot create products or change settings. The supplied product `prd_ionhssiu` was verified through MCP on 2026-11-03: published HireMe Magic Box, type `service`, effective price 5,000 XAF (reference price 10,000 XAF), unlimited quantity, no return URL. It is saved on the local November draft edition. Service products cannot use the Checkout API; configure a supported downloadable/bundle product, finite quantity 10, and the private API key before opening. The supplied widget/storefront URL is valid for service checkout, but does not by itself provide the required API customer prefilling and saved sale association. No widget is mounted before lead capture.
4. Open `/admin/magic-box`, select the month, set the product ID and official WhatsApp number, confirm rights, and open the edition. Opening checks the provider product, amount, type and finite stock. The store contact inspected in MCP was +237654250688; the feature intentionally requires an explicit configured fulfillment contact.
5. Schedule `php tools/verify-magic-box.php` each minute. This uses documented server-side `GET /v1/sales/{id}`; it does not depend on modifying the existing Pulse/webhook integration. Return-page verification also works. API failures leave orders pending.
6. Apply the same migration and files to the existing host using its established deployment process. No deployment credentials or configured pipeline were found locally. Do not declare live until a real provider checkout has been tested.

## Payment evidence and limitations

Official MCP documentation read: `guides-checkout`, `api-reference-checkout-init-checkout`, `api-reference-sales-get-sale`, `guides-pulse-security`. Official references: https://chariow.dev/en/guides/checkout and https://chariow.dev/api-reference/sales/get-sale.

Checkout uses documented `POST https://api.chariow.com/v1/checkout` with email, first/last name, phone country and national number, redirect_url and custom_metadata.order_ref. Checkout URLs are used exactly as returned. The provider documents prefilled phone data; **prefilling has not been tested live**. No invented URL parameters. Product, exact amount, currency, customer email and saved provider sale ID must match before paid status is set. Browser query parameters never confirm payment. Status is not editable by administrators.

Each customer/edition has one order. Existing browser retries reuse the checkout URL; another browser cannot obtain order access using an email. A crash or timeout after API initiation leaves an `initiating` order for review; do not create another checkout blindly. An admin must reconcile such ambiguous requests in Chariow before releasing anything. Provider-created slots never expire automatically because Chariow can reconcile failed/abandoned payments late. This may temporarily under-sell, deliberately preventing reuse of a slot that can still receive payment. Provider finite quantity is also required to cap purchases made outside this site. New editions need separate Chariow products because downloadable products cannot be repurchased while access remains active.

The original offer's catalogue references total 59,500 XAF. MCP currently lists the Anti-Arnaques guide at 600 XAF, while the supplied offer specifies 500; the landing explicitly discloses the offer reference difference. No computed savings percentage or duplicate-bundle savings claim is made.

## Operations and privacy

Admin confirms delivery and Premium activation only after completing those actions externally. Activation is recorded once under a row lock with a 30-day expiry; there is no claimed automatic Telegram activation. WhatsApp click records a request, never delivery. Admin CSV neutralizes spreadsheet formulas. Use the consent-only export for marketing.

Review unpaid leads older than 90 days and delete their events/history/orders before customers, retaining only records needed for an unresolved payment or transaction duty. Review anonymous events older than 90 days for deletion. Do not delete an unresolved provider checkout or release its slot without reconciliation. Verify identity before customer access/deletion requests. This is a manual retention procedure, not an automated deletion job.

The default 11-product catalogue is in `includes/magic-box-products.json`. The admin can change product selection, descriptions, reference prices and official covers before opening an edition and before its first order. The verification worker prepares a separate draft edition each month; administrators configure and open it explicitly. A full provider payment, mobile-money cancellation/reconciliation, fulfillment and production deployment still need live acceptance testing with configured credentials. No real customer payment was initiated during development.

## Validation performed

PHP syntax checks; 25 focused PHP checks using temporary shadow tables; two Magic Box UI tests; authenticated dashboard render; existing Chariow webhook and security regression tests; HTTP CSRF/access/forged-success probes; browser WebGL/opening and narrow/desktop overflow checks passed. The broader existing JavaScript suite passed 33/35 tests: untouched LinkedIn navigation expects eight tabs but renders nine, and the language test expects en.json version 6 but receives 7. Live payment, provider cancellation and concurrent provider acceptance remain untested without configuration.

## Latest configuration confirmation — 2026-11-03

The user confirmed that HireMe will deliver all included products through WhatsApp and supplied 654250688. The November edition now records +237654250688 and the distribution confirmation. A fresh MCP inspection reports finite stock 10 with 10 remaining (previously unlimited), effective price 5,000 XAF, still type service, and no return URL. No CHARIOW_API_KEY was found in the project configuration or process environment. The configured CHARIOW_PULSE_SECRET is a webhook signing secret and must not be substituted for an API key. MCP authentication does not expose the credential to the application. Checkout remains draft.

API credential supplied by the user is now stored in the ignored private `.env` and successfully authenticated against the product-read endpoint. Local PHP had no CA bundle configured; `CHARIOW_CA_BUNDLE` now points to Laragon’s existing trusted PEM file. The integration uses it without disabling TLS verification. This machine-specific path should be omitted on production if PHP already has a working CA configuration. Product remains service; no checkout or payment was initiated.

## Active bundle configuration — 2026-11-03

The user replaced the service with published bundle `prd_6ca6tdfh`: 5,000 XAF one-time, quantity total 10 and remaining 10, auto-replenishment off. Verified using MCP and the private server API, then connected and opened the existing local November edition with no prior orders. The bundle includes five products; HireMe delivers the other six resources and activates the Premium bonus through the confirmed WhatsApp contact. Storefront and confirmation copy disclose this arrangement. API checkout passes its own success redirect URL, so a null default product return URL does not block API checkout. Provider quantity objects are now validated using their total field. No checkout was initiated and live payment/prefilling remains untested. Earlier service-type blocker notes above are superseded by this bundle.

## Checkout failure repair — 2026-11-03

A real awaiting-payment API sale used an opaque SALE-prefixed identifier, unlike the sal_ prefix in documentation examples. The old prefix assertion rejected the valid checkout response before saving it. Sale IDs now accept bounded alphanumeric/underscore/hyphen identifiers and destinations/amounts are validated independently. Provider sale IDs are persisted before response validation so malformed destinations no longer lose evidence. The affected local order was associated with its original provider sale after exact product/amount/email/buyer-name and creation-time checks; no duplicate checkout was created and payment remains pending. The sale API does not return its hosted checkout URL, so this repair cannot recover the original payment link.

Completed zero-price responses legitimately have no payment URL. They now return to the local success page and require a fresh sale API verification before unlocking fulfillment. A zero provider price is accepted only for loopback development requests; production still enforces the configured edition price. Changing Chariow to zero does not rewrite existing 5,000 XAF orders or confirm them. Local requests now use the same localhost origin for the return page instead of sending the session to production. The provider must still accept that return URL; the real paid gateway redirect has not been tested. Transport logs include only HTTP/cURL codes, not credentials or customer data.

Regression validation: 37 focused PHP checks, authenticated admin render, and two Magic Box UI tests passed. Zero-cost live testing is pending the user saving the product at zero.

Live test follow-up: Chariow rejected the localhost redirect_url with HTTP 422 (no sale created). Local checkouts now omit this unsupported return URL and use the provider default completion destination; production retains its configured HTTPS return. The user authorized a 600 XAF test with the supplied MTN number and business email. Local-only, identity-restricted test price settings were added privately; no production price was changed. One 600 XAF checkout was created on the saved test order and the hosted gateway successfully received the prefilled number and sent the MTN confirmation request. Awaiting user phone approval. Database verification polling timestamps now explicitly use Africa/Douala to avoid an hour-long cache under UTC PHP configurations.

600 XAF live test completed: provider sale SALEHVPZZUB6CN0JW3C verified completed by GET /sales and local order HM-MB-202611-5FB243D74E marked paid. The provider purchase page displayed 600 XAF paid and the five bundle products. The original browser session successfully opened the local success page and its WhatsApp destination with the verified reference; no message sent, products delivered, or Premium activated. Identity-restricted test-price environment settings have been removed. The provider price must be restored to 5,000 XAF before normal sales; mismatched prices are rejected server-side. Automatic return is still not proven: the localhost redirect is rejected by Chariow, so this test used the default provider completion page and manual navigation back. Production HTTPS return requires deployment and a subsequent acceptance test.

SEO/admin update: public HireMe wordmarks have no adjacent star. All five new HTML pages reuse includes/site-favicons.php. Public landing and privacy canonicals and sitemap entries added, full Open Graph/Twitter tags and product image/URL structured data completed. Main sidebar links to /admin/magic-box.php. robots allows the landing and excludes the confirmation and API. Live /api/magic-box and /api/magic-box.php returned HTTP 404 during verification. The update includes the backend and a directory endpoint /magic-box/api/ to avoid legacy PHP-extension redirect rules on POST, plus readable non-JSON error handling and asset versioning. These changes are local until uploaded.

## Eleven covers and WhatsApp follow-up

The scene reads all current gallery cards instead of five placeholder meshes. Eleven official original cover assets are mirrored as small JPEGs in assets/magic-box/covers (about 335 KB combined), referenced by scene_image in the default catalogue and data-scene-cover on cards. Textures load only when opening the box; a labelled fallback remains if an image fails. New catalogue images use their configured URL when no local mirror exists.

Admin buttons prepare individual WhatsApp drafts. The reminder action rechecks the saved provider sale before allowing contact, rejects paid/ambiguous orders, and phrases the draft as help with an existing order rather than a demand to pay again. Product sharing rechecks current marketing consent on the server. The existing authenticated, CSRF-protected verification endpoint handles these actions; no public lead access, bulk sending, WhatsApp credentials, or database migration is added. History records draft opening, never successful sending or delivery. No actual message was sent during development.
