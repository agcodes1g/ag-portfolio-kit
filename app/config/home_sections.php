<?php

/*
|--------------------------------------------------------------------------
| Sections: single source of truth for the home page AND sub-portfolio pages
|--------------------------------------------------------------------------
| Home page: home.blade.php loops this list in order; Admin -> Home Page Content builds one editor card per section from
| `slots`; PlaceOptionSeeder seeds a place_options row per slot; on/off, layout variant and appearance live in app_settings.
| Sub-portfolio pages: sections flagged 'on_pages' => true are available on every page, each with its OWN content,
| on/off, layout and appearance (see PageSource). 'page_default' => false means "off for a new page until switched on".
|
| Add a section: entry here + view in resources/views/components/home_page/ + `php artisan db:seed --class=PlaceOptionSeeder`.
| Views read content ONLY through $src (HomeSource / PageSource), never PlaceOption directly.
|
| slot input: text | textarea | body | image | link | list | repeater | linklist | switch
|   'icons' => true on a repeater/linklist adds an icon picker per row (App\Support\Icons).
|   repeater cols map to: heading | details | description.   linklist = rows of label (heading) + url (details) + icon (description) + on/off.
*/

return [

    'sections' => [

        'header' => [
            'label' => 'Header & Navigation',
            'blurb' => 'Top bar: logo or name, menu links and the main button.',
            'view'  => 'components.home_page.header_section',
            'on_pages' => true,
            'toggleable' => false, 'default' => true, 'variants' => [],
            'slots' => [
                'logo'         => ['label' => 'Logo image', 'input' => 'image', 'help' => 'Optional. Falls back to the name as text.'],
                'company_name' => ['label' => 'Site name', 'input' => 'text', 'help' => 'Shown in the header, footer and browser tab.'],
                'favicon'      => ['label' => 'Browser-tab icon', 'input' => 'image', 'help' => 'Small square PNG, 64x64 or larger.'],
                'nav_cta'      => ['label' => 'Header button', 'input' => 'link', 'help' => 'The words on the button, then where it goes (pick from the list). Clear the words to remove the button.'],
                'menu_about' => ['label' => 'Menu name: About', 'input' => 'text', 'help' => 'Blank = "About".'],
                'menu_skills' => ['label' => 'Menu name: Skills', 'input' => 'text', 'help' => 'Blank = "Skills".'],
                'menu_showcase' => ['label' => 'Menu name: Apps', 'input' => 'text', 'help' => 'Blank = "Projects".'],
                'menu_ai_infra' => ['label' => 'Menu name: AI and infrastructure', 'input' => 'text', 'help' => 'Blank = "AI & Infra".'],
                'menu_experience' => ['label' => 'Menu name: Experience', 'input' => 'text', 'help' => 'Blank = "Experience".'],
                'menu_education' => ['label' => 'Menu name: Education (sub-portfolio pages)', 'input' => 'text', 'help' => 'Blank = "Education".'],
                'menu_blog' => ['label' => 'Menu name: Blog', 'input' => 'text', 'help' => 'Blank = "Blog".'],
                'menu_contact' => ['label' => 'Menu name: Contact', 'input' => 'text', 'help' => 'Blank = "Contact".'],
            ],
            'appearance' => ['roles' => ['nav_text' => 'Menu text']],
        ],

        'hero' => [
            'label' => 'Hero',
            'blurb' => 'Opening banner: badge, headline, intro, buttons and key numbers.',
            'view'  => 'components.home_page.hero_section',
            'on_pages' => true,
            'toggleable' => true, 'default' => true,
            'variants' => ['left' => 'Left aligned', 'centered' => 'Centered', 'split' => 'Split: text left, numbers panel right'],
            'slots' => [
                'hero_eyebrow'       => ['label' => 'Badge text', 'input' => 'text', 'help' => 'Small line above the headline, e.g. "Available for opportunities".'],
                'hero_banner'        => ['label' => 'Headline', 'input' => 'textarea', 'help' => 'Line 1 is plain; further lines are shown in the accent style (e.g. first name / last name).'],
                'hero_subheading'    => ['label' => 'Intro paragraph', 'input' => 'textarea'],
                'hero_cta_primary'   => ['label' => 'Primary button', 'input' => 'link'],
                'hero_cta_secondary' => ['label' => 'Secondary button', 'input' => 'link'],
                'hero_stats'         => ['label' => 'Key numbers', 'input' => 'repeater', 'kind' => 'collection',
                                         'cols' => ['heading' => 'Number (e.g. 16+)', 'details' => 'Label (e.g. Years experience)']],
                // Side card (right of the headline): an update, announcement or image. Its own switch; nothing else changes when it is off.
                'hero_card_show'     => ['label' => 'Show the side card', 'input' => 'switch', 'default' => false,
                                         'help' => 'A card beside the headline for an update, announcement or picture. Off = the hero is exactly as before.'],
                'hero_card_label'    => ['label' => 'Card badge', 'input' => 'text', 'help' => 'Small tag, e.g. "Latest update" or "New".'],
                'hero_card_title'    => ['label' => 'Card title', 'input' => 'text'],
                'hero_card_text'     => ['label' => 'Card text', 'input' => 'textarea'],
                'hero_card_image'    => ['label' => 'Card picture', 'input' => 'image', 'help' => 'Optional. Landscape or square works best.'],
                'hero_card_link'     => ['label' => 'Card link', 'input' => 'link', 'help' => 'Optional button: label + link.'],
            ],
            'appearance' => ['roles' => ['headline' => 'Headline', 'lead' => 'Intro paragraph']],
        ],

        'about' => [
            'label' => 'About',
            'blurb' => 'Photo, heading, story, tags and key points.',
            'view'  => 'components.home_page.about_section',
            'on_pages' => true,
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'about_heading' => ['label' => 'Heading', 'input' => 'text'],
                'about_body'    => ['label' => 'Story', 'input' => 'body', 'help' => 'Blank line = new paragraph.'],
                'about_image'   => ['label' => 'Photo', 'input' => 'image'],
                'about_tags'    => ['label' => 'Highlight tags', 'input' => 'list', 'help' => 'Separate with | e.g. Laravel / PHP | Docker | Cloudflare'],
                'about_points'  => ['label' => 'Key points', 'input' => 'repeater', 'kind' => 'collection', 'cols' => ['heading' => 'Point']],
            ],
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'skills' => [
            'label' => 'Skills & Expertise',
            'blurb' => 'Groups of skills as cards (each group lists items as tags).',
            'view'  => 'components.home_page.skills_section',
            'on_pages' => true, 'page_default' => false,
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'skills_heading' => ['label' => 'Heading', 'input' => 'text'],
                'skills_intro'   => ['label' => 'Intro', 'input' => 'textarea'],
                'skills_show_icons' => ['label' => 'Show icons', 'input' => 'switch', 'help' => 'Off hides every icon in this section. Each row has its own icon choice below.'],
                'skills_items'   => ['label' => 'Skill groups', 'input' => 'repeater', 'kind' => 'collection', 'icons' => true,
                                     'cols' => ['heading' => 'Group title', 'details' => 'Items separated by |  (e.g. PHP | Laravel | MySQL)']],
            ],
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'showcase' => [
            'label' => 'App Showcase',
            'blurb' => 'Apps and websites you built. Items are managed in Admin -> Apps.',
            'view'  => 'components.home_page.showcase_section',
            'module' => 'showcase',
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'showcase_heading' => ['label' => 'Heading', 'input' => 'text'],
                'showcase_intro'   => ['label' => 'Intro', 'input' => 'textarea'],
                'showcase_all_label' => ['label' => 'Button under the apps', 'input' => 'text', 'help' => 'Blank = "All apps".'],
                'showcase_details_label' => ['label' => 'Details link on each app card', 'input' => 'text', 'help' => 'Blank = "Details".'],
                'showcase_show_links' => ['label' => 'Show the visit buttons', 'input' => 'switch',
                                          'help' => 'Master switch for the "Live Site" style buttons on every app card and app page. Each app also has its own switch in Admin -> Apps.'],
            ],
            'notes' => 'Add or edit apps in Admin -> Apps. Only published apps appear.',
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'ai_infra' => [
            'label' => 'AI & Infrastructure',
            'blurb' => 'Feature cards: what you run, build or specialise in.',
            'view'  => 'components.home_page.cards_section',
            'on_pages' => true, 'page_default' => false,
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'ai_eyebrow' => ['label' => 'Small heading', 'input' => 'text'],
                'ai_heading' => ['label' => 'Heading', 'input' => 'text'],
                'ai_intro'   => ['label' => 'Intro', 'input' => 'textarea'],
                'ai_show_icons' => ['label' => 'Show icons', 'input' => 'switch', 'help' => 'Off hides every icon in this section. Each row has its own icon choice below.'],
                'ai_items'   => ['label' => 'Cards', 'input' => 'repeater', 'kind' => 'collection', 'icons' => true,
                                 'cols' => ['heading' => 'Title', 'details' => 'Description']],
            ],
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'experience' => [
            'label' => 'Experience',
            'blurb' => 'Work history as a timeline.',
            'view'  => 'components.home_page.experience_section',
            'on_pages' => true, 'page_default' => false,
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'exp_eyebrow' => ['label' => 'Small heading', 'input' => 'text'],
                'exp_heading' => ['label' => 'Heading', 'input' => 'text'],
                'exp_items'   => ['label' => 'Roles', 'input' => 'repeater', 'kind' => 'collection',
                                  'cols' => ['description' => 'Period · place', 'heading' => 'Company', 'details' => 'Role and description']],
            ],
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'education' => [
            'label' => 'Education & Certifications',
            'blurb' => 'Degrees, courses and certificates as cards.',
            'view'  => 'components.home_page.education_section',
            'on_pages' => true, 'page_default' => false,
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'edu_eyebrow' => ['label' => 'Small heading', 'input' => 'text'],
                'edu_heading' => ['label' => 'Heading', 'input' => 'text'],
                'edu_show_icons' => ['label' => 'Show icons', 'input' => 'switch', 'help' => 'Off hides every icon in this section. Each row has its own icon choice below.'],
                'edu_items'   => ['label' => 'Items', 'input' => 'repeater', 'kind' => 'collection', 'icons' => true,
                                  'cols' => ['heading' => 'Title', 'details' => 'Institution', 'description' => 'Year / status']],
            ],
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'blog' => [
            'label' => 'Blog',
            'blurb' => 'Latest posts. Posts are managed in Admin -> Blog.',
            'view'  => 'components.home_page.blog_section',
            'module' => 'blog',
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'blog_heading' => ['label' => 'Heading', 'input' => 'text'],
                'blog_intro'   => ['label' => 'Intro', 'input' => 'textarea'],
                'blog_all_label' => ['label' => 'Button under the posts', 'input' => 'text', 'help' => 'Blank = "All posts".'],
            ],
            'notes' => 'Write posts in Admin -> Blog. Only published posts appear.',
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'resume' => [
            'label' => 'Resume',
            'blurb' => 'A button that offers your resume after an e-mail address is entered.',
            'view'  => 'components.home_page.resume_section',
            'on_pages' => true,
            'toggleable' => true, 'default' => false, 'page_default' => false, 'variants' => [],
            'notes' => 'Upload the files and choose what the button does in Admin -> Resumes.',
            'slots' => [
                'resume_eyebrow' => ['label' => 'Small heading', 'input' => 'text'],
                'resume_heading' => ['label' => 'Heading', 'input' => 'text', 'help' => 'Blank = "Resume".'],
                'resume_intro'   => ['label' => 'Intro', 'input' => 'textarea'],
                'resume_button'  => ['label' => 'Button wording', 'input' => 'text', 'help' => 'Blank = wording that matches the chosen action, e.g. "Download resume".'],
                'resume_notice'  => ['label' => 'Privacy note under the form', 'input' => 'textarea', 'help' => 'Blank = a short note saying the address is recorded.'],
            ],
            'appearance' => ['roles' => ['heading' => 'Headings', 'body' => 'Body text']],
        ],

        'contact' => [
            'label' => 'Contact',
            'blurb' => 'Connect buttons (each can be switched on/off, add as many as you like) and an optional message form.',
            'view'  => 'components.home_page.contact_section',
            'on_pages' => true,
            'toggleable' => true, 'default' => true, 'variants' => [],
            'slots' => [
                'contact_eyebrow' => ['label' => 'Small heading', 'input' => 'text'],
                'contact_heading' => ['label' => 'Heading', 'input' => 'textarea', 'help' => 'Line 2 is shown in the accent style.'],
                'contact_intro'   => ['label' => 'Intro', 'input' => 'textarea'],
                'contact_show_icons' => ['label' => 'Show icons', 'input' => 'switch', 'help' => 'Off hides every icon in this section. Each row has its own icon choice below.'],
                'contact_links'   => ['label' => 'Buttons (email, phone, links...)', 'input' => 'linklist', 'kind' => 'collection', 'icons' => true,
                                      'help' => 'URL can be https://..., mailto:you@x.com or tel:+1555... Untick Active to hide a button without deleting it.'],
                'address'         => ['label' => 'Address / location', 'input' => 'textarea'],
                'show_address'    => ['label' => 'Show address on the site', 'input' => 'switch'],
                'show_form'       => ['label' => 'Show the message form', 'input' => 'switch',
                                      'help' => 'Messages are stored in Admin -> Messages (and emailed if CONTACT_NOTIFY_EMAIL is set). Not available on sub-portfolio pages.'],
                'contact_send_label' => ['label' => 'Message form button', 'input' => 'text', 'help' => 'Blank = "Send message".'],
            ],
            'appearance' => ['roles' => ['heading' => 'Heading', 'body' => 'Text']],
        ],

        'footer' => [
            'label' => 'Footer',
            'blurb' => 'Tagline, social links, copyright line.',
            'view'  => 'components.home_page.footer_section',
            'on_pages' => true,
            'toggleable' => false, 'default' => true, 'variants' => [],
            'slots' => [
                'footer_show_name'    => ['label' => 'Show the site name', 'input' => 'switch'],
                'footer_show_tagline' => ['label' => 'Show the tagline', 'input' => 'switch'],
                'footer_tagline' => ['label' => 'Tagline', 'input' => 'textarea'],
                'footer_show_links'   => ['label' => 'Show the footer links', 'input' => 'switch', 'help' => 'Hides the whole link group. Each link also has its own Active switch below.'],
                'footer_links'   => ['label' => 'Footer links', 'input' => 'linklist', 'kind' => 'collection'],
                'footer_show_credit'  => ['label' => 'Show the copyright line', 'input' => 'switch'],
                'footer_credit'  => ['label' => 'Copyright line', 'input' => 'text', 'help' => 'Blank = "(c) year site name".'],
            ],
            'appearance' => ['roles' => ['footer_text' => 'Text / links']],
        ],

        // No view: only its Appearance applies (styling for blog/showcase/inner pages).
        'inner_pages' => [
            'label' => 'Other Pages',
            'blurb' => 'Background + text colours for every page that is not the home page.',
            'toggleable' => false, 'default' => true, 'variants' => [],
            'slots' => [],
            'notes' => 'No content fields here, only Appearance applies.',
            'appearance' => ['roles' => ['heading_text' => 'Headings', 'body_text' => 'Body text']],
        ],
    ],

    // Slots that belong to no visible section.
    'extra_slots' => [
        'meta_description' => ['label' => 'SEO meta description', 'input' => 'textarea', 'help' => 'One or two sentences for Google and link previews.'],
        'og_image'         => ['label' => 'Social share image', 'input' => 'image', 'help' => 'Landscape, ideally 1200x630px.'],
    ],
];
