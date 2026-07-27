<?php

use App\Models\BoardColumn;

test('meta usa la paleta curada cuando no hay hex_color', function () {
    $columna = BoardColumn::factory()->create(['color' => 'blue', 'hex_color' => null]);

    $meta = $columna->meta();

    expect($meta['dot'])->toBe('bg-blue-500');
    expect($meta['dotStyle'])->toBe('');
});

test('meta usa el color libre cuando hay hex_color, sin clases Tailwind', function () {
    $columna = BoardColumn::factory()->create(['color' => 'blue', 'hex_color' => '#123456']);

    $meta = $columna->meta();

    expect($meta['dot'])->toBe('');
    expect($meta['dotStyle'])->toBe('background-color: #123456;');
    expect($meta['headerStyle'])->toBe('color: #123456;');
    expect($meta['borderStyle'])->toBe('border-top-color: #123456;');
});
