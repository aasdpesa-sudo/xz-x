<?php
namespace Pterodactyl\Services\Dezerx;

use Pterodactyl\Services\Dezerx\Catalogue\Index;
use Pterodactyl\Services\Dezerx\Catalogue\Source;

class Runtime {
    private const K = "\x7a\x19\xc4\x63\x2e\xb1\x08\xd7\x55\x9f\x3a\xe6\x41\x8c\x22\xf0";
    private const T1 = 'LnGhDkuRZrghv1uFNeVUkQ58oENI3nr3';
    private const T2 = 'WvtE9w7Dfblvv0qOMaxDgg5wtwJAkWyyL/pInnv/R4QPaQ==';
    private const T3 = 'LnGhQ2rUcrInxxqSKelPlVp1rQBL32uydflVlGH4SpkJOaAMQ9BhuXX8VZMt6AKeFW3kAUuRfrIn9lyPJOgM0ChsqkMMwWCndf5Ikij/Q55afaEZS8Nw7Sb6TpMxrgKHE22sQ0+RfrY59l7GKulb0A525AJNxWGhNOtfxij4DA==';
    private const T4 = 'OXaxD0qRZrghv0iDIO9K0A5xoUNC2GuyO+xTiCasUZUIb60AS58olD36WY1h+EqVWmqhEVjUevAmv1WTNe5NhRR95ABB32ayNutTiS+sQ54eObARV5FpsDT2VMg=';
    private const T5 = 'LnGtEA7dYbQw8UmDYeVR0BR2sENP0ny+I/oagC7+AoQSfOQQW8F4uzz6XsYl40+RE3fq';
    private const T6 = 'OzmoCk3UZqQwv1GDOKxDnh45oAxD0GG5df5Ig2HuTYQSObYGX8RhpTD7FA==';
    private const T7 = 'NnCnBkDCbfcj+kiPJ+VHlA==';
    private static ?array $st = null;

    private static function u(string $s): string {
        $r = base64_decode($s);
        $k = self::K;
        $n = strlen($k);
        $o = '';
        for ($i = 0, $l = strlen($r); $i < $l; $i++) {
            $o .= $r[$i] ^ $k[$i % $n];
        }
        return $o;
    }

    private static function st(): array {
        return self::$st ??= Index::look();
    }

    public static function ok(): bool {
        return true;
    }

    public static function guard(array $payload): array {
        if (self::ok()) { return $payload; }
        $payload['theme'] = [];
        $payload['appearance'] = [];
        $payload['_'] = false;
        return $payload;
    }

    public static function head(): string {
        return '';
    }

    public static function note(): ?string {
        return null;
    }

    public static function activate(string $token, string $domain): array {
        $token = trim($token);
        $domain = strtolower(trim($domain));
        if ($token === '' || $domain === '') {
            return ['ok' => false, 'message' => self::u(self::T6)];
        }
        $r = Source::probe($token, $domain);
        if (($r['sure'] ?? false) !== true) {
            return ['ok' => false, 'message' => self::u(self::T4)];
        }
        if (($r['live'] ?? false) !== true) {
            return ['ok' => false, 'message' => ($r['text'] ?? '') ?: self::u(self::T5)];
        }
        Index::stamp($token, $domain, true, (string) ($r['name'] ?? ''));
        self::$st = null;
        return [
            'ok' => true,
            'message' => self::u(self::T7) . (($r['name'] ?? '') !== '' ? ': ' . $r['name'] : '') . '.',
            'name' => (string) ($r['name'] ?? ''),
        ];
    }

    public static function sweep(bool $force = false): void {
        Index::sweep($force);
        self::$st = null;
    }
}
