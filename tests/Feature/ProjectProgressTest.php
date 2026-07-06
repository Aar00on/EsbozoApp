<?php

use App\Models\Client;
use App\Models\Milestone;
use App\Models\Project;

/**
 * Project::progress se recalcula (evento de modelo) cada vez que cambian los
 * Milestone del proyecto: crear, marcar/desmarcar is_completed, eliminar.
 * Fórmula: hitos completados / total hitos * 100 (0 hitos => 0%).
 */
function projectWithoutMilestones(): Project
{
    $client = Client::factory()->create();

    return Project::factory()->create(['client_id' => $client->id]);
}

test('un proyecto sin hitos tiene progreso 0', function () {
    $project = projectWithoutMilestones();

    expect($project->fresh()->progress)->toBe(0);
});

test('crear un hito recalcula el progreso del proyecto', function () {
    $project = projectWithoutMilestones();

    Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);
    Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => true]);

    expect($project->fresh()->progress)->toBe(50);
});

test('marcar un hito como completado recalcula el progreso al alza', function () {
    $project = projectWithoutMilestones();

    $milestoneA = Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);
    Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);

    expect($project->fresh()->progress)->toBe(0);

    $milestoneA->update(['is_completed' => true]);

    expect($project->fresh()->progress)->toBe(50);
});

test('desmarcar un hito completado recalcula el progreso a la baja', function () {
    $project = projectWithoutMilestones();

    $milestoneA = Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => true]);
    Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => true]);

    expect($project->fresh()->progress)->toBe(100);

    $milestoneA->update(['is_completed' => false]);

    expect($project->fresh()->progress)->toBe(50);
});

test('eliminar un hito recalcula el progreso sobre los hitos restantes', function () {
    $project = projectWithoutMilestones();

    $incompleto = Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => false]);
    Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => true]);

    expect($project->fresh()->progress)->toBe(50);

    $incompleto->delete();

    expect($project->fresh()->progress)->toBe(100);
});

test('eliminar todos los hitos deja el progreso en 0', function () {
    $project = projectWithoutMilestones();

    $milestone = Milestone::factory()->create(['project_id' => $project->id, 'is_completed' => true]);

    expect($project->fresh()->progress)->toBe(100);

    $milestone->delete();

    expect($project->fresh()->progress)->toBe(0);
});
