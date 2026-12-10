<?php

namespace App\Http\Controllers;

use App\Models\Venue;

abstract class Controller
{
    protected function accessibleVenues()
    {
        return Venue::query()->accessibleTo(request()->user());
    }

    protected function accessibleVenueIds(): array
    {
        return $this->accessibleVenues()->pluck('venues.id')->map(fn ($id) => (int) $id)->all();
    }

    protected function authorizeVenue(int $venueId): void
    {
        abort_unless(request()->user()?->canManageVenue($venueId), 403, 'Bạn không có quyền quản lý cụm sân này.');
    }

    protected function authorizeSuperAdmin(): void
    {
        abort_unless(request()->user()?->isSuperAdmin(), 403, 'Chỉ superadmin mới có quyền thực hiện thao tác này.');
    }
}
