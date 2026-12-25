<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\CourtType;
use App\Models\Venue;
use App\Services\CourtAvailabilityService;
use App\Support\CourtTime;
use Carbon\Carbon;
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
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:20000000', \Illuminate\Validation\Rule::when($request->filled('min_price'), 'gte:min_price')],
            'court_type_id' => ['nullable', 'integer', 'exists:court_types,id'],
            'environment' => ['nullable', 'in:indoor,outdoor'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'required_with:start_time,end_time'],
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:date,end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:date,start_time'],
            'sort' => ['nullable', 'in:recommended,price_asc,price_desc,distance'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'favorites' => ['nullable', 'boolean'],
        ], [
            'min_price.min' => 'Giá thấp nhất không được nhỏ hơn 0 đồng.',
            'max_price.min' => 'Giá cao nhất không được nhỏ hơn 0 đồng.',
            'min_price.numeric' => 'Giá thấp nhất phải là một số.',
            'max_price.numeric' => 'Giá cao nhất phải là một số.',
            'min_price.max' => 'Giá thấp nhất không được vượt quá 20.000.000 đồng.',
            'max_price.max' => 'Giá cao nhất không được vượt quá 20.000.000 đồng.',
            'max_price.gte' => 'Giá cao nhất phải lớn hơn hoặc bằng giá thấp nhất.',
            'date.after_or_equal' => 'Ngày chơi không được ở trong quá khứ.',
            'date.date_format' => 'Ngày chơi không hợp lệ.',
            'date.required_with' => 'Vui lòng chọn ngày chơi khi nhập giờ.',
            'start_time.required_with' => 'Vui lòng chọn giờ bắt đầu.',
            'end_time.required_with' => 'Vui lòng chọn giờ kết thúc.',
            'start_time.date_format' => 'Giờ bắt đầu không hợp lệ.',
            'end_time.date_format' => 'Giờ kết thúc không hợp lệ.',
        ]);

        if (! empty($filters['date']) && ! empty($filters['start_time'])
            && $filters['date'] === today()->toDateString()
            && $filters['start_time'] <= now()->format('H:i')) {
            return back()->withErrors(['start_time' => 'Giờ bắt đầu đã qua. Vui lòng chọn giờ tiếp theo.'])->withInput();
        }

        if (($filters['favorites'] ?? false) && ! Auth::check()) {
            return redirect()->route('login');
        }

        $sort = $filters['sort'] ?? 'recommended';
        $latitude = isset($filters['latitude']) ? (float) $filters['latitude'] : null;
        $longitude = isset($filters['longitude']) ? (float) $filters['longitude'] : null;
        $courtTypeId = isset($filters['court_type_id']) ? (int) $filters['court_type_id'] : null;
        $environment = $filters['environment'] ?? null;

        $query = Venue::query()
            ->with([
                'courts' => fn ($courts) => $courts->where('is_active', true)
                    ->when($courtTypeId, fn ($courts) => $courts->where('court_type_id', $courtTypeId))
                    ->when($environment, fn ($courts) => $courts->where('environment', $environment)),
                'pricingRules', 'operatingHours', 'holidays',
            ])
            ->withMin('pricingRules as min_hourly_price', 'price_per_hour')
            ->visibleToCustomers();

        $favoritesOnly = (bool) ($filters['favorites'] ?? false);
        if ($favoritesOnly) {
            $query->whereHas('favoritedBy', fn ($users) => $users->where('users.id', Auth::id()));
        }

        if ($courtTypeId) {
            $query->whereHas('courts', fn ($courts) => $courts
                ->where('is_active', true)->where('court_type_id', $courtTypeId));
        }
        if ($environment) {
            $query->whereHas('courts', fn ($courts) => $courts
                ->where('is_active', true)->where('environment', $environment));
        }

        $minimumPrice = $filters['min_price'] ?? null;
        $maximumPrice = $filters['max_price'] ?? null;
        if (empty($filters['date']) && ($minimumPrice !== null || $maximumPrice !== null)) {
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

        foreach ($filters['amenities'] ?? [] as $amenityId) {
            $query->whereHas('amenities', fn ($amenities) => $amenities->whereKey($amenityId));
        }
        $nearbyQuery = clone $query;
        if (! empty($filters['q'])) {
            $keyword = '%'.strtr(trim($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($builder) use ($keyword) {
                foreach (['name', 'district', 'address', 'city'] as $column) {
                    $builder->orWhereRaw("$column LIKE ? ESCAPE '!'", [$keyword]);
                }
            });
        }

        if (! empty($filters['district']) && $filters['district'] !== 'all') {
            $query->where('district', $filters['district']);
        }
        if (! empty($filters['city']) && $filters['city'] !== 'all') {
            $query->where('city', $filters['city']);
        }
        $venues = $query->latest()->get();
        if ($courtTypeId) {
            $venues->each(function ($venue) use ($courtTypeId) {
                $venue->min_hourly_price = $venue->pricingRules
                    ->filter(fn ($rule) => $rule->court_type_id === null || (int) $rule->court_type_id === $courtTypeId)
                    ->min('price_per_hour') ?? 150000;
            });
        }
        $suggestions = collect();
        $nearbySuggestions = collect();
        if (! empty($filters['date'])) {
            $references = $venues->filter(fn ($venue) => $venue->latitude !== null && $venue->longitude !== null);
            $originalIds = $venues->modelKeys();
            $venues = $venues->filter(function ($venue) use ($filters, $availability, $suggestions) {
                $offer = $this->findWindow($venue, $filters, $availability);
                if (! $offer) {
                    return false;
                }
                if (! $offer['is_exact']) {
                    $suggestions->push($offer);
                    return false;
                }
                return true;
            })->values();
            if ($venues->isEmpty()) {
                $suggestions = $suggestions->sortBy('offset')->take(3);
                $origin = $references->first();
                $lat = $origin?->latitude ?? $latitude;
                $lng = $origin?->longitude ?? $longitude;
                if ($lat !== null && $lng !== null) {
                    $candidates = $nearbyQuery->whereNotIn('venues.id', $originalIds)
                        ->whereNotNull('latitude')->whereNotNull('longitude')->get();
                    foreach ($candidates as $venue) {
                        $offer = $this->findWindow($venue, $filters, $availability, true);
                        if ($offer) {
                            $offer['km'] = $this->distance($lat, $lng, $venue);
                            $nearbySuggestions->push($offer);
                        }
                    }
                    $nearbySuggestions = $nearbySuggestions->sortBy('km')->take(3);
                }
            }
        }

        if ($latitude !== null && $longitude !== null) {
            $venues->each(function ($venue) use ($latitude, $longitude) {
                if ($venue->latitude === null || $venue->longitude === null) {
                    $venue->distance_km = null;

                    return;
                }

                $venue->distance_km = $this->distance($latitude, $longitude, $venue);
            });
        }
        if ($sort === 'distance' && $latitude !== null && $longitude !== null) {
            $venues = $venues->sortBy(fn ($venue) => $venue->distance_km ?? INF)->values();
        } elseif ($sort === 'price_asc') {
            $venues = $venues->sortBy(fn ($venue) => (float) ($venue->min_hourly_price ?? 150000))->values();
        } elseif ($sort === 'price_desc') {
            $venues = $venues->sortByDesc(fn ($venue) => (float) ($venue->min_hourly_price ?? 150000))->values();
        }

        $amenities = Amenity::orderBy('name')->get();
        $districts = Venue::visibleToCustomers()->distinct()->orderBy('district')->pluck('district')->filter();
        $cities = Venue::visibleToCustomers()->distinct()->orderBy('city')->pluck('city')->filter();
        $courtTypes = CourtType::whereHas('courts', fn ($courts) => $courts->where('is_active', true))
            ->orderBy('name')->get();
        $hasCoordinates = $latitude !== null && $longitude !== null;
        $favoriteVenueIds = Auth::check()
            ? Auth::user()->favoriteVenues()->pluck('venues.id')->map(fn ($id) => (int) $id)
            : collect();

        $banners = \App\Models\Post::published()->where('kind', 'banner')->latest('id')->get();
        return view('customer.explore', compact(
            'venues', 'districts', 'cities', 'courtTypes', 'sort', 'hasCoordinates',
            'favoriteVenueIds', 'favoritesOnly', 'banners', 'amenities', 'suggestions', 'nearbySuggestions'
        ));
    }

    private function distance(float $latitude, float $longitude, Venue $venue): float
    {
        $lat = deg2rad($latitude);
        $other = deg2rad($venue->latitude);
        $a = sin(($other - $lat) / 2) ** 2 + cos($lat) * cos($other) * sin(deg2rad($venue->longitude - $longitude) / 2) ** 2;
        return 12742 * asin(min(1, sqrt($a)));
    }

    private function findWindow(Venue $venue, array $filters, CourtAvailabilityService $availability, bool $exactOnly = false): ?array
    {
        $minutes = static fn ($time) => CourtTime::minutes($time);
        $start = $minutes($filters['start_time']);
        $duration = $minutes($filters['end_time']) - $start;
        if ($duration <= 0) {
            $duration += 24 * 60;
        }
        $step = (int) ($venue->slot_duration_minutes ?: 60);
        if ($step <= 0 || $duration > max($step, config('booking.max_duration_hours') * 60)) {
            return null;
        }
        $suggestedDuration = max($step, (int) (round($duration / $step) * $step));
        if ($exactOnly && $suggestedDuration !== $duration) {
            return null;
        }
        if ($suggestedDuration > max($step, config('booking.max_duration_hours') * 60)) {
            $suggestedDuration = (int) (floor($duration / $step) * $step);
        }
        $durationDelta = abs($suggestedDuration - $duration);
        $count = intdiv($suggestedDuration, $step);
        $best = null;
        $matched = collect();
        $requestedStart = CourtTime::at($filters['date'], $filters['start_time']);
        $businessDates = [
            Carbon::parse($filters['date'])->subDay()->toDateString(),
            $filters['date'],
        ];
        foreach ($venue->courts as $court) {
            $court->setRelation('venue', $venue);
            foreach ($businessDates as $businessDate) {
                $slots = $availability->getCourtSlots($court, $businessDate);
                for ($i = 0; $i + $count <= $slots->count(); $i++) {
                    $candidateStart = CourtTime::at($businessDate, $slots[$i]['start_time']);
                    $offset = abs((int) $requestedStart->diffInMinutes($candidateStart, false));
                    if (($exactOnly && $offset) || ($best && $offset > $best['offset'])) {
                        continue;
                    }
                    $window = $slots->slice($i, $count);
                    if ($window->contains('is_available', false)) {
                        continue;
                    }
                    $rate = $window->sum('price') * 60 / $suggestedDuration;
                    if ($rate < ($filters['min_price'] ?? 0) || $rate > ($filters['max_price'] ?? INF)) {
                        continue;
                    }
                    $isExact = $offset === 0 && $durationDelta === 0;
                    if ($isExact) {
                        $matched->push($court);
                    }
                    if (! $best || $offset < $best['offset'] || ($offset === $best['offset'] && $durationDelta < $best['duration_delta']) || ($offset === $best['offset'] && $durationDelta === $best['duration_delta'] && $rate < $best['rate'])) {
                        $candidateEnd = CourtTime::at($businessDate, $window->last()['end_time']);
                        $best = [
                            'venue' => $venue,
                            'court_id' => $court->id,
                            'suggest_start' => $window->first()['start_time'],
                            'suggest_end' => $window->last()['end_time'],
                            'offset' => $offset,
                            'duration_delta' => $durationDelta,
                            'is_exact' => $isExact,
                            'rate' => $rate,
                            'from' => $candidateStart->isSameDay($requestedStart) ? $candidateStart->format('H:i') : $candidateStart->format('H:i d/m'),
                            'to' => $candidateEnd->isSameDay($requestedStart) ? $candidateEnd->format('H:i') : $candidateEnd->format('H:i d/m'),
                        ];
                    }
                }
            }
        }
        if ($matched->isNotEmpty()) {
            $venue->setRelation('courts', $matched);
            $venue->min_hourly_price = $best['rate'];
        }
        return $best;
    }

    public function show(string $slug, Request $request)
    {
        return app(CourtBookingController::class)->showVenue($slug, $request);
    }
}
