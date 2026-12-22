<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_fields_have_an_eye_button_and_other_fields_do_not(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-toggle-password'));
        $this->assertStringContainsString('favicon.ico?v=2', $html);
    }
}
