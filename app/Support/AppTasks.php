<?php

namespace App\Support;

use App\Models\Item;
use App\Models\User;

class AppTasks
{
    public static function labels(): array
    {
        return ['queue' => ['unggahan menunggu verifikasi', 'library.queue'], 'revision' => ['unggahan Anda perlu diperbaiki', 'submissions.mine']];
    }

    public static function counts(User $user): array
    {
        $counts = [];
        if ($user->can('repo.verify')) {
            $counts['queue'] = Item::where('status', 'submitted')->count();
        }
        if ($user->can('repo.submit')) {
            $counts['revision'] = Item::where('submitter_id', $user->id)->where('status', 'revision')->count();
        }

        return $counts;
    }
}
