<?php

namespace App\Services\AiVisibility;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Throwable;

/**
 * Fetches a page from an address a stranger typed in, without letting that address reach
 * anything but the public web (server-side request forgery).
 *
 * - http and https only, ports 80 and 443 only, no user:password@ in the address
 * - the host is resolved first, and every address it resolves to must be public: loopback,
 *   private, link-local (cloud metadata at 169.254.169.254), carrier-grade NAT and reserved
 *   ranges are refused
 * - the connection is pinned to the address that was checked (CURLOPT_RESOLVE), so DNS cannot
 *   answer differently between the check and the fetch
 * - redirects are followed by hand, at most max_redirects, and each one is checked again
 * - a short timeout and a cap on how much is read
 *
 * fetch() never throws: it returns ['ok' => bool, 'status', 'url' (final), 'body',
 * 'headers' (lower-cased name => first value), 'error' (plain words, when not ok)].
 */
class SafeFetcher
{
    /** @var callable(string): array<int, string> host => its IP addresses */
    private $resolve;

    public function __construct(
        private array $cfg = [],
        ?callable $resolve = null,
        private ?Client $client = null,
    ) {
        $this->cfg = array_merge(config('ai-visibility-check.fetch', []), $cfg);
        $this->resolve = $resolve ?? [self::class, 'dns'];
        $this->client ??= new Client();
    }

    public function fetch(string $url): array
    {
        $current = $url;

        for ($hop = 0; $hop <= $this->cfg['max_redirects']; $hop++) {
            $target = $this->vet($current);
            if (isset($target['error'])) {
                return $this->fail($target['error'], $current);
            }

            try {
                $res = $this->client->request('GET', $current, [
                    'allow_redirects' => false,
                    'http_errors'     => false,
                    'timeout'         => $this->cfg['timeout'],
                    'connect_timeout' => $this->cfg['timeout'],
                    'stream'          => true,
                    'headers'         => ['User-Agent' => $this->cfg['user_agent'], 'Accept' => 'text/html,text/plain,application/xml;q=0.9,*/*;q=0.5'],
                    'curl'            => [CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"]],
                ]);
            } catch (Throwable $e) {
                return $this->fail('We could not connect to the site. It may be down, or slow to respond.', $current);
            }

            $status = $res->getStatusCode();

            if ($status >= 300 && $status < 400 && $res->hasHeader('Location')) {
                $current = (string) UriResolver::resolve(new Uri($current), new Uri($res->getHeaderLine('Location')));
                continue;
            }

            $stream = $res->getBody();
            $body = '';
            while (! $stream->eof() && strlen($body) < $this->cfg['max_bytes']) {
                $body .= $stream->read(65536);
            }
            $stream->close();

            $headers = [];
            foreach ($res->getHeaders() as $name => $values) {
                $headers[strtolower($name)] = $values[0] ?? '';
            }

            return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'url' => $current,
                'body' => substr($body, 0, $this->cfg['max_bytes']), 'headers' => $headers,
                'error' => match (true) {
                    in_array($status, [401, 403, 429, 503], true) => "Your site turned our check away ({$status}). Sites that block automated visitors often block AI crawlers too, so it is worth asking whoever runs your site about its bot protection.",
                    $status === 404 => 'That page was not found (404). Please check the address.',
                    $status >= 400 => "Your site answered with an error ({$status}).",
                    default => null,
                }];
        }

        return $this->fail('The site redirected too many times.', $current);
    }

    /**
     * Whether an address may be fetched. Returns ['host', 'port', 'ip'] to connect to, or
     * ['error' => plain words]. Public so the controller can refuse a bad address up front.
     */
    public function vet(string $url): array
    {
        $p = parse_url($url);
        $scheme = strtolower($p['scheme'] ?? '');
        $host = strtolower(trim($p['host'] ?? '', '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return ['error' => 'Please enter a web address starting with http:// or https://.'];
        }
        if (isset($p['user']) || isset($p['pass'])) {
            return ['error' => 'Please enter the address without a username or password in it.'];
        }

        $port = $p['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, [80, 443], true)) {
            return ['error' => 'Please enter your normal website address, without a port number.'];
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : ($this->resolve)($host);
        if (! $ips) {
            return ['error' => 'We could not find that website. Please check the address.'];
        }
        foreach ($ips as $ip) {
            if (! self::isPublicIp($ip)) {
                return ['error' => 'That address is not a public website.'];
            }
        }

        // prefer IPv4 for the pinned connection, the most widely reachable
        $ip = collect($ips)->first(fn ($i) => filter_var($i, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) ?? $ips[0];

        return ['host' => $host, 'port' => $port, 'ip' => str_contains($ip, ':') ? "[{$ip}]" : $ip];
    }

    public static function isPublicIp(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        // ranges PHP's filter does not cover
        $blocked = ['100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', 'fc00::/7', 'fe80::/10', '::ffff:0:0/96'];
        foreach ($blocked as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return false;
            }
        }

        return true;
    }

    private static function inCidr(string $ip, string $cidr): bool
    {
        [$net, $bits] = explode('/', $cidr);
        $a = @inet_pton($ip);
        $b = @inet_pton($net);
        if ($a === false || $b === false || strlen($a) !== strlen($b)) {
            return false;
        }

        $bytes = intdiv((int) $bits, 8);
        $rest = (int) $bits % 8;
        if (strncmp($a, $b, $bytes) !== 0) {
            return false;
        }
        if ($rest === 0) {
            return true;
        }
        $mask = chr((0xFF << (8 - $rest)) & 0xFF);

        return (($a[$bytes] & $mask) === ($b[$bytes] & $mask));
    }

    /** @return array<int, string> */
    public static function dns(string $host): array
    {
        $ips = gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $r) {
            if (! empty($r['ipv6'])) {
                $ips[] = $r['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }

    private function fail(string $error, string $url): array
    {
        return ['ok' => false, 'status' => 0, 'url' => $url, 'body' => '', 'headers' => [], 'error' => $error];
    }
}
