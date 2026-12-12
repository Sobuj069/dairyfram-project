<?php

namespace Tests\Feature;

use App\Models\Breed;
use App\Models\Customer;
use App\Models\Shed;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@dairyfarm.test')->firstOrFail();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_open_every_page(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin')->assertOk();

        $resourceSlugs = [
            'animal-types', 'breeds', 'sheds', 'units', 'expense-categories',
            'suppliers', 'customers', 'accounts', 'users', 'farms',
            'animals', 'batches', 'animal-purchases',
            'items', 'purchases', 'feed-formulas', 'feed-mix-logs', 'feed-consumptions', 'stock-movements', 'cost-entries',
            'vaccines', 'vaccinations', 'treatments', 'deaths',
            'heat-records', 'breeding-records', 'pregnancy-checks', 'births',
            'milk-records', 'milk-usages', 'egg-records',
            'sales', 'payments', 'expenses', 'transactions', 'capital-entries', 'loans', 'qurbani-animals',
            'employees', 'attendances', 'employee-advances', 'salary-payments',
            'activity-logs', 'sms-logs',
        ];

        foreach ($resourceSlugs as $slug) {
            $this->get("/admin/{$slug}")->assertOk();
        }

        $customPages = [
            'quick-milk-entry',
            'worker-quick-entry',
            'qr-tag-scanner',
            'daily-milk-billing',
            'salary-sheets-page',
            'animal-profit-loss-report',
            'batch-profit-loss-report',
            'financial-summary-report',
            'detailed-farm-reports',
            'database-backups-page',
            'farm-settings-page',
        ];

        foreach ($customPages as $page) {
            $this->get("/admin/{$page}")->assertOk();
        }

        $this->get('/admin/breeds/'.Breed::first()->id.'/edit')->assertOk();
        $this->get('/admin/sheds/'.Shed::first()->id.'/edit')->assertOk();
    }

    public function test_worker_role_restrictions_work(): void
    {
        $worker = User::factory()->create(['is_active' => true]);
        $worker->assignRole('worker');

        $this->actingAs($worker)->get('/admin/users')->assertForbidden();
        $this->actingAs($worker)->get('/admin/farms')->assertForbidden();
        $this->actingAs($worker)->get('/admin/sales')->assertForbidden();
        $this->actingAs($worker)->get('/admin/qurbani-animals')->assertForbidden();
        $this->actingAs($worker)->get('/admin/sms-logs')->assertForbidden();
        $this->actingAs($worker)->get('/admin/daily-milk-billing')->assertForbidden();
        $this->actingAs($worker)->get('/admin/salary-sheets-page')->assertForbidden();
        $this->actingAs($worker)->get('/admin/loans')->assertForbidden();
        $this->actingAs($worker)->get('/admin/activity-logs')->assertForbidden();
        $this->actingAs($worker)->get('/admin/database-backups-page')->assertForbidden();
        $this->actingAs($worker)->get('/admin/financial-summary-report')->assertForbidden();
        $this->actingAs($worker)->get('/admin/detailed-farm-reports')->assertForbidden();
        $this->actingAs($worker)->get('/admin/farm-settings-page')->assertForbidden();
        $this->actingAs($worker)->get('/admin/animals')->assertOk();
        $this->actingAs($worker)->get('/admin/quick-milk-entry')->assertOk();
        $this->actingAs($worker)->get('/admin/worker-quick-entry')->assertOk();
        $this->actingAs($worker)->get('/admin/qr-tag-scanner')->assertOk();
    }

    public function test_inactive_user_cannot_access_panel(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_locale_switcher_separates_english_and_bangla_cleanly(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/locale/en')->assertRedirect();
        $englishResponse = $this->get('/admin/animals')->assertOk();
        $englishResponse->assertDontSee('পশু');
        $englishResponse->assertDontSee('গরু');

        $this->get('/admin/locale/bn')->assertRedirect();
        $banglaResponse = $this->get('/admin/animals')->assertOk();
        $banglaResponse->assertSee('গরু ও ছাগল');

        $this->get('/admin/locale/en')->assertRedirect();
    }

    public function test_guest_login_page_shows_split_farm_layout_and_supports_locale_switch(): void
    {
        $response = $this->get('/admin/login')->assertOk();
        $response->assertSee('h-auth-split-root');
        $response->assertSee('login-farm-hero.jpg');
        $response->assertSee('dairyfarm-logo.png');
        $response->assertSee('Farm Operations Portal');
        $response->assertDontSee('Complete Cow, Goat, Duck');

        $this->from('/admin/login')->get('/admin/locale/bn')->assertRedirect('/admin/login');
        $bnResponse = $this->get('/admin/login')->assertOk();
        $bnResponse->assertSee('খামার পরিচালনা পোর্টাল');

        $this->from('/admin/login')->get('/admin/locale/en')->assertRedirect('/admin/login');
    }

    public function test_master_data_is_seeded(): void
    {
        $this->assertDatabaseHas('animal_types', ['name' => 'Cow', 'tracking_mode' => 'individual']);
        $this->assertDatabaseHas('animal_types', ['name' => 'Chicken', 'tracking_mode' => 'batch']);
        $this->assertSame(0, Customer::count());
        $this->assertTrue($this->admin()->hasRole('admin'));
    }

    public function test_topbar_theme_toggle_and_sidebar_logout_render_safely(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin')->assertOk();

        // Topbar uses the standalone toggle (never calls window.close()) and keeps user menu + sidebar logout accessible.
        $response->assertSee('h-theme-toggle-btn');
        $response->assertSee('fi-user-menu-trigger');
        $response->assertSee('h-sidebar-logout-btn');
        $response->assertSee(route('filament.admin.auth.logout'), false);

        $html = $response->getContent();
        $controlsPos = strpos($html, 'h-topbar-controls');
        $userMenuPos = strpos($html, 'fi-user-menu');
        $this->assertNotFalse($controlsPos);
        $this->assertNotFalse($userMenuPos);

        $controlsSegment = substr($html, $controlsPos, $userMenuPos - $controlsPos);
        $this->assertStringNotContainsString('close()', $controlsSegment);
    }
}
