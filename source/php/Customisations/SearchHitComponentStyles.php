<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

use Municipio\Styleguide\ComponentAssets\WordPressAssetEnqueuer;

/**
 * Load card and group styles on every search page.
 *
 * Typesense hit markup is raw HTML inside a template element, cloned into the
 * results list after styles are printed. Municipio only prints a component
 * stylesheet when that Blade component renders, so a search page with no other
 * card leaves the hits unstyled.
 */
class SearchHitComponentStyles
{
    public function __construct()
    {
        add_filter('Municipio/Template/viewData', [$this, 'enqueueHitStyles']);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function enqueueHitStyles(array $data): array
    {
        if (!is_search()) {
            return $data;
        }

        $enqueuer = WordPressAssetEnqueuer::instance();

        if ($enqueuer === null) {
            return $data;
        }

        $enqueuer->enqueueComponent('card');
        $enqueuer->enqueueComponent('group');

        return $data;
    }
}
