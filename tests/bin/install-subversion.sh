#!/usr/bin/env bash
# Installs Subversion, which install-wp-tests.sh needs to export the WordPress test library.
#
# Some GitHub-hosted runner images have shipped without the Ubuntu archive in their apt
# sources (ubuntu-26.04 20261207.23: `apt-get update` only fetched packages.microsoft.com,
# so `apt-get install subversion` failed with "Unable to locate package"). When the package
# can't be found after an update, add the Ubuntu archive for this release and try again.
set -euo pipefail

SUDO=""
if [ "$(id -u)" -ne 0 ]; then SUDO="sudo"; fi

$SUDO apt-get update -qq

if ! apt-cache show subversion > /dev/null 2>&1; then
	# shellcheck source=/dev/null
	. /etc/os-release
	echo "subversion not found in the configured apt sources; adding the Ubuntu archive for ${VERSION_CODENAME}"
	printf 'Types: deb\nURIs: http://archive.ubuntu.com/ubuntu\nSuites: %s %s-updates %s-security\nComponents: main universe\nSigned-By: /usr/share/keyrings/ubuntu-archive-keyring.gpg\n' \
		"$VERSION_CODENAME" "$VERSION_CODENAME" "$VERSION_CODENAME" \
		| $SUDO tee /etc/apt/sources.list.d/ubuntu-archive-fallback.sources > /dev/null
	$SUDO apt-get update -qq
fi

$SUDO env DEBIAN_FRONTEND=noninteractive apt-get install -y -qq --no-install-recommends subversion
svn --version --quiet
