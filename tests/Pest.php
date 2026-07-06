<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| El paquete pestphp/pest-plugin-laravel todavía no soporta Laravel 13
| (requiere ^11 o ^12), así que enlazamos Tests\TestCase manualmente aquí.
| RefreshDatabase se aplica a los tests de Feature, que son los que tocan
| la base de datos para las reglas de negocio.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

function something()
{
    // ..
}
