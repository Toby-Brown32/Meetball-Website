<?php

namespace Tests\Architecture;

use App\Actions\BaseAction;

class ActionsAndServicesTest extends ArchitectureTestCase
{
    /**
     * @return list<class-string>
     */
    private function actions(): array
    {
        return array_values(array_filter($this->classesIn('Actions'), fn (string $class) => $class !== BaseAction::class));
    }

    public function test_every_action_extends_base_action_is_named_with_the_action_suffix_and_has_a_handle_method(): void
    {
        $offenders = [];

        foreach ($this->actions() as $class) {
            if (! is_subclass_of($class, BaseAction::class) || ! str_ends_with($class, 'Action') || ! method_exists($class, 'handle')) {
                $offenders[] = $class;
            }
        }

        $this->assertSame([], $offenders, 'Actions extend BaseAction, end in Action and implement handle().');
    }

    public function test_actions_are_called_with_run_never_instantiated_or_invoked(): void
    {
        $offenders = $this->filesMatching($this->phpFilesIn(app_path()), ['/\bnew\s+\w*Action\b/', '/\$\w*[aA]ction\s*\(/']);

        $this->assertSame([], $offenders);
    }

    public function test_services_are_named_with_the_service_suffix_and_never_instantiated_in_app_code(): void
    {
        $misnamed = array_filter($this->classesIn('Services'), fn (string $class) => ! str_ends_with($class, 'Service'));
        $instantiated = $this->filesMatching($this->phpFilesIn(app_path()), ['/\bnew\s+\w*Service\b/']);

        $this->assertSame([], array_values($misnamed));
        $this->assertSame([], $instantiated, 'Resolve services through the container.');
    }

    public function test_services_never_write_to_the_database(): void
    {
        $offenders = $this->filesMatching($this->phpFilesIn(app_path('Services')), $this->writePatterns());

        $this->assertSame([], $offenders, 'Writes belong in actions.');
    }

    /**
     * @return list<string>
     */
    private function writePatterns(): array
    {
        return [
            '/->(save|saveQuietly|delete|forceDelete|update|updateOrInsert|insert|insertOrIgnore|upsert|increment|decrement|truncate|restore)\(/',
            '/::(create|forceCreate|firstOrCreate|updateOrCreate|insert|destroy)\(/',
            '/DB::(insert|update|delete|statement|unprepared)\(/',
        ];
    }
}
