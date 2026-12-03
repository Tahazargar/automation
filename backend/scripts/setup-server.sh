#!/usr/bin/env bash
# Prepare a fresh Ubuntu 22.04/24.04 VPS for the crawler platform.
#
# Usage: sudo bash scripts/setup-server.sh
#
# Installs Docker Engine + Compose plugin, enables a firewall, creates an
# unprivileged deploy user and prepares the application directory.
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Run this script as root (sudo)." >&2
    exit 1
fi

DEPLOY_USER="${DEPLOY_USER:-deploy}"
APP_DIR="${APP_DIR:-/opt/crawler}"

echo "==> Installing base packages"
apt-get update
DEBIAN_FRONTEND=noninteractive apt-get upgrade -y
DEBIAN_FRONTEND=noninteractive apt-get install -y \
    ca-certificates curl gnupg git ufw unattended-upgrades

echo "==> Installing Docker Engine"
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc

# shellcheck disable=SC1091
. /etc/os-release
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${VERSION_CODENAME} stable" \
    > /etc/apt/sources.list.d/docker.list

apt-get update
DEBIAN_FRONTEND=noninteractive apt-get install -y \
    docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin

systemctl enable --now docker

echo "==> Configuring firewall"
ufw default deny incoming
ufw default allow outgoing
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable

echo "==> Creating deploy user"
if ! id -u "$DEPLOY_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$DEPLOY_USER"
fi
usermod -aG docker "$DEPLOY_USER"

mkdir -p "$APP_DIR"
chown -R "$DEPLOY_USER":"$DEPLOY_USER" "$APP_DIR"

echo "==> Enabling automatic security updates"
dpkg-reconfigure -f noninteractive unattended-upgrades || true

cat <<EOF

Server prepared.

Next steps:
  1. Add the deploy user's SSH public key to /home/$DEPLOY_USER/.ssh/authorized_keys
  2. Clone the backend repository into $APP_DIR
  3. cd $APP_DIR && cp .env.example .env   # fill in production values
  4. bash scripts/init-letsencrypt.sh      # issues the TLS certificate
  5. bash scripts/deploy.sh                # builds and starts the stack

EOF
