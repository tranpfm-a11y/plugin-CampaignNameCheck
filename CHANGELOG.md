## Changelog

### 6.0.0 (Matomo 6) and 5.0.0 (Matomo 5)

First release.

* Report "Campaign Name Check" under Acquisition: campaign values that break the naming scheme, with issues, suggested spelling and visits
* Naming scheme per website: lowercase, no spaces, no umlauts, allowed separators, allowed sources and mediums, minimum number of parts, optional pattern, spelling variants
* Data source: core campaign report, or the campaign columns of Marketing Campaigns Reporting (case-sensitive)
* API methods `CampaignNameCheck.getIssues` and `CampaignNameCheck.getDataSource`
* Translations: English, German
