<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShowRouteRequest;
use App\Http\Resources\RouteResource;
use App\Services\Distance\RouteService;
use App\Services\Distance\Stop;

class RouteController extends Controller
{
    public function __invoke(ShowRouteRequest $request, RouteService $routes): RouteResource
    {
        return RouteResource::make($routes->between(
            Stop::point(...$request->point('from')),
            Stop::point(...$request->point('to')),
        ));
    }
}
