<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Notification;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private Auth $auth,
        private View $view,
        private Notification $notificationModel
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return (new Response())->redirect('/login', 303);
        }
        $this->view->share('authUser', $user);
        $this->view->share('unreadNotifications', $this->notificationModel->countUnread((int) $user['id']));
        return $next($request);
    }
}
