<?php

namespace App\Support;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Kirim web push TANPA isi pesan (payload kosong) dengan autentikasi VAPID.
 * Browser menerima "ketukan", lalu service worker (public/sw.js) mengambil isi notifikasi
 * terbaru dari server. Dengan begitu tidak perlu enkripsi payload maupun paket tambahan.
 */
class WebPush
{
    public static function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /** Buat pasangan kunci VAPID baru: ['public' => ..., 'private' => ...]. */
    public static function generateKeys(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        openssl_pkey_export($key, $pem);
        $ec = openssl_pkey_get_details($key)['ec'];

        $point = "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);

        return ['public' => self::b64url($point), 'private' => base64_encode($pem)];
    }

    public static function configured(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    /** JWT ES256 untuk header Authorization VAPID. */
    public static function jwt(string $audience): string
    {
        $head = self::b64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $body = self::b64url(json_encode([
            'aud' => $audience,
            'exp' => time() + 12 * 3600,
            'sub' => config('webpush.subject'),
        ]));

        $pem = base64_decode((string) config('webpush.private_key'));
        openssl_sign("$head.$body", $der, $pem, OPENSSL_ALGO_SHA256);

        return "$head.$body.".self::b64url(self::derToRaw($der));
    }

    /** Tanda tangan OpenSSL (DER) -> format mentah R||S 64 byte yang dipakai JWT. */
    public static function derToRaw(string $der): string
    {
        $pos = 2 + ((ord($der[1]) & 0x80) ? (ord($der[1]) & 0x7F) : 0);
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $parts[] = str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $len;
        }

        return $parts[0].$parts[1];
    }

    /** Kirim ketukan ke semua perangkat user. Mengembalikan jumlah yang berhasil. */
    public static function sendTo(User $user): int
    {
        if (! self::configured()) {
            return 0;
        }

        $ok = 0;
        foreach (PushSubscription::where('user_id', $user->id)->get() as $sub) {
            try {
                $p = parse_url($sub->endpoint);
                $audience = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');

                // Jaringan bisa lambat (DNS/koneksi): paksa IPv4, beri waktu lebih, coba maksimal 2 kali.
                $res = null;
                for ($i = 1; $i <= 2; $i++) {
                    try {
                        $res = Http::connectTimeout(8)
                            ->timeout(10)
                            ->withOptions(['force_ip_resolve' => 'v4'])
                            ->withHeaders([
                                'Authorization' => 'vapid t='.self::jwt($audience).', k='.config('webpush.public_key'),
                                'TTL'           => '86400',
                                'Urgency'       => 'high',
                            ])
                            ->withBody('', 'application/octet-stream')
                            ->post($sub->endpoint);
                        break;
                    } catch (\Illuminate\Http\Client\ConnectionException $e) {
                        Log::warning("WebPush error (percobaan {$i}): ".$e->getMessage());
                    }
                }

                if ($res === null) {
                    continue;
                }

                if ($res->successful()) {
                    $ok++;
                } elseif (in_array($res->status(), [404, 410], true)) {
                    $sub->delete(); // langganan sudah tidak berlaku
                } else {
                    Log::warning('WebPush gagal', ['status' => $res->status(), 'body' => $res->body()]);
                }
            } catch (\Throwable $e) {
                Log::warning('WebPush error: '.$e->getMessage());
            }
        }

        return $ok;
    }
}