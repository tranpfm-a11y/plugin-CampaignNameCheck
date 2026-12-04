#!/usr/bin/env bash
# Runs the unit tests of the checker in a throwaway PHP container (no Matomo needed).
# Usage: dev/run-tests.sh [php-image]   default image: composer:2 (current PHP)
# Set DOCKER to the docker binary if it is not on PATH (e.g. docker.exe from WSL).
set -euo pipefail
cd "$(dirname "$0")/.."
DOCKER="${DOCKER:-docker}"
IMAGE="${1:-composer:2}"

tar c --exclude=dev/vendor --exclude=.git . | "$DOCKER" run --rm -i "$IMAGE" sh -c '
  set -e
  mkdir -p /p && tar x -C /p && cd /p
  for f in $(find . -name "*.php" -not -path "./dev/*"); do php -l "$f" >/dev/null; done
  echo "php -l ok ($(php -r "echo PHP_VERSION;"))"
  if ! command -v composer >/dev/null; then echo "no composer in image, syntax check only"; exit 0; fi
  cd dev && composer require --quiet --no-interaction --dev "phpunit/phpunit:^10" >/dev/null 2>&1
  vendor/bin/phpunit -c phpunit.xml
'
