@extends('layouts.shop')

@section('content')
    <x-shop.page-builder.render-blocks :blocks="$blocks" />
@endsection