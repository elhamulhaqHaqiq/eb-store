<?php
namespace App\Controllers;

use App\Core\{Request, Response, Session, View};

abstract class BaseController
{
    protected function view(string $view, array $data = [], ?string $layout = 'layouts/shop'): void
    {
        View::send($view, $data, $layout);
    }

    protected function fail(string $key, string $redirectTo): void
    {
        Session::flash('error', t($key));
        Response::redirect($redirectTo);
    }

    protected function json($data, int $status = 200): void
    {
        Response::json($data, $status);
    }
}
