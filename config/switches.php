<?php

use App\Filament\Resources\AdResource;
use App\Filament\Resources\ChannelResource;
use App\Filament\Resources\ContactResource;
use App\Filament\Resources\DepartmentResource;
use App\Filament\Resources\DmsResource;
use App\Filament\Resources\FAQResource;
use App\Filament\Resources\FeedResource;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormSubmissionResource;
use App\Filament\Resources\GalleryResource;
use App\Filament\Resources\OnboardingResource;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\ProfileResource;
use App\Filament\Resources\ProjectResource;
use App\Filament\Resources\TaskResource;
use App\Filament\Resources\UserResource;

return [
    'groups' => [
        [FAQResource::class, DmsResource::class],
        [PostResource::class, FeedResource::class, GalleryResource::class],
        [ChannelResource::class, ContactResource::class],
        [UserResource::class, ProfileResource::class, DepartmentResource::class],
        [AdResource::class, OnboardingResource::class],
        [ProjectResource::class, TaskResource::class],
        [FormResource::class, FormSubmissionResource::class],
    ],
];
