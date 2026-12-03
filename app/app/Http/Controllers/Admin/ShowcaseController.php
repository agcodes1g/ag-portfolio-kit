<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShowcaseImage;
use App\Models\ShowcaseItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ShowcaseController extends Controller
{
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:20000'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
            'url_label' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'in:draft,published'],
            'images' => ['nullable', 'array', 'max:12'],
            'images.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
        ];
    }

    public function index()
    {
        return view('admin.showcase.index', ['items' => ShowcaseItem::withCount('images')->orderBy('sort_order')->latest('id')->get()]);
    }

    public function create()
    {
        return view('admin.showcase.form', ['item' => new ShowcaseItem(['sort_order' => 0]),'isNew' => true]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $item = new ShowcaseItem(collect($data)->only(['title', 'summary', 'body', 'url', 'url_label'])->all());
        $item->slug = ShowcaseItem::uniqueSlug($data['title']);
        $item->show_link = $request->boolean('show_link');
        $item->sort_order = (int) $request->input('sort_order', 0);
        $item->status = $data['status'];
        $item->save();
        $this->storeImages($request, $item);

        return redirect()->route('admin.showcase.edit', $item)->with('success', 'App added.');
    }

    public function edit(ShowcaseItem $showcase)
    {
        return view('admin.showcase.form', ['item' => $showcase->load('images'), 'isNew' => false]);
    }

    public function update(Request $request, ShowcaseItem $showcase)
    {
        $data = $request->validate($this->rules());
        $showcase->fill(collect($data)->only(['title', 'summary', 'body', 'url', 'url_label'])->all());
        $showcase->show_link = $request->boolean('show_link');
        if ($showcase->isDirty('title')) {
            $showcase->slug = ShowcaseItem::uniqueSlug($data['title'], $showcase->id);
        }
        $showcase->sort_order = (int) $request->input('sort_order', 0);
        $showcase->status = $data['status'];
        $showcase->save();
        $this->storeImages($request, $showcase);

        return back()->with('success', 'Saved.');
    }

    public function destroy(Request $request, ShowcaseItem $showcase)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']]);
        foreach ($showcase->images as $img) {
            Storage::disk('public')->delete($img->path);
        }
        $showcase->delete();

        return redirect()->route('admin.showcase.index')->with('success', 'App deleted.');
    }

    public function destroyImage(ShowcaseItem $showcase, ShowcaseImage $image)
    {
        abort_unless($image->showcase_item_id === $showcase->id, 404);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    private function storeImages(Request $request, ShowcaseItem $item): void
    {
        $order = (int) $item->images()->max('sort_order');
        foreach ((array) $request->file('images', []) as $file) {
            $item->images()->create(['path' => $file->store('showcase', 'public'), 'sort_order' => ++$order]);
        }
    }
}
