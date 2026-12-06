<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Bootstrap\GeneratedBuildConfig;
use VeraTag\ExpressionEngine\Domain\{DomainError,JsonCodec};

final readonly class Client
{
    public function send(HttpRequest $request): HttpResponse
    {
        $base = GeneratedBuildConfig::BACKEND_BASE_URL;
        $host = GeneratedBuildConfig::ALLOWED_BACKEND_HOST;
        if (parse_url($base, PHP_URL_SCHEME) !== 'https' || parse_url($base, PHP_URL_HOST) !== $host || parse_url($base, PHP_URL_PORT) !== null) {
            throw new DomainError('veratag_transport', 'Backend configuration is invalid.', 500);
        }
        $ips = dns_get_record($host, DNS_A | DNS_AAAA);
        if ($ips === false || $ips === []) {
            throw new DomainError('veratag_transport', 'Backend name resolution failed.', 502, 'remote-http-protocol');
        }
        // The local development backend resolves to a private cluster address.
        $ranges = GeneratedBuildConfig::ALLOW_PRIVATE_BACKEND
            ? FILTER_FLAG_NO_RES_RANGE
            : FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        $addresses = [];
        foreach ($ips as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP, $ranges) === false) {
                throw new DomainError('veratag_transport', 'Backend resolved to a prohibited address.', 502, 'remote-http-protocol');
            }
            $addresses[] = str_contains($ip, ':') ? '[' . $ip . ']' : $ip;
        }
        $curl = curl_init($base . $request->path);
        if ($curl === false) {
            throw new DomainError('veratag_transport', 'Cannot initialize HTTP transport.', 502, 'remote-http-protocol');
        }
        $body = '';
        $status = '';
        $tooLarge = false;
        $headers = ['Authorization: Bearer ' . $request->key,'X-Cms-Plugin-Channel-Type: channel:type:cms:expressionengine','X-Cms-Plugin-Version: ' . GeneratedBuildConfig::VERSION,'Accept: ' . (str_starts_with($request->path, '/cms-integrations/render-script?') ? 'application/javascript' : 'application/json')];
        if ($request->body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        try {
            $options = [CURLOPT_CUSTOMREQUEST => $request->method->value,CURLOPT_HTTPHEADER => $headers,CURLOPT_FOLLOWLOCATION => false,CURLOPT_SSL_VERIFYPEER => true,CURLOPT_SSL_VERIFYHOST => 2,CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,CURLOPT_CONNECTTIMEOUT => min(10, $request->timeout),CURLOPT_TIMEOUT => $request->timeout,CURLOPT_PROXY => '',CURLOPT_RESOLVE => [$host . ':443:' . implode(',', $addresses)],CURLOPT_HEADERFUNCTION => static function (\CurlHandle $handle, string $line) use (&$status): int {
                if (preg_match('/^HTTP\/[^ ]+ [0-9]{3}(?: (.*))?\r?\n$/', $line, $m) === 1) {
                    $status = trim($m[1] ?? '');
                }return strlen($line);
            },CURLOPT_WRITEFUNCTION => static function (\CurlHandle $handle, string $chunk) use (&$body, &$tooLarge, $request): int {
                if (strlen($body) + strlen($chunk) > $request->maxBytes) {
                    $tooLarge = true;
                    return 0;
                }$body .= $chunk;
                return strlen($chunk);
            }];
            if ($request->body !== null) {
                $options[CURLOPT_POSTFIELDS] = JsonCodec::encode($request->body);
            }
            if (!curl_setopt_array($curl, $options) || curl_exec($curl) === false) {
                throw new DomainError('veratag_transport', $tooLarge ? 'Backend response exceeds size limit.' : 'Backend transport failed (cURL ' . curl_errno($curl) . ').', 502, 'remote-http-protocol');
            }
            $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $message = null;
            if ($code < 200 || $code >= 300) {
                // Optional diagnostic field from a remote error body, validated at the HTTP boundary.
                $decoded = json_decode($body);
                if ($decoded instanceof \stdClass && isset($decoded->message) && is_string($decoded->message)) {
                    $redactions = [$request->key];
                    if ($request->body !== null && $request->body->has('secret')) {
                        $redactions[] = $request->body->string('secret');
                    }
                    $safe = str_replace($redactions, '[redacted]', $decoded->message);
                    $safe = preg_replace('/Bearer\s+[^\s,;]+/i', 'Bearer [redacted]', $safe);
                    if ($safe !== null) {
                        $safe = trim($safe);
                        if ($safe !== '' && strlen($safe) <= 512) {
                            $message = $safe;
                        }
                    }
                }
            }
            return new HttpResponse($code, $status, $body, $message);
        } finally {
            curl_close($curl);
        }
    }
}
