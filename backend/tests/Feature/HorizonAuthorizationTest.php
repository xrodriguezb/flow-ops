<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Illuminate\Support\Facades\Gate;

it('allows an admin to view horizon', function () {
    $admin = UserRecord::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue();
});

it('denies a manager access to horizon', function () {
    $manager = UserRecord::factory()->manager()->create();

    expect(Gate::forUser($manager)->allows('viewHorizon'))->toBeFalse();
});

it('denies a guest access to horizon', function () {
    expect(Gate::allows('viewHorizon'))->toBeFalse();
});
