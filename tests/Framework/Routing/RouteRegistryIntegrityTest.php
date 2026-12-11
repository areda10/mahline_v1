<?php

declare(strict_types=1);

namespace Tests\Framework\Routing;

use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route;
use Illuminate\Routing\ViewController;
use Illuminate\Support\Facades\Route as RouteFacade;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\TestCase;

final class RouteRegistryIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_registered_controller_route_resolves_to_an_existing_class_and_method(): void
    {
        foreach (RouteFacade::getRoutes() as $route) {
            self::assertInstanceOf(Route::class, $route);

            $controllerClass = $this->controllerClassForInspection($route);
            if ($controllerClass === null) {
                continue;
            }

            self::assertTrue(
                class_exists($controllerClass),
                sprintf('Route [%s] references missing controller [%s].', $route->uri(), $controllerClass),
            );

            $method = $route->getActionMethod();
            self::assertTrue(
                method_exists($controllerClass, $method),
                sprintf(
                    'Route [%s] references missing action [%s::%s].',
                    $route->uri(),
                    $controllerClass,
                    $method,
                ),
            );
        }
    }

    public function test_controller_route_arguments_match_uri_parameter_names_and_order(): void
    {
        foreach (RouteFacade::getRoutes() as $route) {
            $controllerClass = $this->controllerClassForInspection($route);
            if ($controllerClass === null) {
                continue;
            }

            $uriParameters = $route->parameterNames();
            $method = new ReflectionMethod($controllerClass, $route->getActionMethod());
            $consumedRouteParameters = [];

            foreach ($method->getParameters() as $parameter) {
                $parameterName = $parameter->getName();
                $type = $parameter->getType();

                if (in_array($parameterName, $uriParameters, true)) {
                    $consumedRouteParameters[] = $parameterName;

                    continue;
                }

                if (
                    $type instanceof ReflectionNamedType
                    && ! $type->isBuiltin()
                    && class_exists($type->getName())
                    && is_subclass_of($type->getName(), UrlRoutable::class)
                ) {
                    self::fail(sprintf(
                        'Route [%s] has a model argument [$%s] that does not match any URI parameter [%s].',
                        $route->uri(),
                        $parameterName,
                        implode(', ', $uriParameters),
                    ));
                }

                if (($type === null || $type->isBuiltin()) && ! $parameter->isOptional()) {
                    self::fail(sprintf(
                        'Route [%s] has a required argument [$%s] that does not match any URI parameter [%s].',
                        $route->uri(),
                        $parameterName,
                        implode(', ', $uriParameters),
                    ));
                }
            }

            // Actions may intentionally ignore trailing URI parameters. However, every
            // route parameter consumed by an action must be the corresponding
            // leading parameter, otherwise Laravel shifts the values positionally.
            if ($consumedRouteParameters !== []) {
                self::assertSame(
                    array_slice($uriParameters, 0, count($consumedRouteParameters)),
                    $consumedRouteParameters,
                    sprintf(
                        'Route [%s] controller arguments must consume URI parameters from the beginning and in path order.',
                        $route->uri(),
                    ),
                );
            }
        }
    }

    /**
     * Returns an application controller class, excluding framework redirect actions.
     *
     * Laravel may expose controller names with a leading namespace separator.
     * Normalize that representation before comparing or reflecting on the class.
     */
    private function controllerClassForInspection(Route $route): ?string
    {
        $controllerClass = $route->getControllerClass();

        if ($controllerClass === null) {
            return null;
        }

        $controllerClass = ltrim($controllerClass, '\\\\');

        return in_array($controllerClass, [
            RedirectController::class,
            ViewController::class,
        ], true)
            ? null
            : $controllerClass;
    }

    public function test_registered_named_routes_do_not_have_duplicate_names(): void
    {
        $names = [];

        foreach (RouteFacade::getRoutes() as $route) {
            $name = $route->getName();
            if ($name === null) {
                continue;
            }

            $names[$name] = ($names[$name] ?? 0) + 1;
        }

        $duplicates = array_keys(array_filter(
            $names,
            static fn (int $count): bool => $count > 1,
        ));

        self::assertSame([], $duplicates, 'Duplicate route names: '.implode(', ', $duplicates));
    }
}
