<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\ShowcaseItem;
use App\Models\Topic;

/** Public pages for the showcase and blog. Routes carry 'section.enabled:*' so switching a section off blocks these too. */
class PublicContentController extends Controller
{
    public function apps()
    {
        return view('public.apps', ['items' => ShowcaseItem::published()->with('images')->orderBy('sort_order')->latest('id')->get()]);
    }

    public function app(string $slug)
    {
        $item = ShowcaseItem::published()->with('images')->where('slug', $slug)->firstOrFail();

        return view('public.app', ['item' => $item]);
    }

    public function blog(?string $topic = null)
    {
        $current = $topic ? Topic::where('slug', $topic)->firstOrFail() : null;
        $posts = Post::published()->with('topics')
            ->when($current, fn ($q) => $q->whereHas('topics', fn ($t) => $t->where('topics.id', $current->id)))
            ->latest('published_at')->latest('id')->paginate(9);

        return view('public.blog', [
            'posts' => $posts,
            'current' => $current,
            'topics' => Topic::whereHas('posts', fn ($q) => $q->published())->orderBy('name')->get(),
        ]);
    }

    public function post(string $slug)
    {
        $post = Post::published()->with('topics')->where('slug', $slug)->firstOrFail();

        return view('public.post', ['post' => $post]);
    }
}
