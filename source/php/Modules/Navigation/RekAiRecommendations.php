<?php

namespace EslovCustomisation\Modules\Navigation;

/**
 * Server-rendered Rek.ai page recommendations for the buttons format.
 *
 * The secret stays in this class and is never passed to a view.
 */
class RekAiRecommendations
{
    private const ENDPOINT = 'https://predict.rekai.se/predict';

    private const HIT_MIN = 1;

    private const HIT_MAX = 10;

    private const HIT_DEFAULT = 6;

    private const LEVEL_MIN = 1;

    private const LEVEL_MAX = 6;

    private const CACHE_TTL = 15 * MINUTE_IN_SECONDS;

    private const EMPTY_TTL = 2 * MINUTE_IN_SECONDS;

    /**
     * Rek.ai is switched on for this blog and the server credentials are present.
     */
    public function isReady(): bool
    {
        if (!function_exists('get_field')) {
            return false;
        }

        if (!$this->isOn(get_field('rekai_enable', 'options'))) {
            return false;
        }

        $scriptUrl = get_field('rekai_script_url', 'options');
        if (!is_string($scriptUrl) || $scriptUrl === '') {
            return false;
        }

        return $this->projectId() !== '' && $this->secret() !== '';
    }

    /**
     * Recommendations to append after the editorial items.
     *
     * @param array<int, array<string, mixed>> $existing
     * @param array<string, mixed> $settings
     * @return array<int, array<string, mixed>>
     */
    public function forModule(int $moduleId, array $existing, array $settings): array
    {
        if (is_admin() && !wp_doing_ajax()) {
            return [];
        }

        if (!$this->isReady()) {
            return [];
        }

        $count = $this->hitCount($settings['count'] ?? null);
        $filter = $this->filterMode($settings['filter'] ?? 'section');
        $currentUrl = $this->currentUrl();
        $subtree = $this->subtree($filter, $currentUrl, $settings);

        if ($subtree === false) {
            return [];
        }

        $predictions = $this->cachedPredictions($moduleId, $currentUrl, $subtree, $count);

        return $this->toItems($predictions, $existing, $currentUrl, $count);
    }

    /**
     * Caret-anchored path, or null for the site root.
     */
    public static function rootedPath(string $path): ?string
    {
        $trimmed = trim($path);
        if ($trimmed === '' || $trimmed === '/') {
            return null;
        }

        return '^/' . trim($trimmed, '/') . '/';
    }

    /**
     * Path filter Rek.ai calls subtree. Null when the path has no section to keep.
     *
     * A leading caret means the recommendation URL must start with the path.
     */
    public static function sectionSubtree(string $path, int $level): ?string
    {
        $rooted = self::rootedPath($path);
        if ($rooted === null) {
            return null;
        }

        $segments = array_values(array_filter(
            explode('/', trim($rooted, '^/')),
            static fn (string $segment): bool => $segment !== '',
        ));
        $level = max(self::LEVEL_MIN, min(self::LEVEL_MAX, $level));
        $kept = array_slice($segments, 0, $level);

        if ($kept === []) {
            return null;
        }

        return '^/' . implode('/', $kept) . '/';
    }

    /**
     * @param array<int, string> $paths
     */
    public static function branchSubtree(array $paths): ?string
    {
        $parts = [];

        foreach ($paths as $path) {
            $rooted = self::rootedPath($path);
            if ($rooted !== null) {
                $parts[] = $rooted;
            }
        }

        $parts = array_values(array_unique($parts));

        return $parts === [] ? null : implode(',', $parts);
    }

    public static function pathKey(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = parse_url($url, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';
        $path = '/' . trim($path, '/') . '/';

        if ($path === '//') {
            $path = '/';
        }

        return $host . $path;
    }

    /**
     * @param mixed $value
     */
    private function isOn(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function projectId(): string
    {
        $projectId = trim((string) get_field('rekai_project_id', 'options'));

        return preg_match('/^[0-9]{1,12}$/', $projectId) === 1 ? $projectId : '';
    }

    private function secret(): string
    {
        $secret = trim((string) get_field('rekai_secret', 'options'));

        if ($secret === '' || strlen($secret) > 200 || preg_match('/\s/', $secret) === 1) {
            return '';
        }

        return $secret;
    }

    /**
     * @param mixed $count
     */
    private function hitCount(mixed $count): int
    {
        $count = is_numeric($count) ? (int) $count : self::HIT_DEFAULT;

        return max(self::HIT_MIN, min(self::HIT_MAX, $count));
    }

    private function filterMode(mixed $filter): string
    {
        $filter = is_string($filter) ? $filter : 'section';

        return in_array($filter, ['section', 'branches', 'site'], true) ? $filter : 'section';
    }

    /**
     * @param array<string, mixed> $settings
     * @return string|null|false String subtree, null for the whole site, false when there is nothing to ask for.
     */
    private function subtree(string $filter, string $currentUrl, array $settings): string|null|false
    {
        if ($filter === 'site') {
            return null;
        }

        if ($filter === 'branches') {
            $paths = [];
            foreach ($this->branchIds($settings['branches'] ?? []) as $postId) {
                $permalink = get_permalink($postId);
                if (is_string($permalink) && $permalink !== '') {
                    $paths[] = (string) parse_url($permalink, PHP_URL_PATH);
                }
            }

            $subtree = self::branchSubtree($paths);

            return $subtree ?? false;
        }

        $level = is_numeric($settings['level'] ?? null) ? (int) $settings['level'] : 1;
        $subtree = self::sectionSubtree((string) parse_url($currentUrl, PHP_URL_PATH), $level);

        return $subtree ?? false;
    }

    /**
     * @param mixed $value
     * @return array<int, int>
     */
    private function branchIds(mixed $value): array
    {
        if ($value instanceof \WP_Post) {
            return [(int) $value->ID];
        }

        if (is_numeric($value)) {
            return [(int) $value];
        }

        if (!is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $item) {
            if ($item instanceof \WP_Post) {
                $ids[] = (int) $item->ID;
            } elseif (is_numeric($item)) {
                $ids[] = (int) $item;
            }
        }

        return $ids;
    }

    private function currentUrl(): string
    {
        if (is_singular()) {
            $permalink = get_permalink((int) get_queried_object_id());
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        $requestPath = '/';
        $requestUri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '';
        if (is_string($requestUri) && $requestUri !== '') {
            $parsed = parse_url($requestUri, PHP_URL_PATH);
            if (is_string($parsed) && $parsed !== '') {
                $requestPath = $parsed;
            }
        }

        return home_url($requestPath);
    }

    /**
     * @return array<int, array{title: string, url: string}>
     */
    private function cachedPredictions(int $moduleId, string $currentUrl, ?string $subtree, int $count): array
    {
        $key = 'eslov_rekai_nav_' . md5(implode('|', [
            (string) get_current_blog_id(),
            (string) $moduleId,
            self::pathKey($currentUrl),
            $subtree ?? '',
            (string) $count,
        ]));

        $cached = get_transient($key);
        if (is_array($cached) && isset($cached['items']) && is_array($cached['items'])) {
            return $this->validPredictions($cached['items']);
        }

        $fetched = $this->fetch($currentUrl, $subtree, $count);
        $ttl = ($fetched === null || $fetched === []) ? self::EMPTY_TTL : self::CACHE_TTL;
        set_transient($key, ['items' => $fetched ?? []], $ttl);

        return $fetched ?? [];
    }

    /**
     * @return array<int, array{title: string, url: string}>|null Null when the request failed.
     */
    private function fetch(string $currentUrl, ?string $subtree, int $count): ?array
    {
        $args = [
            'p' => $this->projectId(),
            'srek' => $this->secret(),
            'nrofhits' => $count,
            'filter_exclude_currentpage' => 'true',
            'url' => $currentUrl,
        ];

        if ($subtree !== null) {
            $args['subtree'] = $subtree;
        }

        $response = wp_remote_get(self::ENDPOINT . '?' . http_build_query($args, '', '&', PHP_QUERY_RFC3986), [
            'timeout' => 2,
            'redirection' => 2,
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => 'eslov-customisation',
                'Origin' => home_url('/'),
            ],
        ]);

        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return null;
        }

        $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
        if (!is_array($decoded) || !isset($decoded['predictions']) || !is_array($decoded['predictions'])) {
            return null;
        }

        return $this->validPredictions($decoded['predictions']);
    }

    /**
     * @param array<mixed> $predictions
     * @return array<int, array{title: string, url: string}>
     */
    private function validPredictions(array $predictions): array
    {
        $items = [];

        foreach ($predictions as $prediction) {
            if (!is_array($prediction)) {
                continue;
            }

            $title = trim(wp_strip_all_tags((string) ($prediction['title'] ?? '')));
            $href = $this->normalizeHref((string) ($prediction['url'] ?? ''));
            if ($title === '' || $href === '') {
                continue;
            }

            $items[] = [
                'title' => $title,
                'url' => $href,
            ];
        }

        return $items;
    }

    private function normalizeHref(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            $url = home_url($url);
        }

        $url = esc_url_raw($url);
        if ($url === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        $homeHost = preg_replace('/^www\./', '', strtolower((string) parse_url(home_url(), PHP_URL_HOST))) ?? '';
        $hrefHost = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST))) ?? '';

        return $homeHost !== '' && $homeHost === $hrefHost ? $url : '';
    }

    /**
     * @param array<int, array{title: string, url: string}> $predictions
     * @param array<int, array<string, mixed>> $existing
     * @return array<int, array<string, mixed>>
     */
    private function toItems(array $predictions, array $existing, string $currentUrl, int $count): array
    {
        $seen = [self::pathKey($currentUrl) => true];

        foreach ($existing as $item) {
            $href = (string) ($item['href'] ?? '');
            if ($href !== '') {
                $seen[self::pathKey($href)] = true;
            }
        }

        $items = [];
        foreach ($predictions as $prediction) {
            $key = self::pathKey($prediction['url']);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $items[] = [
                'title' => $prediction['title'],
                'href' => $prediction['url'],
                'icon' => null,
                'buttonVariant' => 'default',
                'children' => [],
                'rekai' => true,
                'wrapId' => function_exists('wp_unique_id') ? wp_unique_id('rekai-nav-') : uniqid('rekai-nav-'),
            ];

            if (count($items) >= $count) {
                break;
            }
        }

        return $items;
    }
}
