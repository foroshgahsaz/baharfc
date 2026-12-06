@extends('layouts.shop')

@section('content')
    @include('shop.blog.partials.blog-layout', [
        'wrapPageShell' => true,
        'showFeatured' => true,
    ])
@endsection