<?php

use Voku\PortableUtf8EmojiData\EmojiMap;

require __DIR__ . '/../vendor/autoload.php';
$contracts = json_decode(file_get_contents(__DIR__ . '/fixtures/contract.json'), true);
$raw = json_decode(file_get_contents(__DIR__ . '/fixtures/files.json'), true);
$loaders = [
    'emoji.php'            => [EmojiMap::class, 'load'],
    'emoji_reversible.php' => [EmojiMap::class, 'loadReversiblePlaceholders'],
];
$files = glob(__DIR__ . '/../data/*.php');
if (count($files) !== count($contracts) || array_diff(array_map('basename', $files), array_keys($loaders)) !== []) {
    throw new RuntimeException('Data file inventory differs');
}
foreach ($contracts as $name => $contract) {
    $data = call_user_func($loaders[$name]);
    if (count($data) !== $contract['entries'] || hash('sha256', serialize($data)) !== $contract['sha256']) {
        throw new RuntimeException('Key/value/order contract differs: ' . $name);
    }
    if (hash_file('sha256', __DIR__ . '/../data/' . $name) !== $raw[$name]) {
        throw new RuntimeException('Deterministic representation differs: ' . $name);
    }
    // Callers can mutate their returned copy without poisoning another load.
    $data['caller mutation'] = 'changed';
    if (hash('sha256', serialize(call_user_func($loaders[$name]))) !== $contract['sha256']) {
        throw new RuntimeException('Provider leaked a caller mutation: ' . $name);
    }
}

// The placeholders belong to the names of load(), one each, in the same order,
// in the format of UTF8::emoji_encode($str, true) in portable-utf8.
$names = array_keys(EmojiMap::load());
$placeholders = EmojiMap::loadReversiblePlaceholders();
if (array_keys($placeholders) !== array_keys($names) || count(array_unique($placeholders)) !== count($names)) {
    throw new RuntimeException('Reversible placeholders are not one unique entry per name');
}
foreach ($names as $i => $name) {
    $crc = (string) crc32($name);
    if ($placeholders[$i] !== '_-_PORTABLE_UTF8_-_' . $crc . '_-_' . strrev($crc) . '_-_8FTU_ELBATROP_-_') {
        throw new RuntimeException('Reversible placeholder differs for ' . $name);
    }
}

// A damaged installed package must fail explicitly, not return partial/silent mappings.
foreach ($loaders as $name => $loader) {
    $path = __DIR__ . '/../data/' . $name;
    $backup = $path . '.contract-backup';
    if (!rename($path, $backup)) {
        throw new RuntimeException('Cannot prepare corruption probe');
    }
    try {
        try {
            call_user_func($loader);
            throw new LogicException('Missing ' . $name . ' did not throw');
        } catch (RuntimeException $error) {
            if (strpos($error->getMessage(), 'voku/portable-utf8-emoji-data') === false) {
                throw $error;
            }
        }
    } finally {
        rename($backup, $path);
    }
}
echo count($contracts) . ' exact data contracts, placeholder format, mutation isolation and missing-data guards passed.' . PHP_EOL;
