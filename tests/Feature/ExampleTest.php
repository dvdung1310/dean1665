<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_available(): void
    {
        $this->seed();
        $this->get('/')->assertOk();
        $this->get('/gioi-thieu')->assertOk();
        $this->get('/tin-tuc-su-kien')->assertOk();
        $this->get('/lien-he')->assertOk();
    }
}
