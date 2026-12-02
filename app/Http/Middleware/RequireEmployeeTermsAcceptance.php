<?php

namespace App\Http\Middleware;

use App\Services\HRMS\Terms\EmployeeTermsS;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireEmployeeTermsAcceptance
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user() ?: $request->user();
        if (! $user) {
            return $next($request);
        }

        $routeName = optional($request->route())->getName();
        $allowedRoutes = [
            'logout',
        ];

        if (($routeName && in_array($routeName, $allowedRoutes, true))
            || ($routeName && str_starts_with($routeName, 'terms.'))) {
            return $next($request);
        }

        $termsService = app(EmployeeTermsS::class);
        if (! $termsService->acceptanceRequired($user)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'status' => false,
                'code' => 'TERMS_ACCEPTANCE_REQUIRED',
                'message' => 'Please accept the current Company Terms & Conditions to continue.',
                'data' => [
                    'terms_acceptance_required' => true,
                    'next_route' => 'terms_acceptance',
                    'terms' => $termsService->currentPublishedForUser($user),
                ],
            ], 428);
        }

        return redirect()->route('terms.show');
    }
}
