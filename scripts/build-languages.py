"""Build the WordPress gettext files from the shared Typembed catalog."""

import json
from pathlib import Path
import struct
import sys


def quote_php(value):
    return "'" + value.replace("\\", "\\\\").replace("'", "\\'") + "'"


def write_mo(path, messages):
    entries = [(source.encode("utf-8"), translation.encode("utf-8"))
               for source, translation in sorted(messages.items())]
    count = len(entries)
    original_table = 28
    translated_table = original_table + 8 * count
    offset = translated_table + 8 * count
    tables = bytearray()
    data = bytearray()
    for column in (0, 1):
        for entry in entries:
            value = entry[column]
            tables.extend(struct.pack("<2I", len(value), offset + len(data)))
            data.extend(value + b"\0")
    header = struct.pack("<7I", 0x950412DE, 0, count, original_table, translated_table, 0, 0)
    path.write_bytes(header + tables + data)


def main(catalog, output):
    messages = json.loads(catalog.read_text(encoding="utf-8"))
    output.mkdir(parents=True, exist_ok=True)
    php = [
        "<?php", "", "// Generated from src/messages.json. Edit the shared catalog.",
        "function typembed_wordpress_message($key)", "{", "    switch ($key) {",
    ]
    for key, (english, _, _) in messages.items():
        php.append(f"        case {quote_php(key)}:")
        if key == "player_title":
            php.append("            /* translators: %s: Name of the media provider. */")
        php.append(f"            return __({quote_php(english)}, 'smartideo');")
    php.extend(["        default:", "            return $key;", "    }", "}", ""])
    (output / "strings.php").write_text("\n".join(php), encoding="utf-8")
    for locale, index in (("zh_CN", 1), ("zh_TW", 2), ("zh_HK", 2)):
        translations = {values[0]: values[index] for values in messages.values()}
        translations[""] = f"Language: {locale}\nContent-Type: text/plain; charset=UTF-8\n"
        write_mo(output / f"smartideo-{locale}.mo", translations)


if __name__ == "__main__":
    main(Path(sys.argv[1]), Path(sys.argv[2]))
