<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Memberships\Repositories\Contracts\MembershipPlanRepositoryContract;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MembershipPlanService
{
    public function __construct(
        private readonly MembershipPlanRepositoryContract $plans,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return Collection<int, MembershipPlan>
     */
    public function list(bool $includeInactive = false): Collection
    {
        return $this->plans->all(! $includeInactive);
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data): MembershipPlan
    {
        return $this->plans->create([
            ...$data,
            'vat_rate' => $data['vat_rate'] ?? $this->settings->getFloat('finance.vat_rate'),
            'slug' => $this->uniqueSlug((string) $data['name']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MembershipPlan $plan, array $data): MembershipPlan
    {
        return $this->plans->update($plan, $data);
    }

    /** Soft-delete: existing memberships keep the plan, new sales stop. */
    public function deactivate(MembershipPlan $plan): MembershipPlan
    {
        return $this->plans->update($plan, ['is_active' => false]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while ($this->slugTaken($slug)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function slugTaken(string $slug): bool
    {
        return MembershipPlan::query()->where('slug', $slug)->exists();
    }
}
