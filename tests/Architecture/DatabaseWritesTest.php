<?php

namespace Tests\Architecture;

class DatabaseWritesTest extends ArchitectureTestCase
{
    /**
     * @return list<string>
     */
    private function filesOutsideActions(): array
    {
        return array_values(array_filter(
            $this->phpFilesIn(app_path()),
            fn (string $file) => ! str_starts_with($file, app_path('Actions').DIRECTORY_SEPARATOR),
        ));
    }

    public function test_only_actions_write_to_the_database(): void
    {
        $offenders = $this->filesMatching($this->filesOutsideActions(), [
            '/->(save|saveQuietly|delete|forceDelete|update|updateOrInsert|insert|insertOrIgnore|upsert|increment|decrement|truncate|restore)\(/',
            '/::(create|forceCreate|firstOrCreate|updateOrCreate|insert|destroy)\(/',
            '/DB::(insert|update|delete|statement|unprepared)\(/',
        ]);

        $this->assertSame([], $offenders, 'Database writes belong in app/Actions.');
    }

    public function test_nothing_uses_mass_assignment(): void
    {
        $offenders = $this->filesMatching($this->phpFilesIn(app_path()), [
            '/::(create|forceCreate|firstOrCreate|updateOrCreate|insert)\(/',
            '/->(fill|forceFill|createMany|updateOrInsert)\(/',
        ]);

        $this->assertSame([], $offenders, 'Set each attribute explicitly and call save().');
    }

    public function test_the_query_builder_is_never_used_to_write(): void
    {
        $offenders = $this->filesMatching($this->phpFilesIn(app_path()), [
            '/DB::table\([^)]*\)(?:\s*->\s*\w+\([^)]*\))*\s*->\s*(insert|insertGetId|insertOrIgnore|update|updateOrInsert|upsert|delete|truncate|increment|decrement)\(/s',
        ]);

        $this->assertSame([], $offenders, 'Use Eloquent models for writes.');
    }
}
