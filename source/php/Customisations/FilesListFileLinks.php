<?php

namespace EslovCustomisation\Customisations;

/**
 * Show files-module entries as links, with the attachment's real size.
 *
 * Municipio FilesList::formatBytes() returns "0 B" unless the byte count is a
 * float. ACF stores an integer, including the size kept in attachment metadata.
 * The theme file partial also renders each title as an h2.
 */
class FilesListFileLinks
{
    public function __construct()
    {
        add_filter('Modularity/Display/mod-fileslist/viewData', [$this, 'correctFileSizes']);
        add_filter('/Modularity/externalViewPath', [$this, 'registerViewPath']);
    }

    /**
     * Prefer this plugin's files-list partials, then the theme module views.
     *
     * Blade prepends each path, so the last path is searched first. The theme
     * directory stays in the list for fileslist.blade.php and partials/filter.
     *
     * @param array<string, mixed> $paths
     * @return array<string, mixed>
     */
    public function registerViewPath(array $paths): array
    {
        if (!defined('MODULARITY_PATH')) {
            return $paths;
        }

        $paths['mod-fileslist'] = [
            MODULARITY_PATH . 'source/php/Module/FilesList/views',
            ESLOV_CUSTOMISATION_PATH . 'source/php/Modules/FilesList/views',
        ];

        return $paths;
    }

    /**
     * Replace a formatted size of "0 B" when the attachment has a byte count.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function correctFileSizes(array $data): array
    {
        if (empty($data['rows']) || !is_array($data['rows'])) {
            return $data;
        }

        foreach ($data['rows'] as $index => $row) {
            if (!is_array($row) || empty($row['href']) || empty($row['meta']) || !is_array($row['meta'])) {
                continue;
            }

            $bytes = $this->attachmentBytes((string) $row['href']);
            if ($bytes <= 0) {
                continue;
            }

            foreach ($row['meta'] as $metaIndex => $meta) {
                if ($meta === '0 B') {
                    $data['rows'][$index]['meta'][$metaIndex] = $this->formatBytes($bytes);
                }
            }
        }

        return $data;
    }

    private function attachmentBytes(string $url): int
    {
        $id = $this->attachmentId($url);
        if ($id <= 0) {
            return 0;
        }

        $metadata = wp_get_attachment_metadata($id);
        if (is_array($metadata) && isset($metadata['filesize']) && is_numeric($metadata['filesize'])) {
            $bytes = (int) $metadata['filesize'];
            if ($bytes > 0) {
                return $bytes;
            }
        }

        $path = get_attached_file($id);
        if (!is_string($path) || !is_file($path)) {
            return 0;
        }

        $bytes = filesize($path);

        return $bytes === false ? 0 : (int) $bytes;
    }

    private function attachmentId(string $url): int
    {
        $id = attachment_url_to_postid($url);
        if ($id > 0) {
            return $id;
        }

        $withWpPrefix = $this->urlWithWpPrefix($url);
        if ($withWpPrefix !== $url) {
            $id = attachment_url_to_postid($withWpPrefix);
            if ($id > 0) {
                return $id;
            }
        }

        $relative = $this->uploadsRelativePath($url);
        if ($relative === '') {
            return 0;
        }

        $posts = get_posts([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,
            'meta_key' => '_wp_attached_file',
            'meta_value' => $relative,
        ]);

        return isset($posts[0]) ? (int) $posts[0] : 0;
    }

    private function urlWithWpPrefix(string $url): string
    {
        if (!str_contains($url, '/wp-content/') || str_contains($url, '/wp/wp-content/')) {
            return $url;
        }

        return str_replace('/wp-content/', '/wp/wp-content/', $url);
    }

    private function uploadsRelativePath(string $url): string
    {
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        if (preg_match('#/uploads/(.+)$#', $path, $matches) !== 1) {
            return '';
        }

        return rawurldecode($matches[1]);
    }

    /**
     * Same formatting as Municipio FilesList::formatBytes(), for an integer byte count.
     */
    private function formatBytes(int $bytes): string
    {
        $size = (float) $bytes;
        $base = log($size, 1024);
        $suffixes = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor($base);
        $power = max(0, min($power, count($suffixes) - 1));

        return round(pow(1024, $base - $power), 2) . ' ' . $suffixes[$power];
    }
}
