<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_guests_can_open_the_landing_page_and_public_navigation(): void
    {
        $home = $this->get('/')->assertOk()->assertViewIs('marketing.home');

        foreach ([
            '/features' => 'marketing.features',
            '/pricing' => 'marketing.pricing',
            '/about' => 'marketing.about',
            '/contact' => 'marketing.contact',
            '/privacy-policy' => 'marketing.privacy',
            '/terms-and-conditions' => 'marketing.terms',
            '/data-deletion-instructions' => 'marketing.data-deletion',
            '/login' => 'admin.auth.login',
        ] as $path => $view) {
            $home->assertSee('href="'.url($path).'"', false);
            $this->get($path)->assertOk()->assertViewIs($view);
        }
    }

    public function test_guest_contact_form_reaches_validation(): void
    {
        $this->from('/contact')->post('/contact', [])
            ->assertRedirect('/contact')
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
    }

    public function test_panel_routes_still_require_login(): void
    {
        foreach (['/dashboard', '/admin', '/admin/whatsapp/dashboard', '/admin/whatsapp/settings'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }

        $this->get('/app/settings')->assertRedirect('/admin/whatsapp/settings');
    }

    public function test_non_admin_cannot_enter_the_admin_panel(): void
    {
        $this->actingAs(new User(['role' => User::ROLE_CUSTOMER]));
        $this->get('/')->assertOk()->assertDontSee('href="'.url('/admin').'"', false);
        $this->get('/admin/whatsapp/dashboard')->assertForbidden();
    }

    public function test_admin_goes_to_dashboard_until_logout(): void
    {
        $this->actingAs(new User(['role' => User::ROLE_ADMIN]));
        $this->get('/')->assertRedirect('/admin/whatsapp/dashboard');
        $this->post('/admin/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/')->assertOk()->assertViewIs('marketing.home');
    }
}
