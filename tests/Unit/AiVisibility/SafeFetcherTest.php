<?php

namespace Tests\Unit\AiVisibility;

use App\Services\AiVisibility\SafeFetcher;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The AI visibility check fetches URLs strangers type in, so it must never reach anything internal. */
class SafeFetcherTest extends TestCase
{
    private function fetcher(array $dns = []): SafeFetcher
    {
        return new SafeFetcher([], fn (string $host) => $dns[$host] ?? []);
    }

    public static function privateIps(): array
    {
        return [
            'loopback'        => ['127.0.0.1'],
            'private 10'      => ['10.1.2.3'],
            'private 192'     => ['192.168.0.10'],
            'private 172'     => ['172.16.5.4'],
            'cloud metadata'  => ['169.254.169.254'],
            'carrier NAT'     => ['100.64.0.1'],
            'unspecified'     => ['0.0.0.0'],
            'IPv6 loopback'   => ['::1'],
            'IPv6 unique'     => ['fd00::1'],
            'IPv6 link-local' => ['fe80::1'],
            'IPv4-mapped'     => ['::ffff:127.0.0.1'],
        ];
    }

    #[DataProvider('privateIps')]
    public function test_private_addresses_are_not_public(string $ip): void
    {
        $this->assertFalse(SafeFetcher::isPublicIp($ip));
    }

    public function test_public_addresses_are_public(): void
    {
        $this->assertTrue(SafeFetcher::isPublicIp('8.8.8.8'));
        $this->assertTrue(SafeFetcher::isPublicIp('2606:4700::1111'));
    }

    public function test_a_hostname_that_resolves_to_a_private_address_is_refused(): void
    {
        $r = $this->fetcher(['sneaky.example' => ['93.184.216.34', '10.0.0.5']])->vet('https://sneaky.example/');
        $this->assertArrayHasKey('error', $r);
    }

    public function test_a_public_hostname_is_allowed_and_pinned(): void
    {
        $r = $this->fetcher(['ok.example' => ['93.184.216.34']])->vet('https://ok.example/');
        $this->assertArrayNotHasKey('error', $r);
        $this->assertSame('93.184.216.34', $r['ip']);
        $this->assertSame(443, $r['port']);
    }

    public function test_other_schemes_ports_and_credentials_are_refused(): void
    {
        $f = $this->fetcher(['ok.example' => ['93.184.216.34']]);
        $this->assertArrayHasKey('error', $f->vet('ftp://ok.example/'));
        $this->assertArrayHasKey('error', $f->vet('http://ok.example:8080/'));
        $this->assertArrayHasKey('error', $f->vet('http://user:pw@ok.example/'));
        $this->assertArrayHasKey('error', $f->vet('file:///etc/passwd'));
    }

    public function test_a_host_that_does_not_resolve_is_refused(): void
    {
        $this->assertArrayHasKey('error', $this->fetcher()->vet('https://nowhere.example/'));
    }

    public function test_fetch_never_contacts_a_refused_address(): void
    {
        $r = $this->fetcher(['internal.example' => ['127.0.0.1']])->fetch('http://internal.example/');
        $this->assertFalse($r['ok']);
        $this->assertNotEmpty($r['error']);
    }
}
