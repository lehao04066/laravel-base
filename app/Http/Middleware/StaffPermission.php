<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chặn nhân viên làm việc ngoài quyền của vị trí (vd: staff.permission:check_in).
 */
class StaffPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless(
            $request->user()?->hasStaffPermission($permission),
            403,
            'Vị trí của bạn không có quyền thực hiện thao tác này.'
        );

        return $next($request);
    }
}
