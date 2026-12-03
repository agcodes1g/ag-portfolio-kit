<?php

namespace App\Support;

use App\Models\PortfolioPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Content source for ONE sub-portfolio page. Same method surface as HomeSource, backed by the page's JSON `data`:
 *   data.sections[key] = ['active' => bool, 'variant' => string]
 *   data.appearance[key] = SectionAppearance entry
 *   data.content[slot]  = row (single slot) or list of rows (collection slot); row = heading/details/description/image_name/status
 * A page never reads the home page's content: it is a fully independent page.
 */
class PageSource extends HomeSource
{
    public function __construct(private PortfolioPage $page) {}

    public function isPage(): bool
    {
        return true;
    }

    public function page(): PortfolioPage
    {
        return $this->page;
    }

    public function name(): string
    {
        return $this->value('company_name', $this->page->title);
    }

    private function row(string $key): ?array
    {
        $v = $this->page->data['content'][$key] ?? null;

        return is_array($v) && ! array_is_list($v) ? $v : (is_array($v) && isset($v[0]) ? $v[0] : null);
    }

    private function rows(string $key): Collection
    {
        $v = $this->page->data['content'][$key] ?? [];
        $list = is_array($v) && array_is_list($v) ? $v : ($v ? [$v] : []);

        return collect($list)
            ->filter(fn ($r) => is_array($r) && ($r['status'] ?? 'active') === 'active')
            ->map(fn ($r) => (object) ($r + ['heading' => '', 'details' => null, 'description' => null, 'image_name' => null, 'icon' => null]))
            ->values();
    }

    public function value(string $key, string $fallback = ''): string
    {
        $r = $this->row($key);

        return ($r['heading'] ?? '') !== '' ? $r['heading'] : $fallback;
    }

    public function single(string $key): ?object
    {
        return $this->rows($key)->first();
    }

    public function content(string $key)
    {
        return $this->rows($key);
    }

    public function link(string $key): ?string
    {
        return $this->single($key)?->details;
    }

    public function image(string $key): ?string
    {
        $path = $this->single($key)?->image_name;

        return $path ? Storage::url($path) : null;
    }

    public function enabled(string $key, bool $default = true): bool
    {
        $r = $this->row($key);

        return $r ? ($r['heading'] ?? '') !== '0' : $default;
    }

    public function pipeList(string $key): array
    {
        $d = $this->single($key)?->details;

        return $d ? array_values(array_filter(array_map('trim', explode('|', $d)))) : [];
    }

    public function sections(): array
    {
        $out = [];
        foreach (config('home_sections.sections') as $key => $def) {
            if (empty($def['on_pages'])) {
                continue;
            }
            $out[$key] = $def + ['key' => $key, 'active' => $this->active($key), 'variant' => $this->variant($key)];
        }

        return $out;
    }

    public function active(string $section): bool
    {
        $def = config("home_sections.sections.$section");
        if (! $def || empty($def['on_pages'])) {
            return false;
        }
        if (($def['toggleable'] ?? true) === false) {
            return true;
        }

        return (bool) ($this->page->data['sections'][$section]['active'] ?? ($def['page_default'] ?? $def['default'] ?? true));
    }

    public function variant(string $section): ?string
    {
        $def = config("home_sections.sections.$section");

        return $this->page->data['sections'][$section]['variant'] ?? (isset($def['variants']) ? array_key_first($def['variants']) : null);
    }

    public function wrapper(string $section): array
    {
        return SectionAppearance::wrapperFromEntry($this->page->data['appearance'][$section] ?? null);
    }

    public function textColor(string $section, string $role, string $fallback = ''): string
    {
        return SectionAppearance::textColorFromEntry($this->page->data['appearance'][$section] ?? null, $role, $fallback);
    }

    public function homeLink(): ?string
    {
        return $this->page->show_home_link ? route('home') : null;
    }
}
