<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Services\Drivers\DriverManagementService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverApiController extends Controller
{
    public function __construct(private readonly DriverManagementService $driverService)
    {
    }

    public function index(): JsonResponse
    {
        $drivers = Driver::query()
            ->with(['documents', 'activeAssignment.vehicle', 'bookings'])
            ->orderBy('name')
            ->get()
            ->map(fn (Driver $driver): array => $this->driverService->serializeDriver($driver))
            ->values();

        return ApiResponse::ok($drivers, ['count' => $drivers->count()]);
    }

    public function updateStatus(Request $request, Driver $driver): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Driver::STATUSES)],
        ]);

        $updated = $this->driverService->updateStatus($driver, $data['status']);

        return ApiResponse::ok($this->driverService->serializeDriver($updated));
    }

    public function storeDocument(Request $request, Driver $driver): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required_without:document_type', 'string', 'max:120'],
            'document_type' => ['required_without:type', 'string', 'max:120'],
            'number' => ['required_without:document_number', 'string', 'max:80'],
            'document_number' => ['required_without:number', 'string', 'max:80'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['required', 'date'],
            'status' => ['nullable', Rule::in(DriverDocument::STATUSES)],
            'file_name' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $doc = $this->driverService->addDocument($driver, $data, $request->file('file'), $request->user());

        return ApiResponse::created($this->driverService->serializeDocument($doc));
    }

    public function updateDocument(Request $request, Driver $driver, DriverDocument $document): JsonResponse
    {
        abort_unless((int) $document->driver_id === (int) $driver->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(DriverDocument::STATUSES)],
        ]);

        $updated = $this->driverService->updateDocumentStatus($document, $data['status'], $request->user());

        return ApiResponse::ok($this->driverService->serializeDocument($updated));
    }

    public function destroyDocument(Driver $driver, DriverDocument $document): JsonResponse
    {
        abort_unless((int) $document->driver_id === (int) $driver->id, 404);

        $this->driverService->deleteDocument($document);

        return ApiResponse::ok(['deleted' => true, 'document_id' => $document->id]);
    }
}
