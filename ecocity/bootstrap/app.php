<?php

use App\Http\Middleware\Headers;
use App\Http\Middleware\SessionGuard;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(Headers::class);
        $middleware->web(append: [SessionGuard::class]);
        $middleware->redirectUsersTo('/');
    })->withExceptions(function ($exceptions) {
        $exceptions->render(function (UniqueConstraintViolationException $e, $request) {
            if ($request->hasSession()) {
                return back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))->withErrors(['action' => 'Такая запись уже существует. Проверьте данные.']);
            }
        });
    })->create();
