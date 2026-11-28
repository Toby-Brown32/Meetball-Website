<?php

namespace Tests\Architecture;

use App\Models\BaseModel;
use App\Models\User;

class ModelsTest extends ArchitectureTestCase
{
    /**
     * @return list<class-string>
     */
    private function models(): array
    {
        return array_values(array_filter($this->classesIn('Models'), fn (string $class) => $class !== BaseModel::class));
    }

    public function test_every_model_extends_base_model_except_the_authenticatable_user(): void
    {
        $offenders = array_filter($this->models(), fn (string $class) => $class !== User::class && ! is_subclass_of($class, BaseModel::class));

        $this->assertSame([], array_values($offenders), 'These models must extend BaseModel.');
    }

    public function test_no_model_allows_mass_assignment(): void
    {
        $offenders = array_filter($this->models(), fn (string $class) => (new $class)->getFillable() !== []);

        $this->assertSame([], array_values($offenders), 'Models must keep $fillable empty.');
    }

    public function test_every_model_has_a_factory(): void
    {
        $offenders = array_filter($this->models(), fn (string $class) => ! class_exists('Database\\Factories\\'.class_basename($class).'Factory'));

        $this->assertSame([], array_values($offenders), 'These models have no factory.');
    }
}
