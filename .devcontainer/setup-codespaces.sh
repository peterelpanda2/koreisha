#!/usr/bin/env bash
set -euo pipefail

php config/seed_initial_data.php
npm ci
