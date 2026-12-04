<?php

namespace Tests\Feature\Config;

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
}
