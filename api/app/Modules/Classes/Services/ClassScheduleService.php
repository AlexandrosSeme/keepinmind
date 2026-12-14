<?php

declare(strict_types=1);

namespace App\Modules\Classes\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Classes\Events\SessionCancelled;
use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Models\Enums\SessionStatus;
use App\Modules\Classes\Models\Enums\SessionType;
use App\Modules\Classes\Repositories\Contracts\ClassSessionRepositoryContract;
use App\Modules\Staff\Repositories\Contracts\StaffMemberRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClassScheduleService
{
    public function __construct(
        private readonly ClassSessionRepositoryContract $sessions,
        private readonly StaffMemberRepositoryContract $staff,
    ) {}

    /**
     * Sessions between the given dates for the calendar view.
     *
     * @return Collection<int, ClassSession>
     */
    public function between(string $from, string $to): Collection
    {
        return $this->sessions->between($from.' 00:00:00', $to.' 23:59:59');
    }

    public function findById(int $id): ClassSession
    {
        $session = $this->sessions->findById($id);

        if ($session === null) {
            throw DomainRuleViolationException::because('Session not found.');
        }

        return $session;
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data, int $userId): ClassSession
    {
        $startsAt = CarbonImmutable::parse($data['starts_at']);

        if ($startsAt->isPast()) {
            throw DomainRuleViolationException::because('Sessions cannot be scheduled in the past.');
        }

        $endsAt = CarbonImmutable::parse($data['ends_at'] ?? $startsAt->addHour()->toDateTimeString());

        if ($endsAt->lte($startsAt)) {
            throw DomainRuleViolationException::because('The session end must be after its start.');
        }

        if (isset($data['trainer_id']) && $data['trainer_id'] !== null && ! $this->trainerIsActive((int) $data['trainer_id'])) {
            throw DomainRuleViolationException::because('The selected trainer is not an active staff member.');
        }

        $type = $data['type'] ?? SessionType::Class_->value;

        return $this->sessions->create([
            'class_type_id' => isset($data['class_type_id']) ? (int) $data['class_type_id'] : null,
            'type' => $type,
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'trainer_id' => $data['trainer_id'] ?? null,
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
            'capacity' => (int) ($data['capacity'] ?? $this->defaultCapacity($type)),
            'color' => $data['color'] ?? null,
            'status' => SessionStatus::Scheduled->value,
            'room' => $data['room'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $userId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ClassSession $session, array $data): ClassSession
    {
        if ($session->status === SessionStatus::Cancelled) {
            throw DomainRuleViolationException::because('Cancelled sessions cannot be edited.');
        }

        $attributes = [];

        if (isset($data['trainer_id'])) {
            if ($data['trainer_id'] !== null && ! $this->trainerIsActive((int) $data['trainer_id'])) {
                throw DomainRuleViolationException::because('The selected trainer is not an active staff member.');
            }
            $attributes['trainer_id'] = $data['trainer_id'];
        }

        if (isset($data['starts_at'])) {
            $startsAt = CarbonImmutable::parse($data['starts_at']);
            $attributes['starts_at'] = $startsAt->toDateTimeString();
            $attributes['ends_at'] = CarbonImmutable::parse($data['ends_at'] ?? $session->ends_at->toDateTimeString())->toDateTimeString();
        } elseif (isset($data['ends_at'])) {
            $attributes['ends_at'] = CarbonImmutable::parse($data['ends_at'])->toDateTimeString();
        }

        if (isset($attributes['starts_at'], $attributes['ends_at']) && $attributes['ends_at'] <= $attributes['starts_at']) {
            throw DomainRuleViolationException::because('The session end must be after its start.');
        }

        if (array_key_exists('class_type_id', $data)) {
            $attributes['class_type_id'] = $data['class_type_id'] !== null ? (int) $data['class_type_id'] : null;
        }

        foreach (['type', 'title', 'description', 'color', 'capacity', 'room', 'notes'] as $field) {
            if (array_key_exists($field, $data)) {
                $attributes[$field] = $data[$field];
            }
        }

        if (isset($data['capacity']) && (int) $data['capacity'] < $session->bookedCount()) {
            throw DomainRuleViolationException::because(sprintf('Capacity cannot go below the %d active bookings.', $session->bookedCount()));
        }

        return $this->sessions->update($session, $attributes);
    }

    /**
     * Cancels a session; members with active bookings are notified via the
     * SessionCancelled listener.
     */
    public function cancel(ClassSession $session): ClassSession
    {
        if ($session->status !== SessionStatus::Scheduled) {
            throw DomainRuleViolationException::because('Only scheduled sessions can be cancelled.');
        }

        $session = DB::transaction(function () use ($session): ClassSession {
            $session = $this->sessions->update($session, ['status' => SessionStatus::Cancelled->value]);

            $session->bookings()->where('status', 'booked')->update([
                'status' => 'cancelled',
                'cancelled_at' => now()->toDateTimeString(),
            ]);

            return $session->refresh();
        });

        SessionCancelled::dispatch($session->load('bookings.member', 'classType'));

        return $session;
    }

    /**
     * Personal training and appointments default to a single participant,
     * while classes keep the previous default of 20 spots.
     */
    private function defaultCapacity(string $type): int
    {
        return in_array($type, [SessionType::PersonalTraining->value, SessionType::Appointment->value], true) ? 1 : 20;
    }

    private function trainerIsActive(int $trainerId): bool
    {
        $trainer = $this->staff->findById($trainerId);

        return $trainer !== null && $trainer->is_active;
    }
}
