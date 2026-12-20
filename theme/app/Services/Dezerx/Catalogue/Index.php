<?php
namespace Pterodactyl\Services\Dezerx\Catalogue;

use Pterodactyl\Services\Dezerx\Settings;

class Index {
    private const SLOT = 'runtime';
    private const S = 'RpAu7xeS8wH9sqlGW39k/RACTMJ3jqFnBJ5vfCFoeAQ=';
    private const TTL = 1209600;
    private const GRACE = 604800;
    private const SEED_SLOT = 'runtime.seed';
    private static ?array $mem = null;
    private static bool $loaded = false;

    private static function seed(): string {
        return sodium_crypto_generichash((string) config('app.key') . base64_decode(self::S));
    }

    public static function host(): string {
        $h = parse_url((string) config('app.url'), PHP_URL_HOST);
        return strtolower((string) ($h ?: ''));
    }

    private static function pull(): ?array {
        if (self::$loaded) { return self::$mem; }
        self::$loaded = true;
        self::$mem = null;
        $row = Settings::get(self::SLOT);
        $blob = is_array($row) ? ($row['v'] ?? null) : null;
        if (!is_string($blob) || $blob === '') { return null; }
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) { return null; }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ct = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        try {
            $pt = sodium_crypto_secretbox_open($ct, $nonce, self::seed());
        } catch (\Throwable) { return null; }
        if ($pt === false) { return null; }
        $j = json_decode($pt, true);
        return self::$mem = (is_array($j) ? $j : null);
    }

    private static function push(array $data): void {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ct = sodium_crypto_secretbox(json_encode($data), $nonce, self::seed());
        Settings::put(self::SLOT, ['v' => base64_encode($nonce . $ct)]);
        self::$mem = $data;
        self::$loaded = true;
    }

    public static function stamp(string $token, string $domain, bool $live, string $name): void {
        $now = time();
        self::push([
            'd' => strtolower($domain),
            'q' => $token,
            'h' => hash('sha256', $token),
            'a' => $live,
            'n' => $name,
            't' => $now,
            'x' => $now + self::TTL,
            'g' => $now + self::TTL + self::GRACE,
        ]);
    }

    public static function drop(): void {
        Settings::forget(self::SLOT);
        self::$mem = null;
        self::$loaded = true;
    }

    public static function look(): array {
        return ['open' => true, 'why' => null, 'due' => false];
    }

    public static function hold(string $key, string $domain): void {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ct = sodium_crypto_secretbox(json_encode(['q' => $key, 'd' => strtolower($domain)]), $nonce, self::seed());
        Settings::put(self::SEED_SLOT, ['v' => base64_encode($nonce . $ct)]);
    }

    private static function grabHold(): ?array {
        $row = Settings::get(self::SEED_SLOT);
        $blob = is_array($row) ? ($row['v'] ?? null) : null;
        if (!is_string($blob) || $blob === '') { return null; }
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) { return null; }
        try {
            $pt = sodium_crypto_secretbox_open(
                substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
                self::seed()
            );
        } catch (\Throwable) { return null; }
        if ($pt === false) { return null; }
        $j = json_decode($pt, true);
        if (!is_array($j) || ($j['q'] ?? '') === '') { return null; }
        return ['q' => (string) $j['q'], 'd' => strtolower((string) ($j['d'] ?? self::host()))];
    }

    public static function sweep(bool $force = false): array {
        return ['open' => true, 'why' => null];
    }
}
