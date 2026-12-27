#!/usr/bin/env bash
# Publishes the last commit. Usage: bash deploy/deploy.sh <host name>
# Set SSH_KEY to use another key than ~/.ssh/eneba-raktas.
set -euo pipefail
cd "$(dirname "$0")/.."
host=$1
key=${SSH_KEY:-$HOME/.ssh/eneba-raktas}
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

# Only committed files are published: no .env, local database or chat logs.
git archive HEAD backend frontend | tar -x -C "$work"
(cd "$work/frontend" && npm ci --no-audit --no-fund && npm run build)
mkdir "$work/release"
mv "$work/backend" "$work/release/backend"
mv "$work/frontend/dist" "$work/release/frontend"
tar -czf "$work/release.tar.gz" -C "$work/release" backend frontend

scp -q -i "$key" "$work/release.tar.gz" deploy/release.sh deploy/Caddyfile "ubuntu@$host:/tmp/"
ssh -i "$key" "ubuntu@$host" 'sudo bash /tmp/release.sh /tmp/release.tar.gz /tmp/Caddyfile '"$host"
curl -fsS "https://$host/api/health"
curl -fsS "https://$host/robots.txt" | grep -q "https://$host/sitemap.xml"
echo
