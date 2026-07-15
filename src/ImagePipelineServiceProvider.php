<?php

declare(strict_types=1);

namespace MOE\ImagePipeline;

use Illuminate\Support\ServiceProvider;
use MOE\ImagePipeline\Support\ImageProcessor;
use MOE\ImagePipeline\Support\PresetManager;

class ImagePipelineServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/moe-image.php', 'moe-image');

        $this->app->singleton(ImageProcessor::class, fn ($app) => new ImageProcessor());

        $this->app->singleton(PresetManager::class, fn ($app) => new PresetManager(
            $app->make('config')
        ));

        // Bind 'moe.image.pipeline' sebagai factory — selalu instance baru
        // supaya chain state per-call bersih.
        $this->app->bind('moe.image.pipeline', function ($app) {

            return new ImagePipeline(
                $app->make('config'),
                $app->make('filesystem'),
                $app->make(PresetManager::class),
                $app->make(ImageProcessor::class),
            );
        });

        $this->app->bind(ImagePipeline::class, fn ($app) => $app->make('moe.image.pipeline'));
    }

    /**
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/moe-image.php' => $this->configPath('moe-image.php'),
            ], 'moe-image-config');
        }

        $this->registerBladeDirective();
    }

    /**
     * @param string $file
     * @return string
     */
    protected function configPath(string $file): string
    {
        return function_exists('config_path')
            ? config_path($file)
            : $this->app->basePath('config/' . $file);
    }

    /**
     * @return void
     */
    protected function registerBladeDirective(): void
    {
        if (! $this->app->bound('blade.compiler')) {

            return;
        }

        $this->app['blade.compiler']->directive('moeImage', function ($expression) {

            return "<?php echo \\MOE\\ImagePipeline\\Support\\BladeHelper::url({$expression}); ?>";
        });
    }

    /**
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            'moe.image.pipeline',
            ImagePipeline::class,
            ImageProcessor::class,
            PresetManager::class,
        ];
    }
}
