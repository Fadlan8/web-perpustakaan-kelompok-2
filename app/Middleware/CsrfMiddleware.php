<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\HttpException;

final class CsrfMiddleware implements MiddlewareInterface
{
    private Csrf $csrf;

    public function __construct(Csrf $csrf)
    {
        $this->csrf = $csrf;
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost()) {
            $token = $request->postString('_csrf', false);
            if (!$this->csrf->verify($token)) {
                throw new HttpException(403, 'Token keamanan tidak valid atau kedaluwarsa.');
            }
        }
        return $next($request);
    }
}
