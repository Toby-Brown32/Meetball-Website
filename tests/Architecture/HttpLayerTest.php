<?php

namespace Tests\Architecture;

use App\Http\Controllers\Web\BaseWebController;
use App\Http\Requests\BaseRequest;
use App\Policies\BasePolicy;
use Illuminate\Support\Facades\Route;

class HttpLayerTest extends ArchitectureTestCase
{
    /**
     * @return list<class-string>
     */
    private function webControllers(): array
    {
        return array_values(array_filter($this->classesIn('Http/Controllers/Web'), fn (string $class) => $class !== BaseWebController::class));
    }

    /**
     * @return list<class-string>
     */
    private function webRequests(): array
    {
        return $this->classesIn('Http/Requests/Web');
    }

    public function test_every_web_controller_extends_base_web_controller(): void
    {
        $offenders = array_filter($this->webControllers(), fn (string $class) => ! is_subclass_of($class, BaseWebController::class));

        $this->assertNotEmpty($this->webControllers());
        $this->assertSame([], array_values($offenders));
    }

    public function test_web_controllers_use_form_requests_never_the_raw_request(): void
    {
        $files = array_map(fn (string $class) => (new \ReflectionClass($class))->getFileName(), $this->webControllers());

        $offenders = $this->filesMatching($files, ['/use Illuminate\\\\Http\\\\Request;/', '/\$request->input\(/', '/request\(\)->/']);

        $this->assertSame([], $offenders);
    }

    public function test_web_controllers_authorise_in_routes_not_in_controller_code(): void
    {
        $files = array_map(fn (string $class) => (new \ReflectionClass($class))->getFileName(), $this->webControllers());

        $this->assertSame([], $this->filesMatching($files, ['/->authorize\(/', '/Gate::/', '/->can\(/']));
    }

    public function test_every_web_request_extends_base_request_follows_the_naming_and_mirrors_a_controller(): void
    {
        $offenders = [];

        foreach ($this->webRequests() as $class) {
            $short = class_basename($class);
            $controller = 'App\\Http\\Controllers\\Web\\'.substr($class, strlen('App\\Http\\Requests\\Web\\'), -strlen('\\'.$short));

            if (! is_subclass_of($class, BaseRequest::class)
                || ! preg_match('/^(Get|Post|Put|Patch|Delete)\w+Request$/', $short)
                || ! class_exists($controller)) {
                $offenders[] = $class;
            }
        }

        $this->assertNotEmpty($this->webRequests());
        $this->assertSame([], $offenders);
    }

    public function test_web_requests_use_array_rules_and_custom_messages(): void
    {
        $offenders = [];

        foreach ($this->webRequests() as $class) {
            $request = new $class;
            $rules = $request->rules();

            foreach ($rules as $field => $rule) {
                if (! is_array($rule)) {
                    $offenders[] = "{$class}: {$field} uses a string rule";
                }
            }

            if ($rules !== [] && $request->messages() === []) {
                $offenders[] = "{$class}: no messages()";
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_every_policy_extends_base_policy_and_is_named_after_its_model(): void
    {
        $offenders = [];

        foreach ($this->classesIn('Policies') as $class) {
            if ($class === BasePolicy::class) {
                continue;
            }

            $model = 'App\\Models\\'.substr(class_basename($class), 0, -strlen('Policy'));

            if (! is_subclass_of($class, BasePolicy::class) || ! str_ends_with($class, 'Policy') || ! class_exists($model)) {
                $offenders[] = $class;
            }
        }

        $this->assertSame([], $offenders);
    }

    public function test_every_admin_route_requires_a_logged_in_user_and_a_policy_check(): void
    {
        $adminRoutes = array_filter(
            Route::getRoutes()->getRoutes(),
            fn ($route) => ($route->uri() === 'admin' || str_starts_with((string) $route->getName(), 'admin.'))
                && ! in_array($route->getName(), ['admin.login', 'admin.login.store', 'admin.logout'], true),
        );

        $offenders = [];
        foreach ($adminRoutes as $route) {
            $middleware = $route->gatherMiddleware();
            $hasPolicy = count(array_filter($middleware, fn ($name) => is_string($name) && str_starts_with($name, 'can:'))) > 0;

            if (! in_array('auth', $middleware, true) || ! $hasPolicy) {
                $offenders[] = implode('|', $route->methods()).' '.$route->uri();
            }
        }

        $this->assertGreaterThanOrEqual(22, count($adminRoutes));
        $this->assertSame([], $offenders, 'Admin routes need the auth middleware and a ->can() policy check.');
    }
}
