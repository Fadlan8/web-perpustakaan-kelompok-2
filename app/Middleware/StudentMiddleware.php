<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\HttpException;
use App\Services\Audit\AuditService;

final class StudentMiddleware implements MiddlewareInterface
{
    public function __construct(private Auth $auth, private AuditService $audit)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = $this->auth->user();
        if ($user === null || (string) $user['role'] !== 'student') {
            $this->audit->recordSafe(
                $user !== null ? (int) $user['id'] : null,
                'auth.access.denied',
                'route',
                null,
                null,
                ['route' => $request->path(), 'method' => $request->method()]
            );
            throw new HttpException(403, 'Akses ditolak.');
        }
        return $next($request);
    }
}
