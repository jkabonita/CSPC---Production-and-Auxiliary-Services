<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use UnexpectedValueException;

/** Verify Firebase identities before using any browser-supplied account data. */
class FirebaseTokenVerifier
{
    private const CERTIFICATE_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    public function verify(string $token): object
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || strlen($token) > 16384) {
            throw new UnexpectedValueException('Invalid identity token.');
        }
        $header = JWT::jsonDecode(JWT::urlsafeB64Decode($parts[0]));
        if (($header->alg ?? null) !== 'RS256' || !is_string($header->kid ?? null) || $header->kid === '') {
            throw new UnexpectedValueException('Invalid signing key.');
        }
        $certificates = $this->certificates();
        if (!isset($certificates[$header->kid])) {
            throw new UnexpectedValueException('Unknown signing key.');
        }
        $claims = JWT::decode($token, new Key($certificates[$header->kid], 'RS256'));
        $project = (string) env('FIREBASE_PROJECT_ID', 'prodaxsys');
        $now = time();
        if (($claims->aud ?? null) !== $project
            || ($claims->iss ?? null) !== 'https://securetoken.google.com/' . $project
            || !is_string($claims->sub ?? null) || $claims->sub === '' || strlen($claims->sub) > 128
            || !is_int($claims->exp ?? null) || $claims->exp <= $now
            || !is_int($claims->iat ?? null) || $claims->iat > $now
            || !is_int($claims->auth_time ?? null) || $claims->auth_time > $now || $claims->auth_time < 0
            || ($claims->email_verified ?? false) !== true
            || !is_string($claims->email ?? null) || !filter_var($claims->email, FILTER_VALIDATE_EMAIL)
            || ($claims->firebase->sign_in_provider ?? null) !== 'google.com') {
            throw new UnexpectedValueException('Invalid Google identity.');
        }
        return $claims;
    }

    protected function certificates(): array
    {
        $cache = service('cache');
        $cached = $cache->get('firebase_signing_certificates');
        if (is_array($cached) && $cached !== []) return $cached;

        $response = service('curlrequest')->get(self::CERTIFICATE_URL, [
            'connect_timeout' => 3, 'timeout' => 5, 'http_errors' => false,
            'allow_redirects' => false, 'verify' => true,
        ]);
        $certificates = json_decode($response->getBody(), true, 16, JSON_THROW_ON_ERROR);
        if ($response->getStatusCode() !== 200 || !is_array($certificates) || $certificates === []) {
            throw new UnexpectedValueException('Could not load signing keys.');
        }
        foreach ($certificates as $certificate) {
            if (!is_string($certificate) || !str_contains($certificate, 'BEGIN CERTIFICATE')) {
                throw new UnexpectedValueException('Invalid signing keys.');
            }
        }
        // Google/proxies can send several Cache-Control header lines. CodeIgniter
        // deliberately rejects getHeaderLine() for that representation. Read each
        // value and honor the shortest lifetime, without blocking valid identities.
        $headers = $response->getHeader('Cache-Control');
        $values = [];
        foreach (is_array($headers) ? $headers : ($headers === null ? [] : [$headers]) as $header) {
            $values[] = $header->getValueLine();
        }
        $directives = implode(', ', $values);
        preg_match_all('/(?:^|,)\s*max-age\s*=\s*"?(\d+)"?(?=\s*(?:,|$))/i', $directives, $matches);
        $ttl = $matches[1] === [] ? 300 : min(86400, ...array_map('intval', $matches[1]));
        if ($ttl > 0 && !preg_match('/(?:^|,)\s*(?:no-store|no-cache)\b/i', $directives)) {
            $cache->save('firebase_signing_certificates', $certificates, $ttl);
        }
        return $certificates;
    }
}
