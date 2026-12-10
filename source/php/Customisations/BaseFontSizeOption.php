<?php

declare(strict_types=1);

namespace EslovCustomisation\Customisations;

/**
 * Adds a 20px base font size above the styleguide's Large (18px) option.
 *
 * The high-contrast theme already stores this value. The customizer select
 * does not offer it. Runs after Municipio translates the token labels.
 */
class BaseFontSizeOption
{
    private const VARIABLE = '--base-font-size';

    private const VALUE = '20px';

    public function __construct()
    {
        add_filter('Municipio/Styleguide/Customize/TokenData', [$this, 'addExtraLarge']);
    }

    /**
     * @param array<string, mixed> $tokenData
     * @return array<string, mixed>
     */
    public function addExtraLarge(array $tokenData): array
    {
        $categories = $tokenData['categories'] ?? null;

        if (!is_array($categories)) {
            return $tokenData;
        }

        foreach ($categories as $categoryIndex => $category) {
            if (!is_array($category) || ($category['id'] ?? '') !== 'base') {
                continue;
            }

            $settings = $category['settings'] ?? null;

            if (!is_array($settings)) {
                continue;
            }

            foreach ($settings as $settingIndex => $setting) {
                if (!is_array($setting) || ($setting['variable'] ?? '') !== self::VARIABLE) {
                    continue;
                }

                $options = $setting['options'] ?? [];

                if (!is_array($options) || $this->hasValue($options, self::VALUE)) {
                    return $tokenData;
                }

                $options[] = [
                    'value' => self::VALUE,
                    'label' => __('Extra stor', 'eslov-customisation'),
                ];

                $tokenData['categories'][$categoryIndex]['settings'][$settingIndex]['options'] = $options;

                return $tokenData;
            }
        }

        return $tokenData;
    }

    /**
     * @param array<int, mixed> $options
     */
    private function hasValue(array $options, string $value): bool
    {
        foreach ($options as $option) {
            if (is_array($option) && ($option['value'] ?? '') === $value) {
                return true;
            }
        }

        return false;
    }
}
