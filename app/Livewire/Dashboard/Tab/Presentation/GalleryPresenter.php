<?php

namespace App\Livewire\Dashboard\Tab\Presentation;

use App\Models\Department;
use App\Models\Photo;
use App\Traits\Livewire\HasTimelineMonths;
use Illuminate\Support\Collection;

class GalleryPresenter
{
    use HasTimelineMonths;

    private const COLLAGE_TRANSFORMS = [
        ['z' => 'z-20', 'rotate' => 'rotate-6', 'hover' => 'group-hover:-translate-x-12 group-hover:-rotate-12'],
        ['z' => 'z-10', 'rotate' => '-rotate-2', 'hover' => 'group-hover:translate-x-0 group-hover:rotate-3'],
        ['z' => 'z-0', 'rotate' => 'rotate-3', 'hover' => 'group-hover:translate-x-12 group-hover:rotate-12'],
    ];

    private ?Collection $departments = null;

    public function scopeMeta(Photo $photo): array
    {
        $count = count($photo->all_departments);

        return match (true) {
            $count > 1 => [
                'icon'  => 'groups',
                'label' => __('resources/gallery/strings.filters.multiple_departments'),
            ],
            $count === 1 => [
                'icon'  => 'lock',
                'label' => __('resources/gallery/strings.filters.single_department'),
            ],
            default => [
                'icon'  => 'public',
                'label' => __('resources/gallery/strings.fields.public_gallery'),
            ],
        };
    }

    public function viewModes(): array
    {
        return [
            ['value' => 'filmstrip', 'icon' => 'view_carousel', 'title' => 'نوار فیلم'],
            ['value' => 'wall', 'icon' => 'grid_view', 'title' => 'نمای دیوار'],
        ];
    }

    public function fetchPriority(bool $first): string
    {
        return $first ? 'high' : 'low';
    }

    public function wallCardData(Photo $photo): array
    {
        $urls = $photo->image_urls ?? [];

        return [
            'urls' => $urls,
            'lead' => $urls[0] ?? null,
            'leadIsVideo' => isVideo($urls[0] ?? null),
            'rest' => $this->lightboxLinks(array_slice($urls, 1)),
            'monthKey' => toJalali($photo->event_date, 'F Y'),
            'dateLabel' => toJalali($photo->event_date, 'j F Y'),
            'extraCount' => count($urls),
            'department' => $photo->department_id
                ? ($this->departments ??= Department::getCachedModels())->get($photo->department_id)?->name
                : null,
        ];
    }

    public function itemData(Photo $photo): array
    {
        $paths = $photo->image_urls;
        $visible = array_slice($paths, 0, 3);
        $caption = empty($photo->description) ? null : $this->captionText($photo);

        return [
            'cells' => array_map(
                fn (int $index, string $url) => ['url' => $url] + $this->collageCellData($index, $url),
                array_keys($visible),
                $visible
            ),
            'hiddenLinks' => $this->lightboxLinks(array_slice($paths, 3)),
            'hiddenImageCount' => count($paths) - count($visible),
            'scope' => $this->scopeMeta($photo),
            'longTitle' => mb_strlen($photo->title ?? '') > 40,
            'caption' => $caption,
            'longCaption' => mb_strlen($caption ?? '') > 80,
        ];
    }

    public function collageCellData(int $index, string $url): array
    {
        return [
            'transform' => self::COLLAGE_TRANSFORMS[$index] ?? ['z' => 'z-0', 'rotate' => '', 'hover' => ''],
            'isVideo' => isVideo($url),
        ];
    }

    public function captionText(Photo $photo): string
    {
        return strip_tags($photo->description);
    }

    public function mediaTypeLabel(Photo $photo): string
    {
        $urls = array_filter($photo->path ?? []);
        $videoCount = count(array_filter($urls, 'isVideo'));

        return match (true) {
            $videoCount === 0 => __('resources/gallery/strings.fields.type_image'),
            $videoCount === count($urls) => __('resources/gallery/strings.fields.type_video'),
            default => __('resources/gallery/strings.fields.type_mixed'),
        };
    }

    private function lightboxLinks(array $urls): array
    {
        return array_map(fn (string $url) => ['url' => $url, 'isVideo' => isVideo($url)], $urls);
    }
}
