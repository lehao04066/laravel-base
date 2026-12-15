<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteVenueController extends Controller
{
    public function store(Request $request, Venue $venue): RedirectResponse
    {
        abort_unless($venue->isVisibleToCustomers(), 404);

        $request->user()->favoriteVenues()->syncWithoutDetaching([$venue->id]);

        return back()->with('success', 'Đã lưu cụm sân vào danh sách yêu thích.');
    }

    public function destroy(Request $request, Venue $venue): RedirectResponse
    {
        $request->user()->favoriteVenues()->detach($venue->id);

        return back()->with('success', 'Đã bỏ cụm sân khỏi danh sách yêu thích.');
    }
}
