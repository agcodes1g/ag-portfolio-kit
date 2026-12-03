<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:100000'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
            'topics' => ['nullable', 'array'],
            'topics.*' => ['integer', 'exists:topics,id'],
        ];
    }

    public function index()
    {
        return view('admin.posts.index', [
            'posts' => Post::with('topics')->latest('id')->paginate(20),
            'topics' => Topic::withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.posts.form', ['post' => new Post, 'topics' => Topic::orderBy('name')->get(), 'isNew' => true]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $post = new Post(collect($data)->only(['title', 'excerpt', 'body'])->all());
        $this->apply($request, $post, $data);

        return redirect()->route('admin.posts.edit', $post)->with('success', 'Post created.');
    }

    public function edit(Post $post)
    {
        return view('admin.posts.form', ['post' => $post->load('topics'), 'topics' => Topic::orderBy('name')->get(), 'isNew' => false]);
    }

    public function update(Request $request, Post $post)
    {
        $data = $request->validate($this->rules());
        $post->fill(collect($data)->only(['title', 'excerpt', 'body'])->all());
        $this->apply($request, $post, $data);

        return back()->with('success', 'Saved.');
    }

    public function destroy(Request $request, Post $post)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']]);
        if ($post->cover_image) {
            Storage::disk('public')->delete($post->cover_image);
        }
        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Post deleted.');
    }

    private function apply(Request $request, Post $post, array $data): void
    {
        if (! $post->exists || $post->isDirty('title')) {
            $post->slug = Post::uniqueSlug($data['title'], $post->id);
        }
        $post->status = $data['status'];
        // Publishing without a date means "now"; a future date schedules it.
        $post->published_at = $data['status'] === 'published'
            ? ($data['published_at'] ?? $post->published_at ?? now())
            : ($data['published_at'] ?? null);

        if ($request->hasFile('cover')) {
            if ($post->cover_image) {
                Storage::disk('public')->delete($post->cover_image);
            }
            $post->cover_image = $request->file('cover')->store('posts', 'public');
        } elseif ($request->boolean('remove_cover') && $post->cover_image) {
            Storage::disk('public')->delete($post->cover_image);
            $post->cover_image = null;
        }

        $post->save();
        $post->topics()->sync($data['topics'] ?? []);
    }
}
