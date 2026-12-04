<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortfolioPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Admin -> Sub-portfolio pages: independent, unlisted pages (e.g. one tailored page per job application). */
class PageController extends Controller
{
    private const SLUG = ['required', 'string', 'min:3', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'];

    public function index()
    {
        return view('admin.pages.index', ['pages' => PortfolioPage::latest('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', ...array_slice(self::SLUG, 1), Rule::unique('portfolio_pages', 'slug')],
        ]);

        $page = new PortfolioPage(['title' => $data['title'], 'slug' => $data['slug'] ?? PortfolioPage::suggestSlug($data['title'])]);
        $page->status = 'draft';
        $page->show_home_link = false;
        // New page starts with its own headline = its title; everything else is blank and switched per section defaults.
        $page->data = ['content' => ['hero_banner' => ['heading' => $data['title'], 'details' => null, 'description' => null, 'image_name' => null, 'status' => 'active']]];
        $page->save();

        return redirect()->route('admin.pages.content.index', $page)->with('success', 'Page created as a draft. Fill it in, then set it to Published.');
    }

    public function update(Request $request, PortfolioPage $page)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => [...self::SLUG, Rule::unique('portfolio_pages', 'slug')->ignore($page->id)],
            'status' => ['required', 'in:draft,published'],
            'expires_at' => ['nullable', 'date'],
            'resume_id' => ['nullable', 'integer', 'exists:resumes,id'],
        ]);

        $page->fill(['title' => $data['title'], 'slug' => $data['slug']]);
        $page->status = $data['status'];
        $page->show_home_link = $request->boolean('show_home_link');
        $page->bypass_lockdown = $request->boolean('bypass_lockdown');
        $page->expires_at = $data['expires_at'] ?? null;
        if ($request->has('resume_id')) {
            $page->resume_id = $data['resume_id'] ?? null;
        }
        $page->save();

        return back()->with('success', 'Page settings saved.');
    }

    /** Clone a page (content, layout and styling) as a new draft: the quick way to make the next tailored page. */
    public function duplicate(PortfolioPage $page)
    {
        $copy = new PortfolioPage(['title' => $page->title.' (copy)', 'slug' => PortfolioPage::suggestSlug($page->title)]);
        $copy->status = 'draft';
        $copy->show_home_link = $page->show_home_link;
        $copy->resume_id = $page->resume_id;
        $copy->data = $this->copyFiles($page->data ?? []);
        $copy->save();

        return redirect()->route('admin.pages.content.index', $copy)->with('success', 'Page duplicated as a draft.');
    }

    public function destroy(Request $request, PortfolioPage $page)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']]);
        foreach ($this->filePaths($page->data ?? []) as $p) {
            Storage::disk('public')->delete($p);
        }
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    /** Every uploaded file path referenced by a page's data. */
    private function filePaths(array $data): array
    {
        $paths = [];
        foreach (($data['content'] ?? []) as $v) {
            $rows = is_array($v) && array_is_list($v) ? $v : [$v];
            foreach ($rows as $r) {
                if (is_array($r) && ! empty($r['image_name'])) {
                    $paths[] = $r['image_name'];
                }
            }
        }
        foreach (($data['appearance'] ?? []) as $a) {
            if (! empty($a['bg_image_path'])) {
                $paths[] = $a['bg_image_path'];
            }
        }

        return $paths;
    }

    /** Copy uploaded files so deleting or replacing a file on one page never breaks the other. */
    private function copyFiles(array $data): array
    {
        $copy = function (?string $path, string $folder): ?string {
            if (! $path || ! Storage::disk('public')->exists($path)) {
                return null;
            }
            $new = $folder.'/'.\Illuminate\Support\Str::random(40).'.'.pathinfo($path, PATHINFO_EXTENSION);
            Storage::disk('public')->copy($path, $new);

            return $new;
        };
        foreach (($data['content'] ?? []) as $k => $v) {
            $isList = is_array($v) && array_is_list($v);
            $rows = $isList ? $v : [$v];
            foreach ($rows as $i => $r) {
                if (is_array($r) && ! empty($r['image_name'])) {
                    $rows[$i]['image_name'] = $copy($r['image_name'], 'pages');
                }
            }
            $data['content'][$k] = $isList ? $rows : $rows[0];
        }
        foreach (($data['appearance'] ?? []) as $k => $a) {
            if (! empty($a['bg_image_path'])) {
                $data['appearance'][$k]['bg_image_path'] = $copy($a['bg_image_path'], 'page_appearance');
                if (! $data['appearance'][$k]['bg_image_path']) {
                    unset($data['appearance'][$k]['bg_image_path']);
                }
            }
        }

        return $data;
    }
}
