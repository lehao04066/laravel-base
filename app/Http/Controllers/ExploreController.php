<?php

namespace App\Http\Controllers;

use App\Models\CourtType;
use App\Models\Venue;
use App\Services\CourtAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExploreController extends Controller
{
    public function index(Request $request, CourtAvailabilityService $availability)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:20000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:20000000', 'gte:min_price'],
            'court_type_id' => ['nullable', 'integer', 'exists:court_types,id'],
            'date' => ['nullable', 'date', 'after_or_equal:today', 'required_with:start_time,end_time'],
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:date,end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time', 'required_with:date,start_time'],
            'sort' => ['nullable', 'in:recommended,price_asc,price_desc,distance'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'favorites' => ['nullable', 'boolean'],
        ]);

        if (($filters['favorites'] ?? false) && ! Auth::check()) {
            return redirect()->route('login');
        }

        $sort = $filters['sort'] ?? 'recommended';
        $latitude = isset($filters['latitude']) ? (float) $filters['latitude'] : null;
        $longitude = isset($filters['longitude']) ? (float) $filters['longitude'] : null;
        $courtTypeId = isset($filters['court_type_id']) ? (int) $filters['court_type_id'] : null;

        $query = Venue::query()
            ->with([
                'courts' => fn ($courts) => $courts->where('is_active', true)
                    ->when($courtTypeId, fn ($courts) => $courts->where('court_type_id', $courtTypeId)),
                'pricingRules',
            ])
            ->withMin('pricingRules as min_hourly_price', 'price_per_hour')
            ->where('is_active', true);

        $favoritesOnly = (bool) ($filters['favorites'] ?? false);
        if ($favoritesOnly) {
            $query->whereHas('favoritedBy', fn ($users) => $users->where('users.id', Auth::id()));
        }

        if (! empty($filters['q'])) {
            $keyword = trim($filters['q']);
            $query->where(function ($builder) use ($keyword) {
                $builder->where('name', 'like', "%{$keyword}%")
                    ->orWhere('district', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%")
                    ->orWhere('city', 'like', "%{$keyword}%");
            });
        }

        if (! empty($filters['district']) && $filters['district'] !== 'all') {
            $query->where('district', $filters['district']);
        }
        if (! empty($filters['city']) && $filters['city'] !== 'all') {
            $query->where('city', $filters['city']);
        }
        if ($courtTypeId) {
            $query->whereHas('courts', fn ($courts) => $courts
                ->where('is_active', true)->where('court_type_id', $courtTypeId));
        }

        $minimumPrice = $filters['min_price'] ?? null;
        $maximumPrice = $filters['max_price'] ?? null;
        if ($minimumPrice !== null || $maximumPrice !== null) {
            $lowestPriceSql = 'COALESCE((SELECT MIN(cpr.price_per_hour) FROM court_pricing_rules AS cpr WHERE cpr.venue_id = venues.id';
            $priceFilterBindings = [];
            if ($courtTypeId) {
                $lowestPriceSql .= ' AND (cpr.court_type_id IS NULL OR cpr.court_type_id = ?)';
                $priceFilterBindings[] = $courtTypeId;
            }
            $lowestPriceSql .= '), 150000)';
            if ($minimumPrice !== null) {
                $query->whereRaw($lowestPriceSql.' >= ?', [...$priceFilterBindings, (float) $minimumPrice]);
            }
            if ($maximumPrice !== null) {
                $query->whereRaw($lowestPriceSql.' <= ?', [...$priceFilterBindings, (float) $maximumPrice]);
            }
        }

        $venues = $query->latest()->get();
        if ($courtTypeId) {
            $venues->each(function ($venue) use ($courtTypeId) {
                $venue->min_hourly_price = $venue->pricingRules
                    ->filter(fn ($rule) => $rule->court_type_id === null || (int) $rule->court_type_id === $courtTypeId)
                    ->min('price_per_hour') ?? 150000;
            });
        }
        if (! empty($filters['date']) && ! empty($filters['start_time']) && ! empty($filters['end_time'])) {
            $start = $filters['start_time'].':00';
            $end = $filters['end_time'].':00';
            $venues = $venues->map(function ($venue) use ($availability, $filters, $start, $end) {
                $availableCourts = $venue->courts->filter(fn ($court) => $availability->isSlotAvailable(
                    $court->id,
                    $filters['date'],
                    $start,
                    $end
                ))->values();
                $venue->setRelation('courts', $availableCourts);

                return $venue;
            })->filter(fn ($venue) => $venue->courts->isNotEmpty())->values();
        }

        if ($sort === 'distance' && $latitude !== null && $longitude !== null) {
            $venues->each(function ($venue) use ($latitude, $longitude) {
                if ($venue->latitude === null || $venue->longitude === null) {
                    $venue->distance_km = null;

                    return;
                }

                $lat1 = deg2rad($latitude);
                $lat2 = deg2rad((float) $venue->latitude);
                $deltaLat = $lat2 - $lat1;
                $deltaLng = deg2rad((float) $venue->longitude - $longitude);
                $a = sin($deltaLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($deltaLng / 2) ** 2;
                $venue->distance_km = 6371 * 2 * asin(min(1, sqrt($a)));
            });
            $venues = $venues->sortBy(fn ($venue) => $venue->distance_km ?? INF)->values();
        } elseif ($sort === 'price_asc') {
            $venues = $venues->sortBy(fn ($venue) => (float) ($venue->min_hourly_price ?? 150000))->values();
        } elseif ($sort === 'price_desc') {
            $venues = $venues->sortByDesc(fn ($venue) => (float) ($venue->min_hourly_price ?? 150000))->values();
        }

        $districts = Venue::where('is_active', true)->distinct()->orderBy('district')->pluck('district')->filter();
        $cities = Venue::where('is_active', true)->distinct()->orderBy('city')->pluck('city')->filter();
        $courtTypes = CourtType::whereHas('courts', fn ($courts) => $courts->where('is_active', true))
            ->orderBy('name')->get();
        $hasCoordinates = $latitude !== null && $longitude !== null;
        $favoriteVenueIds = Auth::check()
            ? Auth::user()->favoriteVenues()->pluck('venues.id')->map(fn ($id) => (int) $id)
            : collect();

        return view('customer.explore', compact(
            'venues', 'districts', 'cities', 'courtTypes', 'sort', 'hasCoordinates',
            'favoriteVenueIds', 'favoritesOnly'
        ));
    }

    public function show(string $slug, Request $request)
    {
        return app(CourtBookingController::class)->showVenue($slug, $request);
    }
}
