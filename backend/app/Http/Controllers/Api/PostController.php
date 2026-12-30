<?php

namespace App\Http\Controllers\Api;

use App\Growth\ArticleHtml;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /** GET /api/v1/posts?category=&page= */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['category' => ['nullable', 'string', 'max:60'], 'page' => ['nullable', 'integer', 'min:1'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $page = Post::published()->with('category')
            ->when($request->input('category'), fn ($q, $c) => $q->whereHas('category', fn ($k) => $k->where('slug', $c)))
            ->orderByDesc('published_at')
            ->paginate($request->integer('per_page', 12));

        return response()->json([
            'posts' => collect($page->items())->map(fn (Post $p) => $this->card($p)),
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
            'categories' => PostCategory::orderBy('sort')->whereHas('posts', fn ($q) => $q->published())->get(['slug', 'name']),
        ]);
    }

    public function show(string $slug, ArticleHtml $html): JsonResponse
    {
        $post = Post::published()->with('category', 'author')->where('slug', $slug)->firstOrFail();
        [$body, $toc] = $html->withToc($html->clean($post->body));
        $related = Post::published()->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
            ->orderByDesc('published_at')->limit(3)->get();

        return response()->json($this->card($post) + [
            'body' => $body,
            'toc' => $toc,
            'author' => $post->author?->name ?: 'تحریریهٔ عیار',
            'updated_at' => $post->updated_at->toIso8601String(),
            'seo_title' => $post->seo_title,
            'seo_description' => $post->seo_description,
            'related_instruments' => $post->related_instruments ?? [],
            'related' => $related->map(fn (Post $p) => $this->card($p)),
        ]);
    }

    /** Slugs and dates for the sitemap. */
    public function sitemap(): JsonResponse
    {
        return response()->json(['posts' => Post::published()->orderByDesc('published_at')->get(['slug', 'updated_at'])
            ->map(fn ($p) => ['slug' => $p->slug, 'updated_at' => $p->updated_at->toIso8601String()])]);
    }

    private function card(Post $p): array
    {
        return [
            'slug' => $p->slug,
            'title' => $p->title,
            'excerpt' => $p->excerpt ?: mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($p->body))), 0, 180).'…',
            'cover' => $p->cover ? Storage::disk('public')->url($p->cover) : null,
            'category' => $p->category ? ['slug' => $p->category->slug, 'name' => $p->category->name] : null,
            'published_at' => $p->published_at->toIso8601String(),
            'reading_minutes' => $p->readingMinutes(),
        ];
    }
}
