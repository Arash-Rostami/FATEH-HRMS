<?php

return array_replace_recursive(require __DIR__ . '/_base.php', [
    'app' => [
        'name' => 'اینتــرا',
        'name_en' => 'Interra',
        'alt_name' => 'اینتـرا، خـانه دیجیتـال مـا',
        'slogan' => 'خانه دیجیتال سازمان ما',
        'slogan_en' => 'Office Tools Services',
        'logo_light' => tenantAsset('fateh', 'img', 'light', 'build/assets/img/light.png'),
        'logo_dark' => tenantAsset('fateh', 'img', 'dark', 'build/assets/img/dark.png'),
        'favicon' => tenantAsset('fateh', 'img', 'favicon', 'build/assets/img/favicon.ico'),
    ],

    'company' => [
        'name' => 'شرکت توسعه معادن و صنایع معدنی فاتح',
        'name_en' => 'Fateh',
        'logo' => tenantAsset('fateh', 'img', 'logo', 'build/assets/img/logo.svg'),
        'phone' => '',
        'support' => ['phone' => '+9122398772', 'email' => 'arashrostami@time-gr.com'],
        'social' => [
            'instagram' => 'https://www.instagram.com/fatehsanat/',
            'linkedin' => 'https://www.linkedin.com/company/fatehgroup',
        ],
    ],

    'background' => [
        'user' => tenantAsset('fateh', 'img', 'user-background', 'build/assets/img/user-background.jpg'),
        'admin' => tenantAsset('fateh', 'img', 'admin-background', 'build/assets/img/admin-background.jpg'),
    ],

    'videos' => [
        'smart' => false,
        'default' => tenantVideos('fateh'),
    ],
    'backdrop' => [
        'images' => tenantBackdrops('fateh'),
        'mode' => 'tabs',
        'opacity' => 0.85,
        'blur' => 0,
        'brightness' => 1,
        'contrast' => 1,
        'grayscale' => 0,
        'width' => '85%',
    ],

    'logo_display' => [
        'admin_reverse' => false,
        'user_reverse' => false,
        'admin_auth_reverse' => false,
        'user_auth_reverse' => false,
        'admin_use_company' => false,
        'user_use_company' => true,
    ],

    'ai' => [
        'assistant' => [
            'access' => false,
            'lang' => 'fa',
        ],
        'document' => [
            'access' => false,
            'modules' => [],
            'ai' => false,
            'chat' => false,
        ],
    ],

    'modules' => [                       // unlisted = on; list only what you want off. true = on again (a sub-tenant can re-enable)
        'notify:mail' => false,
        'notify:sms' => false,
        'forms' => false,
        'feed:lottery' => false,
        'mcp' => false,                  // no agent access: /mcp route, token creation, Profile agent tab, login chip, menu markers
        'password-reset' => false,       // no mail server: hides forgot-password link, routes, admin reset and Fortify endpoints
        'auth:sibling' => false,         // the login card's back face (sibling apps); on = list them in this tenant's top-level sibling list via tenantSiblings()
        //     'reservation' => false,        // whole module: pages, URL (404), admin, menus, search
        //     'reservation:avantgarde' => false, // only one view of a module (see 'views' in config/modules.php)
        //     'taskboard' => false,            // also hides projects + tasksheet + ths (its 'with' list in config/modules.php)
        'status:chart' => false,
        'ths:ai' => false,
        'channel:ai' => false,
        'contact:ai' => false,
        'feed:ai' => false,
        'forms:ai' => false,
        'ai-report' => false,         // hides the AI report module: route 404, menu, admin resource, badges
        'launchpad' => false,
        'service-badges' => false,       // years-of-service star/moon/sun badges (Status card + About-me modal); unlisted = on
        'correspondence' => false,       // letters module off for this tenant: route 404, menu, admin, badges, search (also off through notify 'with', kept explicit)
    ],                                   // see everything hidden: php artisan tenant:hidden  |  all keys: php artisan tenant:hidden --all

    'sibling' => [],
]);
