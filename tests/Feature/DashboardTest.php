<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_the_adminlte_layout(): void
    {
        $response = $this->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('SIM-SERTI KOMSINDO')
            ->assertSee('Sistem Informasi Manajemen Sertifikasi Kompetensi')
            ->assertSee('Status Fondasi Aplikasi')
            ->assertSee('layout-fixed', false)
            ->assertSee('app-sidebar', false)
            ->assertSee('Dashboard')
            ->assertSee(route('health'));
    }

    public function test_dashboard_lists_sprint_one_module_placeholders(): void
    {
        $response = $this->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('User Management')
            ->assertSee('Partner Management')
            ->assertSee('TUK Management')
            ->assertSee('Scheme Management')
            ->assertSee('Applicant Management')
            ->assertSee('Registration')
            ->assertSee('Assessment')
            ->assertSee('Scheduling')
            ->assertSee('Certification')
            ->assertSee('Reporting')
            ->assertSee('Notification');
    }
}
