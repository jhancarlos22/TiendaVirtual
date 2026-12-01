<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Support\Ajustes;
use App\Support\Carrito;
use App\Support\PreciosTienda;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Tienda pública: una instancia por petición
        $this->app->scoped(PreciosTienda::class);
        $this->app->scoped(Carrito::class);
    }

    public function boot(): void
    {
        // AdminLTE 3 usa Bootstrap 4
        Paginator::useBootstrapFour();

        // El rol ADMINISTRADOR tiene acceso a todos los módulos
        Gate::before(fn ($user) => $user->hasRole('ADMINISTRADOR') ? true : null);

        $this->aplicarAjustes();

        // Menú de categorías y contador del carrito para todas las páginas de la tienda
        View::composer('tienda.layout', function ($vista) {
            $vista->with('menuCategorias', Categoria::where('activo', true)->whereNull('parent_id')->orderBy('orden')->orderBy('nombre')
                ->with(['hijas' => fn ($q) => $q->where('activo', true)->orderBy('orden')->orderBy('nombre')])->limit(8)->get());
            $vista->with('enCarrito', app(Carrito::class)->cantidad());
        });
    }

    /** Aplica Configuración > Datos de la tienda, Idiomas y Zona horaria. */
    private function aplicarAjustes(): void
    {
        $zona = Ajustes::get('zona-horaria.zona');
        if ($zona && $zona !== config('app.timezone')) {
            config(['app.timezone' => $zona]);
            date_default_timezone_set($zona);
        }

        $idioma = Ajustes::get('idioma.idioma');
        App::setLocale($idioma);
        Carbon::setLocale($idioma);

        $nombre = e(Ajustes::get('tienda.nombre'));
        config([
            'app.name' => Ajustes::get('tienda.nombre'),
            'adminlte.title' => $nombre,
            'adminlte.title_postfix' => ' | '.$nombre,
            'adminlte.logo' => '<b>'.$nombre.'</b>',
            'adminlte.logo_img_alt' => $nombre,
        ]);
        // Modo oscuro: lo elige cada usuario con la luna de la barra superior (cookie sin cifrar "tv_tema")
        if ($this->app->runningInConsole() === false && request()->cookie('tv_tema') === 'oscuro') {
            config(['adminlte.layout_dark_mode' => true, 'adminlte.classes_topnav' => 'navbar-dark']);
        }

        if (Ajustes::get('tienda.logo')) {
            config(['adminlte.logo_img' => Ajustes::get('tienda.logo'), 'adminlte.logo_img_class' => 'brand-image']);
            config(['adminlte.auth_logo.enabled' => true, 'adminlte.auth_logo.img.path' => Ajustes::get('tienda.logo'), 'adminlte.auth_logo.img.width' => 80, 'adminlte.auth_logo.img.height' => 80]);
        }
    }
}
