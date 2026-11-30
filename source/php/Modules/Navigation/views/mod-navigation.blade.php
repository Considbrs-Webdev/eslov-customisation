@if (!empty($items) || empty($hideIfEmpty) || !empty($rekaiNotice))
<div class="mod-navigation mod-navigation--{{ $format ?? 'cards' }}"@if (!empty($rekaiRootId)) id="{{ $rekaiRootId }}"@endif>
    @include('navigation.partials.module-title')

    @if (!empty($rekaiNotice))
        <p class="mod-navigation__rekai-notice u-margin__bottom--2">{{ $rekaiNotice }}</p>
    @endif

    @switch($format ?? '')
        @case('list')
            @include('navigation.list')
            @break

        @case('grid')
            @include('navigation.grid')
            @break

        @case('bar')
            @include('navigation.bar')
            @break

        @case('tree')
            @include('navigation.tree')
            @break

        @case('cards')
            @include('navigation.cards')
            @break

        @case('buttons')
            @include('navigation.buttons')
            @break

        @case('inline')
            @include('navigation.inline')
            @break
    @endswitch

    @include('navigation.partials.empty-message')
</div>
@endif
