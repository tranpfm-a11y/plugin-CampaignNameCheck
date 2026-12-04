## FAQ

__Where do I set the naming scheme?__

Under Administration > Websites > Manage. Edit the website and scroll to the section of Campaign Name Check. Every website has its own scheme.

__Why are capital letters not reported?__

Matomo's core campaign report stores campaign names and keywords in lowercase. Install the free plugin Marketing Campaigns Reporting and enable "Keep campaign parameter capitalisation" in its system settings. Visits tracked after that keep their capital letters and the case check applies to them.

__Why do I only see campaign names and keywords, no source or medium?__

Matomo core records campaign name and keyword only. Source, medium and content are recorded by the plugin Marketing Campaigns Reporting. As soon as it is active, Campaign Name Check uses its data.

__Which data does the plugin read?__

Without Marketing Campaigns Reporting: the archived core report "Campaigns". With Marketing Campaigns Reporting: the campaign columns of the visit log for the selected period and segment, grouped case-sensitively (archived reports merge values that differ only in case). At most 5000 distinct combinations are read per request. If raw visit data has been deleted (Privacy > Anonymize data > Delete old raw data), older periods show no results in this mode.

__Does the plugin send data anywhere?__

No. It makes no external requests and stores nothing besides the website settings.

__What does "spelling variant" mean?__

Two values that differ only in capital letters, spaces, umlauts or separators, for example `spring_sale` and `Spring Sale`. The value with the most visits counts as the intended spelling and is shown as suggestion for the others.

__How do I fix the reported values?__

Change the tracking links where they are created: ad platforms, newsletter tool, social posts, QR codes. Matomo does not change recorded visits, so old values stay in old periods. New visits are reported under the corrected name.

__Can I get the results via API?__

Yes: `index.php?module=API&method=CampaignNameCheck.getIssues&idSite=1&period=month&date=today&format=json`. Add `showAll=1` to also get the values without issues.
