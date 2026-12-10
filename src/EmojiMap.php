<?php

namespace Voku\PortableUtf8EmojiData;

/**
 * Emoji names and values, sorted by name length (longest first): the order in
 * which portable-utf8 replaces them. Encoding policy remains in portable-utf8.
 */
final class EmojiMap
{
    /** @return array<string, string> */
    public static function load(): array
    {
        $path = \dirname(__DIR__) . '/data/emoji.php';
        if (!\is_file($path)) {
            throw new \RuntimeException('Emoji data is incomplete. Reinstall voku/portable-utf8-emoji-data.');
        }

        return include $path;
    }
}
