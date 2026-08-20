<?php

declare(strict_types=1);

use App\Application\Cases\Contracts\CaseExportRepository;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Interfaces\Queue\Jobs\GenerateCasesExport;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('accepts an export request without waiting for the file to be generated', function () {
    Queue::fake();
    $manager = UserRecord::factory()->manager()->create();

    $response = $this->actingAs($manager)->postJson('/api/v1/case-exports', ['priority' => 'high']);

    $response->assertStatus(202)->assertJsonPath('data.status', 'pending');

    Queue::assertPushedOn('exports', GenerateCasesExport::class);
});

it('forbids an agent from requesting a case export', function () {
    $agent = UserRecord::factory()->agent()->create();

    $response = $this->actingAs($agent)->postJson('/api/v1/case-exports', []);

    $response->assertForbidden();
});

it('generates a downloadable csv once the export job runs', function () {
    Storage::fake('local');
    $manager = UserRecord::factory()->manager()->create();

    $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Exported case',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'high',
    ]);

    $exportId = $this->actingAs($manager)
        ->postJson('/api/v1/case-exports', [])
        ->json('data.id');

    app(GenerateCasesExport::class, ['exportId' => $exportId])->handle(app(CaseExportRepository::class));

    $response = $this->actingAs($manager)->getJson("/api/v1/case-exports/{$exportId}");

    $response->assertOk()->assertJsonPath('data.status', 'ready');
    expect($response->json('data.download_url'))->not->toBeNull();

    $download = $this->actingAs($manager)->get("/api/v1/case-exports/{$exportId}/download");
    $download->assertSuccessful();
});

it('forbids one agent from downloading a manager export', function () {
    Storage::fake('local');
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $exportId = $this->actingAs($manager)
        ->postJson('/api/v1/case-exports', [])
        ->json('data.id');

    app(GenerateCasesExport::class, ['exportId' => $exportId])->handle(app(CaseExportRepository::class));

    $response = $this->actingAs($agent)->getJson("/api/v1/case-exports/{$exportId}");

    $response->assertForbidden();
});
