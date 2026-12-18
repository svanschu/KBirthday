#!/usr/bin/env bash
# Link the SchuWeb Birthday module from the repo into a Joomla installation and register it.
#
# Usage:
#   inside the container:  /KBirthday/dev/setup-dev-container.sh
#   from the host:         podman-compose exec -T --user www-data php-j6 /KBirthday/dev/setup-dev-container.sh
#                          (in ~/projects/schuweb-extensions/birthday/container/dev)
#
# The repo is mounted at /KBirthday (see podman-compose.yml). Link targets are container paths,
# so the links dangle on the host but work inside the PHP container. Safe to run repeatedly.
# Options:
#   -n   only create the links, do not run the discover install
set -euo pipefail

WEBROOT=/var/www/html
SRC=/KBirthday/src/mod_sw_kbirthday
EL=mod_sw_kbirthday
DISCOVER=1

while getopts n opt; do
    case $opt in
        n) DISCOVER=0 ;;
        *) exit 2 ;;
    esac
done

[[ -d "$SRC" ]] || { echo "Repo not mounted at /KBirthday - run this inside the PHP container" >&2; exit 1; }
[[ -f "$WEBROOT/configuration.php" ]] || { echo "Not an installed Joomla root: $WEBROOT" >&2; exit 1; }
cd "$WEBROOT"

# link <target> <link path>: replace an existing link, never write through it
link() {
    local target=$1 name=$2
    if [[ -e "$name" && ! -L "$name" ]]; then
        echo "SKIP $name (real file/dir exists - installed via the installer? uninstall it first)" >&2
        return
    fi
    mkdir -p "$(dirname "$name")"
    ln -sfn "$target" "$name"
    echo "$name -> $target"
}

link "$SRC"                     "modules/$EL"
link "$SRC/media/$EL"           "media/$EL"

# Language files: the module also reads them from language/<tag>/ (getWantedLangString checks that path),
# so link them for every language that is installed on the site.
for dir in "$SRC"/language/*/; do
    tag=$(basename "$dir")
    [[ -d "language/$tag" ]] || continue
    for f in "$dir"*.ini; do
        link "$f" "language/$tag/$(basename "$f")"
    done
done

if [[ $DISCOVER == 1 ]]; then
    # Registers the module in #__extensions and runs install.sql + install script (only the first time)
    if XDEBUG_MODE=off php cli/joomla.php extension:list --type=module 2>/dev/null | grep -q "$EL"; then
        echo "$EL is already registered"
    else
        XDEBUG_MODE=off php cli/joomla.php extension:discover
        XDEBUG_MODE=off php cli/joomla.php extension:discover:install
    fi
fi
