@extends('layouts.shop')

@section('content')
    @include('shop.products.partials.catalog-layout', [
        'wrapPageShell' => true,
        'showSeoDescription' => true,
    ])
@endsection