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
Typembed/LICENSE
Typembed/Plugin.php
Typembed/README.md
Typembed/src/Messages.php
Typembed/src/Player.php
Typembed/src/Resolver.php
Typembed/src/Settings.php
Typembed/src/messages.json
Typembed/src/player.css
smartideo/LICENSE
smartideo/blocks/media/block.json
smartideo/blocks/media/block.php
smartideo/blocks/media/editor.css
smartideo/blocks/media/editor.js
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
cmp "$root/LICENSE" "$scratch/unpacked/Typembed/LICENSE"
cmp "$root/LICENSE" "$scratch/unpacked/smartideo/LICENSE"
diff -r "$root/src" "$scratch/unpacked/Typembed/src"
diff -r "$scratch/unpacked/Typembed/src" "$scratch/unpacked/smartideo/src"

typecho_readme="$scratch/unpacked/Typembed/README.md"
wordpress_readme="$scratch/unpacked/smartideo/readme.txt"
awk '/^Typembed 为 Typecho 和 WordPress/ { section = 1 } /^## 安装与升级$/ { exit } section && NF' "$typecho_readme" > "$scratch/typecho-description"
awk '
    /^Typembed 为 Typecho 和 WordPress/ { section = 1 }
    /^= 详细介绍 =$/ { exit }
    section && /^= .* =$/ { $0 = "## " substr($0, 3, length($0) - 4) }
    section && NF
' "$wordpress_readme" > "$scratch/wordpress-description"
sed '/^$/d' "$root/platforms/readme-description.md" > "$scratch/expected-description"
diff -u "$scratch/expected-description" "$scratch/typecho-description"
diff -u "$scratch/expected-description" "$scratch/wordpress-description"
awk '/^### 3\.0\.0$/ { section = 1 } section && /^- /' "$typecho_readme" > "$scratch/typecho-changelog"
awk '/^= 3\.0\.0 =$/ { section = 1 } /^- Smartideo 更名/ { exit } section && /^- /' "$wordpress_readme" > "$scratch/wordpress-changelog"
diff -u "$root/platforms/readme-changelog.md" "$scratch/typecho-changelog"
diff -u "$root/platforms/readme-changelog.md" "$scratch/wordpress-changelog"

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
echo 'Packages: ZIP integrity, install paths, file lists, shared code and readmes, and rebuild rollback passed'
