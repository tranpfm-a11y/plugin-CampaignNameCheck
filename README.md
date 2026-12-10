# Campaign Name Check for Matomo

Check recorded campaign values (`utm_*`, `mtm_*`, `pk_*`) against a naming scheme for each website. The report flags deviations and suggests corrections.

Author: [Nam Tran](https://nam-tran.de) · Deutsche Beschreibung weiter unten.

## Description

Campaign reports are only as good as the links behind them. "Newsletter", "newsletter" and "news letter" end up as three campaigns, a medium called "e-mail" sits next to "email", and a campaign without a source cannot be assigned to a channel.

Campaign Name Check adds the report **Acquisition > Campaign Name Check**. For the selected period it flags the following issues in the available campaign data.

* capital letters, spaces, umlauts and characters that are not allowed
* empty parts in the name (double, leading or trailing separators) and names with too few parts
* names that do not match an optional pattern (regular expression)
* sources and mediums that are not on the list of allowed values
* missing campaign name, source or medium
* spelling variants of the same value, for example `spring_sale`, `spring-sale` and `Spring Sale`

Each row shows the parameter, the issues, the number of visits and a suggested spelling when available, so the most important links get fixed first. The report supports periods, date ranges and segments and can be exported like every Matomo report.

The naming scheme is set per website under **Administration > Websites > Manage**: lowercase only, no spaces, no umlauts, allowed separators, allowed sources, allowed mediums, minimum number of parts and an optional pattern for the campaign name. A template for such a scheme (in German) is the [UTM naming scheme on nam-tran.de](https://nam-tran.de/werkzeuge/utm-namensschema/).

**Data sources**

* Matomo core: campaign name and keyword from the archived campaign report. Matomo stores these values in lowercase, so the case check has no effect.
* With the free plugin [Marketing Campaigns Reporting](https://plugins.matomo.org/MarketingCampaignsReporting): name, source, medium, keyword and content, read from the campaign columns of the visit log for the selected period and compared case-sensitively. Capital letters are only visible if "Keep campaign parameter capitalisation" is enabled in that plugin.

**Privacy.** The plugin makes no external requests, loads no external assets and stores nothing besides the website settings. It reads data that is already in your Matomo database.

With Marketing Campaigns Reporting, the report reads up to the 5,000 most visited combinations of name, source, medium, keyword and content per request. Counts and spelling variants reflect those combinations. Deleting raw visit logs removes those visits from this report. Use a shorter period to inspect less frequent values. To apply a suggestion, edit the original tracking link. Past visits retain their recorded values.

## Installation and configuration

1. Choose the source ZIP for your Matomo On-Premise version. Use a `6.x` plugin tag for Matomo 6 (PHP 8.1+) or a `5.x` tag for Matomo 5 (PHP 7.2.5+). [GitHub tags](https://github.com/tranpfm-a11y/plugin-CampaignNameCheck/tags)
2. As a Super User, upload the ZIP under **Administration > Plugins > Manage Plugins**. ZIP upload requires `enable_plugin_upload = 1` under `[General]` in `config/config.ini.php`. Restore the previous value after the upload. For manual installation, extract the archive so that `plugin.json` is at `plugins/CampaignNameCheck/plugin.json`. Activate **CampaignNameCheck** under **Manage Plugins**. Once Matomo lists the plugin, installation is also available under **Administration > Platform > Marketplace**.
3. Edit the website under **Administration > Websites > Manage**. For example, enter `newsletter` as an allowed source and `email` as an allowed medium. Enter one value per line. An empty list skips that check. Save the settings and open **Acquisition > Campaign Name Check** for the period you want to inspect.

## API

* `CampaignNameCheck.getIssues` (`idSite`, `period`, `date`, `segment`, `showAll`): issues found in the selected data. With `showAll=1` also the values that follow it. Requires view access.
* `CampaignNameCheck.getDataSource` (`idSite`): which data source is used and whether it keeps capital letters. Requires view access.

## Development

From a Git checkout, run `dev/run-tests.sh` with Docker. It lints the plugin and runs the PHPUnit tests for `Checker/` with synthetic campaign values. The report and API have also been exercised on local Matomo 5.14.3 and 6.0.0 installations with demo visits, with and without Marketing Campaigns Reporting.

---

## Deutsch

Prüfe erfasste Kampagnennamen und Kampagnenparameter (`utm_*`, `mtm_*`, `pk_*`) gegen ein Namensschema je Website. Der Bericht zeigt Abweichungen, die Zahl der betroffenen Besuche und, soweit ableitbar, eine passende Schreibweise.

Der Bericht **Akquisition > Kampagnennamen-Prüfung** listet Großbuchstaben, Leerzeichen, Umlaute, nicht erlaubte Zeichen, leere Namensteile, zu wenige Teile, Abweichungen vom Muster, unbekannte Quellen und Medien, fehlende Pflichtwerte und Schreibvarianten desselben Werts. Das Schema stellst du pro Website unter **Administration > Websites > Verwalten** ein. Eine Vorlage dafür ist das [UTM-Namensschema auf nam-tran.de](https://nam-tran.de/werkzeuge/utm-namensschema/).

### Installation und Konfiguration

1. Lade für Matomo On-Premise die ZIP-Datei des passenden Tags herunter. Für Matomo 6 gilt die Plugin-Linie `6.x` (PHP ab 8.1), für Matomo 5 die Linie `5.x` (PHP ab 7.2.5). [GitHub-Tags](https://github.com/tranpfm-a11y/plugin-CampaignNameCheck/tags)
2. Lade die ZIP-Datei als Hauptadministrator unter **Administration > Plugins > Plugins verwalten** hoch. Setze dazu in `config/config.ini.php` unter `[General]` vorübergehend `enable_plugin_upload = 1` und stelle danach den bisherigen Wert wieder her. Für die manuelle Installation entpackst du das Archiv so, dass `plugins/CampaignNameCheck/plugin.json` existiert. Aktiviere **CampaignNameCheck** unter **Plugins verwalten**. Nach der Freigabe durch Matomo ist die Installation auch über **Administration > Plattform > Marketplace** möglich.
3. Bearbeite die gewünschte Website unter **Administration > Websites > Verwalten**. Stelle Groß- und Kleinschreibung, Leerzeichen, Umlaute und erlaubte Trennzeichen ein. Für den Kampagnennamen kannst du eine Mindestzahl von Teilen und einen regulären Ausdruck ohne Begrenzer vorgeben. Trage erlaubte Quellen und Medien zeilenweise ein, etwa `newsletter` als Quelle und `email` als Medium. Eine leere Liste überspringt die jeweilige Prüfung. Speichere das Schema und öffne den Bericht für den gewünschten Zeitraum.

### Datenquellen und Grenzen

* Der archivierte Matomo-Kampagnenbericht liefert Kampagnennamen und Keywords in Kleinschreibung. Die ursprüngliche Schreibweise lässt sich daraus nicht rekonstruieren.
* Mit **Marketing Campaigns Reporting** prüft das Plugin zusätzlich Quelle, Medium und Inhalt aus dem Besuchsprotokoll. Großbuchstaben sind bei Besuchen erkennbar, die mit aktivierter Option **Keep campaign parameter capitalisation** erfasst wurden.
* Aus dem Besuchsprotokoll liest das Plugin je Abfrage die bis zu 5.000 häufigsten Kombinationen der fünf Felder. Besuchszahlen und Schreibvarianten beziehen sich auf diese Auswahl. Ein kürzerer Zeitraum kann seltenere Werte sichtbar machen. Gelöschte Rohdaten stehen für diesen Bericht nicht mehr zur Verfügung.
* Korrigiere gemeldete Werte im ursprünglichen Tracking-Link. Vergangene Besuche behalten ihren Wert. Das Plugin stellt keine externen Anfragen und speichert nur das Namensschema je Website.

**Teststand.** Im Git-Checkout startet `dev/run-tests.sh` die Syntaxprüfung und die PHPUnit-Tests mit synthetischen Kampagnenwerten in Docker. Bericht und API wurden außerdem auf lokalen Installationen von Matomo 5.14.3 und 6.0.0 mit Demo-Besuchen geprüft, jeweils mit und ohne Marketing Campaigns Reporting.

## License

GPL v3 or later, see [LICENSE](LICENSE).

## Author

Nam Tran, freelance Google Ads and tracking consultant in Munich, Germany.

- Website: [nam-tran.de](https://nam-tran.de/)
- LinkedIn: [Nam Tran](https://www.linkedin.com/in/namtranmuenchen/)
- Matomo setup, campaign tracking and audits (in German): [Matomo consulting](https://nam-tran.de/matomo-experte/)
- Questions about the plugin: [GitHub issues](https://github.com/tranpfm-a11y/plugin-CampaignNameCheck/issues)
