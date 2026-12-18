<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\CourtType;
use App\Models\Venue;
use App\Models\VenueLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminCatalogController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();

        return view('admin.catalog', [
            'locations' => VenueLocation::query()->withCount(['venues' => fn ($venues) => $venues->withTrashed()])->orderBy('city')->orderBy('district')->get(),
            'amenities' => Amenity::query()->withCount(['venues' => fn ($venues) => $venues->withTrashed()])->orderBy('name')->get(),
            'courtTypes' => CourtType::query()->withCount(['courts' => fn ($courts) => $courts->withTrashed()])->orderBy('name')->get(),
        ]);
    }

    public function storeLocation(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100', Rule::unique('venue_locations', 'city')->where(fn ($query) => $query->where('district', $request->input('district')))],
            'district' => ['required', 'string', 'max:100'],
        ]);
        VenueLocation::firstOrCreate($data);

        return back()->with('success', 'Đã lưu danh mục tỉnh/thành và quận/huyện.');
    }

    public function updateLocation(Request $request, VenueLocation $location)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100', Rule::unique('venue_locations', 'city')->where(fn ($query) => $query->where('district', $request->input('district')))->ignore($location->id)],
            'district' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($location, $data): void {
            $oldCity = $location->city;
            $oldDistrict = $location->district;
            Venue::withTrashed()->where('city', $oldCity)->where('district', $oldDistrict)
                ->update(['city' => $data['city'], 'district' => $data['district']]);
            $location->update($data);
        });

        return back()->with('success', 'Đã cập nhật địa chỉ trong danh mục và đồng bộ các cụm sân đang dùng.');
    }

    public function destroyLocation(VenueLocation $location)
    {
        $this->authorizeSuperAdmin();
        if (Venue::withTrashed()->where('city', $location->city)->where('district', $location->district)->exists()) {
            return back()->withErrors(['catalog' => 'Không thể xóa địa điểm đang được cụm sân sử dụng.']);
        }
        $location->delete();

        return back()->with('success', 'Đã xóa địa điểm khỏi danh mục.');
    }

    public function storeAmenity(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:amenities,name'], 'icon' => ['required', 'string', 'max:80']]);
        Amenity::create($data);

        return back()->with('success', 'Đã thêm tiện ích.');
    }

    public function updateAmenity(Request $request, Amenity $amenity)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('amenities', 'name')->ignore($amenity->id)],
            'icon' => ['required', 'string', 'max:80'],
        ]);
        $amenity->update($data);

        return back()->with('success', 'Đã cập nhật tiện ích.');
    }

    public function destroyAmenity(Amenity $amenity)
    {
        $this->authorizeSuperAdmin();
        if ($amenity->venues()->withTrashed()->exists()) {
            return back()->withErrors(['catalog' => "Không thể xóa tiện ích {$amenity->name} đang gắn với cụm sân."]);
        }
        $amenity->delete();

        return back()->with('success', 'Đã xóa tiện ích.');
    }

    public function storeCourtType(Request $request)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:court_types,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_premium' => ['nullable', 'boolean'],
        ]);
        CourtType::create($data + ['is_premium' => $request->boolean('is_premium')]);

        return back()->with('success', 'Đã thêm loại sân.');
    }

    public function updateCourtType(Request $request, CourtType $courtType)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('court_types', 'name')->ignore($courtType->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_premium' => ['nullable', 'boolean'],
        ]);
        $courtType->update($data + ['is_premium' => $request->boolean('is_premium')]);

        return back()->with('success', 'Đã cập nhật loại sân.');
    }

    public function destroyCourtType(CourtType $courtType)
    {
        $this->authorizeSuperAdmin();
        if ($courtType->courts()->withTrashed()->exists()) {
            return back()->withErrors(['catalog' => "Không thể xóa loại sân {$courtType->name} đang được sân con sử dụng."]);
        }
        $courtType->delete();

        return back()->with('success', 'Đã xóa loại sân.');
    }
}
