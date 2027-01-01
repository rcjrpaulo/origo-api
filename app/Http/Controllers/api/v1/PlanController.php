<?php

declare(strict_types=1);

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanCollection;
use App\Models\Plan;

class PlanController extends Controller
{
    public function index(): PlanCollection
    {
        return new PlanCollection(Plan::all());
    }
}
