#!/usr/bin/env bash
set -euo pipefail

# Only report filenames. Never echo matching lines or credentials in CI logs.
blocked='(^|/)(\.env($|[.-])|auth\.json$|id_(rsa|ed25519)$)|\.(key|pem|p12|pfx|enc|backup|sql|sqlite[0-9]*|xlsx?|csv|tar\.gz)$'
if git ls-files | grep -Ei "$blocked" | grep -Ev '^(\.env\.example|public/portfolio/peminjaman-simulasi\.csv)$'; then
    echo "Rilis dihentikan karena ada berkas privat atau data mentah." >&2
    exit 1
fi

result=0
git grep --cached -IlE \
    -e '-----BEGIN ([A-Z0-9 ]+ )?PRIVATE KEY-----' \
    -e '(gh[pousr]_[[:alnum:]]{30,}|github_pat_[[:alnum:]_]{35,}|AKIA[A-Z0-9]{16}|xox[baprs]-[[:alnum:]-]{20,}|sk-(proj-)?[a-zA-Z0-9_-]{24,})' \
    -e '(APP_KEY[[:space:]]*=[[:space:]]*base64:[A-Za-z0-9+/]{43}=|[a-z]+://[^/[:space:]:]+:[^/@[:space:]]{6,}@)' \
    -e '^[[:space:]]*(DB_PASSWORD|MAIL_PASSWORD|AWS_SECRET_ACCESS_KEY|RAILWAY_TOKEN|GITHUB_TOKEN|GITHUB_PAT|PRIVATE_KEY|APP_KEY)[[:space:]]*=[^$[:space:]]{5,}' \
    -- . || result=$?
if [ "$result" != 1 ]; then
    echo "Pemeriksaan rahasia gagal. Tinjau berkas yang dilaporkan." >&2
    exit 1
fi
