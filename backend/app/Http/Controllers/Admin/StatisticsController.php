<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StatisticsRequest;
use App\Http\Resources\AdminStatisticsResource;
use App\Services\AdminStatistics;

/**
 * Dashboard numbers: current totals, and bookings of the chosen number of days.
 */
class StatisticsController extends Controller
{
    public function index(StatisticsRequest $request, AdminStatistics $statistics): AdminStatisticsResource
    {
        return AdminStatisticsResource::make($statistics->forDays($request->days()));
    }
}
