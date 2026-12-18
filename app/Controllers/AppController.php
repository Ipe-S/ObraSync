<?php
/**
 * SGR - App Controller
 * Sirve la vista principal (shell de la SPA).
 */

namespace App\Controllers;

class AppController extends BaseController
{
    /**
     * Renderizar vista principal
     */
    public function index(): void
    {
        $this->response->view('app.index');
    }
}
