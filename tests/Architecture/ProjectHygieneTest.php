<?php

namespace Tests\Architecture;

class ProjectHygieneTest extends ArchitectureTestCase
{
    public function test_env_is_only_read_in_config_files(): void
    {
        $files = array_merge(
            $this->phpFilesIn(app_path()),
            $this->phpFilesIn(base_path('routes')),
            $this->phpFilesIn(base_path('database')),
            $this->phpFilesIn(resource_path('views')),
        );

        $this->assertSame([], $this->filesMatching($files, ['/(?<![\w>:])env\(/']), 'Use config() outside config files.');
    }

    public function test_no_debugging_calls_are_left_in_the_code(): void
    {
        $files = array_merge($this->phpFilesIn(app_path()), $this->phpFilesIn(base_path('routes')), $this->phpFilesIn(resource_path('views')));

        $this->assertSame([], $this->filesMatching($files, ['/(?<![\w>:$])(dd|dump|ddd|ray|var_dump|print_r)\(/']));
    }

    public function test_every_migration_has_an_up_and_a_down_method(): void
    {
        $offenders = [];

        foreach ($this->phpFilesIn(database_path('migrations')) as $file) {
            $source = (string) file_get_contents($file);

            if (! str_contains($source, 'function up(') || ! str_contains($source, 'function down(')) {
                $offenders[] = basename($file);
            }
        }

        $this->assertNotEmpty($this->phpFilesIn(database_path('migrations')));
        $this->assertSame([], $offenders);
    }
}
