<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function __invoke(): View
    {
        return view('destinations.index', ['destinations' => Destination::published()->get()]);
    }
}
