# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [1.6.1] - 2026-12-09

### Changed
- The FOSSBilling archive carries a `manifest.json` at its root. It is metadata for [FOSSBilling's extension
  directory](https://extensions.fossbilling.org/extension/osir), which since late November takes a listing's
  name, type, author, licence, homepage and release version from a manifest at the ZIP's root and refuses an
  upload without one — so the listing could not be updated past 1.3.1. FOSSBilling itself never reads the
  file: it has no install path for a `domain-registrar` extension at all, which is why a registrar is always
  installed by hand. Nothing in a FOSSBilling root is called `manifest.json`, so it overwrites nothing;
  verified by extracting the archive over a working installation.
- The build validates that manifest against the directory's own schema before packing it, because the
  directory rejects a bad one as "Invalid request" without saying which field was wrong.

## [1.6.0] - 2026-11-29

### Changed
- **No more switching your shop's currency to import prices.** The TLD import used to refuse unless USD was
  FOSSBilling's *default* currency, so a shop in another currency had to switch the default, import, and
  switch back — which re-prices everything else while it is switched. Now OSIR's USD prices are converted
  with the rate you already have under **Settings → Currencies**: add USD there (it does not have to be the
  default) and the import page prices in your own currency, saying which and at what rate. Conversions round
  up to the cent, so a converted cost is never below what OSIR charges. Without USD among your currencies
  there is no rate to convert with, and the page says exactly that instead of guessing.

### Added
- **The DNS link can be shown only for domains OSIR manages.** A shop with several registrars was showing the
  OSIR DNS tab on every domain. There is now a one-line include for any theme:

  ```twig
  {% include 'mod_osir_dns_link.html.twig' ignore missing with {'order_id': order.id} %}
  ```

  It renders the link only for an active order on an OSIR registrar with Test Mode off, and nothing at all
  for a domain at another registrar. It decides from the order alone — no OSIR API call per page view — and
  `ignore missing` keeps the line safe if the plugin is ever removed. `class` and `label` are accepted for
  themes whose markup or wording differs, and the client API behind it, `osir/dns_available`, answers true or
  false for anyone who prefers to write the condition themselves.
- The OSIR theme's own DNS tab is gated the same way, so it too appears only on OSIR domains.
- **If you pasted the old raw `<a …>` line into a theme, replace it with that include.** The old line has no
  condition, so it shows a DNS tab on every domain, including the ones at your other registrars.
- `osir/pricing_currency` (admin) reports the currency the import page prices in, the USD rate it uses and
  when that rate last changed. The page shows the date, because a rate nobody has refreshed is the one
  remaining way to price below cost, and warns when the default currency's own rate is not 1 — FOSSBilling
  multiplies invoices by it, so prices set here would not be what customers are charged.

### Fixed
- The development stack turns FOSSBilling's API rate limiter off. It is on in a real installation; on a dev
  stack it only made the e2e suite fail in unrelated places with "Rate limit exceeded".

## [1.5.2] - 2026-11-26

### Fixed
- **`.al` and other TLDs whose quote reports no standard price can be priced and imported again.** OSIR
  builds `.al` quotes (and those of `.com.al`, `.net.al`, `.org.al`) in a path of its own that leaves
  `standardTotalCost` at `0`, where it means "not reported" rather than "free". The plugin read it as the
  standard price, found it at zero and left the TLD out of the catalogue entirely: a reseller saw `.al`
  missing from the price list, and "failed" when adding it by hand. A non-positive `standardTotalCost` is
  now treated as absent, and the standard price of a quote with no promotion is its total. A quote that
  *does* carry a promotion and no standard price is still refused — that is the case where selling at the
  promotional price would lose money on every renewal.

### Changed
- The README now states what pricing a TLD costs: OSIR has no bulk price list, so each TLD needs one live
  quote, and every quote counts against the account's **600 registry checks per hour** — a budget shared
  with the availability checks of your own customers' domain searches. Refreshing ClientFence's whole TLD
  price list is ~470 of them, which is most of that hour. Price the TLDs you sell by naming them, or use the
  plugin's own import page, which quotes only what you tick.
- The README explains the **restricted** and **premium** badges: they are OSIR's catalogue flags and do not
  stop you selling the TLD. `.al` and its second levels are restricted — the registry has rules about
  individual names — and they import and sell normally.

## [1.5.1] - 2026-11-26

### Fixed
- **A half-finished upload now says so, instead of "class not found".** Upgrading to 1.5.0 by uploading over
  the old files can leave the two halves of the plugin on different releases, because the adapter is a file
  (`library/Registrar/Adapter/Osir.php`) beside a folder of the same name (`library/Registrar/Adapter/Osir/`):
  a file manager that will not replace the file, an opcode cache still serving the old one, or an upload that
  stopped halfway leaves the old `Osir.php` next to the new library. Since 1.5.0 renamed the plugin's own
  namespace in the ClientFence build, the only symptom was PHP reporting
  `Class "Osir\FossBilling\Config\SettingsResolver" not found` (or `…\Support\SafeLogger`), which tells an
  administrator nothing.

  Three things now catch it and name the paths to delete and upload again: the adapter's autoloader answers a
  request for the old namespace with that message, the adapter refuses to start when its own classes are
  missing or when the module's version differs from its own, and the module's API does the same when its
  `Service.php` is older than the file calling it (the cause of the `undefined method …::dnsOverview()` error
  some installs saw after 1.2.1).
- `osir-doctor` lists the **module version** beside the adapter version, and fails when they differ.

### Changed
- The upgrade instructions now say to delete `library/Registrar/Adapter/Osir.php`, the folder
  `library/Registrar/Adapter/Osir` and the folder `modules/Osir` before uploading a new release, rather than
  extracting over them.

## [1.5.0] - 2026-11-26

### Fixed
- **The admin import page and the client DNS tab work on ClientFence.** ClientFence sends a
  `Content-Security-Policy` with a script nonce, and a browser ignores `'unsafe-inline'` as soon as a nonce
  is present: both pages carry their JavaScript inline, so none of it ran. The page looked right and
  nothing happened — no TLD catalogue, no domain list, no prices, and a client area DNS form whose buttons
  did nothing. Both `<script>` tags now carry the nonce where the platform provides one
  (`{% if csp_nonce is defined %}`), which changes nothing on FOSSBilling, where there is no nonce.
  Reproduced and verified in a browser on ClientFence 1.0.62: catalogue rows load, and a DNS record can be
  added from the client area.

### Added
- **ClientFence's own TLD price page and transfer tracking are supported** (`Registrar_TldPrices`,
  `Registrar_TransferStatus`, both optional in its registrar contract; the generated ClientFence build
  declares them).
  - *Price list*: ClientFence's **Domain Registration > OSIR > TLDs and prices** now fills from OSIR — the
    cost of one year per action in USD, fees included, ten TLDs per call until the list is complete.
    ClientFence applies your markup, rounding and currency rate; the scheduled sync is off until you turn
    it on. A TLD OSIR will not quote (a registry change) is left out and logged rather than reported as
    free, so a price that already sells is never overwritten with a guess. The plugin's own import page is
    unchanged and remains the way to do this on FOSSBilling, with the preview and the domain import.
  - *Transfers*: an incoming transfer stays pending in ClientFence until the registry has actually moved the
    domain. OSIR drops a finished transfer from its status endpoint, so the outcome is read from the account
    (the domain arrived → the order completes) and from OSIR's transfer history (rejected → the order fails
    with the date and the other registrar). Anything else — including an answer that cannot be read — keeps
    the order pending, so an order is never closed or failed on a guess.
  - The ClientFence build declares the two interfaces itself when the platform does not have them, so the
    archive can be installed on a ClientFence older than 1.0.62 without taking the registrar down with it.

### Changed
- Nothing in the ClientFence build says FOSSBilling any more, in any spelling. The plugin's own namespace
  becomes `Osir\ClientFence\` there, `FossBillingMapper` is now `PlatformMapper`, and the generator's
  `--check` fails on the word in either case. Partners reading the shipped files were asking whether a
  FOSSBilling reference in the adapter mattered; it never did, and now it is not there.
- The catalogue row returned by the admin API `osir_tld_catalog` calls its "already in the shop" field
  `platform` instead of `fossbilling`. Only the plugin's own admin page reads it.

## [1.4.0] - 2026-11-25

### Added
- **ClientFence is supported officially.** ClientFence is a fork of FOSSBilling whose registrar contract is
  identical, so the release now carries `osir-clientfence-registrar-<version>.zip`, built from the same
  sources with the framework class names rewritten (`Box\Mod\*`, `Box_App`, `Box_Database`, `Box_Log`,
  `Box_Url`, `FOSSBilling\*` and the browser-side `FOSSBilling.api` helper). There is no second copy of the
  plugin to drift: `dev/scripts/make-clientfence.sh` generates it and CI fails if a FOSSBilling-only name
  survives or a generated file does not parse.
  - Verified on ClientFence 1.0.62: the registrar installs and configures, the module activates, its admin
    API answers, a catalogue read reaches OSIR over verified TLS, the client DNS route is registered, and
    `osir-doctor` authenticates.
  - Install only the registrar archive there. The OSIR theme is built on FOSSBilling's Huraga, which
    ClientFence does not ship; use ClientFence's own theme and add the DNS link as the README describes.

### Fixed
- `osir-doctor` reports the platform's own version. ClientFence keeps `VERSION` on its FOSSBilling lineage
  and numbers its releases separately, so the doctor was showing 0.8.8 to an administrator whose panel said
  1.0.62.

## [1.3.4] - 2026-11-25

### Changed
- Tested against **FOSSBilling 0.8.9** (and 0.8.8), which the development stack and CI now use. Nothing in the
  plugin had to change: 0.8.9 leaves `Registrar_AdapterAbstract`, `Registrar_Domain`, the order and domain
  service APIs, module routing and the client domain page untouched, and the stricter escaping introduced in
  0.8.8 does not affect the DNS page, which stores nothing in FOSSBilling. 0.8.9 is a security release, so run
  it if you can.
- The module now carries OSIR's own logo instead of a generic globe, so the Extensions list, the extension
  directory and osir.com show the same mark.
- Development dependencies updated for two Symfony advisories published on 4 November 2026 (CVE-2026-121971,
  CVE-2026-135803). They affect the test toolchain only: the plugin ships no vendor directory and uses the
  Symfony that FOSSBilling itself provides.

### Fixed
- The unit-test bootstrap no longer pins a FOSSBilling version of its own: it uses whichever release
  `dev/scripts/fetch-fossbilling.sh` put in `build/`, newest first. The old pin passed locally only because a
  stale 0.8.7 tree was still lying around, and failed in CI where it was not.

### Note
- 1.3.2 and 1.3.3 were tagged but never released: 1.3.2's build failed on the Symfony advisories above, and
  1.3.3's on that stale version pin. Use 1.3.4; the contents are the same work.

## [1.3.1] - 2026-09-21

### Changed
- **The premium rule from 1.3.0 is replaced.** It compared OSIR's price with `client_order.price`, which cannot
  carry that meaning: FOSSBilling writes that column once, at order creation, as the *registration* total and
  never updates it for renewals (which are invoiced from the TLD's renewal price), and it is the price *before*
  `client_order.discount` — so a free-with-hosting or promo-code order compared against money the customer
  never paid. A premium name could therefore renew, or be registered, for more than it sold for.
  The setting is now **"Allow premium domains within the cost limit"**: premium names are allowed only when a
  maximum cost per year is also set, and only while OSIR's price stays inside it — checked at checkout, at
  registration, and at renewal and transfer alike. The limit is a number the administrator controls, so it
  cannot drift out of step with anything.
- Premium names are also checked **before** they reach the cart: one priced above the limit is no longer shown
  as available. In 1.3.0 a customer could pay for a premium name that registration then refused, leaving a paid
  invoice and an order only an administrator could clear.
- The rule no longer depends on OSIR flagging a quote as `premium`. That field is not part of OSIR's published
  API contract, so a premium renewal that arrived unflagged would have passed unchecked; the cost limit now
  bounds every quote regardless.

### Upgrading from 1.3.0
- If you turned the 1.3.0 setting on, **set a maximum cost per year as well** — otherwise premium names are
  refused again. Check any premium name registered under 1.3.0: its renewal price may be above what you charge.

## [1.3.0] - 2026-09-21

**Superseded by 1.3.1: the rule below does not hold. Do not enable the setting on this version.**

### Added
- **Optional: premium domains that cost less than you charge.** A new registrar setting, off by default, allows a
  premium name when OSIR's price for it (fees included, for the period ordered) is at or below what the order
  charges. Registries price some names below the standard price of their TLD — numeric `.xyz` names cost well
  under a dollar — and refusing those was costing partners business for no benefit.
  - Renewals are checked the same way, against the renewal quote, so a name sold cheaply in its first year
    cannot renew above its selling price.
  - Fails closed: an order in a currency other than USD (the currency OSIR quotes in), an operation without an
    order, or a quote without a usable total is refused, as is any premium name while the setting is off.
  - The cost limit, if set, still applies on top.
  - At checkout the price is not known yet (there is no order until the customer buys), so with the setting on a
    premium name is offered at your standard TLD price and the decision is made when it is registered.

## [1.2.1] - 2026-09-20

### Added
- The OSIR theme now links to the DNS page: the domain management page in the client area has a **DNS** tab
  beside Nameservers. FOSSBilling's domain page cannot be extended by a module, so the link has to come from a
  theme; `theme/osir/html/mod_servicedomain_manage.html.twig` is FOSSBilling 0.8.7's own template with that one
  addition. On another theme, add the link yourself — the README has the snippet, and the DNS page works either
  way.

## [1.2.0] - 2026-09-20

### Added
- **DNS management in the client area.** Clients can list, add, edit and delete the DNS records of a domain they
  hold as an active order registered through OSIR, at `/osir/dns/<order id>`. No new product, order or invoice:
  the page hangs off the domain order itself.
  - The domain is always resolved from the client's own order (FOSSBilling's `findForClientById`), never from the
    request, and OSIR checks ownership again on every call.
  - The zone apex stays with OSIR: the SOA record and the domain's own NS records can be neither written,
    overwritten nor deleted — including by record id, which the page itself exposes. Sub-zone NS records and a
    CNAME on a host are allowed; a CNAME on the domain itself is refused, because it would break mail and web.
  - Records are validated before anything is sent (type, TTL, SRV port and weight, MX priority, and values that
    match their type), and every refusal is shown to the client rather than being logged to the browser console.
  - Adding a record carries a fresh `Idempotency-Key` per submission, so a retry after a timeout cannot add it
    twice while deleting a record and adding it back still works (a key reused across submissions would make
    OSIR replay its first answer for 30 days, and the record would silently never reappear).
  - The listing is cached for 20 seconds per order and dropped on every write, so one client reloading the page
    cannot exhaust the API key the whole installation shares.
  - The page warns when the domain does not use OSIR's nameservers, so records that cannot resolve are not
    edited silently. The nameservers are read from OSIR, never hardcoded.
  - Needs OSIR's `/v2/dns` endpoints; no new setting, and the existing API key is used.
- The module's admin page is unchanged; its name is now "OSIR domains", since it covers more than the import.

## [1.1.0] - 2026-09-19

### Removed
- **BREAKING:** sandbox support. OSIR offers no test environment, so the "Sandbox API key" setting is gone and only live keys
  (`osir_live_…`) are accepted. FOSSBilling's Test Mode is now refused: while it is on, the adapter sends nothing to
  OSIR and the log explains why, so Test Mode can never turn into live, paid operations by mistake.
  A sandbox key stored by 1.0.x stays masked and unused; idempotency keys are unchanged.

### Upgrading from 1.0.x
- If you used Test Mode: before turning it off, cancel or delete domain orders that were created while it was on
  and are still pending or failed. Activated again with Test Mode off, they would be real, charged registrations.
- A sandbox key saved in 1.0.x can no longer be edited in the admin panel (the field is gone). It is unused and
  stays masked; to delete it, remove `api_key_test` from the registrar's stored configuration.

## [1.0.1] - 2026-09-19

### Fixed
- Renewal safety: an order without an expiry date in FOSSBilling is no longer renewed. Its retry key had to fall
  back to the domain's expiry, which FOSSBilling's cron sync (a separate process) could move between a lost answer
  and the retry, so a retry could renew and charge a second time. Such an order is now refused with an explanation;
  checkout orders always have an expiry date.

## [1.0.0] - 2026-09-19 (tagged, not released)

### Added
- Registrar adapter for FOSSBilling 0.8.7+: availability, registration, transfer-in, renewal (including
  payment of registry auto-renewals during OSIR's grace period), nameservers, contacts, transfer lock,
  WHOIS privacy, transfer codes and expiry synchronisation.
- Sandbox (OTE) support through FOSSBilling's Test Mode, with separate live and sandbox keys.
- Idempotent registrations, renewals and transfers: safe retries without double charges.
- Optional per-year cost limit, and refusal of premium domains.
- API keys can live in FOSSBilling's `config.php` array (`'osir' => ['api_key' => …]`), which survives FOSSBilling
  rewriting the file; constants and environment variables also work.
- `osir-doctor`, a read-only diagnostics command.
- **OSIR import** admin module (`modules/Osir`, System → OSIR import):
  - TLDs: loads OSIR's catalog, prices each TLD from OSIR's own quote (fees included, first-year promotions
    ignored), applies your markup (percentage + fixed amount, rounded up) and creates or re-prices the
    FOSSBilling TLDs. Preview before saving; TLDs of other registrars are never touched.
  - Domains: lists the domains in the OSIR account and turns the chosen ones into active orders of a
    FOSSBilling client, with OSIR's expiry date, nameservers and registrant contact. Nothing is registered,
    renewed or charged; renewals then run through the normal adapter flow.
- Optional **OSIR client theme** (`osir-fossbilling-theme-<version>.zip`): storefront with domain search, OSIR design,
  self-hosted Geist fonts, WCAG AA contrast.
- Development stack (FOSSBilling + MariaDB + TLS mock of the OSIR API), unit tests, PHPStan (max + strict),
  end-to-end suite, CI and reproducible release packaging.
