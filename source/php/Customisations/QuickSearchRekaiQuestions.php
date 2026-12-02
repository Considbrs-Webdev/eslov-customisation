<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

/**
 * Show approved Rek.ai questions in the Typesense quick-search slot.
 *
 * The slot is created by typesense-search. This class only enqueues the
 * listener when Rek.ai is configured for the current blog and the quick
 * search script is already queued. It does not read that plugin's options.
 */
class QuickSearchRekaiQuestions
{
    private const SCRIPT_HANDLE = 'eslov-quick-search-rekai';

    private const STYLE_HANDLE = 'eslov-quick-search-rekai';

    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueQuickSearchQuestions'], 100);
        add_filter('script_loader_tag', [$this, 'addModuleType'], 10, 2);
    }

    /**
     * Queue the listener after typesense-search has queued its own script.
     *
     * typesense-search enqueues `typesense-quick-search` at priority 10.
     * Quick search is in the header on every public page, so this is not
     * limited to search results.
     */
    public function enqueueQuickSearchQuestions(): void
    {
        if (!$this->isRekAiEnabled() || !wp_script_is('typesense-quick-search', 'enqueued')) {
            return;
        }

        $manifest = $this->readManifest();
        if ($manifest === null) {
            return;
        }

        $this->enqueueStyle($manifest);
        $this->enqueueScript($manifest);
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

    /**
     * @return array<string, mixed>|null
     */
    private function readManifest(): ?array
    {
        $manifestPath = ESLOV_CUSTOMISATION_PATH . 'assets/dist/manifest.json';
        if (!is_readable($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        return is_array($manifest) ? $manifest : null;
    }

    /**
     * @param array<string, mixed> $manifest
     */
    private function enqueueStyle(array $manifest): void
    {
        if (!isset($manifest['css/quick-search-rekai.css']) || !is_string($manifest['css/quick-search-rekai.css'])) {
            return;
        }

        $relativePath = 'assets/dist/' . $manifest['css/quick-search-rekai.css'];
        $url = plugins_url($relativePath, ESLOV_CUSTOMISATION_PATH . 'eslov-customisation.php');
        $dependencies = wp_style_is('typesense-quick-search', 'enqueued')
            ? ['typesense-quick-search']
            : [];

        wp_enqueue_style(
            self::STYLE_HANDLE,
            $url,
            $dependencies,
            ESLOV_CUSTOMISATION_VERSION,
        );
    }

    /**
     * @param array<string, mixed> $manifest
     */
    private function enqueueScript(array $manifest): void
    {
        if (!isset($manifest['js/quick-search-rekai.js']) || !is_string($manifest['js/quick-search-rekai.js'])) {
            return;
        }

        $relativePath = 'assets/dist/' . $manifest['js/quick-search-rekai.js'];
        $url = plugins_url($relativePath, ESLOV_CUSTOMISATION_PATH . 'eslov-customisation.php');

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $url,
            ['typesense-quick-search'],
            ESLOV_CUSTOMISATION_VERSION,
            true,
        );
    }
}
