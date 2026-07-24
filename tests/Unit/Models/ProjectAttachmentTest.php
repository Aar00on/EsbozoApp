<?php

namespace Tests\Unit\Models;

use App\Models\ProjectAttachment;
use PHPUnit\Framework\TestCase;

class ProjectAttachmentTest extends TestCase
{
    public function test_es_imagen_is_true_for_image_mime_types(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'image/png']);

        $this->assertTrue($attachment->esImagen());
    }

    public function test_es_imagen_is_false_for_non_image_mime_types(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => 'application/pdf']);

        $this->assertFalse($attachment->esImagen());
    }

    public function test_es_imagen_is_false_when_mime_type_is_null(): void
    {
        $attachment = new ProjectAttachment(['mime_type' => null]);

        $this->assertFalse($attachment->esImagen());
    }
}
