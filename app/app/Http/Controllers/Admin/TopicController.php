<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        Topic::create(['name' => $data['name'], 'slug' => Topic::uniqueSlug($data['name'])]);

        return back()->with('success', 'Topic added.');
    }

    public function destroy(Request $request, Topic $topic)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']]);
        $topic->delete(); // pivot rows cascade; posts stay

        return back()->with('success', 'Topic deleted.');
    }
}
