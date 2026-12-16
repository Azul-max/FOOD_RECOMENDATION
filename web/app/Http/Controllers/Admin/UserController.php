<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EngineClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public const FILTERS = [
        'real'      => 'Real users',
        'suspended' => 'Suspended',
        'admins'    => 'Administrators',
        'simulated' => 'Simulated (development)',
        'all'       => 'Everyone',
    ];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : 'real';

        $query = DB::table('users')->select(
            'users.id', 'users.name', 'users.username', 'users.email', 'users.role', 'users.is_active',
            'users.is_simulated', 'users.locked_until', 'users.created_at', 'users.last_login'
        )->selectSub(
            DB::table('ratings')->selectRaw('COUNT(*)')->whereColumn('ratings.user_id', 'users.id'),
            'ratings_count'
        );

        match ($filter) {
            'real'      => $query->where('users.is_simulated', 0),
            'suspended' => $query->where('users.is_simulated', 0)->where('users.is_active', 0),
            'admins'    => $query->where('users.role', 'admin'),
            'simulated' => $query->where('users.is_simulated', 1),
            default     => null,
        };

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(fn ($w) => $w->where('users.name', 'like', $like)
                ->orWhere('users.username', 'like', $like)
                ->orWhere('users.email', 'like', $like));
        }

        $users = $query->orderByDesc('users.id')->paginate(20)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'q' => $q, 'filter' => $filter, 'filters' => self::FILTERS]);
    }

    /** Suspend an account, or bring it back. The user is logged out on their next click. */
    public function toggle(int $id): RedirectResponse
    {
        [$user, $problem] = $this->target($id);
        if ($problem) {
            return back()->withErrors(['user' => $problem]);
        }

        DB::table('users')->where('id', $id)->update(['is_active' => $user->is_active ? 0 : 1, 'updated_at' => now()]);

        return back()->with('status', $user->is_active ? 'Account suspended.' : 'Account reactivated.');
    }

    /** Clear a login lockout (after 3 wrong passwords) without waiting 15 minutes. */
    public function unlock(int $id): RedirectResponse
    {
        [, $problem] = $this->target($id);
        if ($problem) {
            return back()->withErrors(['user' => $problem]);
        }

        DB::table('users')->where('id', $id)->update(['failed_attempts' => 0, 'locked_until' => null, 'updated_at' => now()]);

        return back()->with('status', 'Account unlocked.');
    }

    /** Permanently delete an account and everything it owns (ratings, favourites, history, feedback). */
    public function destroy(EngineClient $engine, int $id): RedirectResponse
    {
        [, $problem] = $this->target($id);
        if ($problem) {
            return back()->withErrors(['user' => $problem]);
        }

        DB::transaction(function () use ($id) {
            DB::table('users')->where('id', $id)->delete();   // the database removes the user's other rows

            // Their ratings are gone, so recalculate every restaurant's average
            DB::statement(
                'UPDATE restaurants r
                 LEFT JOIN (SELECT restaurant_id, AVG(rating_score) AS a, COUNT(*) AS n
                            FROM ratings GROUP BY restaurant_id) x ON x.restaurant_id = r.id
                 SET r.average_rating = COALESCE(ROUND(x.a, 2), 0), r.total_ratings = COALESCE(x.n, 0)'
            );
        });
        $engine->refresh();

        return back()->with('status', 'Account deleted.');
    }

    /** Find the user and refuse the dangerous cases. Returns [user, problem message or null]. */
    private function target(int $id): array
    {
        $user = DB::table('users')->where('id', $id)->first();
        abort_if(! $user, 404);

        if ($user->id === auth()->id()) {
            return [$user, 'You cannot do this to your own account.'];
        }
        if ($user->role === 'admin') {
            return [$user, 'Administrator accounts cannot be changed here. Change the role in the database first.'];
        }
        if ($user->is_simulated) {
            return [$user, 'Simulated users are managed by the generator script, not here.'];
        }

        return [$user, null];
    }
}