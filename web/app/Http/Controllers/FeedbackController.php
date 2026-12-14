<?php

namespace App\Http\Controllers;

use App\Services\EngineClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    public function store(Request $request, EngineClient $engine, int $recommendation): RedirectResponse
    {
        $data = $request->validate([
            'feedback_type' => ['required', Rule::in(['like', 'dislike'])],
            'comment'       => ['nullable', 'string', 'max:500'],
        ]);

        $userId = auth()->id();

        // The recommendation must belong to this user. Someone else's id gets the same 404
        // as an id that does not exist, so nothing leaks.
        $rec = DB::table('recommendations')->where('id', $recommendation)->where('user_id', $userId)->first();
        abort_if(! $rec, 404);

        $existing = DB::table('recommendation_feedback')
            ->where('recommendation_id', $recommendation)->where('user_id', $userId)->first();

        if ($existing) {
            DB::table('recommendation_feedback')->where('id', $existing->id)->update([
                'feedback_type' => $data['feedback_type'],
                'comment'       => $data['comment'] ?? null,
                'updated_at'    => now(),
            ]);
        } else {
            DB::table('recommendation_feedback')->insert([
                'recommendation_id' => $recommendation,
                'user_id'           => $userId,
                'feedback_type'     => $data['feedback_type'],
                'comment'           => $data['comment'] ?? null,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        $engine->refresh();

        return back()->with('status', $data['feedback_type'] === 'like'
            ? "Thanks! We'll rank this restaurant higher for you."
            : "Thanks! We'll rank this restaurant lower for you.");
    }
}