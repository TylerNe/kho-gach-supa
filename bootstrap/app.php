<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['supabase.auth' => \App\Http\Middleware\AuthenticateSupabase::class]);
        $middleware->trimStrings(except: ['sale_price', 'unit_price', 'unit_cost', 'quantity_m2']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $exception, \Illuminate\Http\Request $request) {
            if (! $request->isMethod('POST') || ! $request->is('danh-muc/san-pham/*/anh')) {
                return null;
            }

            $message = 'Không thể tải ảnh: toàn bộ yêu cầu vượt giới hạn post_max_size của PHP. Ảnh tối đa 5 MB (5.242.880 byte); hãy kiểm tra php.ini.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 413)
                : response()->view('errors.upload-too-large', ['message' => $message], 413);
        });
        $exceptions->report(function (Throwable $exception) {
            \Illuminate\Support\Facades\Log::warning('Lỗi ứng dụng', ['type' => get_class($exception)]);
            return false;
        });
    })->create();
