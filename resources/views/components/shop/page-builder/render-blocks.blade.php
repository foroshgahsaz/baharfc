@props(['blocks' => []])

@foreach ($blocks as $block)
    @php
        $type = is_array($block) ? ($block['type'] ?? '') : '';
        $data = is_array($block) ? ($block['data'] ?? []) : [];
        $view = 'components.shop.page-builder.blocks.'.$type;
    @endphp
    @if (view()->exists($view))
        @include($view, ['block' => $data])
    @endif
@endforeach