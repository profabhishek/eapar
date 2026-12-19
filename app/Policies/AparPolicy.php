<?php

namespace App\Policies;

use App\Enums\AparStage;
use App\Models\Apar;
use App\Models\User;

/**
 * Who may see what in an APAR.
 *
 *  - Employee: own self-appraisal always; grades and officer remarks only after disclosure.
 *    This applies to Admins and Super Admins for their OWN APAR too: their role gives them no
 *    early view of their own grades.
 *  - Reporting Officer: once the APAR has reached them (not while still with the employee).
 *  - Reviewing Officer: once it reaches the review stage; sees the RO assessment.
 *  - Officer with a pending transfer request addressed to them: the employee's self-appraisal only.
 *  - Administration / Super Admin: everything in other people's APARs.
 */
class AparPolicy
{
    public function view(User $user, Apar $apar): bool
    {
        return $apar->employee_id === $user->id
            || $this->actsAsAdmin($user, $apar)
            || $this->isReportingOfficerWithAccess($user, $apar)
            || $this->isReviewingOfficerWithAccess($user, $apar)
            || $this->hasPendingTransferTo($user, $apar);
    }

    /** RO assessment (grades, pen picture). */
    public function viewReporting(User $user, Apar $apar): bool
    {
        if ($apar->employee_id === $user->id) {
            return $apar->stage->isDisclosedToEmployee();
        }

        return $this->actsAsAdmin($user, $apar)
            || $this->isReportingOfficerWithAccess($user, $apar)
            || $this->isReviewingOfficerWithAccess($user, $apar);
    }

    /** RVO review. */
    public function viewReviewing(User $user, Apar $apar): bool
    {
        if ($apar->employee_id === $user->id) {
            return $apar->stage->isDisclosedToEmployee();
        }

        return $this->actsAsAdmin($user, $apar) || $this->isReviewingOfficerWithAccess($user, $apar);
    }

    /** Final grade and representation outcome. */
    public function viewFinal(User $user, Apar $apar): bool
    {
        if ($apar->employee_id === $user->id) {
            return $apar->stage->isDisclosedToEmployee();
        }

        return $this->actsAsAdmin($user, $apar);
    }

    public function downloadPdf(User $user, Apar $apar): bool
    {
        return $apar->stage === AparStage::Finalised && $apar->pdf_path
            && ($apar->employee_id === $user->id || $this->actsAsAdmin($user, $apar));
    }

    /** Admin rights never apply to one's own APAR. */
    private function actsAsAdmin(User $user, Apar $apar): bool
    {
        return $user->isAdmin() && $apar->employee_id !== $user->id;
    }

    private function isReportingOfficerWithAccess(User $user, Apar $apar): bool
    {
        return $apar->reporting_officer_id === $user->id && $apar->stage !== AparStage::SelfAppraisal;
    }

    private function isReviewingOfficerWithAccess(User $user, Apar $apar): bool
    {
        return $apar->reviewing_officer_id === $user->id
            && ! in_array($apar->stage, [AparStage::SelfAppraisal, AparStage::Reporting], true);
    }

    private function hasPendingTransferTo(User $user, Apar $apar): bool
    {
        return $apar->pendingTransfer()->where('to_user_id', $user->id)->exists();
    }
}
