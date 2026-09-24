<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogPostRequest;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BlogPostController extends Controller
{
    public function index(Request $request)
    {
        $posts = BlogPost::query()
            ->when($request->filled('q'), fn ($query) => $query->where('title', 'like', '%'.$request->string('q')->trim().'%'))
            ->when($request->filled('status'), fn ($query) => $query->where('is_published', $request->status === 'published'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.blog-posts.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.blog-posts.form', ['post' => new BlogPost]);
    }

    public function store(BlogPostRequest $request)
    {
        $data = $this->payload($request, new BlogPost);
        $data['user_id'] = $request->user()->id;

        if ($request->hasFile('featured_image')) {
            $data['featured_image_path'] = $request->file('featured_image')->store('blog', 'public');
        }

        BlogPost::create($data);

        return redirect()->route('admin.blog-posts.index')->with('status', 'Post saved.');
    }

    public function edit(BlogPost $blog_post)
    {
        return view('admin.blog-posts.form', ['post' => $blog_post]);
    }

    public function update(BlogPostRequest $request, BlogPost $blog_post)
    {
        $data = $this->payload($request, $blog_post);

        if ($request->hasFile('featured_image')) {
            $data['featured_image_path'] = $request->file('featured_image')->store('blog', 'public');
        } elseif ($request->boolean('remove_featured_image')) {
            $data['featured_image_path'] = null;
        }

        $previous = $blog_post->featured_image_path;
        $blog_post->update($data);

        if ($previous && $previous !== $blog_post->featured_image_path) {
            Storage::disk('public')->delete($previous);
        }

        return redirect()->route('admin.blog-posts.index')->with('status', 'Post updated.');
    }

    public function destroy(BlogPost $blog_post)
    {
        $blog_post->delete();

        return back()->with('status', 'Post deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:blog_posts,id'],
        ]);

        // Model by model: each deletion removes its image and clears the caches.
        $posts = BlogPost::whereIn('id', $data['ids'])->get();
        $posts->each->delete();

        return back()->with('status', $posts->count().' posts deleted.');
    }

    private function payload(BlogPostRequest $request, BlogPost $post): array
    {
        $data = $request->safe()->except(['featured_image', 'remove_featured_image', 'is_published']);
        $data['is_published'] = $request->boolean('is_published');

        // First publish stamps the date unless the editor chose one; the date
        // orders the journal, so it should not move on later edits.
        $data['published_at'] = $data['published_at']
            ?? $post->published_at
            ?? ($data['is_published'] ? now() : null);

        return $data;
    }
}
