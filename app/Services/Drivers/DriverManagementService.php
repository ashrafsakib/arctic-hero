<?php

namespace App\Services\Drivers;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DriverManagementService
{
    /**
     * Transform a Driver Eloquent model into the unified UI/API view payload.
     *
     * @return array<string, mixed>
     */
    public function serializeDriver(Driver $driver): array
    {
        $driver->loadMissing(['documents', 'activeAssignment.vehicle', 'bookings']);

        $assignedVehicle = $driver->activeAssignment?->vehicle
            ? "{$driver->activeAssignment->vehicle->name} ({$driver->activeAssignment->vehicle->registration_number})"
            : null;

        $completedTrips = $driver->bookings
            ->where('status', Booking::COMPLETED)
            ->count();

        $recentTrips = $driver->bookings
            ->sortByDesc(fn (Booking $b) => $b->booking_date?->toDateString().' '.$b->booking_time)
            ->take(10)
            ->map(fn (Booking $b): array => [
                'code' => $b->booking_code,
                'date' => trim(($b->booking_date?->format('Y-m-d') ?? '').' '.substr((string) $b->booking_time, 0, 5)),
                'route' => "{$b->pickup_address} → {$b->destination_address}",
                'status' => $b->status,
                'fare' => (float) $b->total_fare,
            ])
            ->values()
            ->all();

        $documents = $driver->documents
            ->sortBy('expires_at')
            ->map(fn (DriverDocument $doc): array => $this->serializeDocument($doc))
            ->values()
            ->all();

        return [
            'id' => $driver->id,
            'code' => $driver->code,
            'name' => $driver->name,
            'email' => $driver->email,
            'phone' => $driver->phone,
            'status' => $driver->status,
            'compliance_status' => $driver->compliance_status,
            'dispatch_eligible' => $driver->isDispatchEligible(),
            'license_number' => $driver->license_number,
            'license_expires_at' => $driver->license_expires_at?->toDateString(),
            'assigned_vehicle' => $assignedVehicle,
            'shift_zone' => $driver->shift_zone ?: 'Oulu City & Airport',
            'languages' => $driver->languages ?: 'Finnish, English',
            'emergency_contact' => $driver->emergency_contact,
            'rating' => (float) $driver->rating,
            'completed_trips' => $completedTrips,
            'on_time_rate' => (int) $driver->on_time_rate,
            'joined_at' => ($driver->joined_at ?? $driver->created_at)?->toDateString(),
            'notes' => $driver->notes,
            'documents' => $documents,
            'recent_trips' => $recentTrips,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeDocument(DriverDocument $doc): array
    {
        return [
            'id' => $doc->id,
            'driver_id' => $doc->driver_id,
            'type' => $doc->document_type,
            'number' => $doc->document_number,
            'status' => $doc->effective_status,
            'issued_at' => $doc->issued_at?->toDateString() ?? $doc->created_at?->toDateString(),
            'expires_at' => $doc->expires_at?->toDateString(),
            'file_name' => $doc->file_name ?: 'on-file.pdf',
            'file_url' => $doc->file_path ? Storage::disk('public')->url($doc->file_path) : null,
            'verified_at' => $doc->verified_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDriver(array $data): Driver
    {
        return Driver::create([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'phone' => trim((string) $data['phone']),
            'license_number' => strtoupper(trim((string) $data['license_number'])),
            'license_expires_at' => $data['license_expires_at'],
            'status' => $data['status'],
            'shift_zone' => $data['shift_zone'] ?? 'Oulu City & Airport',
            'languages' => $data['languages'] ?? 'Finnish, English',
            'emergency_contact' => $data['emergency_contact'] ?? null,
            'joined_at' => $data['joined_at'] ?? today()->toDateString(),
            'notes' => $data['notes'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDriver(Driver $driver, array $data): Driver
    {
        $driver->update([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'phone' => trim((string) $data['phone']),
            'license_number' => strtoupper(trim((string) $data['license_number'])),
            'license_expires_at' => $data['license_expires_at'],
            'status' => $data['status'],
            'shift_zone' => $data['shift_zone'] ?? $driver->shift_zone,
            'languages' => $data['languages'] ?? $driver->languages,
            'emergency_contact' => $data['emergency_contact'] ?? $driver->emergency_contact,
            'notes' => $data['notes'] ?? $driver->notes,
        ]);

        return $driver->fresh(['documents', 'activeAssignment.vehicle']);
    }

    public function updateStatus(Driver $driver, string $nextStatus): Driver
    {
        $driver->loadMissing('documents');

        if (
            in_array($nextStatus, [Driver::STATUS_ON_DUTY, Driver::STATUS_AVAILABLE], true)
            && $driver->compliance_status === DriverDocument::STATUS_EXPIRED
        ) {
            throw ValidationException::withMessages([
                'status' => 'Driver has expired compliance documents and cannot be placed on duty or available.',
            ]);
        }

        $driver->update(['status' => $nextStatus]);

        return $driver->fresh(['documents', 'activeAssignment.vehicle']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addDocument(Driver $driver, array $data, ?UploadedFile $file = null, ?User $actor = null): DriverDocument
    {
        $filePath = null;
        $fileName = $data['file_name'] ?? 'document-upload.pdf';

        if ($file !== null) {
            $filePath = $file->store("driver-documents/{$driver->id}", 'public');
            $fileName = $file->getClientOriginalName();
        }

        $status = (string) ($data['status'] ?? DriverDocument::STATUS_PENDING);

        return $driver->documents()->create([
            'document_type' => trim((string) ($data['document_type'] ?? $data['type'] ?? 'Taxi Driver Permit')),
            'document_number' => strtoupper(trim((string) ($data['document_number'] ?? $data['number']))),
            'file_path' => $filePath,
            'file_name' => $fileName,
            'issued_at' => $data['issued_at'] ?? today()->toDateString(),
            'expires_at' => $data['expires_at'],
            'status' => $status,
            'verified_by' => $status === DriverDocument::STATUS_VERIFIED ? $actor?->id : null,
            'verified_at' => $status === DriverDocument::STATUS_VERIFIED ? now() : null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function updateDocumentStatus(DriverDocument $document, string $nextStatus, ?User $actor = null): DriverDocument
    {
        $document->update([
            'status' => $nextStatus,
            'verified_by' => $nextStatus === DriverDocument::STATUS_VERIFIED ? $actor?->id : $document->verified_by,
            'verified_at' => $nextStatus === DriverDocument::STATUS_VERIFIED ? now() : $document->verified_at,
        ]);

        return $document->fresh();
    }

    public function deleteDocument(DriverDocument $document): void
    {
        if ($document->file_path) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
    }

    public function deleteDriver(Driver $driver): void
    {
        $driver->loadMissing('documents');
        foreach ($driver->documents as $document) {
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }
        }

        $driver->delete();
    }
}
