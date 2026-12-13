#!/bin/sh
set -eu

if [ "$#" -ne 2 ]; then
    printf 'Usage: %s <typecho|wordpress> <output-directory>\n' "$0" >&2
    exit 2
fi

root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
platform=$1
readme_locale=
case "$platform" in
    typecho)
        package=Typembed
        platform_files='Plugin.php'
        readme=README.md
        ;;
    wordpress)
        package=smartideo
        platform_files='smartideo.php smartideo-admin.php static/qrcode.jpg blocks/media/block.json blocks/media/block.php blocks/media/editor.css blocks/media/editor.js CHANGELOG.zh-CN.md'
        readme=readme.txt
        readme_locale=.en
        ;;
    *)
        printf 'Unknown platform: %s\n' "$platform" >&2
        exit 2
        ;;
esac

mkdir -p -- "$2"
output=$(CDPATH= cd -- "$2" && pwd)
if [ -L "$output/$package.zip" ] || { [ -e "$output/$package.zip" ] && [ ! -f "$output/$package.zip" ]; }; then
    printf 'Expected a regular ZIP path: %s\n' "$output/$package.zip" >&2
    exit 1
fi
lock="$output/.$package.build"
if ! mkdir "$lock"; then
    printf 'Build directory is already in use: %s\n' "$lock" >&2
    exit 1
fi

staging="$lock/$package"
cleanup() {
    # A missing staged ZIP means both outputs have been published.
    if [ -f "$lock/publishing" ] && [ -f "$lock/$package.zip" ]; then
        if [ ! -d "$staging" ]; then
            mv "$output/$package" "$staging"
        fi
        if [ -d "$lock/previous" ]; then
            mv "$lock/previous" "$output/$package"
        fi
    fi
    rm -rf "$lock"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM

mkdir -p "$staging/src"
cp "$root/LICENSE" "$staging/LICENSE"
for file in Resolver.php Settings.php Player.php Messages.php messages.json player.css; do
    cp "$root/src/$file" "$staging/src/"
done
for file in $platform_files; do
    mkdir -p "$staging/$(dirname "$file")"
    cp "$root/platforms/$platform/$file" "$staging/$file"
done
awk -v platform="$platform" -v description="$root/platforms/readme-description$readme_locale.md" -v changelog="$root/platforms/readme-changelog$readme_locale.md" '
    function include(path,    line, status) {
        while ((status = (getline line < path)) > 0) {
            if (platform == "wordpress" && line ~ /^## /) {
                line = "= " substr(line, 4) " ="
            }
            print line
        }
        close(path)
        if (status < 0) {
            exit 1
        }
    }
    /^<!-- typembed-description -->$/ { include(description); next }
    /^<!-- typembed-changelog -->$/ { include(changelog); next }
    { print }
' "$root/platforms/$platform/$readme" > "$staging/$readme"
if [ "$platform" = wordpress ]; then
    python3 "$root/scripts/build-languages.py" "$root/src/messages.json" "$staging/languages"
    for locale in zh-CN zh-TW; do
        sed 's/](README\.md)/](readme.txt)/g' "$root/README.$locale.md" > "$staging/README.$locale.md"
    done
else
    sed 's/](README.zh-CN.md)/](README.md)/g' "$root/README.md" > "$staging/README.en.md"
    sed -e 's/](README.md)/](README.en.md)/g' -e 's/](README.zh-CN.md)/](README.md)/g' \
        "$root/README.zh-TW.md" > "$staging/README.zh-TW.md"
fi

(cd "$lock" && zip -q -X -r "$package.zip" "$package")

if [ -e "$output/$package" ] || [ -L "$output/$package" ]; then
    # Only replace a directory that matches a previous build archive.
    mkdir "$lock/check"
    if [ -L "$output/$package" ] || ! unzip -q "$output/$package.zip" -d "$lock/check" ||
        ! diff -qr "$lock/check/$package" "$output/$package" >/dev/null; then
        printf 'Choose a separate build directory. Existing files: %s\n' "$output/$package" >&2
        exit 1
    fi
fi

: > "$lock/publishing"
if [ -d "$output/$package" ]; then
    mv "$output/$package" "$lock/previous"
fi
mv "$staging" "$output/$package"
mv -f "$lock/$package.zip" "$output/$package.zip"
printf '%s\n' "$output/$package.zip"
