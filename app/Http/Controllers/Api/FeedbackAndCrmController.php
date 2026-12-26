<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeedbackAndCrmController extends Controller
{
    public function listFeedback(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $rows = DB::table('feedback')->where('owner_id', $user->id)->orderBy('created_at', 'desc')->take(100)->get();
        $avg = $rows->count() > 0 ? round((float) $rows->avg('overall_rating'), 2) : 0;
        return response()->json(['success' => true, 'data' => ['averageRating' => $avg, 'count' => $rows->count(), 'items' => $rows]]);
    }

    public function submitPublicFeedback(Request $request)
    {
        $v = $request->validate([
            'ownerId' => 'required|string',
            'guest_name' => 'nullable|string|max:150',
            'overall_rating' => 'required|integer|min:1|max:5',
            'category_ratings' => 'nullable|array',
            'item_ratings' => 'nullable|array',
            'comment' => 'nullable|string|max:1000',
            'would_recommend' => 'nullable|boolean',
        ]);
        $owner = Owner::where('id', $v['ownerId'])->orWhere('username', $v['ownerId'])->orWhere('slug', $v['ownerId'])->first();
        if (!$owner) return response()->json(['success' => false, 'error' => ['message' => 'Venue not found']], 404);

        $id = (string) Str::uuid();
        $flagged = (int) $v['overall_rating'] <= 2;
        DB::table('feedback')->insert([
            'id' => $id,
            'owner_id' => $owner->id,
            'guest_name' => $v['guest_name'] ?? 'Guest',
            'overall_rating' => $v['overall_rating'],
            'category_ratings' => isset($v['category_ratings']) ? json_encode($v['category_ratings']) : null,
            'item_ratings' => isset($v['item_ratings']) ? json_encode($v['item_ratings']) : null,
            'comment' => $v['comment'] ?? null,
            'would_recommend' => (bool) ($v['would_recommend'] ?? true),
            'flagged_followup' => $flagged,
            'is_public' => (int) $v['overall_rating'] >= 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($flagged) {
            NotificationService::create($owner->id, 'negative_feedback', "Low Rating ({$v['overall_rating']}★)", $v['comment'] ?? 'A guest submitted negative feedback requiring follow-up.', 'owner', null, ['feedbackId' => $id], 'high');
        }

        return response()->json(['success' => true, 'data' => ['id' => $id], 'message' => 'Thank you for your feedback!'], 201);
    }

    public function respondFeedback(Request $request, string $id)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate(['staff_response' => 'required|string|max:600', 'is_public' => 'nullable|boolean']);
        DB::table('feedback')->where('owner_id', $user->id)->where('id', $id)->update([
            'staff_response' => $v['staff_response'],
            'responded_at' => now(),
            'is_public' => $v['is_public'] ?? false,
            'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Response saved.']);
    }

    public function listGuests(Request $request)
    {
        $user = $request->attributes->get('auth_user');
        $guests = DB::table('guests')->where('owner_id', $user->id)->whereNull('deleted_at')->orderBy('lifetime_spend', 'desc')->get();
        return response()->json(['success' => true, 'data' => $guests]);
    }

    public function adjustLoyalty(Request $request, string $guestId)
    {
        $user = $request->attributes->get('auth_user');
        $v = $request->validate(['points_delta' => 'required|integer', 'type' => 'required|in:earn,redeem,adjust', 'reference' => 'nullable|string|max:120']);
        $g = DB::table('guests')->where('owner_id', $user->id)->where('id', $guestId)->first();
        if (!$g) return response()->json(['success' => false, 'error' => ['message' => 'Guest not found']], 404);

        $nextPts = max(0, ((int) ($g->loyalty_points ?? 0)) + (int) $v['points_delta']);
        $tier = $nextPts >= 5000 ? 'platinum' : ($nextPts >= 2000 ? 'gold' : ($nextPts >= 500 ? 'silver' : 'bronze'));
        DB::table('guests')->where('id', $guestId)->update(['loyalty_points' => $nextPts, 'loyalty_tier' => $tier, 'updated_at' => now()]);
        DB::table('loyalty_transactions')->insert([
            'id' => (string) Str::uuid(), 'owner_id' => $user->id, 'guest_id' => $guestId,
            'points_delta' => $v['points_delta'], 'type' => $v['type'], 'reference' => $v['reference'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'data' => ['loyalty_points' => $nextPts, 'loyalty_tier' => $tier], 'message' => 'Loyalty points updated.']);
    }
}
