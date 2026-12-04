<?php

namespace App\Providers;

use App\Livewire\Auth\Presentation\LoginSmartMediaPresenter;
use App\Livewire\Dashboard\Navbar\Presentation\HeaderScenePresenter;
use App\View\Composers\{
    AccountOnboardingComposer,
    AdminActionsStartComposer,
    AiAssistantComposer,
    AuthShellComposer,
    ChatFontComposer,
    ErrorTraceComposer,
    LeftNavComposer,
    ManifestComposer,
    MenuStateComposer,
    ModuleAssetChunksComposer,
    ModuleChunkComposer,
    NavUnreadComposer,
    OccasionComposer,
    ReleaseModulesComposer,
    ScreenSaverComposer,
};
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    private const COMPOSERS = [
        ModuleChunkComposer::class => ['layouts.app', 'layouts::app'],
        MenuStateComposer::class => [
            'components.dashboard.modal.menu',
            'components.dashboard.navbars.right',
            'components.dashboard.navbars.bottom',
            'components.dashboard.navbars.top',
        ],
        ErrorTraceComposer::class => 'errors.layout',
        AccountOnboardingComposer::class => 'components.dashboard.navbars.top.account',
        OccasionComposer::class => 'components.dashboard.modal.occasion',
        ModuleAssetChunksComposer::class => 'components.dashboard.module-chunks',
        ScreenSaverComposer::class => 'components.ui.loaders.screen-saver',
        AiAssistantComposer::class => [
            'components.dashboard.ai-assistant',
            'components.dashboard.navbars.top.ai-assistant',
            'components.dashboard.navbars.top',
            'components.dashboard.navbars.right',
        ],
        AdminActionsStartComposer::class => 'filament.resources.dashboard.actions-start',
        LeftNavComposer::class => 'components.dashboard.navbars.left',
        ReleaseModulesComposer::class => 'components.dashboard.modal.release',
        AuthShellComposer::class => [
            'layouts.auth',
            'layouts::auth',
            'components.auth.card-no-signup',
            'components.auth.background-layer',
        ],
        NavUnreadComposer::class => [
            'components.dashboard.navbars.top',
            'components.dashboard.navbars.top.notification',
        ],
        ChatFontComposer::class => [
            'livewire.dashboard.messaging.font-picker',
            'livewire.dashboard.profile.settings.chat-card',
        ],
        ManifestComposer::class => 'components.manifest',
    ];

    public function register(): void
    {
        $this->app->scoped(HeaderScenePresenter::class);
        $this->app->scoped(LoginSmartMediaPresenter::class);
    }

    public function boot(): void
    {
        View::composers(self::COMPOSERS);
    }
}
