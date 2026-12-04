#!/usr/bin/env bash
# Copies the plugin into the local test container and activates it.
# Usage: dev/deploy-plugin.sh   (DOCKER = docker binary, CONTAINER = app container)
set -euo pipefail
cd "$(dirname "$0")/.."
DOCKER="${DOCKER:-docker}"
CONTAINER="${CONTAINER:-cnc-test-app-1}"
TARGET=/var/www/html/plugins/CampaignNameCheck

tar c --exclude=./dev --exclude=./.git --exclude=./tests . | "$DOCKER" exec -i "$CONTAINER" sh -c "
  rm -rf $TARGET && mkdir -p $TARGET && tar x -C $TARGET && chown -R www-data:www-data $TARGET
  cd /var/www/html
  su www-data -s /bin/sh -c 'php console plugin:activate CampaignNameCheck 2>&1 | tail -2; php console cache:clear >/dev/null 2>&1 || true'
"
