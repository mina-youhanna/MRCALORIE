<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AppleIdentityVerifier
{
    /**
     * @return array<string, mixed>
     */
    public function verify(string $identityToken, string $clientId): array
    {
        $parts = explode('.', $identityToken);
        if (count($parts) !== 3) {
            throw new RuntimeException('رمز Apple غير صالح.');
        }

        $header = json_decode($this->base64UrlDecode($parts[0]), true);
        $claims = json_decode($this->base64UrlDecode($parts[1]), true);
        if (! is_array($header) || ! is_array($claims)) {
            throw new RuntimeException('رمز Apple غير صالح.');
        }

        $keys = Http::timeout(15)->get('https://appleid.apple.com/auth/keys')->json('keys') ?? [];
        $jwk = collect($keys)->firstWhere('kid', $header['kid'] ?? null);
        if (! is_array($jwk)) {
            throw new RuntimeException('تعذر التحقق من مفتاح Apple.');
        }

        $pem = $this->jwkToPem($jwk['n'], $jwk['e']);
        $signature = $this->base64UrlDecode($parts[2]);
        $verified = openssl_verify($parts[0].'.'.$parts[1], $signature, $pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('توقيع Apple غير صحيح.');
        }
        if (($claims['iss'] ?? null) !== 'https://appleid.apple.com') {
            throw new RuntimeException('مُصدِر رمز Apple غير متوقع.');
        }
        if (($claims['aud'] ?? null) !== $clientId) {
            throw new RuntimeException('رمز Apple لا يطابق التطبيق.');
        }
        if (($claims['exp'] ?? 0) < time()) {
            throw new RuntimeException('انتهت صلاحية رمز Apple.');
        }

        return $claims;
    }

    private function jwkToPem(string $modulus, string $exponent): string
    {
        $modulus = $this->base64UrlDecode($modulus);
        $exponent = $this->base64UrlDecode($exponent);
        if (ord($modulus[0]) > 0x7f) {
            $modulus = "\x00".$modulus;
        }
        if (ord($exponent[0]) > 0x7f) {
            $exponent = "\x00".$exponent;
        }
        $sequence = $this->asn1(0x30, $this->asn1(0x02, $modulus).$this->asn1(0x02, $exponent));
        $bitString = $this->asn1(0x03, "\x00".$sequence);
        $algorithm = hex2bin('300d06092a864886f70d0101010500');
        $spki = $this->asn1(0x30, $algorithm.$bitString);

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function asn1(int $tag, string $value): string
    {
        $length = strlen($value);
        if ($length < 128) {
            $encoded = chr($length);
        } elseif ($length < 256) {
            $encoded = chr(0x81).chr($length);
        } else {
            $encoded = chr(0x82).pack('n', $length);
        }

        return chr($tag).$encoded.$value;
    }

    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($value, '-_', '+/')) ?: '';
    }
}
