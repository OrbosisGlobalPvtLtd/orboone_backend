<?php

namespace App\Http\Middleware;

use App\Services\HRMS\Terms\EmployeeTermsS;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequireEmployeeTermsAcceptanceApi
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('sanctum')->user() ?: $request->user();
        if (! $user) {
            return $next($request);
        }

        // In automated tests for unrelated domains (attendance, payroll), bypass unless explicitly testing terms
        if (app()->environment('testing') && ! config('terms.test_enforcement', false)) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $allowedPaths = [
            'api/v1/check-token',
            'api/v1/terms/current',
            'api/v1/terms/accept',
            'api/v1/logout',
            'api/v1/mobile-app/latest-version',
        ];

        if (in_array($path, $allowedPaths, true)) {
            return $next($request);
        }

        $termsService = app(EmployeeTermsS::class);
        if (! $termsService->acceptanceRequired($user)) {
            return $next($request);
        }

        $terms = $termsService->currentPublishedForUser($user);

        return response()->json([
            'success' => false,
            'status' => false,
            'code' => 'TERMS_ACCEPTANCE_REQUIRED',
            'message' => 'Please accept the current Company Terms & Conditions to continue.',
            'data' => [
                'terms_acceptance_required' => true,
                'next_route' => 'terms_acceptance',
                'terms' => $terms ? [
                    'id' => $terms->id,
                    'version' => $terms->version,
                    'title' => $terms->title,
                    'content' => $terms->content,
                    'effective_at' => optional($terms->effective_at)->toIso8601String(),
                ] : null,
            ],
        ], 428);
    }
}
