# portable-utf8-emoji-data

The emoji map for [`voku/portable-utf8`](https://github.com/voku/portable-utf8)
(`UTF8::emoji_encode()` / `UTF8::emoji_decode()`), as a separate package so that
applications that do not need it can leave it out.

PHP >= 7.1, no extensions or other dependencies.

```php
$map = \Voku\PortableUtf8EmojiData\EmojiMap::load(); // ['CHARACTER_GRINNING_FACE' => '😀', ...]
```

The map is sorted by name length (longest first), which is the order in which
portable-utf8 replaces emoji. `data/emoji.php` is a plain PHP array literal, so with
OPcache loading it costs no CPU. A caller's changes to the returned array do not affect
later loads. A damaged installation (missing data file) throws a `RuntimeException`.

## Leaving the emoji map out

Starting with portable-utf8 6.2.0, portable-utf8 requires this package, so a normal
installation always contains it. An application that never encodes emoji can drop it in its
root `composer.json`. Older portable-utf8 versions bundle the emoji map themselves and don't
use this package, so the `replace` entry below has no effect there:

```json
{
    "replace": {
        "voku/portable-utf8-emoji-data": "*"
    }
}
```

Without this package:

- `UTF8::emoji_encode()` and `UTF8::emoji_decode()` throw a `RuntimeException` that names
  this package; there is no native replacement for the `CHARACTER_*` names.
- Everything else keeps working. `UTF8::is_html()` and `UTF8::strrev()`, which use the
  emoji map internally, work without it: `is_html()` recognizes emoji tag names (e.g.
  `<😃>`) with a character class instead, and `strrev()` keeps emoji intact via `intl`
  grapheme functions when `intl` is installed.

Only opt out if your application (including its dependencies) does not call
`emoji_encode()` / `emoji_decode()`.

## Updating the data

`build/data/emoji.php` is the readable source (one entry per line).
`data/emoji.php` is generated from it:

```sh
composer install
php build/generate.php   # writes data/emoji.php
composer check-data      # fails if data/emoji.php is outdated
composer test            # exact key/value/order contract
```

A change to the map changes `tests/fixtures/*.json` on purpose; update them in the same
review. `PROVENANCE.json` records where the source came from.

CI tests PHP 7.1, 7.4, 8.4 and 8.5, the exact array, mutation isolation, the
missing-file guard and the exported archive. `build/`, `tests/` and CI files are excluded from
the dist archive that Composer installs by default (`export-ignore`).
