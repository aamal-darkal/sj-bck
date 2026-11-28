<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified as FrameworkEnsureEmailIsVerified;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\TestCase;

class RouteAccessRulesTest extends TestCase
{
    private const SANCTUM = 'Illuminate\Auth\Middleware\Authenticate:sanctum';

    /**
     * Signed-in routes that an unverified account must still reach.
     */
    private const VERIFICATION_EXEMPT = [
        'auth.email.update',
        'auth.logout',
        'auth.me',
        'auth.verification.send',
    ];

    /**
     * Guest endpoints that write without a signed-in user.
     */
    private const GUEST_WRITES = [
        'auth.register',
        'auth.register.provider',
        'auth.login',
        'auth.password.email',
        'auth.password.store',
    ];

    public function test_every_signed_in_route_requires_a_verified_email_except_the_exempt_ones(): void
    {
        $exempt = [];

        foreach ($this->apiRoutes() as $route) {
            $middleware = $this->resolvedMiddleware($route);

            if (! in_array(self::SANCTUM, $middleware, true)) {
                continue;
            }

            $this->assertContains(EnsureUserIsActive::class, $middleware, "{$route->uri()} skips the active check.");
            $this->assertNotContains(FrameworkEnsureEmailIsVerified::class, $middleware, "{$route->uri()} uses the framework email check.");

            if (in_array(EnsureEmailIsVerified::class, $middleware, true)) {
                continue;
            }

            $exempt[] = $route->getName();
        }

        sort($exempt);
        $expected = self::VERIFICATION_EXEMPT;
        sort($expected);

        $this->assertSame($expected, $exempt);
    }

    public function test_verified_alias_and_account_group_resolve_to_our_middleware(): void
    {
        $router = $this->app->make(Router::class);

        $this->assertSame(EnsureEmailIsVerified::class, $router->getMiddleware()['verified']);
        $this->assertSame(['auth:sanctum', 'active', 'verified'], $router->getMiddlewareGroups()['account']);
    }

    public function test_public_routes_only_read_and_never_look_at_a_signed_in_user(): void
    {
        foreach ($this->apiRoutes() as $route) {
            if (in_array(self::SANCTUM, $this->resolvedMiddleware($route), true)) {
                continue;
            }

            if (! in_array($route->getName(), self::GUEST_WRITES, true)) {
                $this->assertSame(['GET', 'HEAD'], $route->methods(), "{$route->uri()} writes without a signed-in user.");
            }

            foreach ($this->sourcesBehind($route) as $label => $source) {
                $this->assertDoesNotMatchRegularExpression(
                    '/->user\(|\bauth\(|Auth::|bearerToken\(|Sanctum::/',
                    $source,
                    "{$label} reads an optional signed-in user on the public route {$route->uri()}.",
                );
            }
        }
    }

    /**
     * @return list<Route>
     */
    private function apiRoutes(): array
    {
        return array_values(array_filter(
            $this->app->make(Router::class)->getRoutes()->getRoutes(),
            fn (Route $route): bool => str_starts_with($route->uri(), 'api/'),
        ));
    }

    /**
     * The route's middleware with groups and aliases expanded to class names.
     *
     * @return list<string>
     */
    private function resolvedMiddleware(Route $route): array
    {
        return array_values($this->app->make(Router::class)->gatherRouteMiddleware($route));
    }

    /**
     * The controller method body and the form requests it receives.
     *
     * @return array<string, string>
     */
    private function sourcesBehind(Route $route): array
    {
        $class = $route->getControllerClass();
        $this->assertNotNull($class, "{$route->uri()} has no controller.");

        $action = $route->getActionMethod();
        $method = new ReflectionMethod($class, $action === $class ? '__invoke' : $action);
        $lines = file($method->getFileName());
        $sources = [
            "{$class}::{$method->getName()}" => implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1)),
        ];

        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && ! $type->isBuiltin() && is_subclass_of($type->getName(), FormRequest::class)) {
                $sources[$type->getName()] = file_get_contents((new ReflectionClass($type->getName()))->getFileName());
            }
        }

        return $sources;
    }
}
