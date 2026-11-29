# Exchange Converter for Magento 2

`ShubhamCodes_ExchangeConverter` adds a storefront page at `/exchangeconverter/`. Buyers can enter an amount, select a currency pair, swap direction, and explore published Frankfurter reference rates. Conversion is informational. Catalogue and checkout prices continue to follow Magento’s currency settings.

[User guide (PDF)](docs/exchange-converter-user-guide.pdf) · [Test and API screenshots](docs/evidence/)

## Features

- Convert an amount and swap currencies while keeping the entered amount.
- View the latest reference rate and its publication date for the selected pair.
- Explore three chart views and look up individual daily rates.
- Choose a publishing institution or use the blended rate.

### Reading the charts

Select a currency pair and a 7-, 30- or 90-day window. Rates are expressed in **To currency units per one From currency unit**. For EUR → USD, a higher rate means one euro buys more dollars.

| View | How to read it |
| --- | --- |
| Trend | The line shows the rate on each observation date. Period change compares the first and last observations. Lowest and highest rate use the same window. |
| Changes | Each bar shows the percentage move from the preceding observation. A gap between publication dates still represents one move. |
| Distribution | Each observation counts once in a rate range. The number beside each bar is the count. **Latest in period** marks the range containing the last observation. |

Switching chart views reuses the loaded history. Open **Daily rates** for exact values, newest first. Open **Currency details and rate sources** to select a publishing institution or inspect coverage. The default uses Frankfurter’s blended rate. Available dates depend on the pair and source.

## Storefront walkthrough

![Desktop walkthrough showing conversion, currency swap, chart views, daily rates and source selection](docs/exchange-converter-walkthrough.gif)

## Module requirements and dependencies

Use Magento Open Source or Adobe Commerce on the 2.4.8 or 2.4.9 release line. Choose a PHP version supported by your Magento release and the module’s [Composer requirements](composer.json). The module uses the Magento LUMA theme, browser JavaScript, PHP cURL and outbound HTTPS access to `api.frankfurter.dev`. Frankfurter requires no API key.

The package accepts PHP 8.3.x, 8.4.x or 8.5.x, subject to the Magento release’s own constraints. The module depends on the Magento Framework, Backend, Config, Store, Theme, Web API and GraphQL components, the LUMA theme, PSR logging and the GraphQL PHP library. The charts render in the browser using the module’s own JavaScript.

## Tested environment

| Component | Evaluation environment |
| --- | --- |
| Platform | Adobe Commerce 2.4.9 on DDEV |
| Runtime | PHP 8.5.12 |
| Storefront | Magento LUMA in Chrome, including desktop and mobile viewport checks |
| Test tools | PHPUnit 12.5.35 and Magento Functional Testing Framework 6.0.1 |

## Installation steps

Place the module in `app/code/ShubhamCodes/ExchangeConverter/`, with `registration.php` directly inside that directory. Run the following commands from the Magento root.

Enable the module and apply Magento setup:

```sh
bin/magento module:enable ShubhamCodes_ExchangeConverter
bin/magento setup:upgrade
bin/magento cache:clean config layout block_html full_page
```

For production deployments, include DI compilation and static content deployment for `Magento/luma` and the store’s active locales.

## Storefront URL

Open **Exchange Converter** in the storefront footer or append `exchangeconverter/` to the store-view base URL. For example, a store at `https://shop.example.com/` serves the converter at `https://shop.example.com/exchangeconverter/`.

## Admin configuration

Open **Stores → Settings → Configuration → General → Exchange Converter**. Select the website or store view before saving. To delegate access, grant the role **Configure Exchange Converter** (`ShubhamCodes_ExchangeConverter::settings`).

| Setting | Default | Purpose |
| --- | --- | --- |
| Enabled | Yes | Controls the converter page, footer link and converter API access for the store. |
| Default From / To currency | EUR / USD | Sets the initial pair. The selectors fall back to available codes if a default is absent from the catalogue. |
| Rate cache lifetime | 60 minutes | Caches rate responses for 1–1,440 minutes. The publication date identifies when the provider issued the rate. |

![Magento Admin Exchange Converter configuration showing the enable switch, default currency pair and rate cache lifetime](docs/admin-configuration.png)

## Security notes

- Magento checks the configuration ACL when an administrator edits converter settings. The public APIs expose read-only reference data for enabled store views.
- The server contacts a fixed Frankfurter HTTPS endpoint. Redirects are disabled, with a two-second connection timeout and a six-second request timeout per attempt.
- The service checks currencies against the provider catalogue and limits history to 7, 30 or 90 days. The provider adapter validates observations before caching them. The storefront renders provider labels as text.

## REST and GraphQL

The storefront loads store-scoped REST data. Headless clients can use REST or GraphQL. Both call the same [PHP service contract](Api/ExchangeRateServiceInterface.php), which applies the store configuration and rate rules.

All four REST routes accept anonymous GET requests under `/rest/<store-code>/V1/exchange-converter`. The corresponding GraphQL fields are available at `/graphql`. Send the Magento `Store` header to select a store view.

| REST path | GraphQL field | Returns |
| --- | --- | --- |
| `/currencies` | `exchangeConverterCurrencies` | Currency codes and names |
| `/latest/EUR/USD` | `exchangeConverterLatest` | Base, quote, publication date and rate |
| `/history/EUR/USD/30` | `exchangeConverterHistory` | Chronological observations for the selected period |
| `/details/EUR/USD` | `exchangeConverterPairDetails` | Currency profiles, available coverage and rate sources |

For an institution-specific result, pass a supported source key on latest, history or details, for example `?source=ECB` in REST or `source: "ECB"` in GraphQL. A successful history response can be empty. REST uses HTTP 400 for invalid input, 404 for a disabled feature or missing published pair, and 503 for provider unavailability. GraphQL clients should inspect the response’s `errors` array. See the [REST routes](etc/webapi.xml) and [GraphQL schema](etc/schema.graphqls) for the contracts.

## Testing

Run from the Magento root with development dependencies installed.

```sh
module_dir=app/code/ShubhamCodes/ExchangeConverter
vendor/bin/phpunit --no-extensions -c dev/tests/unit/phpunit.xml.dist "$module_dir/Test/Unit"
```

The [MFTF scenarios](Test/Mftf/Test/) cover amount conversion, rate lookup and swap, history periods and source selection. Use an enabled English-language test store, working Frankfurter access and Selenium Chrome. Initialize MFTF with `vendor/bin/mftf build:project` if needed. Configure the store URL and Selenium connection in `dev/tests/acceptance/.env` and configure the project’s MFTF credential storage before running:

```sh
vendor/bin/mftf run:test -f StorefrontCurrencyAmountConversionTest StorefrontExchangeRateAndSwapTest StorefrontExchangeRateHistoryTest StorefrontExchangeRateSourceTest
```

The [Admin ACL integration test](Test/Integration/ExchangeConverterConfigAclTest.php) exercises configuration access and persistence. Run it through Magento’s integration test framework with a dedicated test database.

## Uninstall steps

Run these steps from the Magento root. Back up any documentation or evidence you want to keep before removing the module directory.

1. Run `bin/magento module:disable --clear-static-content ShubhamCodes_ExchangeConverter` while the module files are present.
2. Remove only the `app/code/ShubhamCodes/ExchangeConverter/` directory from your deployment.
3. Run `bin/magento setup:upgrade`.

After removal, follow your production compilation and static deployment process and run `bin/magento cache:clean config layout block_html full_page`. Verify that the footer link is gone and the converter URL returns a 404. The module creates no database tables. Previously saved configuration values under `exchangeconverter/display/` can persist after removal.
