<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use Illuminate\View\View;

/**
 * The start page: the hosted providers and the link to each one's page. It shows no booking data.
 */
class ProviderIndexController extends Controller
{
    public function __invoke(): View
    {
        return view('index', ['providers' => Provider::query()->orderBy('id')->get()]);
    }
}
