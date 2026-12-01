<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Activity\UserActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$this->shouldLog($request, $response)) {
            return $response;
        }

        $user = $request->user();
        if (!$user instanceof User) {
            return $response;
        }

        app(UserActivityLogger::class)->log(
            $user,
            'view',
            $this->targetType($request),
            null,
            $request,
        );

        return $response;
    }

    private function shouldLog(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET')) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if (!$request->is('admin') && !$request->is('admin/*')) {
            return false;
        }

        return !$request->expectsJson() && $request->acceptsHtml();
    }

    private function targetType(Request $request): string
    {
        $path = trim($request->path(), '/');
        $path = $path !== '' ? $path : 'admin';

        return 'admin:' . str($path)->replace('/', '.')->limit(44, '')->toString();
    }
}
