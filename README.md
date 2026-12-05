# Campaign Name Check for Matomo

Checks campaign names and campaign parameters (utm_*, mtm_*, pk_*) against a naming scheme per website and lists every value that breaks it, with a suggested fix.

Author: [Nam Tran](https://nam-tran.de) · Deutsche Beschreibung weiter unten.

## Description

Campaign reports are only as good as the links behind them. "Newsletter", "newsletter" and "news letter" end up as three campaigns, a medium called "e-mail" sits next to "email", and a campaign without a source cannot be assigned to a channel.

Campaign Name Check adds the report **Acquisition > Campaign Name Check**. It lists every campaign value of the selected period that does not follow the naming scheme of the website:

* capital letters, spaces, umlauts and characters that are not allowed
* empty parts in the name (double, leading or trailing separators) and names with too few parts
* names that do not match an optional pattern (regular expression)
* sources and mediums that are not on the list of allowed values
* missing campaign name, source or medium
* spelling variants of the same value, for example `spring_sale`, `spring-sale` and `Spring Sale`

Each row shows the parameter, the issues, a suggested spelling and the number of visits, so the most important links get fixed first. The report supports periods, date ranges and segments and can be exported like every Matomo report.

The naming scheme is set per website under **Administration > Websites > Manage**: lowercase only, no spaces, no umlauts, allowed separators, allowed sources, allowed mediums, minimum number of parts and an optional pattern for the campaign name. A template for such a scheme (in German) is the [UTM naming scheme on nam-tran.de](https://nam-tran.de/werkzeuge/utm-namensschema/).

**Data sources**

* Matomo core: campaign name and keyword from the archived campaign report. Matomo stores these values in lowercase, so the case check has no effect.
* With the free plugin [Marketing Campaigns Reporting](https://plugins.matomo.org/MarketingCampaignsReporting): name, source, medium, keyword and content, read from the campaign columns of the visit log for the selected period and compared case-sensitively. Capital letters are only visible if "Keep campaign parameter capitalisation" is enabled in that plugin.

**Privacy:** the plugin makes no external requests, loads no external assets and stores nothing besides the website settings. It reads data that is already in your Matomo database.

## Requirements

* Matomo 6 (plugin version 6.x) or Matomo 5 (plugin version 5.x)
* Optional: Marketing Campaigns Reporting for source, medium and content

## Installation

1. Download the version for your Matomo from GitHub: a tag that starts with `6.` for Matomo 6, a tag that starts with `5.` for Matomo 5 (see [Tags](https://github.com/tranpfm-a11y/plugin-CampaignNameCheck/tags)). Once Matomo has approved CampaignNameCheck for the Marketplace, you can also install it under **Administration > Platform > Marketplace**.
2. As a Super User, open **Administration > Plugins > Manage Plugins** and click **upload a plugin in .zip format**. Uploading works only if `enable_plugin_upload = 1` is set in the `[General]` section of `config/config.ini.php`; set it back to `0` afterwards. For a manual installation, copy the folder to `plugins/CampaignNameCheck` (the folder must be named `CampaignNameCheck`) and activate the plugin under **Administration > Plugins > Manage Plugins**.
3. Open **Administration > Websites > Manage**, edit a website and adjust the naming scheme.

## API

* `CampaignNameCheck.getIssues` (`idSite`, `period`, `date`, `segment`, `showAll`): all campaign values that break the scheme. With `showAll=1` also the values that follow it. Requires view access.
* `CampaignNameCheck.getDataSource` (`idSite`): which data source is used and whether it keeps capital letters.

## Development

The checking logic in `Checker/` has no Matomo dependencies. Unit tests: `tests/Unit/`, run them inside Matomo with `./console tests:run CampaignNameCheck` or standalone with `dev/run-tests.sh` (Docker).

---

## Deutsch

Prüft Kampagnennamen und Kampagnenparameter (utm_*, mtm_*, pk_*) gegen ein Namensschema pro Website und zeigt jeden Wert, der davon abweicht, mit einem Korrekturvorschlag.

Der Bericht **Akquisition > Kampagnennamen-Prüfung** listet Großbuchstaben, Leerzeichen, Umlaute, nicht erlaubte Zeichen, leere Namensteile, zu wenige Teile, Abweichungen vom Muster, unbekannte Quellen und Medien, fehlende Pflichtwerte und Schreibvarianten desselben Werts. Das Schema stellst du pro Website unter **Administration > Websites > Verwalten** ein. Eine Vorlage dafür ist das [UTM-Namensschema auf nam-tran.de](https://nam-tran.de/werkzeuge/utm-namensschema/).

Ohne weitere Plugins prüft es Kampagnenname und Keyword aus dem Kampagnenbericht von Matomo (dort immer kleingeschrieben). Mit dem kostenlosen Plugin Marketing Campaigns Reporting kommen Quelle, Medium und Inhalt dazu, mit Groß- und Kleinschreibung. Das Plugin stellt keine externen Anfragen und speichert nur die Einstellungen der Website.

Installation: Lade die passende Version von GitHub (Tag mit `6.` für Matomo 6, mit `5.` für Matomo 5) und lade die ZIP-Datei als Super User unter **Administration > Plugins > Plugins verwalten** hoch. Dafür muss `enable_plugin_upload = 1` in `config/config.ini.php` stehen, danach wieder `0`. Im Matomo Marketplace steht das Plugin erst nach der Freigabe durch Matomo.

## License

GPL v3 or later, see [LICENSE](LICENSE).

## Author

Nam Tran, Google Ads and tracking, Munich: [nam-tran.de](https://nam-tran.de)

Help with Matomo setup, campaign tracking or audits (in German): [Matomo consulting](https://nam-tran.de/matomo-experte/).
