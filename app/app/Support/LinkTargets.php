<?php

namespace App\Support;

/** The ready-made destinations offered beside every link field, so nobody has to know what "#contact" means. */
class LinkTargets
{
    /** Sections that have a jump-to anchor on the page. */
    private const ANCHORS = ['hero', 'about', 'skills', 'showcase', 'ai_infra', 'experience', 'education', 'blog', 'contact'];

    /**
     * @param  array  $sections  the sections of the screen being edited (key => definition with 'label' and 'active')
     * @param  bool   $isPage    sub-portfolio pages must not be offered links into the main site
     * @return array{sections: array<string,string>, pages: array<string,string>}
     */
    public static function for(array $sections, bool $isPage): array
    {
        $anchors = [];
        foreach (self::ANCHORS as $key) {
            if (isset($sections[$key])) {
                $label = $key === 'hero' ? 'Top of the page' : $sections[$key]['label'];
                $anchors['#'.$key] = $label.' (#'.$key.')'.(($sections[$key]['active'] ?? true) ? '' : ' · switched off');
            }
        }

        $pages = [];
        if (! $isPage) {
            $pages['/'] = 'Home page (/)';
            foreach (['showcase' => ['/apps', 'All apps page'], 'blog' => ['/blog', 'Blog page']] as $key => [$url, $label]) {
                if (HomeSections::active($key)) {
                    $pages[$url] = $label.' ('.$url.')';
                }
            }
        }

        return ['sections' => $anchors, 'pages' => $pages];
    }
}
