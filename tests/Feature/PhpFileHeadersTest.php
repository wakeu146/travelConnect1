<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhpFileHeadersTest extends TestCase
{
    public function test_login_response_includes_cache_control_and_session_cookie_headers(): void
    {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertHeader('Cache-Control');

        $sessionCookies = array_filter(
            $response->headers->all('set-cookie'),
            fn (string $cookie): bool => str_starts_with($cookie, config('session.cookie').'='),
        );

        $this->assertNotEmpty($sessionCookies, 'The login response must set the session cookie.');
    }

    public function test_non_blade_php_files_in_application_directories_start_with_php_opening_tag(): void
    {
        $directories = ['app', 'routes', 'config', 'bootstrap', 'database', 'lang'];

        foreach ($directories as $directory) {
            foreach (File::allFiles(base_path($directory)) as $file) {
                if ($file->getExtension() !== 'php' || str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }

                $this->assertStringStartsWith(
                    '<?php',
                    File::get($file->getPathname()),
                    $file->getRelativePathname().' must begin with <?php and contain no leading bytes.',
                );
            }
        }
    }
}
