<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortfolioPage;
use App\Support\AppearanceInput;
use App\Support\PageSource;
use App\Support\SlotForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Same editing screen as Home Page Content, but writing into ONE sub-portfolio page's own JSON data. */
class PageContentController extends Controller
{
    /** Definition of a section that is allowed on pages, or 404. */
    private function def(string $key): array
    {
        $def = config("home_sections.sections.$key");
        abort_unless($def && ! empty($def['on_pages']), 404);

        return $def;
    }

    public function index(PortfolioPage $page)
    {
        $src = new PageSource($page);
        $content = [];
        foreach (($page->data['content'] ?? []) as $slot => $v) {
            $rows = is_array($v) && array_is_list($v) ? $v : [$v];
            // Admin sees every row (including inactive buttons), unlike the public source.
            $content[$slot] = collect($rows)->filter(fn ($r) => is_array($r))->map(fn ($r) => (object) ($r + ['heading' => '', 'details' => null, 'description' => null, 'image_name' => null, 'status' => 'active', 'icon' => null]))->values();
        }

        return view('admin.home_content.index', [
            'page' => $page, 'sections' => $src->sections(), 'content' => $content, 'locales' => [], 'editLocale' => 'en',
            'appearanceOf' => fn ($k) => $page->data['appearance'][$k] ?? null,
        ]);
    }

    public function toggle(Request $request, PortfolioPage $page, string $key)
    {
        $def = $this->def($key);
        abort_unless($def['toggleable'] ?? true, 404);
        $request->validate(['active' => 'required|in:0,1']);

        $data = $page->data ?? [];
        $data['sections'][$key]['active'] = $request->active === '1';
        $page->data = $data;
        $page->save();

        return back()->with('success', "\"{$def['label']}\" is now ".($request->active === '1' ? 'shown' : 'hidden').' on this page.');
    }

    public function variant(Request $request, PortfolioPage $page, string $key)
    {
        $def = $this->def($key);
        abort_unless(! empty($def['variants']), 404);
        $request->validate(['variant' => ['required', 'in:'.implode(',', array_keys($def['variants']))]]);

        $data = $page->data ?? [];
        $data['sections'][$key]['variant'] = $request->variant;
        $page->data = $data;
        $page->save();

        return back()->with('success', "\"{$def['label']}\" layout updated.");
    }

    public function updateSection(Request $request, PortfolioPage $page, string $key)
    {
        $def = $this->def($key);
        $request->validate(SlotForm::rules());
        $data = $page->data ?? [];
        $orphans = [];

        foreach (($def['slots'] ?? []) as $slotKey => $slot) {
            if ($slotKey === 'show_form') {
                continue; // the message form exists only on the main home page
            }
            if (($slot['kind'] ?? 'single') === 'collection') {
                $existing = array_values((array) ($data['content'][$slotKey] ?? []));
                $data['content'][$slotKey] = SlotForm::rows($request, $slotKey, $slot, $existing, 'pages');
                $orphans = array_merge($orphans, SlotForm::orphans($existing, $data['content'][$slotKey]));
                continue;
            }
            $existing = $data['content'][$slotKey] ?? null;
            $row = SlotForm::single($request, $slotKey, $slot, is_array($existing) && ! array_is_list($existing) ? $existing : null, 'pages');
            if ($row === null) {
                unset($data['content'][$slotKey]);
            } else {
                $data['content'][$slotKey] = $row;
            }
        }

        $page->data = $data;
        $page->save();
        Storage::disk('public')->delete($orphans); // only after the page no longer refers to them

        return redirect()->route('admin.pages.content.index', $page)->with('success', "\"{$def['label']}\" content saved.");
    }

    public function appearance(Request $request, PortfolioPage $page, string $key)
    {
        $def = $this->def($key);
        abort_unless(! empty($def['appearance']), 404);
        AppearanceInput::validate($request);

        $data = $page->data ?? [];
        $data['appearance'][$key] = AppearanceInput::apply($request, $data['appearance'][$key] ?? null, 'page_appearance');
        $page->data = $data;
        $page->save();

        return redirect()->route('admin.pages.content.index', $page)->with('success', "\"{$def['label']}\" appearance saved.");
    }

    public function pinned()
    {
        return response()->noContent();
    }
}
