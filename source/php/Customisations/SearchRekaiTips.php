<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

/**
 * Mount Rek.ai search tips on the Typesense search page.
 *
 * The slot filter is a plain string. Older typesense-search releases never
 * apply it, so this class does not reference that plugin.
 */
class SearchRekaiTips
{
    private const SCRIPT_HANDLE = 'eslov-search-rekai';

    public function __construct()
    {
        add_filter('typesense_search/before_results', [$this, 'renderTips']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueSearchScript'], 100);
        add_filter('script_loader_tag', [$this, 'addModuleType'], 10, 2);
    }

    /**
     * Append a query-neutral tips mount.
     *
     * The search page is cached once for every term, so this must not read
     * the request query. search-rekai.js sets data-term after load.
     */
    public function renderTips(string $html): string
    {
        if (!$this->isRekAiEnabled() || !function_exists('render_blade_view')) {
            return $html;
        }

        $mount = render_blade_view('partials.search.rekai-tips');
        if (!is_string($mount) || $mount === '') {
            return $html;
        }

        return $html . $mount;
    }

    /**
     * Load the tips script on search pages when Rek.ai is configured.
     */
    public function enqueueSearchScript(): void
    {
        if (!is_search() || !$this->isRekAiEnabled()) {
            return;
        }

        $manifestPath = ESLOV_CUSTOMISATION_PATH . 'assets/dist/manifest.json';
        if (!is_readable($manifestPath)) {
            return;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest) || !isset($manifest['js/search-rekai.js'])) {
            return;
        }

        $relativePath = 'assets/dist/' . $manifest['js/search-rekai.js'];
        $url = plugins_url($relativePath, ESLOV_CUSTOMISATION_PATH . 'eslov-customisation.php');

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $url,
            [],
            ESLOV_CUSTOMISATION_VERSION,
            true,
        );
    }

    /**
     * Vite emits ES modules; WordPress must mark the tag accordingly.
     */
    public function addModuleType(string $tag, string $handle): string
    {
        if ($handle !== self::SCRIPT_HANDLE || str_contains($tag, 'type=')) {
            return $tag;
        }

        return (string) preg_replace('/<script\b/', '<script type="module"', $tag, 1);
    }

    /**
     * Rek.ai is on for this blog when the recommend plugin has a script URL.
     */
    private function isRekAiEnabled(): bool
    {
        if (!function_exists('get_field')) {
            return false;
        }

        if (!(bool) get_field('rekai_enable', 'options')) {
            return false;
        }

        $scriptUrl = get_field('rekai_script_url', 'options');

        return is_string($scriptUrl) && $scriptUrl !== '';
    }
}
