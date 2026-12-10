<?php

namespace App\Services;

use App\Models\Election;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\DB;

class InAppNotificationService
{
    public function notifyUser(User $user, string $type, string $title, string $message, ?string $url = null): void
    {
        UserNotification::create([
            'user_id' => $user->id,
            'related_user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'url' => $url,
        ]);
    }

    public function notifyManagers(
        string $type,
        string $title,
        string $message,
        ?string $url = null,
        ?int $exceptUserId = null,
        ?int $relatedUserId = null,
    ): void {
        $userIds = User::query()
            ->whereIn('role', ['admin', 'adviser', 'committee'])
            ->where('is_active', true)
            ->when($exceptUserId, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->pluck('id');

        $this->insertForUsers($userIds->all(), $type, $title, $message, $url, $relatedUserId);
    }

    public function notifyEligibleStudents(
        Election $election,
        string $type,
        string $title,
        string $message,
        ?string $url = null,
    ): void {
        $userIds = $election->eligibilities()->pluck('voter_id')->all();
        $this->insertForUsers($userIds, $type, $title, $message, $url, null, true);
    }

    /** @param array<int, int|string> $userIds */
    private function insertForUsers(
        array $userIds,
        string $type,
        string $title,
        string $message,
        ?string $url,
        ?int $relatedUserId = null,
        bool $recipientIsRelatedUser = false,
    ): void
    {
        if ($userIds === []) {
            return;
        }

        $now = now();
        $rows = collect($userIds)->unique()->map(fn (int|string $userId): array => [
            'user_id' => $userId,
            'related_user_id' => $recipientIsRelatedUser ? $userId : $relatedUserId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'url' => $url,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('user_notifications')->insert($chunk);
        }
    }
}
