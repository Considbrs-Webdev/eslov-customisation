<?php

namespace EslovCustomisation\AcfFields;

class RekAiCredentialsFields
{
    public function __construct()
    {
        add_action('acf/init', [$this, 'register'], 5);
    }

    public function register(): void
    {
        if (!function_exists('acf_add_local_field_group') || !function_exists('acf_get_field_group')) {
            return;
        }

        if (acf_get_field_group('group_eslov_rekai_credentials')) {
            return;
        }

        acf_add_local_field_group([
            'key' => 'group_eslov_rekai_credentials',
            'title' => __('Rek.ai server recommendations', 'eslov-customisation'),
            'show_in_rest' => 0,
            'fields' => [
                [
                    'key' => 'field_eslov_rekai_project_id',
                    'label' => __('Project ID', 'eslov-customisation'),
                    'name' => 'rekai_project_id',
                    'type' => 'text',
                    'instructions' => __(
                        'Numeric project id from the Rek.ai dashboard, under Settings.',
                        'eslov-customisation',
                    ),
                    'required' => 0,
                    'show_in_rest' => 0,
                ],
                [
                    'key' => 'field_eslov_rekai_secret',
                    'label' => __('Secret key', 'eslov-customisation'),
                    'name' => 'rekai_secret',
                    'type' => 'text',
                    'instructions' => __(
                        'Secret key from the Rek.ai dashboard. Used on the server only.',
                        'eslov-customisation',
                    ),
                    'required' => 0,
                    'show_in_rest' => 0,
                ],
            ],
            'location' => [
                [
                    [
                        'param' => 'options_page',
                        'operator' => '==',
                        'value' => 'modularity-recommend-settings',
                    ],
                ],
            ],
        ]);
    }
}
