<?php

namespace App\Http\Controllers;

use App\Services\ReviewCenterService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewCenterController extends Controller
{
    public function index(Request $request, ReviewCenterService $reviews): Response
    {
        $search = $request->string('search')->trim()->value() ?: null;
        $tab    = $request->query('tab') === 'history' ? 'history' : 'queue';

        return Inertia::render('ReviewCenter/Index', [
            'tab'        => $tab,
            'queue'      => $tab === 'queue' ? $reviews->queue($search) : null,
            'history'    => $tab === 'history' ? $reviews->history($search) : null,
            'queueCount' => $reviews->queueCount($search),
            'filters'    => ['search' => $search ?? ''],
        ]);
    }
}
