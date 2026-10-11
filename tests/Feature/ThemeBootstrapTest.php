<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_ships_anti_foc_theme_script(): void
    {
        $response = $this->get('/login');

        $response->assertOk();

        // Kunci persistensi harus sama dengan useTheme.ts ('theme').
        $response->assertSee("var STORAGE_KEY = 'theme';", false);
        // Script anti-FOUC menginisialisasi window.__THEME_INITIAL.
        $response->assertSee('window.__THEME_INITIAL', false);
        // Preferensi OS dibaca sebelum render pertama.
        $response->assertSee('prefers-color-scheme: dark', false);
        // Class .dark dipasang/dicabut berdasarkan resolusi.
        $response->assertSee("classList.add('dark')", false);
        $response->assertSee("classList.remove('dark')", false);
    }

    public function test_dark_variant_is_class_based_in_tailwind_source(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('@custom-variant dark', $css);
        $this->assertStringNotContainsString('prefers-color-scheme', $css);
    }

    public function test_theme_composable_uses_same_storage_key_and_class_target(): void
    {
        $source = file_get_contents(resource_path('js/composables/useTheme.ts'));

        $this->assertStringContainsString("THEME_STORAGE_KEY = 'theme'", $source);
        $this->assertStringContainsString("classList.toggle('dark'", $source);
        // Watcher harus berada di detached scope agar selamat dari navigasi Inertia.
        $this->assertStringContainsString('effectScope(true)', $source);
    }
}
