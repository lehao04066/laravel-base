<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = Review::whereIn('venue_id', $this->accessibleVenueIds())
            ->with(['user', 'venue', 'booking', 'reply.user'])
            ->when($request->filled('status'), fn ($q) => $q->where('is_approved', $request->status === 'approved'))
            ->latest()->paginate(12)->withQueryString();

        return view('admin.reviews', compact('reviews'));
    }

    public function approve(Review $review)
    {
        $this->authorizeVenue((int) $review->venue_id);
        $this->setVisibility($review, true);

        return back()->with('success', 'Đã duyệt đánh giá và hiển thị cho khách hàng.');
    }

    public function hide(Review $review)
    {
        $this->authorizeSuperAdmin();
        $this->setVisibility($review, false);

        return back()->with('success', 'Đã ẩn đánh giá.');
    }

    private function setVisibility(Review $review, bool $visible): void
    {
        DB::transaction(function () use ($review, $visible) {
            Venue::whereKey($review->venue_id)->lockForUpdate()->firstOrFail();
            $review = Review::whereKey($review->id)->lockForUpdate()->firstOrFail();
            if ($visible && $review->hidden_at) {
                $this->authorizeSuperAdmin();
            }
            $review->forceFill(['is_approved' => $visible, 'hidden_at' => $visible ? null : now()])->save();
            $this->refreshVenueRating($review->venue_id);
        });
    }

    public function reply(Request $request, Review $review)
    {
        $this->authorizeVenue((int) $review->venue_id);
        $data = $request->validate(['reply_text' => ['required', 'string', 'max:2000']]);
        ReviewReply::updateOrCreate(
            ['review_id' => $review->id],
            ['user_id' => $request->user()->id, 'reply_text' => $data['reply_text']]
        );

        return back()->with('success', 'Đã gửi phản hồi CSKH.');
    }

    private function refreshVenueRating(int $venueId): void
    {
        $stats = Review::query()
            ->where('venue_id', $venueId)
            ->where('is_approved', true)
            ->selectRaw('COALESCE(AVG(rating), 0) as average_rating, COUNT(*) as reviews_count')
            ->first();

        Venue::whereKey($venueId)->update([
            'rating_avg' => round((float) ($stats->average_rating ?? 0), 2),
            'reviews_count' => (int) ($stats->reviews_count ?? 0),
        ]);
    }
}
