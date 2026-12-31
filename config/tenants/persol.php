<?php

return array_replace_recursive(require __DIR__ . '/_base.php', [
    'app' => [
        'name' => 'وینتــرا',
        'name_en' => 'WinterrA',
        'alt_name' => 'وینتــرا، خـانه دیجیتـال مـا',
        'slogan' => 'خانه دیجیتال سازمان ما',
        'slogan_en' => 'Office Tools Services',
        'logo_light' => tenantAsset('persol', 'img', 'light', 'build/assets/img/light.png'),
        'logo_dark' => tenantAsset('persol', 'img', 'dark', 'build/assets/img/dark.png'),
        'favicon' => tenantAsset('persol', 'img', 'favicon', 'build/assets/img/favicon.ico'),
    ],

    'company' => [
        'name' => 'گروه شرکـت های پرسـال',
        'name_en' => 'Persol Holding Corporation',
        'logo' => tenantAsset('persol', 'img', 'logo', 'build/assets/img/logo.png'),
        'phone' => '021-26208352',
        'support' => ['phone' => '+9122398772', 'email' => 'arashrostami@time-gr.com'],
        'social' => [
            'instagram' => 'https://www.instagram.com/persol_co/',
            'linkedin' => 'https://www.linkedin.com/company/persol/',
        ],
    ],

    'background' => [
        'user' => tenantAsset('persol', 'img', 'user-background', 'build/assets/img/user-background.jpg'),
        'admin' => tenantAsset('persol', 'img', 'admin-background', 'build/assets/img/admin-background.jpg'),
    ],

    'videos' => [
        'smart' => false,
        'default' => tenantVideos('persol'),
    ],
    'backdrop' => [
        'images' => tenantBackdrops('persol'),
        'mode' => 'time',
        'opacity' => 0.01,
        'blur' => 0,
        'brightness' => 1,
        'contrast' => 1,
        'grayscale' => 0,
        'width' => '100%',
        'fit' => 'top',
    ],

    'theme' => [
        'primary' => '#375E90',
        'palette' => 'blue',
    ],

    'logo_display' => [
        'admin_reverse' => true,
        'user_reverse' => true,
        'admin_auth_reverse' => false,
        'user_auth_reverse' => false,
        'admin_use_company' => false,
        'user_use_company' => false,
    ],

    'ai' => [
        'assistant' => [
            'access' => true,
            'lang' => 'fa',
        ],
        'document' => [
            'access' => false,
            'modules' => [],
            'ai' => false,
            'chat' => false,
        ],
    ],

    'modules' => [
        'contact:voice' => ['PBS', 'PS', 'BS'],
        'channel:voice' => ['PBS', 'PS', 'BS'],
        'forms' => ['PBS', 'PS', 'BS'],
    ],
    'sibling' => tenantSiblings('persol', [
        ['name' => 'ai', 'title' => 'AI Assistant', 'url' => 'https://ai.bmsflow.org/', 'sso' => ['on' => true, 'receiver' => 'https://ai.bmsflow.org/sso/receive', 'aud' => 'ai']],
        ['name' => 'bms', 'title' => 'Export BMS', 'url' => 'https://export.bmsflow.org/', 'sso' => ['on' => true, 'receiver' => 'https://export.bmsflow.org/sso/receive', 'aud' => 'bms']],
        ['name' => 'crm', 'title' => 'Mini CRM', 'url' => 'https://mcrm.bmsflow.org/', 'sso' => ['on' => true, 'receiver' => 'https://mcrm.bmsflow.org/sso/receive', 'aud' => 'crm']],
        ['name' => 'porterra', 'title' => 'PorterrA', 'url' => 'https://import.bmsflow.org/', 'sso' => ['on' => true, 'receiver' => 'https://import.bmsflow.org/sso/receive', 'aud' => 'porterra']],
    ]),
]);
