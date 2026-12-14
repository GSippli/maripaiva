<?php

use Illuminate\Support\Facades\Route;

/*
| Todas as rotas abaixo passam pelo middleware IdentificarTenant (bootstrap/app.php):
| o cliente é definido pelo domínio acessado.
*/

Route::view('/', 'publico.inicio')->name('inicio');
