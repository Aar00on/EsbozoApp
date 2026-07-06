<?php

use App\Models\Client;
use App\Models\Project;

/**
 * Project::status es un accessor calculado con esta precedencia exacta:
 *   1. due_date pasada y progreso < 100 => Atrasado
 *   2. in_review => Revisión
 *   3. progreso = 0 => Pendiente
 *   4. progreso 1-99 => En progreso
 *   5. progreso = 100 => Completado
 */
function projectWith(array $attributes): Project
{
    $client = Client::factory()->create();

    return Project::factory()->create(array_merge([
        'client_id' => $client->id,
    ], $attributes));
}

test('un proyecto con due_date pasada y progreso incompleto está Atrasado', function () {
    $project = projectWith([
        'due_date' => now()->subDay(),
        'in_review' => false,
        'progress' => 40,
    ]);

    expect($project->status)->toBe('Atrasado');
});

test('due_date pasada gana incluso si in_review es true (precedencia 1 sobre 2)', function () {
    $project = projectWith([
        'due_date' => now()->subDay(),
        'in_review' => true,
        'progress' => 40,
    ]);

    expect($project->status)->toBe('Atrasado');
});

test('un proyecto marcado in_review está en Revisión si no está atrasado', function () {
    $project = projectWith([
        'due_date' => now()->addWeek(),
        'in_review' => true,
        'progress' => 40,
    ]);

    expect($project->status)->toBe('Revisión');
});

test('un proyecto sin hitos completados (progreso 0) y sin atraso/revisión está Pendiente', function () {
    $project = projectWith([
        'due_date' => now()->addWeek(),
        'in_review' => false,
        'progress' => 0,
    ]);

    expect($project->status)->toBe('Pendiente');
});

test('un proyecto con progreso entre 1 y 99 está En progreso', function () {
    $project = projectWith([
        'due_date' => now()->addWeek(),
        'in_review' => false,
        'progress' => 55,
    ]);

    expect($project->status)->toBe('En progreso');
});

test('un proyecto con progreso 100 está Completado', function () {
    $project = projectWith([
        'due_date' => now()->addWeek(),
        'in_review' => false,
        'progress' => 100,
    ]);

    expect($project->status)->toBe('Completado');
});

test('progreso 100 con due_date pasada no cuenta como Atrasado (regla exige progreso < 100)', function () {
    $project = projectWith([
        'due_date' => now()->subDay(),
        'in_review' => false,
        'progress' => 100,
    ]);

    expect($project->status)->toBe('Completado');
});

test('due_date de hoy todavía no se considera pasada', function () {
    $project = projectWith([
        'due_date' => now()->startOfDay(),
        'in_review' => false,
        'progress' => 40,
    ]);

    expect($project->status)->not->toBe('Atrasado');
});
