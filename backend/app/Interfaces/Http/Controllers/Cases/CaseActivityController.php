<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Cases;

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Resources\CaseActivityResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CaseActivityController extends Controller
{
    public function index(CaseRecord $case): AnonymousResourceCollection
    {
        $this->authorize('view', $case);

        $activities = $case->activities()->with('actor')->latest('created_at')->get();

        return CaseActivityResource::collection($activities);
    }
}
