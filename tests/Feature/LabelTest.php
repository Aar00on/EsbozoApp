<?php

use App\Models\Label;

test('chipClasses devuelve color_classes cuando no hay hex_color', function () {
    $label = Label::factory()->create(['color_classes' => 'bg-red-50 text-red-600', 'hex_color' => null]);

    expect($label->chipClasses())->toBe('bg-red-50 text-red-600');
    expect($label->chipStyle())->toBe('');
});

test('chipClasses queda vacío y chipStyle manda cuando hay hex_color', function () {
    $label = Label::factory()->create(['color_classes' => 'bg-red-50 text-red-600', 'hex_color' => '#00ff00']);

    expect($label->chipClasses())->toBe('');
    expect($label->chipStyle())->toContain('#00ff00');
});
