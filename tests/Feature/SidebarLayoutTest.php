<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

class SidebarLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Route::middleware('web')->get('/_sidebar-test', function () {
            return view('layouts.app', [
                'slot' => new HtmlString('<div class="test-content">Page content</div>'),
            ]);
        });

        Route::middleware('web')->get('/dashboard/spmb/_sidebar-test', function () {
            return view('layouts.app', [
                'slot' => new HtmlString('<div class="test-content">Page content</div>'),
            ]);
        });

        Route::middleware('web')->get('/dashboard/report/_sidebar-test', function () {
            return view('layouts.app', [
                'slot' => new HtmlString('<div class="test-content">Page content</div>'),
            ]);
        });
    }

    private function user(string $role = 'Admin'): User
    {
        $user = new User([
            'name' => 'Aisyah Admin',
            'email' => 'admin@example.test',
            'roles' => $role,
            'status' => 'Active',
        ]);
        $user->id = 1;
        $user->email_verified_at = now();

        return $user;
    }

    public function test_layout_renders_accessible_sidebar_header_logo_and_toggle_controls(): void
    {
        $response = $this->actingAs($this->user())->get('/_sidebar-test');

        $response->assertOk();
        $html = $response->getContent();

        foreach (['app-sidebar', 'sidebar-toggle', 'sidebar-close', 'sidebar-open', 'sidebar-backdrop'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'), "Expected exactly one #{$id}.");
        }
        $this->assertStringNotContainsString('id="toggle-navbar"', $html);

        $response->assertSee('class="sidebar-logo-img sidebar-logo-full"', false);
        $response->assertSee('class="sidebar-logo-img sidebar-logo-emblem"', false);
        $response->assertSee('src="' . url('/assets/img/global/logo.png') . '"', false);
        $response->assertSee('src="' . url('/assets/img/global/logo-emblem.png') . '"', false);
        $response->assertDontSee('/assets/img/global/logo.svg', false);
        $response->assertSee('id="sidebar-toggle"', false);
        $response->assertSee('aria-controls="app-sidebar"', false);
        $response->assertSee('aria-expanded="true"', false);
        $response->assertSee('aria-label="Collapse sidebar"', false);
        $response->assertSee('aria-label="Close navigation menu"', false);
        $response->assertSee('class="sidebar-open"', false);
        $response->assertSee('aria-label="Open navigation menu"', false);
        $response->assertSee('class="sidebar-header"', false);
        $response->assertSee('class="sidebar-footer"', false);
        $response->assertSee('class="sidebar-user-name"', false);
        $response->assertSee('Aisyah Admin');
        $response->assertSee('action="' . route('logout') . '"', false);
        $response->assertSee('class="sidebar-item sidebar-logout"', false);

        $this->assertMatchesRegularExpression('/<a\b[^>]*class="sidebar-logo"[^>]*>(.*?)<\/a>/s', $html);
        preg_match('/<a\b[^>]*class="sidebar-logo"[^>]*>(.*?)<\/a>/s', $html, $matches);
        $this->assertStringNotContainsString('<button', $matches[1], 'Logo anchor must not wrap the toggle button.');
    }

    public function test_sidebar_state_script_and_clean_js_contract(): void
    {
        $response = $this->actingAs($this->user())->get('/_sidebar-test');

        $response->assertOk();
        $response->assertSee("localStorage.getItem('spp-sidebar-collapsed')", false);
        $response->assertSee("localStorage.setItem(SIDEBAR_STORAGE_KEY", false);
        $response->assertSee("document.documentElement.classList.add('sidebar-collapsed')", false);
        $response->assertSee("desktopToggle.setAttribute('aria-expanded'", false);
        $response->assertSee("desktopToggle.setAttribute('title', label)", false);
        $response->assertSee("window.matchMedia('(min-width: 1200px)')", false);
        $response->assertSee("body.classList.add('sidebar-drawer-open')", false);
        $response->assertSee("body.classList.remove('sidebar-drawer-open')", false);
        $response->assertSee("event.key === 'Escape'", false);
        $response->assertSee("const label = item.querySelector(':scope > span');", false);
        $response->assertSee("const rect = item.getBoundingClientRect();", false);
        $response->assertSee("label.style.top = (rect.top + rect.height / 2) + 'px';", false);
        $response->assertSee("label.style.left = (rect.right + 12) + 'px';", false);
        $response->assertSee("item.addEventListener('pointerenter'", false);
        $response->assertSee("item.addEventListener('focusin'", false);
        $response->assertSee("const SIDEBAR_TOOLTIP_SUPPRESSED = 'sidebar-tooltip-suppressed';", false);
        $response->assertSee("sidebarScroll.addEventListener('scroll', repositionSidebarTooltips", false);
        $response->assertSee("window.addEventListener('scroll', repositionSidebarTooltips", false);
        $response->assertSee("window.addEventListener('resize', repositionSidebarTooltips)", false);
        $response->assertSee("item.matches(':hover') || item.matches(':focus-visible')", false);
        $response->assertSee("rect.bottom <= viewportTop || rect.top >= viewportBottom", false);
        $response->assertSee('class="app-main"', false);
        $response->assertSee('class="sidebar-backdrop"', false);
        $response->assertDontSee('col-navbar', false);
        $response->assertDontSee('col-xl-9', false);
        $response->assertDontSee('screen-cover', false);
        $response->assertDontSee('toggleNavbar', false);
        $response->assertDontSee('toggleActive', false);
    }

    public function test_report_group_is_collapsible_and_auto_opens_on_report_routes(): void
    {
        $response = $this->actingAs($this->user())->get('/_sidebar-test');

        $response->assertOk();
        $response->assertSee('class="sidebar-group-toggle sidebar-title"', false);
        $response->assertSee('aria-controls="sidebar-report-items"', false);
        $response->assertSee('id="sidebar-report-items"', false);
        $response->assertSee('aria-expanded="false"', false);
        $this->assertDoesNotMatchRegularExpression('/class="sidebar-group is-open"/', $response->getContent());

        $reportResponse = $this->actingAs($this->user())->get('/dashboard/report/_sidebar-test');

        $reportResponse->assertOk();
        $reportResponse->assertSee('class="sidebar-group is-open"', false);
        $reportResponse->assertSee('aria-expanded="true"', false);
    }

    public function test_active_menu_highlight_remains_server_side_and_role_visibility_is_unchanged(): void
    {
        $spmbResponse = $this->actingAs($this->user())->get('/dashboard/spmb/_sidebar-test');

        $spmbResponse->assertOk();
        $this->assertMatchesRegularExpression(
            '/href="[^"]*dashboard\/spmb"[^>]*class="sidebar-item active"/',
            $spmbResponse->getContent()
        );
        $spmbResponse->assertDontSee('onclick="toggleActive(this)"', false);

        $userResponse = $this->actingAs($this->user('User'))->get('/_sidebar-test');
        $userResponse->assertOk();
        $userResponse->assertSee('Transaksi Siswa');
        $userResponse->assertDontSee('Data Siswa');
        $userResponse->assertDontSee('Data Pengguna');

        $adminResponse = $this->actingAs($this->user('Admin'))->get('/_sidebar-test');
        $adminResponse->assertOk();
        $adminResponse->assertSee('Data Siswa');
        $adminResponse->assertDontSee('Data Pengguna');

        $superAdminResponse = $this->actingAs($this->user('Super Admin'))->get('/_sidebar-test');
        $superAdminResponse->assertOk();
        $superAdminResponse->assertSee('Data Pengguna');
    }

    public function test_stylesheet_defines_desktop_rail_and_mobile_drawer_rules_in_sync_with_scss(): void
    {
        $css = file_get_contents(public_path('css/style.css'));
        $scss = file_get_contents(public_path('css/style.scss'));

        foreach ([$css, $scss] as $source) {
            $this->assertStringContainsString('--sidebar-width: 250px;', $source);
            $this->assertStringContainsString('--sidebar-collapsed-width: 76px;', $source);
            $this->assertStringContainsString('height: var(--sidebar-header-height);', $source);
            $this->assertStringContainsString('padding: 14px 16px;', $source);
            $this->assertStringContainsString('max-height: 40px;', $source);
            $this->assertStringContainsString('max-width: 170px;', $source);
            $this->assertStringContainsString('object-fit: contain;', $source);
            $this->assertStringContainsString('min-width: 1200px', $source);
            $this->assertStringContainsString('sidebar-drawer-open', $source);
            $this->assertStringContainsString('translateX(-100%)', $source);
            $this->assertStringContainsString('width: 44px;', $source);
            $this->assertMatchesRegularExpression(
                '/html\.sidebar-collapsed \.sidebar-logo-emblem \{[^}]*max-height: 32px;[^}]*object-fit: contain;/s',
                $source
            );

            $this->assertStringContainsString('html.sidebar-collapsed .sidebar-item > span {', $source);
            $this->assertStringContainsString('position: fixed;', $source);
            $this->assertStringContainsString('top: 0;', $source);
            $this->assertStringContainsString('left: calc(var(--sidebar-collapsed-width) + 12px);', $source);
            $this->assertStringContainsString('transform: translateY(-50%);', $source);
            $this->assertStringContainsString('visibility: hidden;', $source);
            $this->assertStringNotContainsString('top: auto;', $source);
            $this->assertStringContainsString(
                'html.sidebar-collapsed .sidebar-item:focus-visible:not(.sidebar-tooltip-suppressed) > span {',
                $source
            );
            $this->assertStringContainsString(
                '@media (min-width: 1200px) and (hover: hover) and (pointer: fine) {',
                $source
            );
            $this->assertStringContainsString(
                'html.sidebar-collapsed .sidebar-item:hover:not(.sidebar-tooltip-suppressed) > span {',
                $source
            );
            $this->assertMatchesRegularExpression(
                '/@media \(min-width: 1200px\) and \(hover: hover\) and \(pointer: fine\) \{[^}]*\{[^}]*opacity: 1;[^}]*visibility: visible;/s',
                $source
            );
        }
    }

    public function test_sidebar_items_reuse_existing_label_spans_for_collapsed_tooltips(): void
    {
        $response = $this->actingAs($this->user())->get('/_sidebar-test');
        $response->assertOk();

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML($response->getContent());
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
        $items = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " sidebar-item ")]'
        );

        $this->assertGreaterThan(0, $items->length);

        foreach ($items as $item) {
            $label = trim($item->getAttribute('aria-label'));
            $this->assertNotSame('', $label, 'Sidebar item must expose an accessible label.');
            $this->assertSame($label, trim($item->getAttribute('title')), 'Sidebar item title must match its label.');

            $labels = $xpath->query('./span', $item);
            $this->assertSame(1, $labels->length, 'Sidebar item must contain exactly one label span.');
            $this->assertSame($label, trim($labels->item(0)->textContent));
        }
    }

    public function test_broadcast_sidebar_entry_is_removed_and_routes_are_disabled(): void
    {
        foreach (['Admin', 'Super Admin', 'User'] as $role) {
            $response = $this->actingAs($this->user($role))->get('/_sidebar-test');
            $response->assertOk();
            $response->assertDontSee('Pesan Broadcast');
            $response->assertDontSee('dashboard/broadcast');
        }

        foreach ([
            'broadcast.index',
            'broadcast.store',
            'broadcast.all',
            'broadcast.create',
            'broadcast.show',
            'broadcast.edit',
            'broadcast.update',
            'broadcast.destroy',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route {$routeName} should not be registered.");
        }

        $admin = $this->user('Admin');
        $this->actingAs($admin)->get('/dashboard/broadcast')->assertNotFound();
        $this->actingAs($admin)->post('/dashboard/broadcast')->assertNotFound();
        $this->actingAs($admin)->post('/dashboard/broadcast/all')->assertNotFound();
    }

    public function test_app_and_guest_layouts_link_favicon_assets_that_exist(): void
    {
        $response = $this->actingAs($this->user())->get('/_sidebar-test');
        $response->assertOk();

        $guestHtml = view('layouts.guest', [
            'slot' => new HtmlString('<div class="test-login">Login</div>'),
        ])->render();

        foreach ([$response->getContent(), $guestHtml] as $html) {
            $this->assertStringContainsString('<link rel="icon" href="' . asset('favicon.ico') . '" sizes="any">', $html);
            $this->assertStringContainsString('<link rel="icon" type="image/png" sizes="32x32" href="' . asset('favicon-32x32.png') . '">', $html);
            $this->assertStringContainsString('<link rel="apple-touch-icon" sizes="180x180" href="' . asset('apple-touch-icon.png') . '">', $html);
        }

        foreach (['favicon.ico', 'favicon-32x32.png', 'apple-touch-icon.png', 'assets/img/global/logo-emblem.png'] as $asset) {
            $path = public_path($asset);
            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path), "Expected {$asset} to be non-empty.");
        }
    }
}
