## Changelog

### 5.0.2 (Matomo 5)

* Added a contact e-mail address to the plugin metadata.

### 5.0.1 (Matomo 5)

* Clarified installation, per-site settings, visit-log retention and the 5,000-combination limit in English and German.
* Updated Marketplace license metadata and limited the listing to Matomo On-Premise.
* Excluded development files from release ZIPs and made a missing PHPUnit run fail the test command.

### 5.0.0 (Matomo 5)

First release.

* Report "Campaign Name Check" under Acquisition: campaign values that break the naming scheme, with issues, suggested spelling and visits
* Naming scheme per website: lowercase, no spaces, no umlauts, allowed separators, allowed sources and mediums, minimum number of parts, optional pattern, spelling variants
* Data source: core campaign report, or the campaign columns of Marketing Campaigns Reporting (case-sensitive)
* API methods `CampaignNameCheck.getIssues` and `CampaignNameCheck.getDataSource`
* Translations: English, German
