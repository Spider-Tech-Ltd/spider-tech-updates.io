<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Security;
use RateLimiter;

class SecurityAndRateLimiterTest extends TestCase
{
    public function testSanitizeLocalRedirectBlocksOpenRedirects(): void
    {
        $this->assertNull(Security::sanitizeLocalRedirect('https://evil.example/phish'));
        $this->assertNull(Security::sanitizeLocalRedirect('//evil.example/phish'));
        $this->assertNull(Security::sanitizeLocalRedirect("trainings\r\nSet-Cookie: evil=1"));
        $this->assertNull(Security::sanitizeLocalRedirect('..\\..\\admin'));

        $this->assertSame('trainings/cybersecurity-foundations', Security::sanitizeLocalRedirect('/trainings/cybersecurity-foundations'));
        $this->assertSame('student/dashboard', Security::sanitizeLocalRedirect('student/dashboard'));
    }

    public function testPasswordStrengthPolicy(): void
    {
        $this->assertFalse(Security::isStrongPassword('weakpass'));
        $this->assertFalse(Security::isStrongPassword('NoNumber!'));
        $this->assertFalse(Security::isStrongPassword('NoSymbol123'));
        $this->assertTrue(Security::isStrongPassword('SpiderTech#2026'));
    }

    public function testSanitizeExternalUrlAllowsOnlyHttpHttps(): void
    {
        $this->assertNull(Security::sanitizeExternalUrl('javascript:alert(1)'));
        $this->assertNull(Security::sanitizeExternalUrl('file:///etc/passwd'));
        $this->assertSame('https://spidertech.com.ng/trainings', Security::sanitizeExternalUrl('https://spidertech.com.ng/trainings'));
    }

    public function testRateLimiterEnforcesWindowAndResets(): void
    {
        $tmpDir = sys_get_temp_dir() . '/spider_rl_test_' . bin2hex(random_bytes(4));
        $limiter = new RateLimiter($tmpDir);

        $r1 = $limiter->attempt('login_test', '127.0.0.1', 2, 60);
        $r2 = $limiter->attempt('login_test', '127.0.0.1', 2, 60);
        $r3 = $limiter->attempt('login_test', '127.0.0.1', 2, 60);

        $this->assertTrue($r1['allowed']);
        $this->assertTrue($r2['allowed']);
        $this->assertFalse($r3['allowed']);
        $this->assertGreaterThan(0, $r3['retry_after']);

        $limiter->clear('login_test', '127.0.0.1');
        $r4 = $limiter->attempt('login_test', '127.0.0.1', 2, 60);
        $this->assertTrue($r4['allowed']);

        // Clean up temporary directory
        array_map('unlink', glob($tmpDir . '/*.json') ?: []);
        @rmdir($tmpDir);
    }
}
