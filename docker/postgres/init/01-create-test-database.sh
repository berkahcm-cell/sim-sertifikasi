#!/usr/bin/env bash

set -e

# The main database and role are created by the official PostgreSQL image from
# POSTGRES_DB, POSTGRES_USER and POSTGRES_PASSWORD. This script creates the
# isolated database used by PHPUnit.
psql \
    --username "$POSTGRES_USER" \
    --dbname "$POSTGRES_DB" \
    --set=owner="$POSTGRES_USER" \
    --set=test_db="${TEST_DATABASE_NAME:-sim_serti_komsindo_test}" <<'EOSQL'
CREATE DATABASE :"test_db" OWNER :"owner";
EOSQL
