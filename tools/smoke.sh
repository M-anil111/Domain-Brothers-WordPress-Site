#!/bin/bash
# Post-deploy smoke test: key URLs must answer 200 and must not show the fatal-error page.
# Usage: tools/smoke.sh https://beta.domainbrothers.com
# Exit 1 when any URL fails. Sequential with a pause (the staging host answers 508 under load).
B="${1:-https://beta.domainbrothers.com}"
UA="Mozilla/5.0 (compatible; db-smoke/1.0)"
URLS=(/ "/register-a-domain/?q=coffee" "/register-a-domain/?q=sickandtwisted.com" /domain-transfer/ /epp-guidelines/ /hosting-plans/ /hosting/shared/ /servers/linux-vps/ /request/hosting-advice/ /domain-tools/whois-lookup/ /all-domains/ /faqs/ /contact-us/ "/?s=coffee&post_type=domain")
fail=0
for u in "${URLS[@]}"; do
  for try in 1 2 3; do
    code=$(curl -s -m 60 -A "$UA" -L -o /tmp/smoke.html -w '%{http_code}' "$B$u")
    [ "$code" = "508" ] || [ "$code" = "000" ] || break
    sleep 5
  done
  if [ "$code" != "200" ] || grep -q "temporarily unavailable" /tmp/smoke.html; then
    echo "SMOKE FAIL $code $u"; fail=1
  else
    echo "ok   $code $u"
  fi
  sleep 1
done
exit $fail
