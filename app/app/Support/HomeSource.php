<?php

namespace App\Support;

use App\Models\PlaceOption;

/**
 * Content source for the main home page. Section views never talk to PlaceOption/HomeSections directly: they
 * use $src, so the very same views render a sub-portfolio page (see PageSource) from its own content.
 *
 * Row objects expose ->heading, ->details, ->description, ->image_name like PageDisplay does.
 */
class HomeSource
{
    public function isPage(): bool
    {
        return false;
    }

    public function name(): string
    {
        return $this->value('company_name', config('app.name'));
    }

    public function value(string $key, string $fallback = ''): string
    {
        return PlaceOption::value($key, $fallback);
    }

    public function single(string $key): ?object
    {
        return PlaceOption::single($key);
    }

    public function content(string $key)
    {
        return PlaceOption::content($key);
    }

    public function link(string $key): ?string
    {
        return PlaceOption::link($key);
    }

    public function image(string $key): ?string
    {
        return PlaceOption::image($key);
    }

    public function enabled(string $key, bool $default = true): bool
    {
        return PlaceOption::enabled($key, $default);
    }

    public function pipeList(string $key): array
    {
        return PlaceOption::pipeList($key);
    }

    public function active(string $section): bool
    {
        return HomeSections::active($section);
    }

    public function variant(string $section): ?string
    {
        return HomeSections::variant($section);
    }

    public function wrapper(string $section): array
    {
        return SectionAppearance::wrapper($section);
    }

    public function textColor(string $section, string $role, string $fallback = ''): string
    {
        return SectionAppearance::textColor($section, $role, $fallback);
    }

    /** Sections to render, in order (key => definition incl. 'view'). */
    public function sections(): array
    {
        return HomeSections::ordered();
    }

    /** Link back to the main home page, shown only where allowed. */
    public function homeLink(): ?string
    {
        return null;
    }
}
