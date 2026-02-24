<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

/**
 * Authorization policy for KYC business application records.
 *
 * In this testbench, any authenticated user may perform all KYC actions.
 * Replace these stubs with role-based checks (e.g. $user->hasRole('kyc_reviewer'))
 * before deploying to a production environment.
 */
final class BusinessPolicy
{
    /**
     * Any authenticated user may view the applications list.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Any authenticated user may view a single application.
     */
    public function view(User $user, Business $business): bool
    {
        return true;
    }

    /**
     * Any authenticated user may submit a new application in this demo.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Gate used by KycService to guard approve/flag/reject decisions.
     * Prevents changes to applications already in a terminal state.
     */
    public function decide(User $user, Business $business): bool
    {
        return ! in_array($business->status, ['approved', 'rejected'], strict: true);
    }

    /**
     * Agent actions (runBusinessValidation, runKycAssessment, runUsageAnalysis)
     * are gated here. Only permitted while the application is under review.
     */
    public function runAgentAction(User $user, Business $business): bool
    {
        return in_array($business->status, ['pending', 'reviewing', 'flagged'], strict: true);
    }
}
