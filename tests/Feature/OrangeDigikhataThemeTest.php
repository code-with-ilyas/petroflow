<?php

namespace Tests\Feature;

use Tests\TestCase;

class OrangeDigikhataThemeTest extends TestCase
{
    public function test_orange_theme_bottom_nav_and_khata_tiles_present(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));
        $owner = file_get_contents(resource_path('views/dashboard/owner.blade.php'));
        $login = file_get_contents(resource_path('views/auth/login.blade.php'));

        $this->assertStringContainsString('#ff4d00', $layout);
        $this->assertStringContainsString('KHATA', $owner);
        $this->assertStringContainsString('Daily Entry', $owner);
        $this->assertStringContainsString('CASH IN HAND', $owner);
        $this->assertStringContainsString('orange-', $login);
        $this->assertStringNotContainsString('#0b2545', $layout);
    }
}
