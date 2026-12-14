<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class ActiveStatusMiddleware implements MiddlewareInterface
{
    public function __construct(private Auth $auth)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = $this->auth->user();
        if ($user !== null && (string) $user['status'] !== 'active') {
            return (new Response())->redirect('/account-status', 303);
        }
        return $next($request);
    }
}
