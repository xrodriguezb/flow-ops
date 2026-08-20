<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Users;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', UserRecord::class);

        $request->validate([
            'role' => ['sometimes', Rule::enum(UserRole::class)],
        ]);

        $query = UserRecord::query()->orderBy('name');

        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }

        return UserResource::collection($query->get());
    }
}
