<?php

namespace Tests\Architecture;

use ReflectionClass;
use Tests\TestCase;

abstract class ArchitectureTestCase extends TestCase
{
    /**
     * @return list<class-string>
     */
    protected function classesIn(string $directoryInsideApp): array
    {
        $classes = [];

        $directory = app_path(str_replace('/', DIRECTORY_SEPARATOR, $directoryInsideApp));

        foreach ($this->phpFilesIn($directory) as $file) {
            $relative = substr($file, strlen(app_path()) + 1, -4);
            $class = 'App\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);

            if (class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    /**
     * @param  class-string  $class
     */
    protected function isConcrete(string $class): bool
    {
        return ! (new ReflectionClass($class))->isAbstract();
    }

    /**
     * @return list<string>
     */
    protected function phpFilesIn(string $directory): array
    {
        $files = [];

        if (! is_dir($directory)) {
            return $files;
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * @param  list<string>  $files
     * @param  list<string>  $patterns
     * @return list<string>
     */
    protected function filesMatching(array $files, array $patterns): array
    {
        $offenders = [];

        foreach ($files as $file) {
            $source = (string) file_get_contents($file);

            foreach ($patterns as $pattern) {
                if (preg_match_all($pattern, $source, $matches, PREG_OFFSET_CAPTURE)) {
                    foreach ($matches[0] as [$text, $offset]) {
                        $line = substr_count(substr($source, 0, $offset), "\n") + 1;
                        $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file).':'.$line.' '.trim($text);
                    }
                }
            }
        }

        return $offenders;
    }
}
