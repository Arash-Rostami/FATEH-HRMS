import {defineConfig} from 'vite'
import laravel from 'laravel-vite-plugin'
import tailwindcss from '@tailwindcss/vite'
import {viteStaticCopy} from 'vite-plugin-static-copy'
import {VitePWA} from 'vite-plugin-pwa'
import {existsSync, readdirSync, renameSync, rmSync} from 'node:fs'

const dropSiblingOriginals = () => ({
    name: 'drop-sibling-originals',
    apply: 'build',
    closeBundle: {
        order: 'post',
        handler() {
            const img = 'public/build/assets/img';
            if (!existsSync(img)) return;
            for (const tenant of readdirSync(img)) {
                const dir = `${img}/${tenant}/sibling`;
                if (!existsSync(dir)) continue;
                const optimized = `${dir}/optimized`;
                if (!existsSync(optimized)) continue;
                for (const entry of readdirSync(dir)) if (entry !== 'optimized') rmSync(`${dir}/${entry}`, {recursive: true, force: true});
                for (const file of readdirSync(optimized)) renameSync(`${optimized}/${file}`, `${dir}/${file}`);
                rmSync(optimized, {recursive: true, force: true});
            }
        },
    },
})

export default defineConfig({
    plugins: [
        tailwindcss(),

        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/core/filament.css',
                'resources/js/app.js',
                'resources/js/auth.js',
                'resources/js/core/filament.js',

                'resources/js/core/theme-manager.js',
                'resources/js/core/tooltip.js',
                'resources/js/core/filament.js',
                'resources/js/core/filament-topbar.js',
                'resources/js/core/filament-dock.js',
                'resources/js/core/filament-panels.js',
                'resources/js/core/filament-density.js',
                'resources/js/core/filament-recents.js',
                'resources/js/components/alpine/stores/filament-menu.js',

                'resources/js/components/alpine/modules/dms.js',
                'resources/js/components/alpine/modules/ths.js',
                'resources/js/components/alpine/modules/taskboard.js',
                'resources/js/components/alpine/modules/project.js',
                'resources/js/components/alpine/modules/channel.js',
                'resources/js/components/alpine/modules/contact.js',
                'resources/js/components/alpine/modules/reservation.js',
                'resources/js/components/alpine/modules/profile.js',
                'resources/js/components/alpine/modules/analytics.js',
                'resources/js/components/alpine/modules/energy.js',
                'resources/js/components/alpine/modules/tasksheet.js',
                'resources/js/components/alpine/modules/ai-report.js',
                'resources/js/components/alpine/modules/correspondence.js',
                'resources/js/components/alpine/modules/knowledge.js',
                'resources/js/components/alpine/modules/form.js',
            ],
            refresh: true,
        }),

        dropSiblingOriginals(),

        viteStaticCopy({
            targets: [
                {src: 'resources/assets/audio/*.mp3', dest: 'assets/audio'},
                {src: 'resources/assets/video', dest: 'assets'},
                {src: 'resources/assets/img', dest: 'assets'},
                {src: 'resources/assets/fonts', dest: 'assets'},
                {src: 'resources/assets/js', dest: 'assets'},
                {src: 'resources/assets/docs', dest: 'assets'},
                // {src: 'resources/fallback', dest: '.'},
            ]
        }),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            outDir: 'public',
            registerType: 'autoUpdate',
            manifest: false,
            devOptions: {
                enabled: true,
                type: 'module'
            },
            injectManifest: {
                globPatterns: ['build/assets/*.{js,css}'],
                globIgnores: ['build/assets/filament-*'],
            }
        })
    ],
    build: {
        manifest: 'manifest.json',
        outDir: 'public/build',
        emptyOutDir: true,
    }
})
