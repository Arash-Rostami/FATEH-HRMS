<?php

namespace Tests\Feature\Config;

use InvalidArgumentException;
use Tests\TestCase;

class UploadsConfigTest extends TestCase
{
    public function test_all_four_tiers_are_present_and_positive(): void
    {
        foreach (['icon', 'image', 'document', 'video'] as $tier) {
            $this->assertIsInt(config("uploads.{$tier}"));
            $this->assertGreaterThan(0, config("uploads.{$tier}"));
        }
    }

    public function test_tiers_are_strictly_ascending(): void
    {
        $icon = config('uploads.icon');
        $image = config('uploads.image');
        $document = config('uploads.document');
        $video = config('uploads.video');

        $this->assertLessThan($image, $icon);
        $this->assertLessThan($document, $image);
        $this->assertLessThan($video, $document);
    }

    public function test_video_tier_stays_under_livewires_global_upload_ceiling(): void
    {
        $globalCeilingKb = (int) (string) str(config('livewire.temporary_file_upload.rules')[0])->after('max:');

        $this->assertLessThan($globalCeilingKb, config('uploads.video'));
    }

    public function test_launchpad_per_file_tier_fits_inside_its_total_and_livewires_ceiling(): void
    {
        $globalCeilingKb = (int) (string) str(config('livewire.temporary_file_upload.rules')[0])->after('max:');

        $this->assertLessThanOrEqual(config('uploads.launchpad_total'), config('uploads.launchpad'));
        $this->assertLessThanOrEqual($globalCeilingKb, config('uploads.launchpad'));
    }

    public function test_mime_groups_compose_the_extension_sets_the_forms_validate_with_jpg_accepted_everywhere(): void
    {
        $office = ['photo', 'gif', 'legacy', 'webp', 'pdf', 'word', 'sheet'];

        $expected = [
            'pdf,jpg,jpeg,png,webp' => ['pdf', 'photo', 'webp'],
            'jpg,jpeg,png,gif,bmp,webp,svg,pdf,doc,docx,xls,xlsx' => $office,
            'pdf,png,jpg,jpeg,webp' => ['pdf', 'photo', 'webp'],
            'jpg,jpeg,png,gif,bmp,webp,svg,pdf,doc,docx,xls,xlsx,odt,ods' => [...$office, 'opendoc'],
        ];

        foreach ($expected as $before => $groups) {
            $this->assertDoesNotMatchRegularExpression('/^,|,,|,$/', uploadMimes(...$groups));
            $this->assertSame($this->extensionSet($before), $this->extensionSet(uploadMimes(...$groups)));
        }
    }

    public function test_text_group_accepts_markdown_and_plain_text(): void
    {
        $this->assertSame(['md', 'txt'], $this->extensionSet(uploadMimes('text')));
    }

    public function test_upload_mb_follows_the_config_tier_in_persian_digits(): void
    {
        config(['uploads.document' => 30720, 'uploads.image' => 10240]);

        $this->assertSame('۳۰', uploadMb('document'));
        $this->assertSame('۱۰', uploadMb('image'));
    }

    public function test_unknown_mime_group_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        uploadMimes('nope');
    }

    private function extensionSet(string $csv): array
    {
        $set = array_unique(array_filter(explode(',', strtolower($csv))));
        sort($set);

        return $set;
    }
}
