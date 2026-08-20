<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers;

use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Interfaces\Http\Resources\CurrentUserResource;
use Illuminate\Http\Request;

class CurrentUserController extends Controller
{
    public function __invoke(Request $request): CurrentUserResource
    {
        /** @var UserRecord $user */
        $user = $request->user();

        return new CurrentUserResource($user);
    }
}
