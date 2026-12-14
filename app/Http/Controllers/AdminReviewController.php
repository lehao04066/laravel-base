<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\ReviewReply;
use App\Models\Venue;
use Illuminate\Http\Request;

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
        $review->update(['is_approved' => true]);
        $this->refreshVenueRating($review->venue_id);
        return back()->with('success', 'Đã duyệt đánh giá và hiển thị cho khách hàng.');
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
