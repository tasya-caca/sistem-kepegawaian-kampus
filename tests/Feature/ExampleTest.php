<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_awal_mengarahkan_ke_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }
}
