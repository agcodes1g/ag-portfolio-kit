<?php

/*
|--------------------------------------------------------------------------
| Admin manual (Admin -> Manual)
|--------------------------------------------------------------------------
| One topic = one entry here + one file resources/manual/{key}.md.
|   screen    route name for the "Open this screen" button (optional)
|   help_for  admin route names (wildcards allowed) whose "How to use this screen" link points at this topic
|   keywords  extra words the manual search should match
| The "Home page sections" reference is generated from config/home_sections.php, so new sections and fields appear
| by themselves. Add a plain-language tip for a section under 'section_tips'.
*/

return [

    'groups' => [

        'Getting started' => [
            'overview'    => ['title' => 'How the portfolio fits together', 'keywords' => 'introduction menu basics draft publish save'],
            'first-steps' => ['title' => 'First-time setup checklist', 'keywords' => 'new site start launch'],
            'sign-in'     => ['title' => 'Signing in and out', 'keywords' => 'login password 2fa two factor recovery code locked out'],
            'dashboard'   => ['title' => 'Dashboard', 'screen' => 'admin.dashboard', 'help_for' => ['admin.dashboard']],
        ],

        'Messages' => [
            'messages'         => ['title' => 'Messages', 'screen' => 'admin.messages.index', 'help_for' => ['admin.messages.*'],
                                   'keywords' => 'inbox unread read delete enquiries contact'],
            'message-settings' => ['title' => 'Message settings and blocked senders', 'screen' => 'admin.msgsettings', 'help_for' => ['admin.msgsettings'],
                                   'keywords' => 'email notifications spam bot no-reply csv upload limit ip'],
        ],

        'Site content' => [
            'home-content' => ['title' => 'Home Page Content', 'screen' => 'admin.home_content.index', 'help_for' => ['admin.home_content.*'],
                               'keywords' => 'edit sections text image switch show hide layout button wording menu hire me icon emoji'],
            'appearance'   => ['title' => 'Section appearance', 'screen' => 'admin.home_content.index',
                               'keywords' => 'background colour color video photo texture font theme'],
            'apps'         => ['title' => 'Apps', 'screen' => 'admin.showcase.index', 'help_for' => ['admin.showcase.*'],
                               'keywords' => 'showcase projects live site link button images'],
            'blog'         => ['title' => 'Blog and topics', 'screen' => 'admin.posts.index', 'help_for' => ['admin.posts.*', 'admin.topics.*'],
                               'keywords' => 'posts articles schedule markdown cover'],
            'resumes'      => ['title' => 'Resumes and the download log', 'screen' => 'admin.resumes.index', 'help_for' => ['admin.resumes.*'],
                               'keywords' => 'cv pdf upload download view email audit log versions'],
            'sub-pages'    => ['title' => 'Sub-portfolio pages', 'screen' => 'admin.pages.index', 'help_for' => ['admin.pages.*'],
                               'keywords' => 'job application private unlisted link expire duplicate preview'],
        ],

        'Account and settings' => [
            'profile'          => ['title' => 'My profile', 'screen' => 'admin.profile', 'help_for' => ['admin.profile'],
                                   'keywords' => 'password email two-step authenticator'],
            'admin-users'      => ['title' => 'Admin users', 'screen' => 'admin.users.index', 'help_for' => ['admin.users.*'],
                                   'keywords' => 'accounts second admin root remove'],
            'site-visibility'  => ['title' => 'Site visibility (Public, Dev, Private)', 'screen' => 'admin.settings', 'help_for' => ['admin.settings'],
                                   'keywords' => 'maintenance lockdown coming soon holding page offline'],
            'anti-scraping'    => ['title' => 'Anti-scraping', 'screen' => 'admin.settings', 'keywords' => 'bots crawlers copy protect 403 blocked'],
            'ai'               => ['title' => 'AI assistant switch', 'screen' => 'admin.settings', 'keywords' => 'artificial intelligence review draft'],
            'sign-in-settings' => ['title' => 'Sign-in page settings', 'screen' => 'admin.settings', 'keywords' => 'forgot password reset link'],
        ],

        'Help' => [
            'troubleshooting' => ['title' => 'Troubleshooting', 'keywords' => 'problem not working missing error help'],
        ],
    ],

    'section_tips' => [
        'header'      => 'The site name is also used in the footer and the browser tab.',
        'hero'        => 'The side card is for an update or announcement: switch on "Show the side card" and fill in its fields.',
        'showcase'    => 'The apps themselves are added on the Apps screen.',
        'resume'      => 'Hidden until you show it. The files and the button action are on the Resumes screen.',
        'blog'        => 'The posts themselves are written on the Blog screen.',
        'contact'     => 'Add as many contact buttons as you like, give each an icon and switch each one on or off.',
        'footer'      => 'Each part of the footer has its own switch.',
        'inner_pages' => 'Only appearance settings: used for pages other than the home page.',
    ],
];
