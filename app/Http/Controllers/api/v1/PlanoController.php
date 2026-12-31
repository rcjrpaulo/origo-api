<?php

declare(strict_types=1);

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlanoCollection;
use App\Models\Plano;

class PlanoController extends Controller
{
    public function index(): PlanoCollection
    {
        return new PlanoCollection(Plano::all());
    }
}
