# OSIR registrar for FOSSBilling

Register, transfer, renew and manage domains through [OSIR](https://osir.com) from
[FOSSBilling](https://fossbilling.org).

- Registration, transfer-in and renewal, including renewals paid after the registry has already auto-renewed
- Nameservers, contacts, transfer lock, WHOIS privacy and transfer (EPP) codes
- Expiry synchronisation through FOSSBilling's cron
- Refuses to run in FOSSBilling's **Test Mode**: OSIR has no test environment, so nothing is ever sent by mistake — there is a [development environment](#development-environment) with a mock of the OSIR API instead
- `osir-doctor`, a read-only diagnostics command
- Runs on **ClientFence** as well, from the same sources ([details](#clientfence))
- **OSIR import** (System → OSIR import, part of the OSIR domains module): import OSIR's TLDs with your
  markup, and turn domains already in your OSIR account into FOSSBilling orders
- **DNS in the client area**: your clients manage the records of their OSIR-registered domains themselves

![OSIR import: TLDs priced from OSIR's quote plus your markup](docs/screenshots/admin-import-tlds.png)

| | |
|---|---|
| ![Import existing domains](docs/screenshots/admin-import-domains.png) | ![Registrar settings](docs/screenshots/admin-registrar-settings.png) |
| Import domains you already hold at OSIR | Registrar settings |
| ![Client-area DNS](docs/screenshots/client-dns.png) | ![OSIR theme: domain management](docs/screenshots/client-domain.png) |
| Customers manage their own DNS records | Domain management in the client area |
| ![OSIR theme: storefront](docs/screenshots/storefront-home.png) | ![OSIR theme on a phone](docs/screenshots/storefront-mobile.png) |
| Optional OSIR theme: storefront | The same storefront on a phone |

**Downloads:** the [latest release](https://github.com/Osir-Inc/fossbilling-osir/releases/latest) has two zips under **Assets**: `osir-fossbilling-registrar-<version>.zip`
(the plugin) and `osir-fossbilling-theme-<version>.zip` (the optional client theme), plus `SHA256SUMS`.

It was built with money safety in mind. A lost network answer, a retried cron run or a second click does not
register, renew or transfer a domain twice. See [How it keeps your balance safe](#how-it-keeps-your-balance-safe).

## Requirements

| | |
|---|---|
| FOSSBilling | **0.8.9** (tested); 0.8.7 and 0.8.8 also work. ClientFence **1.0.62** is tested too, and is the oldest ClientFence the two optional capabilities work on — see [ClientFence](#clientfence). 0.8.7 is the first release that masks secret settings in the admin panel; `osir-doctor` reports older versions as a failure. Run 0.8.9 if you can: it is a security release. |
| PHP | 8.3, 8.4 or 8.5, with `intl` (FOSSBilling already requires it) |
| OSIR | An OSIR account with API access and a funded balance |

The adapter has no Composer dependencies. It uses the Symfony HttpClient that ships with FOSSBilling.

## Installation

FOSSBilling cannot install domain registrars from its extension directory yet — it has no install path for a
`domain-registrar` extension, only for modules, themes, payment gateways and translations — so installation is
manual. The [directory listing](https://extensions.fossbilling.org/extension/osir) is there to find the plugin
and download it; these are the steps afterwards:

1. Download `osir-fossbilling-registrar-<version>.zip` and `SHA256SUMS` from the
   [latest release](https://github.com/Osir-Inc/fossbilling-osir/releases/latest) (under **Assets**), and check the zip's SHA-256
   (`sha256sum -c SHA256SUMS --ignore-missing`).
2. Extract the zip into your FOSSBilling root. It contains only these paths, so it cannot overwrite any
   FOSSBilling file:
   ```
   library/Registrar/Adapter/Osir.php
   library/Registrar/Adapter/Osir/…
   modules/Osir/…            (the "OSIR domains" module: admin import + the client DNS page)
   manifest.json             (metadata for FOSSBilling's extension directory; nothing reads it at runtime)
   ```
3. In the admin panel, open **Domain Management → Registrars**, find **Osir** under the registrars available
   for installation and click **Install**.
4. Configure it (see the next section).
5. Activate the **OSIR domains** module under **Extensions**. It carries two things: the admin import
   (see [Importing from OSIR](#importing-from-osir)) and the client-area
   [DNS page](#dns-in-the-client-area). Without it the registrar still works, but there is no import and no DNS.
   TLDs can also be assigned to OSIR by hand under **Top-level domains**.
6. Optional: install the [OSIR theme](#optional-the-osir-client-theme), which is the only theme that links to
   the DNS page out of the box. On another theme, add the link yourself (one line, see below).
7. Run the diagnostics (see [Troubleshooting](#troubleshooting)).

### Upgrading

**Delete the old files first, then upload — do not extract over them:**

```
library/Registrar/Adapter/Osir.php     (the file)
library/Registrar/Adapter/Osir/        (the folder of the same name)
modules/Osir/                          (the module)
```

Then extract the new release and restart PHP (or clear the opcode cache, e.g. `php-fpm` reload). Settings are
stored by FOSSBilling and are kept; there is no database migration.

Why deleting matters: the adapter is a *file* next to a *folder with the same name*. Many file managers
replace one and skip the other, an opcode cache can keep serving the old file although the new one is on disk,
and files that a release removes linger. The result is one half of the plugin on the new release and the other
half on the old one. The plugin detects that and tells you, instead of letting PHP report a missing class — but
deleting first avoids it altogether.

- **From 1.4.x or older, on ClientFence:** this matters most there, because 1.5.0 renamed the plugin's own
  internal namespace in the ClientFence build. A leftover `Osir.php` from 1.4.0 cannot see the new library's
  classes at all.

- **From 1.1.x:** the module gained the client-area DNS page. Nothing to configure, but the module must be
  active (step 5 above) and, to link to it, the theme needs the snippet below or the OSIR theme 1.2.1+.
- **From 1.0.x with Test Mode in use:** read the 1.1.0 upgrade notes in `CHANGELOG.md` first.

If you use the OSIR theme, upgrade it from the same release so its version matches the plugin's. Then run
`osir-doctor`: it prints the adapter's version and the module's, and fails if they differ.

### Uninstalling

Move your TLDs to another registrar. FOSSBilling refuses to remove a registrar that still has TLDs or
domains. Then remove the registrar under **Domain Management → Registrars**, deactivate the OSIR domains module,
delete the paths above, and remove the `osir` entry (or `OSIR_REGISTRAR_*` lines) from `config.php` if you added
them. If your theme carries the DNS link, remove that too, or it points at a page that no longer exists. Domains
stay registered at OSIR, with their DNS records.

## Configuration

### API keys

Create an API key in the OSIR panel. It starts with `osir_live_`. OSIR has no test environment, so there are no
test keys: every operation is real and charged to your OSIR balance.

Ask OSIR to restrict the key to your FOSSBilling server's IP address.

**Recommended: keep the key out of the FOSSBilling database.** FOSSBilling's `config.php` returns an array;
add an `osir` entry to it:

```php
return [
    // … FOSSBilling's own settings …
    'osir' => [
        'api_key' => 'osir_live_…',
    ],
];
```

A key set this way:
- take precedence over the admin-panel fields;
- are not included in database backups;
- survive FOSSBilling rewriting `config.php`: updates and some admin settings regenerate the file from its array.

A constant (`define('OSIR_REGISTRAR_API_KEY', …)`) or an environment variable with that name also works and take precedence, but a `define()` added to `config.php` is lost the next time FOSSBilling
rewrites the file, and FOSSBilling's cron does not always inherit the web server environment. After every FOSSBilling
update, run `osir-doctor`: it shows where the key comes from. Alternatively, paste the key into the registrar's
settings: FOSSBilling 0.8.7 and newer store it in the database and never show it again ("Configured" badge).

### Settings

| Setting | Meaning |
|---|---|
| API key | See above. Only live keys (`osir_live_…`) are accepted. |
| Maximum cost per year (USD) | Optional safety limit. Before registering, renewing or transferring, the adapter asks OSIR for the price, including all fees. If the price per year is higher than this limit, or cannot be determined, nothing is charged and the order is left for an administrator. |
| Allow premium domains within the cost limit | Off by default, and premium names are refused. With `Yes` **and** a maximum cost per year set, a premium name is allowed as long as OSIR's price for it stays within that limit — at checkout, at registration, and at renewal or transfer. Without a limit it changes nothing. See [Premium domains](#premium-domains). |
| Create DNS zone at OSIR | `Yes` only if your domains use OSIR's nameservers. |
| Debug logging | Logs every OSIR request: method, path, status, duration and a reference id. Request bodies and successful response bodies are never logged. Turn it off when you are not troubleshooting. |
| Test Mode (FOSSBilling's own switch) | Keep it **off**. OSIR has no test environment, so while Test Mode is on the adapter refuses every operation and sends nothing to OSIR; the log says why (one line per refused action, including every customer domain search and every domain in each cron sync). To try the plugin without spending anything, run the [development environment](#development-environment); to prove the real thing, register one inexpensive domain for yourself. |

The API endpoint (`https://be.osir.com`) is deliberately **not** an admin setting, so someone with access to
your admin panel cannot redirect your API key to another server. Two server-level constants can override it,
and they belong in a development installation only — never in production:
- `OSIR_REGISTRAR_API_URL` (https only);
- `OSIR_REGISTRAR_CA_FILE`, which replaces the trusted certificate authorities for the API connection.

The development stack described under [Development environment](#development-environment) sets both for you,
so the adapter talks to a local mock of the OSIR API instead of the real one.

## Premium domains

Registries price some names differently from the rest of their TLD — usually far above it, sometimes well
below (numeric `.xyz` names cost under a dollar). FOSSBilling sells every name of a TLD at one price, so by
default this plugin refuses premium names: you would charge your standard price and pay whatever the registry
asks.

To sell the cheap ones, turn on **Allow premium domains within the cost limit** *and* set a **maximum cost per
year**. Both are required: the limit is the only thing that makes a premium name safe, so without it premium
names stay refused.

- **At checkout**, a premium name is offered only if OSIR's price for it is at or below your limit. Anything
  dearer is not shown as available, so a customer can never pay for a name that could not then be registered.
- **At registration**, the price is checked again against the limit, as for any other name.
- **At renewal and transfer**, the same limit applies to OSIR's renewal or transfer quote. This is the case
  that matters most: a name that is cheap in its first year can renew at the premium tier, and the limit stops
  that renewal instead of letting it cost you more than you charge.
- Anything that cannot be priced with certainty is refused, as always.

Set the limit at or below what you charge for the TLD, and a premium name can never cost you more than a
standard one. A refused renewal leaves the order for an administrator: renew it at OSIR by hand, raise the
limit, or let it go.

## Importing from OSIR

The **OSIR import** module adds **System → OSIR import**, with two steps. Both only *read* from OSIR:
nothing is registered, renewed or charged.

**1 · TLDs and prices.** Load OSIR's catalog (about 450 TLDs), filter or search, select TLDs and set your
markup: a percentage, plus an optional fixed amount, rounded up to .99 or to a whole amount if you like.

- *Your cost* is OSIR's own quote for your account: the registry's price for a standard name plus the ICANN
  fee and OSIR's fee, per year. The catalog's list price is shown next to it for orientation only.
- First-year promotions are ignored, because FOSSBilling keeps one price per TLD.
- OSIR has no renewal or transfer quote for a name you do not hold, so those two costs are the catalog price
  plus the same fees. When the registry's live price is higher than the catalog says, they are raised by the
  same ratio and marked ⚠: check those before selling. A renewal or transfer dearer than the registration,
  or a TLD with a running promotion, is marked ⚠ too: its fee is estimated on the high side.
- **Preview prices** shows cost and selling price without saving anything. **Import selected** creates the
  TLDs on the OSIR registrar, with the price you previewed. TLDs already on OSIR are re-priced only if you tick
  *Also re-price*. TLDs assigned to another registrar are never changed.
- Premium names are refused at checkout (see below), whatever the TLD price.

**2 · Domains.** Load the domains of your OSIR account, choose a FOSSBilling client and select domains. Each
becomes an **active** order of that client, for one year, at the TLD's renewal price, with:
- the expiry date, nameservers and registrant contact stored at OSIR (the client's own details are used if OSIR
  has no registrant);
- no pending registration: activating the order again cannot register the name.

FOSSBilling then invoices the renewal before the expiry date, and a paid renewal is carried out and charged
at OSIR like any other. Only active domains with a known expiry can be imported; domains FOSSBilling already
has are shown with their order instead. A domain whose renewal is unpaid at OSIR (auto-renew grace period) is
refused: the registry has already moved its expiry a year ahead, so FOSSBilling would not invoice it in time.
Renew it at OSIR first. Import the TLDs first. For TLDs with a minimum renewal period above one year, the
order renews for that period. Re-pricing a TLD also changes the renewal price of its existing orders.

**Currencies.** OSIR invoices in USD, and FOSSBilling stores TLD prices in its default currency. You do not
have to make USD your default: add USD under **Settings → Currencies** and the import converts OSIR's prices
with the rate you have there (rounded up to the cent, so a converted cost is never under what OSIR charges).
The page says which currency it is pricing in and at what rate. If your default *is* USD there is nothing to
do. Without USD among your currencies there is no rate to convert with, and the page says so rather than
guess. Like everything else, the import does not work while Test Mode is on.

The module needs the **Use the OSIR import** staff permission, plus **Manage TLDs** to import TLDs, and order
and domain management to import domains.

## DNS in the client area

Clients manage the DNS records of a domain they hold through you at `/osir/dns/<order id>`: list, add, edit and
delete A, AAAA, CNAME, MX, TXT, SRV, CAA, NS, PTR and NAPTR records.

![The DNS page in the client area: the zone's records, with the domain's own SOA and NS rows managed by OSIR](docs/screenshots/client-dns.png) There is nothing to sell or invoice — the
page belongs to the domain order itself — and no extra setting: it uses the same API key as the registrar.

What it enforces:

- The domain comes from the client's own active order (FOSSBilling's own ownership check), never from the
  request. OSIR checks ownership again on every call, so a client can only ever reach their own domains.
- The zone apex belongs to OSIR: the SOA record and the domain's own NS records are shown but cannot be changed
  (NS records for sub-zones can). Nameservers are changed on the domain page, as before.
- Records are validated before anything is sent, and adding one carries an idempotency key, so a retry after a
  timeout cannot create it twice.
- If the domain does not use OSIR's nameservers, the page says so: the records are stored but do not resolve.

The page needs the module to be activated under **Extensions**, and the domains to be registered through the
OSIR registrar. It is not shown for domains at another registrar.

### Linking to the DNS page

The OSIR theme already does this: from 1.2.1 its domain page has a **DNS** tab beside Nameservers, and from
1.6.0 that tab appears **only on domains OSIR manages**.

On any other theme you add the link yourself, because the domain page cannot be extended by a module. Copy
`modules/Servicedomain/templates/client/mod_servicedomain_manage.html.twig` into `themes/<your theme>/html/`
if you have not already, and put **one line** in the tab bar:

```twig
{% include 'mod_osir_dns_link.html.twig' ignore missing with {'order_id': order.id} only %}
```

That template ships with the module and shows the link only when this plugin really manages that domain's
DNS — an active order, on an OSIR registrar, with Test Mode off. **A domain on any other registrar renders
nothing**, which is what a shop with more than one registrar needs: no DNS tab on domains whose records OSIR
does not hold. It decides from the order alone and asks OSIR nothing, so it costs no API call per page view.

Two options, both optional:

```twig
{# your theme's own class for a tab, and your own wording #}
{% include 'mod_osir_dns_link.html.twig' ignore missing with {'order_id': order.id, 'class': 'list-group-item', 'label': 'DNS records'|trans} only %}
```

`ignore missing` is what makes the line safe to leave in a theme for good: remove the plugin and it renders
nothing instead of breaking the page. `only` stops the partial picking up a `class` or `label` that happens
to exist in your theme's scope. Deactivating the module under **Extensions** is handled inside the template,
which checks that first — and so is a missing `order_id`, which renders nothing rather than failing the page.

**Upgrading from 1.5.x or older:** if you pasted the old raw `<a class="nav-link" href='{{ "osir/dns/…" }}'>`
line into a theme, replace it with the include above. The old line shows the DNS tab on *every* domain,
including domains at your other registrars.

If you would rather write the condition yourself — for instance to put the link somewhere the include does not
fit — this is what it comes down to:

```twig
{% if guest.extension_is_on({'mod': 'osir'}) and client and client.osir_dns_available({'order_id': order.id}) %}
    <a class="nav-link" href='{{ "osir/dns/#{order.id}"|url }}'>{{ 'DNS'|trans }}</a>
{% endif %}
```

The order of those three matters: Twig stops at the first false one, so the module's endpoint is never called
when the module is off. `osir_dns_available` answers `true` or `false` and never raises — a client's own
order on OSIR is `true`, anything else (another registrar, Test Mode, an inactive order, somebody else's
order) is `false`.

## ClientFence

[ClientFence](https://www.clientfence.com) is a fork of FOSSBilling, and this plugin supports it officially.
Its registrar contract is the same one — `Registrar_AdapterAbstract` with the same methods, `Registrar_Domain`,
`Model_*` — so the same code runs there with the framework class names rewritten. The release carries a
separate archive for it, built from the same sources and tested the same way.

Install `osir-clientfence-registrar-<version>.zip` exactly as on FOSSBilling: verify the checksum, extract it
into your ClientFence root (it adds only `library/Registrar/Adapter/Osir*` and `modules/Osir`), install **Osir**
under **Domain Management → Registrars**, add your API key, and activate the **OSIR domains** module under
**Extensions**. `osir-doctor` works there too and reports your ClientFence version. On a ClientFence older
than 1.0.62 the registrar still works; the two capabilities below are simply not there to use.

ClientFence adds two optional capabilities to the registrar contract, and this plugin implements both:

- **TLDs and prices.** Under **Domain Registration → OSIR → TLDs and prices**, ClientFence fetches OSIR's
  price list itself (the cost of one year per action in USD, fees included, ten TLDs per call until the list
  is complete), applies your markup, rounding and currency rate, shows every TLD with its old and new price,
  and writes the ones you tick. Its scheduled sync is off until you turn it on — remember that re-pricing a
  TLD also changes what existing domains of that TLD pay at their next renewal. A TLD OSIR cannot quote
  right now is left out of the list and logged, so an existing price is never overwritten with a guess.
  The plugin's own **OSIR import** page still works on both platforms and is the one to use on FOSSBilling;
  it also previews prices and imports the domains you already hold.

  **Read this before you use it on a large catalogue.** OSIR has no bulk price list, so pricing a TLD costs
  one live quote, and every quote counts against your account's registry budget: **600 registry checks per
  hour**, shared with the availability checks your own customers' domain searches make. A complete refresh of
  OSIR's ~470 extensions is ~470 of those checks — it would use up most of that hour and leave your shop's
  search failing. So:

  - price the TLDs you actually sell, by naming them, rather than refreshing the whole list;
  - for a large portfolio, use the plugin's own **OSIR import** page instead: it quotes only the TLDs you
    tick, which is why it answers instantly;
  - leave the scheduled sync off unless it covers few enough TLDs to fit in that budget comfortably.

  **Only the registration cost is quoted.** OSIR does not quote a renewal or a transfer for a name that is
  not in your account, so those two are its list price plus the same fees, raised when the live registration
  price is higher. If a registry raises renewals without raising registrations, the renewal cost here can be
  below what you will actually pay. The TLDs whose figures were worked out that way are named in the system
  log each time, and applying prices is a decision worth keeping in your own hands.
- **Transfer tracking.** An incoming transfer stays pending until the registry has actually moved the
  domain, instead of counting as done when OSIR accepts the request. A rejection fails the order with
  the date and the other registrar, as long as OSIR still lists it among the last 100 incoming transfers;
  anything unclear keeps the order pending, and ClientFence tells staff after 14 days of that.

Two differences worth knowing:

- **Use ClientFence's own theme.** The OSIR theme in this repository is built on FOSSBilling's Huraga, which
  ClientFence does not ship — and its pages carry inline scripts that ClientFence's script policy would
  block. Install only the registrar archive there.
- **The DNS page needs a link.** ClientFence has no extension point for adding a tab to the domain page, so
  with the stock palisade theme the page is reachable at `/osir/dns/<order id>` but nothing points to it. To
  add the link, copy `themes/palisade/html/mod_servicedomain_manage.html.twig` into your own theme and put
  one line beside the other tabs:

  ```twig
  {% include 'mod_osir_dns_link.html.twig' ignore missing with {'order_id': order.id} only %}
  ```

  A theme upgrade overwrites that file, so re-apply it after one. See
  [Linking to the DNS page](#linking-to-the-dns-page) for what that line does and how to style it.

## Optional: the OSIR client theme

Each [release](https://github.com/Osir-Inc/fossbilling-osir/releases/latest) also has `osir-fossbilling-theme-<version>.zip` under **Assets**, a client-area theme in OSIR's design (a domain search
home page, violet primary actions, Geist fonts). It is independent of the registrar: use it, adapt it, or ignore it.
See [theme/README.md](theme/README.md).

## How domains behave

| FOSSBilling action | What happens at OSIR |
|---|---|
| Domain search / checkout | Live availability check. **Premium names are refused** unless they are allowed within your cost limit (see [Premium domains](#premium-domains)): FOSSBilling has no premium pricing, so you would otherwise sell at the standard price while paying the premium price. If the check cannot be completed, the customer is asked to retry; such a check is never reported as "available" or "taken". |
| Order activation (register) | The registrant contact is validated first. An incomplete contact (name, address, city, country, e-mail or phone missing) stops the registration with a clear message. Then the price is checked (if you set a limit), and the domain is registered with your nameservers. OSIR's own auto-renew is switched off, because FOSSBilling owns the renewal cycle. |
| Order activation (transfer) | Starts the transfer with the auth code the customer entered. While the transfer is pending, syncs report "pending transfer". A wrong auth code is reported as such. |
| Renewal | The registry state is read first. See [Renewals](#renewals). |
| Sync / cron | Updates the expiry date, nameservers, lock and privacy from the registry. Contact data stays as FOSSBilling has it. A domain that is no longer in your OSIR account (transferred away, deleted) keeps FOSSBilling's data, and the log records an error. |
| Nameservers, lock, privacy, contacts, transfer code | Applied at OSIR. An unchanged nameserver set is not re-sent. |
| Cancelling or deleting an order | **The domain is not deleted.** OSIR does not allow deletion through the API, so the domain runs until it expires. The log records a warning. Contact OSIR support if a domain must be deleted within the registry grace period. |

### Restricted and premium TLDs

The import page marks some TLDs **restricted** or **premium**. Those are OSIR's own catalogue flags, and
they do not stop you selling the TLD:

- **restricted** means the registry has registration rules — local presence, a document, an eligible
  category. `.al` and its second levels (`.com.al`, `.net.al`, `.org.al`) are marked this way, and they
  import and sell normally. What the flag tells you is that the *registry* may refuse an individual name,
  and that message reaches the customer at registration, not at checkout.
- **premium** means the TLD has premium names, which are refused at checkout unless you allow them within
  a cost limit (see [Premium domains](#premium-domains)). Ordinary names on that TLD are unaffected.

### Renewals

Renew **before** the expiry date. If a domain expires unpaid, most registries renew it automatically. OSIR
then waits up to 45 days for payment and parks the domain's nameservers in the meantime. When the renewal is
paid in FOSSBilling during that window, the adapter pays that auto-renewal and the domain returns to normal.
Only a 1-year renewal is possible at that point; a longer term can be added afterwards.

A renewal is refused, with a message for the administrator, when:
- the domain is already in the redemption period (a restore through OSIR support is needed);
- FOSSBilling has no expiry date for it (run **Sync** once, then renew).
- the FOSSBilling order has no expiry date (an order created by hand without a billing period): set its period and
  expiry date first. Without it, a retried renewal could not be told apart from a new one.

### Contact changes

Contact changes are stored at OSIR. Depending on the TLD, the change may not appear in public WHOIS/RDAP
right away. For a change of the legal registrant (ownership), contact OSIR support.

### Things FOSSBilling does that you should know about

- **Failed activations are only logged.** When an order is created with "activate immediately", FOSSBilling
  only logs a failed activation, and the order is left in **Failed setup**. Check those orders. Activating one
  again is safe (see below).
- **The expiry sync is all-or-nothing.** FOSSBilling's monthly expiry sync only counts as done when every domain
  synced. That is why a domain that has left your OSIR account is skipped with an error in the log, instead of
  failing the whole run.
- **Unresolved renewals pause expiry syncing.** While a renewal order is in **Failed renew**, a sync does not
  copy a registry expiry that has jumped ahead, because that jump may be the failed renewal having gone through
  after all. Retry the renewal: the adapter recognises it and does not charge again. Normal syncing resumes
  once the order is active.

## How it keeps your balance safe

- **Retries do not repeat a charge.** Registrations, renewals and transfers carry an idempotency key made of
  the FOSSBilling order, the environment and, for renewals, the order's expiry date. If a request is repeated
  (a timeout retry, a cron re-run, a second click), OSIR answers it with the outcome of the first attempt
  instead of charging again.
- **Retries are proven, not guessed.** When a domain is already registered or a transfer is already pending,
  the adapter accepts it as this order's work only if OSIR proves it with that order's key. Otherwise it stops
  and leaves the order for an administrator. Two orders for the same name, or a domain you registered by hand,
  never end up attached to the wrong order.
- **Renewals are guarded twice.** They are protected against being applied twice (even when a sync happened in
  between), and against being skipped when the registry auto-renewed (see above).
- **Prices are checked before anything is charged.** Premium registrations are refused, and so is any price
  above your **cost limit**. Premium registration, renewal and transfer prices are refused too, unless
  [premium names are allowed within that limit](#premium-domains).

## Data sent to OSIR

For registrations, transfers and contact changes the adapter sends the domain contact that FOSSBilling holds
for the order: name, company, address, e-mail and phone. It also sends the domain, period, nameservers and,
for transfers, the auth code. OSIR is the registrar and passes the registrant data to the registry as ICANN
and the registry require. Nothing else from FOSSBilling (payments, other customers) is sent.

## Security

- **TLS:** certificate and host verification are always on, with TLS 1.2 or newer. Redirects are never
  followed, so the API key is never sent anywhere but the OSIR API.
- **API key:** sent only in the `X-API-Key` header. It is never logged and never put in exceptions. Inside the
  adapter it is held only in an opaque object that cannot be dumped or serialised; the adapter drops its
  plain-text copy of the settings once that object exists.
- **Logs:** they never contain the API key, and the adapter never logs auth codes. E-mail addresses and phone
  numbers are masked, including inside OSIR's error texts. Log lines cannot be forged with newlines or control
  characters.
- **Input:** every domain name is validated and normalised (IDN to punycode) before use, so user input can
  never change an API path. Responses larger than 2 MB are refused.
- **Error messages:** those shown to your customers never contain account details, such as your balance.
  Errors from the connection or from OSIR carry a reference id, and the administrator log has the details under
  the same id.
- **Direct HTTP requests:** the adapter's PHP files do nothing when requested directly over HTTP (for example
  on nginx setups without FOSSBilling's `.htaccess` rules). The diagnostics script refuses to run outside the
  CLI. The documentation files shipped inside the adapter folder can still be downloaded on such setups;
  they contain nothing secret.

Report vulnerabilities privately; see [SECURITY.md](SECURITY.md).

## Troubleshooting

Run the diagnostics as the web server user from the FOSSBilling root:

```sh
sudo -u www-data php library/Registrar/Adapter/Osir/bin/osir-doctor.php
sudo -u www-data php library/Registrar/Adapter/Osir/bin/osir-doctor.php --domain=example.com
```

It checks the FOSSBilling version, the configuration, TLS, the API key, your balance and, optionally, one
domain. It only reads and never changes anything. It exits with status 1 when a check fails, and 2 when it
cannot run at all.

**"The OSIR plugin's files come from two different releases"**, or PHP reporting a class such as
`Osir\FossBilling\Config\SettingsResolver` or `Osir\FossBilling\Support\SafeLogger` as not found, or an
`undefined method …\Osir\Service::dnsOverview()`: the upload left one half of the plugin on an older release.
Delete the three paths listed under [Upgrading](#upgrading), upload the archive again, and restart PHP.
`osir-doctor` shows the adapter's and the module's version side by side.

Errors from the connection or from OSIR end with `Reference: <id>`. Search the FOSSBilling log (**System →
Logs**, or `data/log/`) for that id to see what OSIR answered, and quote it to OSIR support. Other messages,
such as an incomplete contact or a price above your limit, explain themselves.

## Development environment

**There is no OSIR sandbox and no test keys.** OSIR's own test switch changes only which registry connection
is used — the balance, invoices, e-mails and DNS zones stay real — so this plugin accepts only `osir_live_…`
keys and refuses to run while FOSSBilling's Test Mode is on. A test setting that quietly spends money is worse
than no test mode at all.

Instead, this repository ships a development environment you can run yourself: FOSSBilling, a database and a
**mock of the OSIR API**, in Docker, with nothing of yours at OSIR involved.

```sh
git clone https://github.com/Osir-Inc/fossbilling-osir
cd fossbilling-osir
make up && make install
```

FOSSBilling is then on `http://127.0.0.1:18480`, with the admin credentials in `dev/.env`. Install **Osir**
under **Domain Management → Registrars** and paste the key the mock accepts:

```
osir_live_E2eLiveKeyAAAAAAAAAAAAAAAAAAAAAAAAAAAAA
```

Keep Test Mode off, activate the **OSIR domains** module, and then work as you would live: import TLDs,
register, renew, transfer, edit DNS. Nothing reaches a registry and nothing is charged. The mock answers every
endpoint this plugin uses, over verified TLS, and makes the awkward cases easy to reach: names beginning
`taken-`, `premium-`, `bargain-`, `outage-`, `mine-` or `foreign-` behave as registered, premium, cheaply
premium, unreachable, already in your account or owned by another OSIR customer, and `/__mock/faults` forces a
lost answer *after* a registration was committed. `make e2e` runs this repository's own end-to-end suite
against your stack, `make doctor` reports its health, and [dev/README.md](dev/README.md) documents the rest.

The mock is our test double, maintained for those tests rather than sold as a product: OSIR's API
documentation remains the contract, and the mock cannot prove your API key, your balance or your invoicing.

### Testing against the real API

When you want to prove the real thing, use a **separate API key** for the development installation — ideally
on its own OSIR account with a small balance — set a **maximum cost per year**, and register one inexpensive
domain. Three things to know first:

- the registration is real, with real WHOIS data and a real renewal date;
- OSIR cannot delete a domain through the API, so a test domain stays in the account until it expires;
- domain searches and price quotes count against your account's hourly registry budget (600 checks), which
  your live shop's own searches share — another reason to keep development on its own key.

## Development

The repository contains a complete, isolated development stack: FOSSBilling, MariaDB and a TLS mock of the
OSIR API, all in Docker, with unit tests, static analysis and an end-to-end suite. See [dev/README.md](dev/README.md).
Contributions are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md).

```sh
make test analyse cs     # unit tests (PHPUnit), PHPStan (max + strict), coding style
make up install e2e      # FOSSBilling + mock OSIR, end-to-end suite
```

## License

Apache License 2.0; see [LICENSE](LICENSE).
