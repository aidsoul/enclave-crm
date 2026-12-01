<?php

namespace App\Policies;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LeadPolicy
{
    public function complete(User $user, Lead $lead): Response
    {
        if ($user->isOwner() || $lead->status === LeadStatus::IN_PROGRESS || $lead->status === LeadStatus::COMPLETED) {
            return Response::allow();
        }

        return Response::denyWithStatus(422, 'Завершить можно только заявку со статусом «В работе».');
    }

    public function delete(User $user, Lead $lead): Response
    {
        if ($user->isOwner()) {
            return Response::allow();
        }

        if ($user->isManager() && ($lead->manager_id === null || (int) $lead->manager_id === (int) $user->id)) {
            return Response::allow();
        }

        return Response::deny('Нельзя удалить чужую заявку.');
    }
}
