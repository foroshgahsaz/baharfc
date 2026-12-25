@php($v = @filemtime(public_path('css/seo-studio.css')) ?: 0)
<link rel="stylesheet" href="{{ asset('css/seo-studio.css') }}?v={{ $v }}">