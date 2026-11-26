<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_to_dashboard_and_login_page_is_accessible(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/login')->assertOk();
    }
}
