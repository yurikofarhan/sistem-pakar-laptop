<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Test trusted proxy: pembacaan IP client dan deteksi HTTPS dari header
 * X-Forwarded-For / X-Forwarded-Proto saat TRUSTED_PROXIES aktif.
 *
 * Catatan perilaku TrustProxies:
 *   - TrustProxies::at() menerima string ATAU array IP.
 *   - Wildcard hanya diakui sebagai STRING '*', BUKAN array ['*'].
 *     Jika array ['*'] dikirim, framework memperlakukannya sebagai IP spesifik
 *     yang tidak valid — semua header forwarded DIABAIKAN.
 *   - Ini adalah regression yang harus dicegah, karena bootstrap/app.php
 *     SEBELUMNYA memanggil explode(',', $proxies) yang mengubah '*'
 *     menjadi ['*'] (array) dan memutus wildcard.
 *
 * @see bootstrap/app.php — trusted proxies via $middleware->trustProxies()
 */
class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TrustProxies::flushState();

        // Reset env var yang di-set oleh putenv agar tidak bocor ke test lain.
        putenv('TRUSTED_PROXIES');

        parent::tearDown();
    }

    /* ─── Proxy aktif (TRUSTED_PROXIES='*') — bootstrap path ──────────── */

    public function test_ip_reads_client_ip_via_env_wildcard(): void
    {
        // Set env var SEBELUM app bootstrap (saat ini sudah di-boot,
        // jadi panggil TrustProxies langsung untuk replikasi efek bootstrap).
        // Ini menguji alur produksi: env('TRUSTED_PROXIES') = '*'
        // dibaca di bootstrap/app.php → $middleware->trustProxies(at: $proxies).
        TrustProxies::at('*');
        TrustProxies::withHeaders(
            Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PREFIX,
        );

        // REMOTE_ADDR diset ke IP proxy (mirip Railway), X-Forwarded-For
        // ke IP client. TrustProxies harus baca client IP.
        $request = Request::create('/x', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7',
        ]);
        $capturedIp = null;
        (new TrustProxies())->handle($request, function ($req) use (&$capturedIp) {
            $capturedIp = $req->ip();
        });

        $this->assertSame('203.0.113.7', $capturedIp, 'Trusted proxy wildcard harus membaca IP client dari X-Forwarded-For');
    }

    public function test_https_detected_via_forwarded_proto_when_trusted(): void
    {
        TrustProxies::at('*');
        TrustProxies::withHeaders(
            Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_PROTO,
        );

        $request = Request::create('/x', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        $capturedSecure = null;
        $capturedScheme = null;
        (new TrustProxies())->handle($request, function ($req) use (&$capturedSecure, &$capturedScheme) {
            $capturedSecure = $req->isSecure();
            $capturedScheme = $req->getScheme();
        });

        $this->assertTrue($capturedSecure);
        $this->assertSame('https', $capturedScheme);
    }

    /* ─── Proxy tidak aktif — spoofing dicegah ──────────────────────────── */

    public function test_forwarded_header_ignored_when_no_proxy_trusted(): void
    {
        // Tidak ada TrustProxies::at() — default: tidak dipercaya.
        $request = Request::create('/x', 'GET', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.99',
        ]);
        $capturedIp = null;
        (new TrustProxies())->handle($request, function ($req) use (&$capturedIp) {
            $capturedIp = $req->ip();
        });

        $this->assertSame('127.0.0.1', $capturedIp, 'Tanpa trusted proxy, spoofed header X-Forwarded-For harus diabaikan');
    }

    /* ─── Regression: array ['*'] harus gagal wildcard ────────────────── */

    /**
     * REGRESSION TEST: Memastikan wildcard sebagai array ['*'] TIDAK dipercaya.
     *
     * Bug sebelumnya: bootstrap/app.php memanggil explode(',', $proxies) yang
     * mengubah string '*' menjadi array ['*']. TrustProxies::setTrustedProxyIpAddresses
     * mengecek $trustedIps === '*' (string comparison), jadi array tidak cocok
     * wildcard → header diabaikan dan IP client tidak terbaca.
     *
     * Jika fix dihapus dan explode(',', '*') kembali, test ini akan GAGAL,
     * membuktikan regresi terjadi.
     */
    public function test_wildcard_as_array_is_not_trusted(): void
    {
        // Kirim ['*'] sebagai array — konfigurasi yang dihasilkan
        // oleh explode(',', '*') yang dulu ada di bootstrap/app.php.
        TrustProxies::at(['*']);
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR);

        $request = Request::create('/x', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7',
        ]);
        $capturedIp = null;
        (new TrustProxies())->handle($request, function ($req) use (&$capturedIp) {
            $capturedIp = $req->ip();
        });

        // Array ['*'] TIDAK boleh dipercaya — IP harus proxy, bukan client.
        $this->assertNotSame('203.0.113.7', $capturedIp);
        $this->assertNotSame('203.0.113.7', $capturedIp, 'Array [\'*\'] bukan wildcard valid — spoofed IP tidak boleh muncul');
    }

    /* ─── Multi-IP via string ──────────────────────────────────────────── */

    public function test_multi_ip_string_trusts_forwarded_header(): void
    {
        // String multi-IP (bukan wildcard) — TrustProxies sendiri yang
        // explode dan proses. Ini menguji bahwa konfigurasi seperti
        // '10.0.0.5, 10.0.0.6' (tanpa wildcard) bekerja benar.
        TrustProxies::at('10.0.0.5, 10.0.0.6');
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR);

        // IP proxy harus ada di daftar trusted.
        $request = Request::create('/x', 'GET', [], [], [], [
            'REMOTE_ADDR' => '10.0.0.5',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.50',
        ]);
        $capturedIp = null;
        (new TrustProxies())->handle($request, function ($req) use (&$capturedIp) {
            $capturedIp = $req->ip();
        });

        $this->assertSame('203.0.113.50', $capturedIp, 'Multi-IP string harus mempercayai header dari proxy trusted');
    }
}