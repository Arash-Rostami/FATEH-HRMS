<?php

return array_replace_recursive(require __DIR__ . '/_base.php', [
    'app' => [
        'name' => 'وینتــرا',
        'name_en' => 'WinterrA',
        'alt_name' => 'وینتــرا، خـانه دیجیتـال مـا',
        'slogan' => 'خانه دیجیتال سازمان ما',
        'slogan_en' => 'Office Tools Services',
        'logo_light' => tenantAsset('demo', 'img', 'light', 'build/assets/img/light.png'),
        'logo_dark' => tenantAsset('demo', 'img', 'dark', 'build/assets/img/dark.png'),
        'favicon' => tenantAsset('demo', 'img', 'favicon', 'build/assets/img/favicon.ico'),
    ],

    'company' => [
        'name' => 'راه کارهای کسب وکار پرسال',
        'name_en' => 'Persol Business Solutions',
        'logo' => tenantAsset('demo', 'img', 'logo', 'build/assets/img/logo.png'),
        'phone' => '',
        'support' => ['phone' => '+9122398772', 'email' => 'arashrostami@time-gr.com'],
        'social' => [
            'instagram' => '',
            'linkedin' => '',
        ],
    ],

    'background' => [
        'user' => tenantAsset('demo', 'img', 'user-background', 'build/assets/img/user-background.jpg'),
        'admin' => tenantAsset('demo', 'img', 'admin-background', 'build/assets/img/admin-background.jpg'),
    ],

    'videos' => [
        'smart' => false,
        'default' => tenantVideos('demo'),
    ],
    'backdrop' => [
        'images' => tenantBackdrops('demo'),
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
        'primary' => '#496580',
        'palette' => 'nebula',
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
            'access' => 'lock',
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
        'notify:mail' => false,
        'notify:sms' => false,
        'password-reset' => false,
        'auth:sibling' => false,
        'forms' => false,
        'feed:lottery' => false,
    ],

    'sibling' => [],
]);
