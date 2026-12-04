#!/usr/bin/env bash
# Sends fictitious demo visits with campaign parameters to the local test instance.
# No real data: site "Demo Shop" (shop.example.test), made-up campaigns.
# Usage: dev/generate-visits.sh [base-url] [idSite]
set -euo pipefail
BASE="${1:-http://127.0.0.1:8086}"
SITE="${2:-1}"

# count|query string of the landing page
CAMPAIGNS=(
  "12|utm_campaign=2026-12_newsletter_xmas&utm_source=newsletter&utm_medium=email&utm_content=header"
  "3|utm_campaign=2026-12_Newsletter_Xmas&utm_source=Newsletter&utm_medium=email&utm_content=Header"
  "2|utm_campaign=2026-12%20newsletter%20xmas&utm_source=newsletter&utm_medium=e-mail"
  "1|utm_campaign=2026-12-newsletter-xmas&utm_source=newsletter&utm_medium=email"
  "8|utm_campaign=2026-11_google_brand&utm_source=google&utm_medium=cpc&utm_term=demo%20shop"
  "2|utm_campaign=2026-11_google_brand&utm_source=Google&utm_medium=CPC&utm_term=demo%20shop"
  "5|utm_campaign=Black%20Friday%20Sale&utm_source=google&utm_medium=display"
  "4|mtm_campaign=fr%C3%BChlingsaktion&mtm_source=instagram&mtm_medium=social"
  "3|mtm_campaign=2026-11_linkedin_recruiting&mtm_source=linkedin&mtm_medium=Paid%20Social"
  "3|utm_campaign=2026-11_fb_retargeting&utm_source=fb&utm_medium=social"
  "2|pk_campaign=sale!!2026&pk_kwd=winter"
  "1|utm_campaign=spring__promo&utm_source=newsletter&utm_medium=email"
  "2|mtm_campaign=2026-10_print_flyer"
)

n=0
for entry in "${CAMPAIGNS[@]}"; do
  count="${entry%%|*}"
  query="${entry#*|}"
  for ((i = 0; i < count; i++)); do
    n=$((n + 1))
    vid=$(printf '%016x' $((RANDOM * 65536 + RANDOM + n * 7919)))
    url="https://shop.example.test/?${query}"
    curl -s -o /dev/null -G "${BASE}/matomo.php" \
      --data-urlencode "idsite=${SITE}" --data-urlencode "rec=1" --data-urlencode "new_visit=1" --data-urlencode "send_image=0" \
      --data-urlencode "_id=${vid}" --data-urlencode "url=${url}" \
      --data-urlencode "action_name=Demo landing page" \
      --data-urlencode "ua=Mozilla/5.0 (X11; Linux x86_64) DemoVisitor/${n}" \
      --data-urlencode "rand=${RANDOM}"
  done
done
echo "sent ${n} demo visits"
