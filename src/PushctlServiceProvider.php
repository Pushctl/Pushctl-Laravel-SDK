<?php

declare(strict_types=1);

namespace Pushctl\PushctlLaravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\ServiceProvider;
use Pushctl\PushctlLaravel\Channels\PushctlChannel;

class PushctlServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/pushctl.php', 'pushctl');

        $this->app->singleton(Pushctl::class, static function (Application $app): Pushctl {
            $config = $app->make(Repository::class);
            $url = $config->get('pushctl.url');
            $token = $config->get('pushctl.token');
            $timeout = $config->get('pushctl.timeout');

            return new Pushctl(
                http: $app->make(Factory::class),
                url: is_string($url) ? $url : '',
                token: is_string($token) ? $token : '',
                timeout: is_numeric($timeout) ? (int) $timeout : 10,
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->callAfterResolving(ChannelManager::class, static function (ChannelManager $channels): void {
            $channels->extend('pushctl', fn (Application $app): PushctlChannel => $app->make(PushctlChannel::class));
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/pushctl.php' => config_path('pushctl.php'),
            ], ['pushctl', 'pushctl-config']);
        }
    }
}
