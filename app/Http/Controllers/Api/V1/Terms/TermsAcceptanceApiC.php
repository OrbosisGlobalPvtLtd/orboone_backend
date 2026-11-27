<?php

namespace App\Http\Controllers\Api\V1\Terms;

use App\Http\Controllers\Controller;
use App\Models\HRMS\Terms\CompanyTermsM;
use App\Services\HRMS\Terms\EmployeeTermsS;
use Illuminate\Http\Request;

class TermsAcceptanceApiC extends Controller
{
    public function current(Request $request, EmployeeTermsS $termsService)
    {
        $user = $request->user();
        $terms = $termsService->currentPublishedForUser($user);
        $employee = $termsService->employeeForUser($user);
        $isEmployee = $employee !== null;

        return response()->json([
            'success' => true,
            'message' => $terms ? 'Current Terms & Conditions.' : 'No Terms & Conditions are published.',
            'data' => [
                'terms_acceptance_required' => $isEmployee && $terms !== null && ! $termsService->hasAccepted($user, $terms),
                'accepted' => ! $isEmployee || ! $terms || $termsService->hasAccepted($user, $terms),
                'terms' => $terms ? [
                    'id' => $terms->id,
                    'policy_type' => $terms->policy_type,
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

        $user = $request->user();
        $employee = $termsService->employeeForUser($user);

        if (! $employee) {
            return response()->json(['success' => false, 'message' => 'No employee profile is linked to this account.'], 403);
        }

        $currentTerms = $termsService->currentPublishedForUser($user);
        $requestedTerms = CompanyTermsM::query()->where('status', 'published')->find($data['terms_id']);
        $terms = $requestedTerms ?: $currentTerms;

        if (! $terms) {
            return response()->json([
                'success' => false,
                'code' => 'TERMS_NOT_FOUND',
                'message' => 'No active terms found to accept.',
            ], 404);
        }

        // Record acceptance for the submitted terms
        $termsService->accept($user, $terms, 'mobile', $request->ip(), $request->userAgent());

        // Crucial: If the user accepted a different stream or older version, also mark their current stream as accepted
        // to prevent 428 Precondition Required loops on subsequent API calls
        if ($currentTerms && (int) $currentTerms->id !== (int) $terms->id) {
            $termsService->accept($user, $currentTerms, 'mobile', $request->ip(), $request->userAgent());
        }

        return response()->json([
            'success' => true,
            'message' => 'Terms & Conditions accepted.',
            'data' => [
                'accepted' => true,
                'terms_acceptance_required' => false,
                'terms_id' => $currentTerms ? $currentTerms->id : $terms->id,
                'version' => $currentTerms ? $currentTerms->version : $terms->version,
            ],
        ]);
    }
}
