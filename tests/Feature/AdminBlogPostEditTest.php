<?php

namespace Tests\Feature;

use App\Enums\BlogPostStatus;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBlogPostEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_blog_post_edit_with_blog_tags_relationship(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $post = BlogPost::query()->create([
            'author_id' => $admin->id,
            'title' => 'تست ویرایش مقاله',
            'slug' => 'edit-post-test',
            'body' => 'متن نمونه',
            'status' => BlogPostStatus::Draft,
            'allow_comments' => true,
        ]);

        $tag = BlogTag::query()->create(['name' => 'مد', 'slug' => 'mod']);
        $post->blogTags()->sync([$tag->id]);

        $this->actingAs($admin)
            ->get('/admin/blog-posts/'.$post->id.'/edit')
            ->assertOk()
            ->assertSee('برچسب');
    }
}