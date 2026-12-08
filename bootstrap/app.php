<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureBusinessRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // ✅ CSRF: excluimos el endpoint público del menú
        $middleware->validateCsrfTokens(except: [
            'm/orders',  // <-- sin slash inicial
        ]);

        // Middlewares de la pila "web" (además de los que pone Laravel por defecto)
        $middleware->web([
            \App\Http\Middleware\SetCurrentBusiness::class,
        ]);

        // Alias de middlewares por nombre
        $middleware->alias([
            'superadmin' => EnsureSuperAdmin::class,
            'role' => EnsureBusinessRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Si la sesión/token CSRF ya expiró (p.ej. pestaña abierta mucho
        // tiempo, o doble clic en "cerrar sesión"), mandamos al login en vez
        // de mostrar la página genérica 419 de Laravel.
        //
        // Ojo: Handler::prepareException() convierte TokenMismatchException
        // en un Symfony\...\HttpException(419) ANTES de pasar por los
        // callbacks de render(), así que aquí ya no llega como
        // TokenMismatchException sino como HttpException genérico; por eso
        // filtramos por status code 419 en vez de por la clase original.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            // La vista de login sólo pinta $errors (no session('error')), así
            // que usamos withErrors para que el mensaje sí se muestre.
            return redirect()->route('login')
                ->withErrors(['email' => 'Tu sesión expiró. Vuelve a iniciar sesión.']);
        });
    })->create();
