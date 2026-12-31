<?php

namespace Tests\Feature\Config;

use Tests\TestCase;

class TenantsConfigTest extends TestCase
{
    public function test_every_known_tenant_has_the_same_key_set(): void
    {
        $fateh = array_diff_key(config('tenants.fateh'), ['modules' => 0]);
        $persol = array_diff_key(config('tenants.persol'), ['modules' => 0]);

        $this->assertSame([], array_diff_key($fateh, $persol));
        $this->assertSame([], array_diff_key($persol, $fateh));
    }

    public function test_sibling_apps_are_a_top_level_list_with_unique_names_titles_and_https_urls(): void
    {
        $this->assertSame([], config('tenants.fateh.sibling'));
        $this->assertTrue(config('tenants.fateh.modules')['auth:sibling'] === false);

        $siblings = config('tenants.persol.sibling');
        $this->assertNotEmpty($siblings);
        $this->assertCount(count($siblings), array_unique(array_column($siblings, 'name')));

        foreach ($siblings as $sibling) {
            $this->assertNotSame('', trim($sibling['name']));
            $this->assertNotSame('', trim($sibling['title']));
            $this->assertStringStartsWith('https://', $sibling['url']);
            $this->assertArrayHasKey('logo', $sibling);
        }
    }

    public function test_every_sibling_ships_an_sso_block_with_an_https_receiver_on_its_own_host(): void
    {
        $checked = 0;

        foreach (config('tenants') as $slug => $tenant) {
            foreach ($tenant['sibling'] ?? [] as $sibling) {
                $label = "{$slug}.{$sibling['name']}";
                $sso = $sibling['sso'] ?? null;
                $receiver = parse_url((string) ($sso['receiver'] ?? ''));

                $this->assertIsArray($sso, "{$label} has no sso block");
                $this->assertIsBool($sso['on'] ?? null, "{$label} sso.on must be a bool");
                $this->assertTrue($sso['on'], "{$label} must ship with sso on (it only goes live once the Fateh issuer env keys are set)");
                $this->assertSame('https', $receiver['scheme'] ?? null, "{$label} receiver must be https");
                $this->assertSame(parse_url($sibling['url'], PHP_URL_HOST), $receiver['host'] ?? null, "{$label} receiver host must be the sibling host");
                $this->assertSame('/sso/receive', $receiver['path'] ?? null, "{$label} receiver path");
                $this->assertIsString($sso['aud'] ?? null, "{$label} sso.aud must be a string");
                $this->assertNotSame('', trim($sso['aud']), "{$label} sso.aud must not be empty");
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_behavioral_flags_are_booleans_for_every_tenant(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            foreach (['admin_reverse', 'user_reverse', 'admin_auth_reverse', 'user_auth_reverse', 'admin_use_company', 'user_use_company'] as $flag) {
                $this->assertIsBool(config("tenants.{$tenant}.logo_display.{$flag}"), "{$tenant}.logo_display.{$flag} should be a bool");
            }
        }
    }

    public function test_deliberate_flag_differences_between_tenants_are_pinned(): void
    {
        $this->assertFalse(config('tenants.fateh.logo_display.admin_reverse'));
        $this->assertFalse(config('tenants.fateh.logo_display.user_reverse'));
        $this->assertFalse(config('tenants.fateh.logo_display.admin_auth_reverse'));
        $this->assertFalse(config('tenants.fateh.logo_display.user_auth_reverse'));
        $this->assertFalse(config('tenants.fateh.logo_display.admin_use_company'));
        $this->assertTrue(config('tenants.fateh.logo_display.user_use_company'));

        $this->assertTrue(config('tenants.persol.logo_display.admin_reverse'));
        $this->assertTrue(config('tenants.persol.logo_display.user_reverse'));
        $this->assertFalse(config('tenants.persol.logo_display.admin_auth_reverse'));
        $this->assertFalse(config('tenants.persol.logo_display.user_auth_reverse'));
        $this->assertFalse(config('tenants.persol.logo_display.admin_use_company'));
        $this->assertFalse(config('tenants.persol.logo_display.user_use_company'));
    }

    public function test_asset_derived_keys_resolve_to_non_empty_strings(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            foreach (['company.logo', 'app.logo_light', 'app.logo_dark', 'app.favicon', 'background.user', 'background.admin'] as $key) {
                $this->assertNotEmpty(config("tenants.{$tenant}.{$key}"), "{$tenant}.{$key} should resolve to a non-empty path");
            }
        }
    }

    public function test_company_social_links_resolve_to_non_empty_strings(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            $social = config("tenants.{$tenant}.company.social");

            $this->assertNotEmpty($social['instagram']);
            $this->assertNotEmpty($social['linkedin']);
        }
    }

    public function test_company_phone_is_persol_only_and_blank_for_fateh(): void
    {
        $this->assertSame('021-26208352', config('tenants.persol.company.phone'));
        $this->assertSame('', config('tenants.fateh.company.phone'));
    }

    public function test_app_and_company_identity_are_distinct_per_tenant(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            $app = config("tenants.{$tenant}.app");
            $company = config("tenants.{$tenant}.company");

            $this->assertNotEmpty($app['name']);
            $this->assertNotEmpty($app['name_en']);
            $this->assertNotEmpty($company['name']);
            $this->assertNotEmpty($company['name_en']);
            $this->assertNotSame($app['name'], $company['name'], "{$tenant}: app identity and company identity should never collapse to the same value");
        }
    }

    public function test_nested_videos_group_resolves_to_the_flat_app_videos_list_and_the_smart_flag(): void
    {
        $this->assertSame('persol', config('app.tenant'));
        $this->assertSame(config('tenants.persol.videos.default'), config('app.videos'));
        $this->assertSame((bool) config('tenants.persol.videos.smart'), config('app.auth_smart'));
        $this->assertFalse(config('tenants.fateh.videos.smart'));
        $this->assertNotEmpty(config('tenants.fateh.videos.default'));
    }

    public function test_videos_resolves_to_a_non_empty_array_of_paths(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            $videos = config("tenants.{$tenant}.videos");
            $videos = array_is_list($videos) ? $videos : $videos['default'];

            $this->assertIsArray($videos);
            $this->assertNotEmpty($videos);
            $this->assertContainsOnly('string', $videos);
        }
    }

    public function test_backdrop_images_resolves_to_a_non_empty_array_of_paths(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            $images = config("tenants.{$tenant}.backdrop.images");

            $this->assertIsArray($images);
            $this->assertNotEmpty($images);
            $this->assertContainsOnly('string', $images);
        }
    }

    public function test_backdrop_mode_and_width_are_pinned_per_tenant(): void
    {
        $this->assertSame('tabs', config('tenants.fateh.backdrop.mode'));
        $this->assertSame('85%', config('tenants.fateh.backdrop.width'));

        $this->assertSame('time', config('tenants.persol.backdrop.mode'));
        $this->assertSame('100%', config('tenants.persol.backdrop.width'));

        $this->assertNull(config('tenants.fateh.backdrop.fit'));
        $this->assertSame('top', config('tenants.persol.backdrop.fit'));
    }

    public function test_backdrop_opacity_is_a_fraction_for_every_tenant(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            $opacity = config("tenants.{$tenant}.backdrop.opacity");

            $this->assertIsFloat($opacity);
            $this->assertGreaterThanOrEqual(0, $opacity);
            $this->assertLessThanOrEqual(1, $opacity);
        }
    }

    public function test_backdrop_filter_keys_default_to_neutral_values_for_every_tenant(): void
    {
        foreach (['fateh', 'persol'] as $tenant) {
            $this->assertSame(0, config("tenants.{$tenant}.backdrop.blur"));
            $this->assertSame(1, config("tenants.{$tenant}.backdrop.brightness"));
            $this->assertSame(1, config("tenants.{$tenant}.backdrop.contrast"));
            $this->assertSame(0, config("tenants.{$tenant}.backdrop.grayscale"));
        }
    }

    public function test_every_tenant_module_key_is_a_module_id_or_one_of_its_views(): void
    {
        $modules = collect(config('modules'))->keyBy('id');

        $this->assertNotEmpty($modules);

        foreach (config('tenants') as $slug => $tenant) {
            foreach (array_keys($tenant['modules'] ?? []) as $key) {
                [$id, $view] = array_pad(explode(':', $key, 2), 2, null);

                $unregistered = in_array($key, ['calculator', 'radio', 'stopwatch', 'password-reset', 'service-badges', 'auth:sibling', 'launchpad:sso', 'header-scene', 'contact:socket', 'channel:socket', 'mcp'], true);

                $this->assertTrue($modules->has($id) || $unregistered, "tenant '{$slug}' key '{$key}' is not a module id");

                if ($view !== null && !$unregistered) {
                    $this->assertContains($view, $modules[$id]['views'] ?? [], "tenant '{$slug}' key '{$key}' is not a view of '{$id}'");
                }
            }
        }
    }

    public function test_each_tenant_has_its_own_default_primary_colour(): void
    {
        $this->assertSame('#4e5f66', config('tenants.fateh.theme.primary'));
        $this->assertSame('#375E90', config('tenants.persol.theme.primary'));
    }

    public function test_each_tenant_picks_an_existing_palette_as_its_default_selection(): void
    {
        $this->assertSame('default', config('tenants.fateh.theme.palette'));
        $this->assertSame('blue', config('tenants.persol.theme.palette'));
        $this->assertSame(config('tenants.' . config('app.tenant') . '.theme.palette'), config('app.theme_palette'));
    }

    public function test_no_tenant_switches_off_a_modules_default_view(): void
    {
        $defaults = collect(config('modules'))
            ->filter(fn ($module) => !empty($module['views']))
            ->map(fn ($module) => "{$module['id']}:{$module['views'][0]}")
            ->all();

        $this->assertNotEmpty($defaults);

        foreach (config('tenants') as $slug => $tenant) {
            foreach ($tenant['modules'] ?? [] as $key => $on) {
                $this->assertNotContains($key, $defaults, "tenant '{$slug}' hides default view '{$key}'");
            }
        }
    }

    public function test_a_pilot_entry_names_its_departments_and_never_a_pre_login_switch(): void
    {
        $this->assertNotEmpty(config('tenants'));

        foreach (config('tenants') as $slug => $tenant) {
            foreach ($tenant['modules'] ?? [] as $key => $value) {
                if (is_bool($value)) {
                    continue;
                }

                $this->assertIsArray($value, "tenant '{$slug}' key '{$key}' must be true, false or a department list");
                $this->assertNotEmpty($value, "tenant '{$slug}' key '{$key}' lists no department");
                $this->assertContainsOnly('string', $value);
                $this->assertNotContains($key, ['password-reset', 'auth:sibling', 'notify', 'notify:mail', 'notify:sms', 'feed:lottery'], "tenant '{$slug}' cannot pilot '{$key}'");
            }
        }
    }

    public function test_password_reset_is_off_for_fateh_and_on_for_persol(): void
    {
        $tenants = require base_path('config/tenants.php');

        $this->assertFalse($tenants['fateh']['modules']['password-reset']);
        $this->assertArrayNotHasKey('password-reset', $tenants['persol']['modules']);
    }

    public function test_only_persol_has_the_feed_lottery(): void
    {
        $this->assertFalse(config('tenants.fateh.modules')['feed:lottery'] ?? true);
        $this->assertFalse(config('tenants.demo.modules')['feed:lottery'] ?? true);
        $this->assertTrue(config('tenants.persol.modules')['feed:lottery'] ?? true);
    }

    public function test_fateh_turns_the_correspondence_module_off(): void
    {
        $modules = config('tenants.fateh.modules');

        $this->assertFalse($modules['correspondence'] ?? true);
    }

    public function test_fateh_turns_the_launchpad_module_off(): void
    {
        $this->assertFalse(config('tenants.fateh.modules')['launchpad'] ?? true);
    }

    public function test_fateh_keeps_notify_on_but_mail_and_sms_off(): void
    {
        $modules = config('tenants.fateh.modules');

        $this->assertArrayNotHasKey('notify', $modules);
        $this->assertFalse($modules['notify:mail'] ?? true);
        $this->assertFalse($modules['notify:sms'] ?? true);
    }

    public function test_fateh_hides_the_status_org_chart_view(): void
    {
        $this->assertFalse(config('tenants.fateh.modules')['status:chart'] ?? true);
    }

    public function test_fateh_turns_every_ai_module_off(): void
    {
        $modules = config('tenants.fateh.modules');

        $this->assertFalse($modules['ths:ai'] ?? true);
        $this->assertFalse($modules['channel:ai'] ?? true);
        $this->assertFalse($modules['contact:ai'] ?? true);
        $this->assertFalse($modules['feed:ai'] ?? true);
        $this->assertFalse($modules['ai-report'] ?? true);
    }

    public function test_persol_keeps_the_contact_ai_view_on_deliberately(): void
    {
        $tenants = require base_path('config/tenants.php');

        $this->assertArrayNotHasKey('contact:ai', $tenants['persol']['modules'] ?? []);
    }
}
