<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\NotificationEvent;
use App\Enums\UserRole;
use App\Events\ApprovalRequested;
use App\Events\CorrectionsRequested;
use App\Events\DocumentCompleted;
use App\Events\StepAssigned;
use App\Events\StepReassigned;
use App\Events\StepCompleted;
use App\Models\DocumentWorkflowStep;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Events\Dispatcher;

/**
 * Turns workflow domain events into notifications (spec §5.9). Keeping
 * this out of WorkflowEngineService leaves the engine lean and lets the
 * transition tests run without any notification side-effects.
 */
class WorkflowNotificationSubscriber
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(StepAssigned::class, [self::class, 'onStepAssigned']);
        $events->listen(StepReassigned::class, [self::class, 'onStepReassigned']);
        $events->listen(ApprovalRequested::class, [self::class, 'onApprovalRequested']);
        $events->listen(CorrectionsRequested::class, [self::class, 'onCorrectionsRequested']);
        $events->listen(StepCompleted::class, [self::class, 'onStepCompleted']);
        $events->listen(DocumentCompleted::class, [self::class, 'onDocumentCompleted']);
    }

    public function onStepAssigned(StepAssigned $e): void
    {
        $this->notifyStep(NotificationEvent::StepAssigned, $e->step, [$e->step->assignee], $e->key());
    }

    public function onStepReassigned(StepReassigned $e): void
    {
        $this->notifyStep(NotificationEvent::TaskReassigned, $e->step, [$e->newUser], $e->key());
    }

    public function onApprovalRequested(ApprovalRequested $e): void
    {
        $recipients = collect([$e->step->department?->supervisor])
            ->merge(User::role(UserRole::Notario->value)->get())
            ->all();
        $this->notifyStep(NotificationEvent::ApprovalRequested, $e->step, $recipients, $e->key());
    }

    public function onCorrectionsRequested(CorrectionsRequested $e): void
    {
        $this->notifyStep(NotificationEvent::CorrectionsRequested, $e->step, [$e->step->assignee], $e->key());
    }

    public function onStepCompleted(StepCompleted $e): void
    {
        $this->notifyStep(NotificationEvent::StepCompleted, $e->step, [$e->step->document->registeredBy], $e->key());
    }

    public function onDocumentCompleted(DocumentCompleted $e): void
    {
        $recipients = collect([$e->document->registeredBy])
            ->merge(User::role(UserRole::Notario->value)->get())
            ->all();
        $this->notifications->notify(
            NotificationEvent::DocumentCompleted,
            $recipients,
            $e->key(),
            ['folio' => $e->document->folio, 'step' => ''],
            $e->document,
        );
    }

    /** @param array<int, User|null> $recipients */
    private function notifyStep(NotificationEvent $event, DocumentWorkflowStep $step, array $recipients, string $key): void
    {
        $this->notifications->notify(
            $event,
            $recipients,
            $key,
            ['folio' => $step->document->folio, 'step' => $step->name],
            $step->document,
            $step,
        );
    }
}
