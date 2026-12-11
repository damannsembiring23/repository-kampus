<?php

namespace App\Support;

use App\Models\Item;
use App\Models\User;

class AppDashboard
{
    public static function data(User $user): array
    {
        $data = [];
        if ($user->can('repo.submit') && ! $user->can('repo.verify')) {
            $data['mine'] = Item::where('submitter_id', $user->id)->latest('updated_at')->take(5)->get();
        }
        if ($user->can('repo.verify')) {
            $data['queue'] = Item::with('authors')->where('status', 'submitted')->orderBy('submitted_at')->take(6)->get();
            $data['stats'] = [
                'published' => Item::published()->count(),
                'month' => Item::published()->where('published_at', '>=', now()->startOfMonth())->count(),
                'downloads' => (int) Item::published()->sum('downloads'),
                'embargo' => Item::published()->where('access', 'embargo')->whereDate('embargo_until', '>', now())->count(),
            ];
        }

        return $data;
    }
}
