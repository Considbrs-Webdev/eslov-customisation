@if (!empty($items))
    @group([
        'display' => 'flex',
        'wrap' => 'wrap',
        'flexShrink' => false,
        'gap' => 2,
        'classList' => ['mod-navigation__buttons', 'c-group--skip-child-normalization'],
    ])
        @foreach ($items as $item)
            @php
                $color = match ($item['buttonVariant'] ?? 'default') {
                    'primary', 'secondary' => $item['buttonVariant'] ?? 'default',
                    default => 'default',
                };
                $icon = \EslovCustomisation\Modules\Navigation\IconNormalizer::forButton($item['icon'] ?? null);
                $isRekai = !empty($item['rekai']);
                $classList = ['u-margin__bottom--05'];
                if ($isRekai) {
                    $classList[] = 'rek-link-listener';
                }
                $wrapId = $isRekai ? (string) ($item['wrapId'] ?? '') : '';
            @endphp
            @if ($wrapId !== '')
                <div class="mod-navigation__rekai-button" id="{{ $wrapId }}" style="display: contents">
            @endif
            @button([
                'text' => $item['title'] ?? '',
                'href' => $item['href'] ?? '',
                'color' => $color,
                'style' => 'filled',
                'icon' => $icon,
                'classList' => $classList,
            ])
            @endbutton
            @if ($wrapId !== '')
                </div>
            @endif
        @endforeach
    @endgroup
@endif

@if (!empty($hasRekaiItems) && !empty($rekaiRootId))
    @include('navigation.partials.rekai-clicks')
@endif
