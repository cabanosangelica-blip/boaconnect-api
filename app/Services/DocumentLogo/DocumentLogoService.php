<?php

namespace App\Services\DocumentLogo;

use App\Models\Barangay;
use App\Models\DocumentLogo;
use App\Models\User;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentLogoService
{
    public function __construct(
        protected DocumentLogoFileService $fileService,
    ) {}

    /**
     * Paginate logos accessible to the authenticated user.
     */
    public function paginate(
        User $user,
        array $filters = [],
        int $perPage = 15,
    ): LengthAwarePaginator {
        $query = DocumentLogo::query()
            ->with(['barangay', 'creator', 'updater']);

        $this->applyUserScope($query, $user);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where('name', 'like', "%{$search}%");
        }

        if (isset($filters['position'])) {
            $query->where('position', $filters['position']);
        }

        if (isset($filters['is_active'])) {
            $query->where(
                'is_active',
                filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)
            );
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Find a logo within the user's management scope.
     */
    public function findForAdmin(
        User $user,
        int $id,
    ): DocumentLogo {
        $query = DocumentLogo::query()
            ->with(['barangay', 'creator', 'updater']);

        $this->applyUserScope($query, $user);

        return $query->findOrFail($id);
    }

    /**
     * Upload a new document logo.
     */
    public function store(
        User $user,
        array $data,
    ): DocumentLogo {
        [$position, $barangayId] = $this->resolveScope(
            $user,
            $data['position'] ?? null,
            $data['barangay_id'] ?? null,
        );

        $uploadedFile = $this->fileService->upload(
            $data['file'],
            $position,
            $barangayId,
        );

        try {
            $logo = DB::transaction(function () use (
                $user,
                $data,
                $position,
                $barangayId,
                $uploadedFile,
            ) {
                return DocumentLogo::create([
                    'barangay_id' => $barangayId,
                    'name' => $data['name'],
                    'position' => $position,
                    'file_path' => $uploadedFile['path'],
                    'file_name' => $uploadedFile['filename'],
                    'is_active' => false,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            });
        } catch (\Throwable $e) {
            $this->fileService->delete(
                $uploadedFile['path']
            );

            throw $e;
        }

        return $logo->load([
            'barangay',
            'creator',
            'updater',
        ]);
    }

    /**
     * Update a logo's name or replace its image.
     */
    public function update(
        User $user,
        int $id,
        array $data,
    ): DocumentLogo {
        $logo = $this->findForAdmin($user, $id);

        $uploadedFile = null;

        if (isset($data['file'])) {
            $uploadedFile = $this->fileService->upload(
                $data['file'],
                $logo->position,
                $logo->barangay_id,
            );
        }

        $oldPath = null;

        try {
            DB::transaction(function () use (
                $logo,
                $user,
                $data,
                $uploadedFile,
                &$oldPath,
            ) {
                $logo->name = $data['name'] ?? $logo->name;
                $logo->updated_by = $user->id;

                if ($uploadedFile) {
                    $oldPath = $logo->file_path;

                    $logo->file_path = $uploadedFile['path'];
                    $logo->file_name = $uploadedFile['filename'];
                }

                $logo->save();
            });
        } catch (\Throwable $e) {
            if ($uploadedFile) {
                $this->fileService->delete(
                    $uploadedFile['path']
                );
            }

            throw $e;
        }

        if ($oldPath) {
            $this->fileService->delete($oldPath);
        }

        return $logo->fresh([
            'barangay',
            'creator',
            'updater',
        ]);
    }

    /**
     * Activate a logo and deactivate the previous active logo
     * within the same position and scope.
     */
    public function activate(
        User $user,
        int $id,
    ): DocumentLogo {
        $logo = $this->findForAdmin($user, $id);

        if (! $this->fileService->exists($logo)) {
            throw ValidationException::withMessages([
                'file' => 'The logo file is missing from storage.',
            ]);
        }

        return DB::transaction(function () use (
            $logo,
            $user,
        ) {
            $this->lockScope($logo);

            DocumentLogo::query()
                ->where('position', $logo->position)
                ->when(
                    $logo->barangay_id,
                    fn ($query) => $query->where(
                        'barangay_id',
                        $logo->barangay_id
                    ),
                    fn ($query) => $query->whereNull('barangay_id')
                )
                ->update([
                    'is_active' => false,
                ]);

            $logo->is_active = true;
            $logo->updated_by = $user->id;
            $logo->save();

            return $logo->fresh([
                'barangay',
                'creator',
                'updater',
            ]);
        });
    }

    /**
     * Deactivate a logo.
     */
    public function deactivate(
        User $user,
        int $id,
    ): DocumentLogo {
        $logo = $this->findForAdmin($user, $id);

        $logo->update([
            'is_active' => false,
            'updated_by' => $user->id,
        ]);

        return $logo->fresh([
            'barangay',
            'creator',
            'updater',
        ]);
    }

    /**
     * Delete a logo and its stored file.
     */
    public function destroy(
        User $user,
        int $id,
    ): void {
        $logo = $this->findForAdmin($user, $id);

        $path = $logo->file_path;

        DB::transaction(function () use ($logo) {
            $logo->delete();
        });

        $this->fileService->delete($path);
    }

    /**
     * Retrieve the active left logo for a barangay.
     */
    public function activeLeftLogo(
        int $barangayId,
    ): ?DocumentLogo {
        return DocumentLogo::query()
            ->where('position', 'left')
            ->where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Retrieve the active municipality-wide right logo.
     */
    public function activeRightLogo(): ?DocumentLogo
    {
        return DocumentLogo::query()
            ->where('position', 'right')
            ->whereNull('barangay_id')
            ->where('is_active', true)
            ->first();
    }

    /**
     * Resolve logo position and ownership scope based on role.
     */
    private function resolveScope(
        User $user,
        ?string $requestedPosition,
        ?int $requestedBarangayId,
    ): array {
        if ($user->hasRole('Super Administrator')) {
            if (!in_array($requestedPosition, ['left', 'right'], true)) {
                throw ValidationException::withMessages([
                    'position' => 'Select a valid logo position.',
                ]);
            }

            if ($requestedPosition === 'right') {
                return ['right', null];
            }

            if (!$requestedBarangayId ||
                !Barangay::whereKey($requestedBarangayId)->exists()) {
                throw ValidationException::withMessages([
                    'barangay_id' => 'Select a valid barangay.',
                ]);
            }

            return ['left', $requestedBarangayId];
        }

        if ($user->hasRole('Administrator')) {
            return ['right', null];
        }

        if ($user->hasAnyRole([
            'Chairperson',
            'Secretary',
            'Staff',
        ])) {
            return [
                'left',
                $this->getAssignedBarangayId($user),
            ];
        }

        throw ValidationException::withMessages([
            'authorization' => 'You are not authorized to manage document logos.',
        ]);
    }

    /**
     * Apply the user's logo management scope.
     */
    private function applyUserScope(
        $query,
        User $user,
    ): void {
        if ($user->hasRole('Super Administrator')) {
            return;
        }

        if ($user->hasRole('Administrator')) {
            $query->where('position', 'right')
                ->whereNull('barangay_id');

            return;
        }

        if ($user->hasAnyRole([
            'Chairperson',
            'Secretary',
            'Staff',
        ])) {
            $query->where('position', 'left')
                ->where(
                    'barangay_id',
                    $this->getAssignedBarangayId($user)
                );

            return;
        }

        throw ValidationException::withMessages([
            'authorization' => 'You are not authorized to manage document logos.',
        ]);
    }

    /**
     * Get the user's assigned barangay.
     */
    private function getAssignedBarangayId(
        User $user,
    ): int {
        $barangayId = $user->resident?->barangay_id
            ?? $user->barangay_id;

        if (!$barangayId) {
            throw ValidationException::withMessages([
                'barangay_id' => 'Your account is not assigned to a barangay.',
            ]);
        }

        return (int) $barangayId;
    }

    /**
     * Lock a stable record for the logo's scope.
     */
    private function lockScope(
        DocumentLogo $logo,
    ): void {
        if ($logo->barangay_id) {
            Barangay::query()
                ->whereKey($logo->barangay_id)
                ->lockForUpdate()
                ->firstOrFail();

            return;
        }

        // Municipality-wide logo scope.
        // Locking the existing logo records also serializes
        // activation against existing records in this scope.
        DocumentLogo::query()
            ->where('position', 'right')
            ->whereNull('barangay_id')
            ->lockForUpdate()
            ->get();
    }
}
