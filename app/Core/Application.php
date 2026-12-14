<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\DomainException;
use App\Exceptions\HttpException;
use App\Helpers\Logger;
use App\Middleware\CsrfMiddleware;
use Throwable;

final class Application
{
    private Container $container;
    private Router $router;

    public function __construct(Container $container, Router $router)
    {
        $this->container = $container;
        $this->router = $router;
    }

    public function handle(Request $request): Response
    {
        $session = $this->container->get(Session::class);
        $session->start($request->isHttps());
        try {
            $match = $this->router->match($request);
            return $this->runPipeline($request, $match);
        } catch (HttpException $e) {
            return $this->renderError($e->statusCode(), $e->getMessage(), $e->headers());
        } catch (DomainException $e) {
            return $this->renderError($e->statusCode(), $e->getMessage());
        } catch (Throwable $e) {
            $logger = $this->container->get(Logger::class);
            $logger->error($e->getMessage(), ['type' => $e::class, 'path' => $request->path()]);
            return $this->renderError(500, 'Terjadi kesalahan pada server.');
        }
    }

    private function runPipeline(Request $request, array $match): Response
    {
        $middlewares = array_merge([CsrfMiddleware::class], $match['middleware']);
        [$controllerClass, $method] = $match['handler'];
        $params = $match['params'];
        $destination = function (Request $req) use ($controllerClass, $method, $params): Response {
            $controller = $this->container->get($controllerClass);
            if (isset($params['id'])) {
                return $controller->$method($req, (int) $params['id']);
            }
            return $controller->$method($req);
        };
        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (callable $next, string $mwClass): callable {
                return function (Request $req) use ($mwClass, $next): Response {
                    $mw = $this->container->get($mwClass);
                    return $mw->handle($req, $next);
                };
            },
            $destination
        );
        return $pipeline($request);
    }

    private function renderError(int $code, string $message, array $headers = []): Response
    {
        $view = $this->container->get(View::class);
        $html = $view->render('errors/error', [
            'statusCode' => $code,
            'message' => $message,
        ]);
        $response = (new Response())->html($html, $code)->noStore();
        foreach ($headers as $name => $val) {
            $response->header($name, $val);
        }
        return $response;
    }
}
