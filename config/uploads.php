<?php

/**
 * Shared KB size tiers for every file-upload validation rule in the app —
 * both admin Filament `FileUpload::make()->maxSize()` calls and user-panel
 * Livewire Form/Action `'max:N'` rules reference these same keys instead of
 * hardcoding a number, so fields that write to the same underlying storage
 * from both panels (Task, Ths, ReleaseRequest, Profile) can't silently drift
 * apart. Read straight through the config repository: config('uploads.image').
 *
 * Add a new tier here if none of the tiers below fit — never a bespoke number on the call site. */

return [
    'icon' => 1024,
    'image' => 10240,
    'document' => 30720,
    'video' => 97280,
    'launchpad' => 10240,
    'launchpad_total' => 51200,

    'max_files' => ['reply' => 3, 'form' => 5, 'gallery' => 50, 'feed_images' => 8, 'feed_videos' => 1],

    'mimes' => [
        'photo' => 'jpg,jpeg,png',
        'webp' => 'webp',
        'gif' => 'gif',
        'legacy' => 'bmp,svg',
        'pdf' => 'pdf',
        'word' => 'doc,docx',
        'sheet' => 'xls,xlsx',
        'slides' => 'ppt,pptx',
        'audio' => 'm4a,weba',
        'opendoc' => 'odt,ods',
        'text' => 'md,txt',
        'archive' => 'zip,rar',
        'video' => 'mp4,webm,mov',
    ],
];
