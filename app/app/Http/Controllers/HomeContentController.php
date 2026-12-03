<?php

namespace App\Http\Controllers;

use App\Models\PageDisplay;
use App\Models\PlaceOption;
use App\Support\AppearanceInput;
use App\Support\HomeSections;
use App\Support\SectionAppearance;
use App\Support\SlotForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Admin -> Home Page Content: one screen to switch every home section on/off, pick a layout, edit its content and
 * restyle it. Backed by config/home_sections.php + place_options/page_displays + app_settings.
 * (Sub-portfolio pages have the same screen: see Admin\PageContentController.)
 */
class HomeContentController extends Controller
{
    public function index(Request $request)
    {
        $locales    = config('locales.list', ['en' => ['native' => 'English']]);
        $editLocale = $this->resolveLocale($request->query('locale'));
        $sections   = HomeSections::ordered();

        $optionByKey = PlaceOption::whereIn('space_identifier', HomeSections::slotKeys())->get()->keyBy('space_identifier');
        $rowsByOption = PageDisplay::whereIn('place_option_id', $optionByKey->pluck('id'))
            ->where('locale', $editLocale)->orderBy('id')->get()->groupBy('place_option_id');

        $content = [];
        foreach ($optionByKey as $key => $option) {
            $content[$key] = $rowsByOption->get($option->id, collect());
        }

        return view('admin.home_content.index', ['page' => null, 'sections' => $sections, 'content' => $content,
            'locales' => $locales, 'editLocale' => $editLocale, 'appearanceOf' => fn ($k) => SectionAppearance::entry($k)]);
    }

    private function resolveLocale(?string $locale): string
    {
        $codes = config('locales.codes', ['en']);

        return in_array($locale, $codes, true) ? $locale : config('locales.default', 'en');
    }

    public function toggleSection(Request $request, string $key)
    {
        $section = HomeSections::get($key);
        abort_unless($section && ($section['toggleable'] ?? true), 404);

        $request->validate(['active' => 'required|in:0,1']);
        HomeSections::setActive($key, $request->active === '1');

        return back()->with('success', "\"{$section['label']}\" is now ".($request->active === '1' ? 'shown on' : 'hidden from').' the home page.');
    }

    public function setVariant(Request $request, string $key)
    {
        $section = HomeSections::get($key);
        abort_unless($section && ! empty($section['variants']), 404);

        $request->validate(['variant' => ['required', 'string', 'in:'.implode(',', array_keys($section['variants']))]]);
        HomeSections::setVariant($key, $request->variant);

        return back()->with('success', "\"{$section['label']}\" layout updated.");
    }

    /** Remember whether a section's editor defaults open (admin-UI convenience only). */
    public function setPinnedOpen(Request $request, string $key)
    {
        abort_unless(HomeSections::get($key), 404);
        $request->validate(['open' => 'required|in:0,1']);
        HomeSections::setPinnedOpen($key, $request->open === '1');

        return response()->noContent();
    }

    public function updateSection(Request $request, string $key)
    {
        $section = HomeSections::get($key);
        abort_unless($section, 404);
        $request->validate(SlotForm::rules());
        $locale = $this->resolveLocale($request->input('_locale'));

        foreach (($section['slots'] ?? []) as $slotKey => $slot) {
            $option = PlaceOption::firstOrCreate(
                ['space_identifier' => $slotKey],
                ['name' => strtoupper(str_replace('_', ' ', $slotKey)), 'type' => ($slot['kind'] ?? 'single'), 'accepts' => 'text', 'is_system' => true]
            );

            if (($slot['kind'] ?? 'single') === 'collection') {
                $this->saveCollection($request, $slotKey, $slot, $option, $locale);
            } else {
                $this->saveSingle($request, $slotKey, $slot, $option, $locale);
            }
        }

        return redirect()->route('admin.home_content.index', ['locale' => $locale])
            ->with('success', "\"{$section['label']}\" content saved".($locale !== config('locales.default') ? " ({$locale})" : '').'.');
    }

    public function updateAppearance(Request $request, string $key)
    {
        $section = HomeSections::get($key);
        abort_unless($section && ! empty($section['appearance']), 404);

        AppearanceInput::validate($request);
        SectionAppearance::set($key, AppearanceInput::apply($request, SectionAppearance::entry($key), 'section_appearance'));

        return redirect()->route('admin.home_content.index')->with('success', "\"{$section['label']}\" appearance saved.");
    }

    // ── slot writers (parsing is shared with sub-portfolio pages in App\Support\SlotForm) ──────────────

    private function saveSingle(Request $request, string $slotKey, array $slot, PlaceOption $option, string $locale): void
    {
        $model = PageDisplay::firstOrNew(['place_option_id' => $option->id, 'locale' => $locale]);
        $existing = $model->exists ? $model->only(['heading', 'details', 'description', 'image_name', 'status']) : null;

        $row = SlotForm::single($request, $slotKey, $slot, $existing, 'page_displays');
        if ($row === null) {
            if ($model->exists) {
                $model->delete();
            }

            return;
        }

        $model->fill($row);
        $model->locale = $locale;
        $model->save();
    }

    private function saveCollection(Request $request, string $slotKey, array $slot, PlaceOption $option, string $locale): void
    {
        $current = PageDisplay::where('place_option_id', $option->id)->where('locale', $locale);
        $existing = (clone $current)->orderBy('id')->get()->toArray();
        $rows = SlotForm::rows($request, $slotKey, $slot, $existing, 'page_displays');

        (clone $current)->delete();
        foreach ($rows as $row) {
            PageDisplay::create($row + ['place_option_id' => $option->id, 'locale' => $locale]);
        }
        Storage::disk('public')->delete(SlotForm::orphans($existing, $rows));
    }
}
