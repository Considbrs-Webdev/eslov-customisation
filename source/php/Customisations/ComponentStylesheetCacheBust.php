<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

/**
 * One-time cache bust for Municipio component and utility stylesheets.
 *
 * REMOVE-AFTER: 2027-01-18. Delete this class and its App.php line on or
 * after that date, and only once it has been in production for 30 days.
 * PublicHtmlCache stays.
 *
 * Component CSS keeps a stable filename and is cached for 30 days. The
 * 11 December deploy changed the file bytes without changing that URL, and
 * the integrity hash in the HTML no longer matches the cached body. The
 * browser drops the sheet, so accordion, table and card styles disappear
 * until a hard refresh. A new query arg makes the browser fetch the file
 * the hash belongs to.
 */
class ComponentStylesheetCacheBust
{
    private const TOKEN = '20261218';

    public function __construct()
    {
        add_filter('style_loader_src', [$this, 'bustStableStylesheet'], 10, 2);
    }

    /**
     * Append a stable query arg to stylesheets whose filename does not change between builds.
     *
     * @param string $src
     * @param string $handle
     */
    public function bustStableStylesheet(string $src, string $handle): string
    {
        if (!$this->isStableStyleguideStylesheet($src)) {
            return $src;
        }

        return add_query_arg('eslov_css', self::TOKEN, $src);
    }

    private function isStableStyleguideStylesheet(string $src): bool
    {
        return str_contains($src, '/styleguide/css/components/')
            || str_contains($src, '/styleguide/css/utilities/');
    }
}
