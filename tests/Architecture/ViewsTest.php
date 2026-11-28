<?php

namespace Tests\Architecture;

use Illuminate\View\Component;

class ViewsTest extends ArchitectureTestCase
{
    /**
     * @return list<string>
     */
    private function bladeFiles(string $directory): array
    {
        $files = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    public function test_no_view_contains_php_blocks_or_database_calls(): void
    {
        $files = $this->bladeFiles(resource_path('views'));

        $offenders = $this->filesMatching($files, ['/@php/', '/<\?php/', '/\bDB::/', '/::query\(/']);

        $this->assertNotEmpty($files);
        $this->assertSame([], $offenders);
    }

    public function test_no_view_formats_dates_itself(): void
    {
        $offenders = $this->filesMatching($this->bladeFiles(resource_path('views')), ['/Carbon::parse/', '/->format\(/']);

        $this->assertSame([], $offenders);
    }

    public function test_every_component_view_has_a_class_and_none_use_props(): void
    {
        $views = $this->bladeFiles(resource_path('views/components'));
        $classes = array_map(fn (string $class) => (string) (new \ReflectionClass($class))->getShortName(), $this->classesIn('View/Components'));

        $missing = [];

        foreach ($views as $view) {
            $name = basename($view, '.blade.php');
            $expected = str_replace(' ', '', ucwords(str_replace('-', ' ', $name)));

            if (! in_array($expected, $classes, true)) {
                $missing[] = $name;
            }
        }

        $this->assertNotEmpty($views);
        $this->assertSame([], $missing);
        $this->assertSame([], $this->filesMatching($views, ['/@props/']));
    }

    public function test_every_component_class_extends_the_base_component(): void
    {
        $offenders = array_filter($this->classesIn('View/Components'), fn (string $class) => ! is_subclass_of($class, Component::class));

        $this->assertSame([], array_values($offenders));
    }
}
