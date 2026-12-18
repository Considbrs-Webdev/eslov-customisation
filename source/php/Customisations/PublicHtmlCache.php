<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

/**
 * Short browser lifetime for public HTML.
 *
 * Hashed CSS filenames change between deploys. Browsers that reuse HTML keep
 * requesting filenames from the previous build. max-age limits that window.
 * FastCGI lifetime stays in the host nginx config. This class does not set
 * X-Accel-Expires. A value another response already sent, such as search, is
 * repeated after Cache-Control so nginx does not replace it with max-age.
 * Delete this class to restore the previous browser behaviour.
 */
class PublicHtmlCache
{
    /** How long a browser may reuse public HTML without asking again. */
    private const BROWSER_SECONDS = 120;

    public function __construct()
    {
        add_action('send_headers', [$this, 'sendCacheHeaders'], 20);
    }

    /**
     * Tell browsers to recheck public HTML.
     */
    public function sendCacheHeaders(): void
    {
        if (!$this->shouldLimitBrowserCache()) {
            return;
        }

        $existingAccel = $this->existingAccelExpires();

        header('Cache-Control: public, max-age=' . self::BROWSER_SECONDS);

        if ($existingAccel === null) {
            return;
        }

        header_remove('X-Accel-Expires');
        header('X-Accel-Expires: ' . $existingAccel);
    }

    /**
     * Public GET/HEAD documents only. Leave logged-in, preview, and no-store responses alone.
     */
    private function shouldLimitBrowserCache(): bool
    {
        if (is_admin() || is_user_logged_in() || wp_doing_ajax() || wp_doing_cron()) {
            return false;
        }

        if ((defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI)) {
            return false;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if ($method !== 'GET' && $method !== 'HEAD') {
            return false;
        }

        if (is_preview() || is_customize_preview()) {
            return false;
        }

        foreach (headers_list() as $header) {
            if (stripos($header, 'Cache-Control:') === 0 && stripos($header, 'no-store') !== false) {
                return false;
            }

            if (stripos($header, 'X-Accel-Expires:') === 0 && trim(substr($header, strlen('X-Accel-Expires:'))) === '0') {
                return false;
            }
        }

        return true;
    }

    /**
     * X-Accel-Expires already set by another response, such as the search page.
     */
    private function existingAccelExpires(): ?int
    {
        foreach (headers_list() as $header) {
            if (stripos($header, 'X-Accel-Expires:') !== 0) {
                continue;
            }

            $value = trim(substr($header, strlen('X-Accel-Expires:')));

            if ($value !== '' && ctype_digit($value) && $value !== '0') {
                return (int) $value;
            }
        }

        return null;
    }
}
