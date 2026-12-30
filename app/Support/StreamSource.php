<?php

namespace App\Support;

use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Opens an address of a channel's own server.
 *
 * Playlists come from outside and can point anywhere, so only public servers are asked. A second lookup of the name could
 * give another server: over HTTPS that one has no certificate for the name, and over HTTP the checked IP address is asked.
 */
final readonly class StreamSource
{
    private const int MAX_REDIRECTS = 4;

    private const int TIMEOUT_SECONDS = 10;

    private function __construct(public Response $response, public string $address) {}

    /**
     * Get the answer without its body, which is still to be read. Null when the server is not public or not available.
     */
    public static function open(string $address, ?string $range = null): ?self
    {
        try {
            for ($request = 0; $request <= self::MAX_REDIRECTS; $request++) {
                $response = self::request(new Uri($address), $range);

                if ($response === null) {
                    return null;
                }

                if (! $response->redirect()) {
                    return $response->successful() ? new self($response, $address) : null;
                }

                $address = (string) UriResolver::resolve(new Uri($address), new Uri($response->header('Location')));
            }
        } catch (ConnectionException|GuzzleException|MalformedUriException) {
            // Not reported: the message has the address in it.
        }

        return null;
    }

    private static function request(Uri $uri, ?string $range): ?Response
    {
        $host = trim($uri->getHost(), '[]');
        $isSecure = $uri->getScheme() === 'https';
        $ip = in_array($uri->getScheme(), ['http', 'https'], true) ? self::publicIp($host) : null;

        if ($ip === null) {
            return null;
        }

        return Http::withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36')
            ->withHeaders(array_filter(['Host' => $host.($uri->getPort() === null ? '' : ":{$uri->getPort()}"), 'Range' => $range]))
            ->timeout(self::TIMEOUT_SECONDS)
            ->withOptions([
                'stream' => true,
                'allow_redirects' => false,
                'read_timeout' => self::TIMEOUT_SECONDS,
                'force_ip_resolve' => 'v4',
            ])
            ->get((string) ($isSecure ? $uri : $uri->withHost(str_contains($ip, ':') ? "[{$ip}]" : $ip)));
    }

    private static function publicIp(string $host): ?string
    {
        $ips = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);
        $isPublic = array_all($ips, fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false);

        return $isPublic ? $ips[0] ?? null : null;
    }
}
