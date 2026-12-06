<?php

namespace App\Support\Shop;

use App\Models\BlogPost;
use App\Support\BlogSidebar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class BlogPageData
{
    /**
     * @return array<string, mixed>
     */
    public static function fromRequest(Request $request): array
    {
        $query = BlogPost::query()->publishedOnSite();

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        $posts = $query->latest('published_at')->paginate(12)->withQueryString();

        $featuredPosts = BlogPost::query()
            ->publishedOnSite()
            ->where('is_featured', true)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return array_merge(BlogSidebar::data(), [
            'posts' => $posts,
            'featuredPosts' => $featuredPosts,
            'archiveHeading' => 'آخرین مطالب',
            'archiveIntro' => null,
        ]);
    }
}