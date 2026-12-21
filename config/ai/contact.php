<?php

use App\Services\Ai\AiClient;

$cap =(require __DIR__ . '/../ai.php')['gateway']['daily_cap'];
$demoOff = AiClient::DEMO_OFF;

return [
    'daily_cap' => $cap <= 0 ? $cap : 8,
    'soft' => ['question', 'busy', 'quota', 'expired', 'long'],
    'model' => (require __DIR__ . '/../ai.php')['gateway']['fast_model'],
    'extra' => ['chat_template_kwargs' => ['enable_thinking' => false]],
    'timeout' => 45,
    'connect_timeout' => 10,
    'max_output' => 8192,
    'input_max' => 2000,
    'answer_max' => 2000,
    'down_for' => 30,
    'retry_within' => 10,
    'cooldown' => 3,
    'cut_note' => 'پیشنهاد کوتاه شد تا در کادر پیام جا شود.',
    'applied_note' => 'پیشنهاد را بخوانید و اگر مناسب است، «ذخیره» را بزنید.',
    'errors' => [
        'question' => 'متن پیام خالی است.',
        'long' => 'متن پیام بیش از حد طولانی است.',
        'busy' => 'چند لحظه صبر کنید و دوباره امتحان کنید.',
        'expired' => 'مهلت ویرایش این پیام به پایان رسیده است.',
        'quota' => $cap < 0 ? $demoOff : 'سهمیهٔ امروز تمام شده است. فردا دوباره امتحان کنید.',
        'blocked' => 'سرویس به این درخواست پاسخ نداد. متن را ساده‌تر کنید و دوباره امتحان کنید. سهمیه کم نشد.',
        'too_large' => 'پاسخ بیش از حد طولانی شد. متن پیام را کوتاه‌تر کنید. سهمیه کم نشد.',
        'empty' => 'پاسخی آماده نشد. دوباره امتحان کنید.',
        'unreachable' => 'سرویس هوش مصنوعی در دسترس نیست. کمی بعد دوباره امتحان کنید.',
        'down' => 'سرویس هوش مصنوعی در دسترس نیست. کمی بعد دوباره امتحان کنید.',
    ],
];
