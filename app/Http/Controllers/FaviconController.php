<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Always serve the favicon/logo as a circle: the uploaded image is
 * center-cropped to a square and the corners are made transparent,
 * so a square/box upload never shows as a box in the browser tab.
 * Works for an already-uploaded favicon/logo too, no re-upload needed.
 *
 * Tenant resolution: the ?tenant= hint is honoured only for the
 * Super Admin or a user of that same tenant; otherwise the logged-in
 * user's tenant (or the platform default for guests) is used, so one
 * client can never pull another client's branding through this route.
 */
class FaviconController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $tenantId = $this->resolveTenantId($request);

        $path = '';
        try {
            $branding = SiteSetting::branding($tenantId);
            $path = (string) (($branding['favicon_path'] ?? null) ?: ($branding['logo_path'] ?? ''));
        } catch (\Throwable) {
        }

        $file = $path ? $this->publicFile($path) : null;
        if (! $file) {
            return $this->defaultIcon();
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if ($ext === 'svg') {
            $data = 'data:image/svg+xml;base64,' . base64_encode((string) file_get_contents($file));
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
                . '<defs><clipPath id="c"><circle cx="50" cy="50" r="50"/></clipPath></defs>'
                . '<image href="' . $data . '" width="100" height="100" preserveAspectRatio="xMidYMid slice" clip-path="url(#c)"/></svg>';

            return response($svg, 200, [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        // ICO cannot be decoded by GD; serve it as uploaded.
        if ($ext === 'ico' || ! function_exists('imagecreatefromstring')) {
            return $this->serveOriginal($file, $ext);
        }

        $src = @imagecreatefromstring((string) file_get_contents($file));
        if ($src === false) {
            return $this->serveOriginal($file, $ext);
        }

        $size = 192;
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $out = imagecreatetruecolor($size, $size);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);

        // Transparent corners: keep only the inscribed circle.
        $center = $size / 2;
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $dx = $x + 0.5 - $center;
                $dy = $y + 0.5 - $center;
                if (($dx * $dx + $dy * $dy) > $center * $center) {
                    imagesetpixel($out, $x, $y, $transparent);
                }
            }
        }

        ob_start();
        imagepng($out);
        $png = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($out);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function resolveTenantId(Request $request): ?int
    {
        $user = $request->user();
        $hinted = $request->integer('tenant') ?: null;

        if ($hinted && $user && ($user->isSuperAdmin() || (int) $user->tenant_id === $hinted)) {
            return $hinted;
        }

        return $user?->tenant_id ? (int) $user->tenant_id : null;
    }

    /** Only files inside public/ may be served through this route. */
    private function publicFile(string $path): ?string
    {
        $file = realpath(public_path($path));
        $public = realpath(public_path());

        return ($file && $public && str_starts_with($file, $public) && is_file($file))
            ? $file
            : null;
    }

    private function serveOriginal(string $file, string $ext): Response
    {
        $mime = match ($ext) {
            'ico' => 'image/x-icon',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return response((string) file_get_contents($file), 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function defaultIcon(): Response
    {
        return response((string) file_get_contents(public_path('favicon.svg')), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
