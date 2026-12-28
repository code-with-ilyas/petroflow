<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FaviconCircleTest extends TestCase
{
    use DatabaseTransactions;

    /** @var string[] */
    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $path) {
            if (File::exists(public_path($path))) {
                File::delete(public_path($path));
            }
        }
        parent::tearDown();
    }

    private function makeSquarePng(string $name): string
    {
        $relative = 'uploads/' . $name;
        File::ensureDirectoryExists(public_path('uploads'));
        $img = imagecreatetruecolor(100, 100);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        imagepng($img, public_path($relative));
        imagedestroy($img);
        $this->createdFiles[] = $relative;

        return $relative;
    }

    public function test_uploaded_favicon_is_served_as_circle_with_transparent_corners(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD is required for the circle crop.');
        }

        $path = $this->makeSquarePng('favicon-circle-test.png');
        SiteSetting::setMany(['favicon_path' => $path, 'logo_path' => null], null);

        // Tab icon URL goes through the circle route, not the raw file.
        $this->assertStringContainsString('favicon-circle', SiteSetting::faviconUrl());
        $this->assertStringNotContainsString($path, SiteSetting::faviconUrl());

        $response = $this->get('/favicon-circle');
        $response->assertStatus(200);
        $this->assertStringContainsString('image/png', (string) $response->headers->get('Content-Type'));

        $img = imagecreatefromstring($response->getContent());
        $this->assertNotFalse($img);
        // Corner is transparent, center keeps the uploaded colour.
        $cornerAlpha = (imagecolorat($img, 2, 2) >> 24) & 0x7F;
        $centerAlpha = (imagecolorat($img, 96, 96) >> 24) & 0x7F;
        $this->assertSame(127, $cornerAlpha);
        $this->assertSame(0, $centerAlpha);
        imagedestroy($img);
    }

    public function test_default_favicon_is_a_circle_svg(): void
    {
        SiteSetting::whereNull('tenant_id')
            ->whereIn('key', ['favicon_path', 'logo_path'])
            ->delete();

        $this->assertStringContainsString('favicon.svg', SiteSetting::faviconUrl());
        $this->get('/favicon-circle')
            ->assertStatus(200)
            ->assertSee('<circle', false);
    }

    public function test_sidebar_logo_is_shown_in_a_circle(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD is required to create the logo image.');
        }

        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $logo = $this->makeSquarePng('sidebar-circle-logo-test.png');
        SiteSetting::setMany(['logo_path' => $logo], $owner->tenant_id);

        $this->actingAs($owner)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('rounded-full object-cover', false)
            ->assertSee('favicon-circle', false);
    }
}
