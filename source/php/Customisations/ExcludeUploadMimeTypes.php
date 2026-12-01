<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

/**
 * Exclude upload mime types from the media library.
 */

class ExcludeUploadMimeTypes
{
    public function __construct()
    {
        add_filter('upload_mimes', [$this, 'excludeUploadMimeTypes'], 9999, 1);
    }

    public function excludeUploadMimeTypes($mimes)
    {
        $blocked_mime_types = [
        // Word
        'doc',
        'docx',
        'docm',
        'dot',
        'dotx',
        'dotm',
        // PowerPoint
        'pot|pps|ppt',
        'pptx',
        'pptm',
        'potx',
        'potm',
        'ppsx',
        'ppsm',
        ];

        foreach ($blocked_mime_types as $mime_type) {
            unset($mimes[$mime_type]);
        }

        return $mimes;
    }
}
