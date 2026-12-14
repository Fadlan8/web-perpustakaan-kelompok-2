<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class ForcePasswordMiddleware implements MiddlewareInterface
{
    public function __construct(private Auth $auth)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = $this->auth->user();
        if ($user !== null && (int) $user['must_change_password'] === 1) {
            return (new Response())->redirect('/change-password', 303);
        }
        return $next($request);
    }
}
