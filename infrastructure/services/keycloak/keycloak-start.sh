#!/usr/bin/env bash
set -euo pipefail

# Keycloak skips an import when the realm already exists. Removing the embedded
# H2 data before every start keeps the provider deterministic after a restart.
rm -rf /opt/keycloak/data/h2

exec /opt/keycloak/bin/kc.sh start-dev --import-realm
