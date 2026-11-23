<?php

namespace App\Http\Controllers\Api\V1\Terms;

use App\Http\Controllers\Controller;
use App\Services\HRMS\Terms\EmployeeTermsS;
use Illuminate\Http\Request;

class TermsAcceptanceApiC extends Controller
{
    public function current(Request $request, EmployeeTermsS $termsService)
    {
        $terms = $termsService->currentPublished();
        $isEmployee = $termsService->employeeForUser($request->user()) !== null;

        return response()->json([
            'success' => true,
            'message' => $terms ? 'Current Terms & Conditions.' : 'No Terms & Conditions are published.',
            'data' => [
                'terms_acceptance_required' => $isEmployee && $terms !== null && ! $termsService->hasAccepted($request->user(), $terms),
                'accepted' => ! $isEmployee || ! $terms || $termsService->hasAccepted($request->user(), $terms),
                'terms' => $terms ? [
                    'id' => $terms->id,
                    'version' => $terms->version,
                    'title' => $terms->title,
                    'content' => $terms->content,
                    'effective_at' => optional($terms->effective_at)->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    public function accept(Request $request, EmployeeTermsS $termsService)
    {
        $data = $request->validate([
            'accepted' => ['required', 'accepted'],
            'terms_id' => ['required', 'integer'],
        ]);

        $terms = $termsService->currentPublished();
        if (! $terms || (int) $terms->id !== (int) $data['terms_id']) {
            return response()->json([
                'success' => false,
                'code' => 'TERMS_VERSION_CHANGED',
                'message' => 'The current Terms version changed. Fetch the latest version and review it before accepting.',
                'data' => ['terms_acceptance_required' => $terms !== null],
            ], 409);
        }

        if (! $termsService->employeeForUser($request->user())) {
            return response()->json(['success' => false, 'message' => 'No employee profile is linked to this account.'], 403);
        }

        $termsService->accept($request->user(), $terms, 'mobile', $request->ip(), $request->userAgent());

        return response()->json([
            'success' => true,
            'message' => 'Terms & Conditions accepted.',
            'data' => [
                'accepted' => true,
                'terms_acceptance_required' => false,
                'terms_id' => $terms->id,
                'version' => $terms->version,
            ],
        ]);
    }
}
