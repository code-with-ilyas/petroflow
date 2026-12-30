<?php

namespace Tests\Feature;

use Tests\TestCase;

class OrangeDigikhataThemeTest extends TestCase
{
    public function test_mobile_orange_laptop_old_and_direct_login(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $owner = file_get_contents(resource_path('views/dashboard/owner.blade.php'));
        $login = file_get_contents(resource_path('views/auth/login.blade.php'));

        // Mobile strong orange + bottom nav
        $this->assertStringContainsString('#ff4d00', $layout);
        $this->assertStringContainsString('Mobile bottom nav', $layout);
        $this->assertStringContainsString('KHATA', $owner);
        $this->assertStringContainsString('lg:hidden', $owner);
        $this->assertStringContainsString('CASH IN HAND', $owner);

        // Laptop purana navy/green reverse
        $this->assertStringContainsString('#0b2545', $layout);
        $this->assertStringContainsString('bg-gradient-to-b from-navy-800 to-navy-900', $layout);

        // Login mobile direct, scroll nahi, branding panel laptop only
        $this->assertStringContainsString('h-[100dvh] overflow-hidden', $login);
        $this->assertStringContainsString('hidden lg:flex lg:w-5/12', $login);
        $this->assertStringContainsString('#e63e00', $login);
    }
}
