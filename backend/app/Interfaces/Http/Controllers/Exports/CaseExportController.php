<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Exports;

use App\Application\Cases\Commands\RequestCaseExportCommand;
use App\Application\Cases\Handlers\RequestCaseExport;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use App\Interfaces\Http\Controllers\Controller;
use App\Interfaces\Http\Requests\Exports\RequestCaseExportRequest;
use App\Interfaces\Http\Resources\CaseExportResource;
use App\Interfaces\Queue\Jobs\GenerateCasesExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaseExportController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $exports = CaseExportRecord::query()
            ->where('requested_by', $request->user()->id)
            ->latest('created_at')
            ->paginate(25);

        return CaseExportResource::collection($exports);
    }

    public function store(RequestCaseExportRequest $request, RequestCaseExport $handler): JsonResponse
    {
        $exportId = $handler->handle(new RequestCaseExportCommand(
            requestedBy: UserId::fromString($request->user()->id),
            filters: $request->toFilters(),
        ));

        GenerateCasesExport::dispatch($exportId)->onQueue('exports');

        $export = CaseExportRecord::query()->findOrFail($exportId);

        return (new CaseExportResource($export))->response()->setStatusCode(202);
    }

    public function show(CaseExportRecord $caseExport): CaseExportResource
    {
        $this->authorize('view', $caseExport);

        return new CaseExportResource($caseExport);
    }

    public function download(CaseExportRecord $caseExport): StreamedResponse
    {
        $this->authorize('view', $caseExport);

        if ($caseExport->status !== 'ready' || $caseExport->file_path === null) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $caseExport->file_path,
            "cases-export-{$caseExport->id}.csv",
        );
    }
}
