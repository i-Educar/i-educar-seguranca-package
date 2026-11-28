<?php

namespace iEducar\Packages\BuritiSeguranca\Providers;

use iEducar\Packages\BuritiSeguranca\Http\Middleware\ExigeMfaSePendente;
use iEducar\Packages\BuritiSeguranca\Http\Middleware\ExigeSessaoNaoRevogada;
use iEducar\Packages\BuritiSeguranca\Listeners\RegistrarLoginSeguranca;
use iEducar\Packages\BuritiSeguranca\Services\ConfiguracaoService;
use iEducar\Packages\BuritiSeguranca\Support\Acesso;
use iEducar\Packages\BuritiSeguranca\Support\Identidade;
use iEducar\Packages\BuritiSeguranca\Support\MenuFluxo;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class SegurancaServiceProvider extends ServiceProvider
{
    public const string PACKAGE = 'buriti/i-educar-seguranca-package';

    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/seguranca.php', 'seguranca');
    }

    public function boot(): void
    {
        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\BuritiUi::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\BuritiUi::registrar();
        }

        $root = dirname(__DIR__, 2);

        $this->loadViewsFrom($root.'/resources/views', 'seguranca');

        if ($this->app->runningInConsole()) {
            if (\App\Support\Tenancy\PackageTenant::allows(self::PACKAGE)) {
                $this->loadMigrationsFrom($root.'/database/migrations');
            }
        }

        Route::middleware([
            'web',
            'ieducar.navigation',
            'ieducar.footer',
            'ieducar.xssbypass',
            'ieducar.suspended',
            'auth',
            'ieducar.checkresetpassword',
        ])->group($root.'/routes/web.php');

        Route::middleware(['web'])->group($root.'/routes/guest.php');

        Event::listen(Login::class, RegistrarLoginSeguranca::class);

        $router = $this->app['router'];
        $router->aliasMiddleware('seguranca.mfa', ExigeMfaSePendente::class);
        $router->aliasMiddleware('seguranca.sessao', ExigeSessaoNaoRevogada::class);
        $router->pushMiddlewareToGroup('web', ExigeMfaSePendente::class);
        $router->pushMiddlewareToGroup('web', ExigeSessaoNaoRevogada::class);

        View::composer('seguranca::*', function ($view): void {
            $view->with('identidade', Identidade::tokens());
            $view->with('menuGrupos', MenuFluxo::grupos(Acesso::permiteMenu()));
        });

        try {
            $this->app->make(ConfiguracaoService::class)->aplicarAoConfig();
        } catch (\Throwable) {
            // schema ainda não migrado
        }
    }
}
