@php
    use Illuminate\Support\Str;
@endphp

@props([
    'variant',
    'accent' => 'gray',
    'caption' => null,
    'heading' => null,
    'body' => null,
])

@php
    $caption = $caption ?? ($heading ?? 'ویجت صفحه');
@endphp

<div {{ $attributes->class(['spb-wire', "spb-wire--{$variant}", "spb-wire--accent-{$accent}"]) }}>
    <div class="spb-wire__chrome">
        <span class="spb-wire__dot"></span>
        <span class="spb-wire__dot"></span>
        <span class="spb-wire__dot"></span>
        <span class="spb-wire__chrome-title">{{ $caption }}</span>
    </div>
    <div class="spb-wire__body">
        @switch($variant)
            @case('hero')
                <div class="spb-wire-hero">
                    <div class="spb-wire-hero__slide spb-wire-hero__slide--active"></div>
                    <div class="spb-wire-hero__slide"></div>
                    <a class="spb-wire-hero__arrow spb-wire-hero__arrow--prev" aria-hidden="true"></a>
                    <a class="spb-wire-hero__arrow spb-wire-hero__arrow--next" aria-hidden="true"></a>
                    <p class="spb-wire-hero__gradient"></p>
                    <ul class="spb-wire-hero__dots" aria-hidden="true">
                        <li class="is-active"></li>
                        <li></li>
                        <li></li>
                    </ul>
                </div>
                @break
            @case('categories')
                <div class="spb-wire-cats">
                    @foreach (range(1, 6) as $i)
                        <div class="spb-wire-cats__item">
                            <span class="spb-wire-cats__circle"></span>
                            <span class="spb-wire-cats__label"></span>
                        </div>
                    @endforeach
                </div>
                @break
            @case('deals')
                <div class="spb-wire-deals">
                    <span class="spb-wire-deals__badge">٪</span>
                    <div class="spb-wire-deals__row">
                        @foreach (range(1, 4) as $i)
                            <span class="spb-wire-deals__card"></span>
                        @endforeach
                    </div>
                </div>
                @break
            @case('carousel')
                <div class="spb-wire-products">
                    <div class="spb-wire-products__head">
                        <span class="spb-wire-products__title"></span>
                        <span class="spb-wire-products__more"></span>
                    </div>
                    <div class="spb-wire-products__row">
                        @foreach (range(1, 5) as $i)
                            <span class="spb-wire-products__card">
                                <span class="spb-wire-products__thumb"></span>
                                <span class="spb-wire-products__line"></span>
                                <span class="spb-wire-products__line spb-wire-products__line--short"></span>
                            </span>
                        @endforeach
                    </div>
                </div>
                @break
            @case('grid')
                <div class="spb-wire-grid">
                    <span class="spb-wire-grid__title"></span>
                    <div class="spb-wire-grid__cells">
                        @foreach (range(1, 4) as $i)
                            <span class="spb-wire-grid__cell"></span>
                        @endforeach
                    </div>
                </div>
                @break
            @case('richtext')
                <div class="spb-wire-text">
                    <h4 class="spb-wire-text__h">{{ filled($heading) ? $heading : 'عنوان بخش' }}</h4>
                    <p class="spb-wire-text__p">
                        {{ filled(strip_tags((string) ($body ?? ''))) ? Str::limit(strip_tags((string) $body), 120) : 'پاراگراف محتوا و متن توضیحی…' }}
                    </p>
                </div>
                @break
            @case('newsletter')
                <div class="spb-wire-newsletter">
                    <span class="spb-wire-newsletter__title"></span>
                    <span class="spb-wire-newsletter__field"></span>
                    <span class="spb-wire-newsletter__btn"></span>
                </div>
                @break
            @case('banner')
                <div class="spb-wire-banner">
                    <span class="spb-wire-banner__img"></span>
                </div>
                @break
            @case('catalog')
                <div class="spb-wire-catalog">
                    <aside class="spb-wire-catalog__side">
                        @foreach (range(1, 4) as $i)
                            <span class="spb-wire-catalog__filter"></span>
                        @endforeach
                    </aside>
                    <div class="spb-wire-catalog__main">
                        <span class="spb-wire-catalog__toolbar"></span>
                        <div class="spb-wire-catalog__grid">
                            @foreach (range(1, 6) as $i)
                                <span class="spb-wire-catalog__cell"></span>
                            @endforeach
                        </div>
                    </div>
                </div>
                @break
            @case('breadcrumb')
                <div class="spb-wire-crumb">
                    <span class="spb-wire-crumb__path"></span>
                    <span class="spb-wire-crumb__title"></span>
                </div>
                @break
            @case('blog')
                <div class="spb-wire-blog">
                    <div class="spb-wire-blog__list">
                        @foreach (range(1, 3) as $i)
                            <article class="spb-wire-blog__post">
                                <span class="spb-wire-blog__thumb"></span>
                                <span class="spb-wire-blog__lines">
                                    <span></span><span></span>
                                </span>
                            </article>
                        @endforeach
                    </div>
                    <aside class="spb-wire-blog__side">
                        @foreach (range(1, 3) as $i)
                            <span class="spb-wire-blog__widget"></span>
                        @endforeach
                    </aside>
                </div>
                @break
            @case('form')
                <div class="spb-wire-form">
                    <span class="spb-wire-form__title">{{ filled($heading) ? $heading : 'فرم تماس' }}</span>
                    @foreach (range(1, 3) as $i)
                        <span class="spb-wire-form__field"></span>
                    @endforeach
                    <span class="spb-wire-form__submit"></span>
                </div>
                @break
            @default
                <div class="spb-wire-placeholder"></div>
        @endswitch
    </div>
</div>