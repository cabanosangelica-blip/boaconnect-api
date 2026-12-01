<?php

namespace App\Services\Announcement;

use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnnouncementService
{
    public function __construct(
        protected AnnouncementFileService $fileService,
    ) {}

    /**
     * Paginate announcements visible to the management user.
     */
    public function paginate(
        User $user,
        array $filters = [],
        int $perPage = 15,
    ): LengthAwarePaginator {
        $this->assertCanManage($user);

        $query = Announcement::query()
            ->with(['barangay', 'creator', 'publisher']);

        $this->applyBarangayScope($query, $user);

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (array_key_exists('barangay_id', $filters)
            && $filters['barangay_id'] !== ''
            && $filters['barangay_id'] !== null
            && $this->isGlobalManager($user)) {
            $query->where('barangay_id', $filters['barangay_id']);
        }

        return $query
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Find an announcement within the user's management scope.
     */
    public function findForAdmin(
        User $user,
        int $id,
    ): Announcement {
        $this->assertCanManage($user);

        $query = Announcement::query()
            ->with(['barangay', 'creator', 'publisher']);

        $this->applyBarangayScope($query, $user);

        return $query->findOrFail($id);
    }

    /**
     * Create a draft announcement.
     */
    public function store(
        User $user,
        array $data,
    ): Announcement {
        $this->assertCanManage($user);

        $uploadedFiles = [];

        try {
            $announcement = DB::transaction(function () use (
                $user,
                $data,
                &$uploadedFiles,
            ) {
                $announcement = Announcement::create([
                    'barangay_id' => $this->resolveBarangayId(
                        $user,
                        $data['barangay_id'] ?? null,
                    ),
                    'title' => $data['title'],
                    'content' => $data['content'],
                    'status' => 'draft',
                    'created_by' => $user->id,
                ]);

                if (isset($data['image'])) {
                    $image = $this->fileService->uploadImage(
                        $announcement,
                        $data['image'],
                    );

                    $uploadedFiles[] = $image['path'];

                    $announcement->image_path = $image['path'];
                    $announcement->image_filename = $image['filename'];
                }

                if (isset($data['attachment'])) {
                    $attachment = $this->fileService->uploadAttachment(
                        $announcement,
                        $data['attachment'],
                    );

                    $uploadedFiles[] = $attachment['path'];

                    $announcement->attachment_path = $attachment['path'];
                    $announcement->attachment_filename = $attachment['filename'];
                }

                $announcement->save();

                return $announcement;
            });
        } catch (\Throwable $e) {
            foreach ($uploadedFiles as $path) {
                $this->fileService->delete($path);
            }

            throw $e;
        }

        return $announcement->load([
            'barangay',
            'creator',
            'publisher',
        ]);
    }

    /**
     * Update an existing announcement.
     */
    public function update(
        User $user,
        int $id,
        array $data,
    ): Announcement {
        $announcement = $this->findForAdmin($user, $id);

        $this->assertCanModify($announcement, $user);

        if ($announcement->status === 'published') {
            throw ValidationException::withMessages([
                'status' => 'Archive the announcement before editing it.',
            ]);
        }

        $uploadedFiles = [];
        $oldFiles = [];

        try {
            DB::transaction(function () use (
                $user,
                $announcement,
                $data,
                &$uploadedFiles,
                &$oldFiles,
            ) {
                if (array_key_exists('barangay_id', $data)
                    || !$this->isGlobalManager($user)) {
                    $announcement->barangay_id = $this->resolveBarangayId(
                        $user,
                        $data['barangay_id'] ?? null,
                    );
                }

                $announcement->title = $data['title']
                    ?? $announcement->title;

                $announcement->content = $data['content']
                    ?? $announcement->content;

                // Image handling: replacement takes precedence over removal.
                if (isset($data['image'])) {
                    $image = $this->fileService->uploadImage(
                        $announcement,
                        $data['image'],
                    );

                    $uploadedFiles[] = $image['path'];

                    if ($announcement->image_path) {
                        $oldFiles[] = $announcement->image_path;
                    }

                    $announcement->image_path = $image['path'];
                    $announcement->image_filename = $image['filename'];
                } elseif (!empty($data['remove_image'])) {
                    if ($announcement->image_path) {
                        $oldFiles[] = $announcement->image_path;
                    }

                    $announcement->image_path = null;
                    $announcement->image_filename = null;
                }

                // PDF attachment handling: replacement takes precedence over removal.
                if (isset($data['attachment'])) {
                    $attachment = $this->fileService->uploadAttachment(
                        $announcement,
                        $data['attachment'],
                    );

                    $uploadedFiles[] = $attachment['path'];

                    if ($announcement->attachment_path) {
                        $oldFiles[] = $announcement->attachment_path;
                    }

                    $announcement->attachment_path = $attachment['path'];
                    $announcement->attachment_filename = $attachment['filename'];
                } elseif (!empty($data['remove_attachment'])) {
                    if ($announcement->attachment_path) {
                        $oldFiles[] = $announcement->attachment_path;
                    }

                    $announcement->attachment_path = null;
                    $announcement->attachment_filename = null;
                }

                $announcement->save();
            });
        } catch (\Throwable $e) {
            foreach ($uploadedFiles as $path) {
                $this->fileService->delete($path);
            }

            throw $e;
        }

        // Delete replaced files only after the database update succeeds.
        foreach ($oldFiles as $path) {
            $this->fileService->delete($path);
        }

        return $announcement->fresh([
            'barangay',
            'creator',
            'publisher',
        ]);
    }

    /**
     * Publish an announcement.
     */
    public function publish(
        User $user,
        int $id,
    ): Announcement {
        $announcement = $this->findForAdmin($user, $id);

        $this->assertCanModify($announcement, $user);

        if ($announcement->status === 'published') {
            throw ValidationException::withMessages([
                'status' => 'This announcement is already published.',
            ]);
        }

        $announcement->update([
            'status' => 'published',
            'published_at' => now(),
            'published_by' => $user->id,
        ]);

        return $announcement->fresh([
            'barangay',
            'creator',
            'publisher',
        ]);
    }

    /**
     * Archive an announcement.
     */
    public function archive(
        User $user,
        int $id,
    ): Announcement {
        $announcement = $this->findForAdmin($user, $id);

        $this->assertCanModify($announcement, $user);

        if ($announcement->status !== 'published') {
            throw ValidationException::withMessages([
                'status' => 'Only published announcements can be archived.',
            ]);
        }

        $announcement->update([
            'status' => 'archived',
        ]);

        return $announcement->fresh([
            'barangay',
            'creator',
            'publisher',
        ]);
    }

    /**
     * Soft delete an announcement.
     */
    public function destroy(
        User $user,
        int $id,
    ): void {
        $announcement = $this->findForAdmin($user, $id);

        $this->assertCanModify($announcement, $user);

        $announcement->delete();
    }

    /**
     * Apply the user's barangay visibility scope.
     */
    private function applyBarangayScope($query, User $user): void
    {
        if ($this->isGlobalManager($user)) {
            return;
        }

        $barangayId = $this->getAssignedBarangayId($user);

        $query->where('barangay_id', $barangayId);
    }

    /**
     * Resolve the barangay assigned to a new or updated announcement.
     */
    private function resolveBarangayId(
        User $user,
        ?int $barangayId,
    ): ?int {
        if ($this->isGlobalManager($user)) {
            if ($barangayId !== null
                && !Barangay::whereKey($barangayId)->exists()) {
                throw ValidationException::withMessages([
                    'barangay_id' => 'The selected barangay does not exist.',
                ]);
            }

            return $barangayId;
        }

        return $this->getAssignedBarangayId($user);
    }

    /**
     * Get the user's assigned barangay.
     */
    private function getAssignedBarangayId(User $user): int
    {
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
     * Check whether the user has global announcement management scope.
     */
    private function isGlobalManager(User $user): bool
    {
        return $user->hasAnyRole([
            'Super Administrator',
            'Administrator',
        ]);
    }

    /**
     * Ensure the user is an authorized announcement manager.
     */
    private function assertCanManage(User $user): void
    {
        if (!$user->hasAnyRole([
            'Super Administrator',
            'Administrator',
            'Chairperson',
            'Secretary',
        ])) {
            throw ValidationException::withMessages([
                'authorization' => 'You are not authorized to manage announcements.',
            ]);
        }
    }

    /**
     * Paginate published announcements visible to a resident.
     */
    public function paginateForResident(
        User $user,
        int $perPage = 15,
    ): LengthAwarePaginator {
        $barangayId = $user->resident?->barangay_id;

        return Announcement::query()
            ->with(['barangay', 'creator', 'publisher'])
            ->where('status', 'published')
            ->where(function ($query) use ($barangayId) {
                $query->whereNull('barangay_id');

                if ($barangayId !== null) {
                    $query->orWhere('barangay_id', $barangayId);
                }
            })
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    /**
     * Find a published announcement visible to a resident.
     */
    public function findForResident(
        User $user,
        int $id,
    ): Announcement {
        $barangayId = $user->resident?->barangay_id;

        return Announcement::query()
            ->with(['barangay', 'creator', 'publisher'])
            ->where('status', 'published')
            ->where(function ($query) use ($barangayId) {
                $query->whereNull('barangay_id');

                if ($barangayId !== null) {
                    $query->orWhere('barangay_id', $barangayId);
                }
            })
            ->findOrFail($id);
    }

    private function assertCanModify(Announcement $announcement, User $user): void
    {
        abort_unless(
            $announcement->created_by === $user->id,
            403,
            'You are not authorized to modify this announcement.'
        );
    }
}
