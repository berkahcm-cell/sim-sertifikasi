<?php

namespace App\Modules\WhatsAppNotification\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\WhatsAppAccessService;

class WhatsAppPolicy
{
    public function __construct(private readonly WhatsAppAccessService $access) {}

    public function viewAny(User $user): bool
    {
        return $user->can('whatsapp.view');
    }

    public function sendAdmin(User $user): bool
    {
        return $this->access->canSendAdmin($user);
    }

    public function sendAssessor(User $user): bool
    {
        return $this->access->canSendAssessor($user);
    }

    public function send(User $user, Registration $registration): bool
    {
        return $user->can('whatsapp.view') && $this->access->canSendTo($user, $registration);
    }

    public function view(User $user, WhatsAppNotificationLog $log): bool
    {
        if (! $user->can('whatsapp.history.view') && ! $user->can('whatsapp.view')) {
            return false;
        }

        if ($this->access->canSendAdmin($user)) {
            return true;
        }

        return (int) $log->sender_user_id === (int) $user->getKey()
            && $this->access->canSendAssessor($user);
    }

    public function viewProgress(User $user, Registration $registration): bool
    {
        return $user->can('whatsapp.view') && $this->access->canSendTo($user, $registration);
    }

    public function operate(User $user, WhatsAppNotificationLog $log): bool
    {
        return $user->can('whatsapp.view')
            && (int) $log->sender_user_id === (int) $user->getKey()
            && ($this->access->canSendAdmin($user) || $this->access->canSendAssessor($user));
    }

    public function viewTemplates(User $user): bool
    {
        return $user->can('whatsapp.template.view');
    }

    public function manageTemplates(User $user): bool
    {
        return $user->can('whatsapp.template.manage')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function viewHistory(User $user): bool
    {
        return $user->can('whatsapp.history.view');
    }

    public function exportHistory(User $user): bool
    {
        return $user->can('whatsapp.history.export');
    }

    public function manageSender(User $user): bool
    {
        return $user->can('whatsapp.view')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value, UserRole::Asesor->value]);
    }
}
