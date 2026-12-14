<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected View $view;
    protected Session $session;

    public function __construct(View $view, Session $session)
    {
        $this->view = $view;
        $this->session = $session;
    }

    protected function render(string $template, array $data = [], ?string $layout = null, bool $noStore = true): Response
    {
        $data['flashes'] = $this->pullArray('_flashes');
        $data['errors'] = $data['errors'] ?? $this->pullArray('_errors');
        $data['old'] = $data['old'] ?? $this->pullArray('_old');
        $html = $this->view->render($template, $data, $layout);
        $response = (new Response())->html($html);
        return $noStore ? $response->noStore() : $response;
    }

    protected function redirect(string $path, ?string $flashType = null, ?string $flashMessage = null): Response
    {
        if ($flashType !== null && $flashMessage !== null) {
            $flashes = $this->session->get('_flashes', []);
            $flashes = is_array($flashes) ? $flashes : [];
            $flashes[] = ['type' => $flashType, 'message' => $flashMessage];
            $this->session->set('_flashes', $flashes);
        }
        return (new Response())->redirect($path, 303);
    }

    protected function redirectWithErrors(string $path, array $errors, array $old = []): Response
    {
        $this->session->set('_errors', $errors);
        $this->session->set('_old', $old);
        return (new Response())->redirect($path, 303);
    }

    private function pullArray(string $key): array
    {
        $value = $this->session->get($key, []);
        $this->session->remove($key);
        return is_array($value) ? $value : [];
    }
}
