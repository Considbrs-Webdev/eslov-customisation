<?php

namespace EslovCustomisation\Customisations;

/**
 * Show the Recommend module's Rek.ai source fields.
 *
 * The group is saved and sent to Rek.ai. Its wrapper class is "hidden",
 * which WordPress admin treats as display:none.
 *
 * @upstream-shim id=modularity-recommend-rekai-fields-hidden
 * @upstream-repo modularity-recommend (source/php/AcfFields/php/recommended.php field_628c958c693a9)
 * @upstream-broken The RekAI group wrapper class is "hidden", so the editor never draws filter-from-current-page, URL level, include pages, exclude pages, or advanced options.
 * @upstream-fix-needed Set that wrapper class to an empty string in the PHP and JSON field definitions.
 * @remove-when helsingborg-stad/modularity-recommend includes https://github.com/helsingborg-stad/modularity-recommend/pull/30. In composer.lock, package helsingborg-stad/modularity-recommend: grep source/php/AcfFields/php/recommended.php for field_628c958c693a9 and confirm the wrapper class is empty. Delete this class and its line in App.php. Do not edit the package.
 * @verify-removal Open a Recommend module. Filter from current page, URL level, and include pages are visible.
 */
class RecommendRekAiFields
{
    private const GROUP_KEY = 'field_628c958c693a9';

    public function __construct()
    {
        add_filter('acf/prepare_field/key=' . self::GROUP_KEY, [$this, 'unhide']);
    }

    /**
     * @param mixed $field
     * @return mixed
     */
    public function unhide(mixed $field): mixed
    {
        if (!is_array($field)) {
            return $field;
        }

        $class = preg_split('/\s+/', (string) ($field['wrapper']['class'] ?? '')) ?: [];
        $field['wrapper']['class'] = implode(' ', array_values(array_filter(
            $class,
            static fn (string $token): bool => $token !== '' && $token !== 'hidden',
        )));

        return $field;
    }
}
