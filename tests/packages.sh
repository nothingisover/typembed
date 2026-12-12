#!/bin/sh
set -eu

root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
scratch=$(mktemp -d)
trap 'rm -rf "$scratch"' EXIT HUP INT TERM
out="$scratch/output with spaces"
mkdir -p "$scratch/unpacked"

sh "$root/scripts/build.sh" typecho "$out"
sh "$root/scripts/build.sh" wordpress "$out"

for package in Typembed smartideo; do
    unzip -tq "$out/$package.zip"
    unzip -q "$out/$package.zip" -d "$scratch/unpacked"
    diff -r "$out/$package" "$scratch/unpacked/$package"
done

cat > "$scratch/expected" <<'FILES'
Typembed/Plugin.php
Typembed/README.md
Typembed/src/Messages.php
Typembed/src/Player.php
Typembed/src/Resolver.php
Typembed/src/Settings.php
Typembed/src/messages.json
Typembed/src/player.css
smartideo/languages/smartideo-zh_CN.mo
smartideo/languages/smartideo-zh_HK.mo
smartideo/languages/smartideo-zh_TW.mo
smartideo/languages/strings.php
smartideo/readme.txt
smartideo/smartideo-admin.php
smartideo/smartideo.php
smartideo/src/Messages.php
smartideo/src/Player.php
smartideo/src/Resolver.php
smartideo/src/Settings.php
smartideo/src/messages.json
smartideo/src/player.css
smartideo/static/qrcode.jpg
FILES
(cd "$scratch/unpacked" && find . -type f -print | sed 's|^./||' | LC_ALL=C sort) > "$scratch/actual"
diff -u "$scratch/expected" "$scratch/actual"
diff -r "$root/src" "$scratch/unpacked/Typembed/src"
diff -r "$scratch/unpacked/Typembed/src" "$scratch/unpacked/smartideo/src"

# Rebuilding in the same directory must produce a fresh ZIP.
sh "$root/scripts/build.sh" wordpress "$out"
unzip -Z1 "$out/smartideo.zip" | awk '!/\/$/' | LC_ALL=C sort > "$scratch/wp-zip"
grep '^smartideo/' "$scratch/expected" > "$scratch/wp-expected"
diff -u "$scratch/wp-expected" "$scratch/wp-zip"

# Simulate a failed archive move after the new directory was moved into place.
mkdir "$scratch/bin"
cat > "$scratch/bin/mv" <<'SH'
#!/bin/sh
if [ "$1" = '-f' ]; then
    exit 99
fi
exec /bin/mv "$@"
SH
chmod +x "$scratch/bin/mv"
cp "$out/smartideo.zip" "$scratch/before.zip"
if PATH="$scratch/bin:$PATH" sh "$root/scripts/build.sh" wordpress "$out"; then
    printf '%s\n' 'Build should report a failed archive move' >&2
    exit 1
fi
cmp "$scratch/before.zip" "$out/smartideo.zip"
diff -r "$scratch/unpacked/smartideo" "$out/smartideo"
echo 'Packages: ZIP integrity, install paths, file lists, shared resolver and rebuild rollback passed'
