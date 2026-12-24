<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Domain\ValueObjects\Money;
use App\Modules\Attendance\Models\EntranceLog;
use App\Modules\Attendance\Models\Enums\EntranceType;
use App\Modules\Attendance\Models\Enums\EntranceValidationStatus;
use App\Modules\Attendance\Models\Enums\VisitMethod;
use App\Modules\Attendance\Models\Visit;
use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Models\ClassType;
use App\Modules\Classes\Models\Enums\SessionStatus;
use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoiceItem;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Enums\CardStatus;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Models\InAppNotification;
use App\Modules\Payments\Models\Enums\PaymentMethod;
use App\Modules\Payments\Models\Enums\PaymentType;
use App\Modules\Payments\Models\Payment;
use App\Modules\Staff\Models\Enums\StaffPosition;
use App\Modules\Staff\Models\StaffMember;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds a realistic demo gym: Greek members, plans, 8 months of membership
 * sales, payments, invoices (some unpaid = debts), attendance, classes with
 * bookings, staff and announcements. All dashboard/report numbers computed
 * by the application come from these rows — nothing is hardcoded anywhere.
 *
 * Financial totals use the Money value object exactly like production code.
 */
class DemoGymSeeder extends Seeder
{
    private const PLANS = [
        ['name' => 'Day Pass', 'duration_days' => 1, 'price' => '8.00', 'freeze' => 0, 'sort' => 1],
        ['name' => 'Weekly Unlimited', 'duration_days' => 7, 'price' => '18.00', 'freeze' => 0, 'sort' => 2],
        ['name' => 'Monthly Unlimited', 'duration_days' => 30, 'price' => '45.00', 'freeze' => 7, 'sort' => 3],
        ['name' => 'Student Monthly', 'duration_days' => 30, 'price' => '30.00', 'freeze' => 7, 'sort' => 4],
        ['name' => 'Off-Peak Monthly', 'duration_days' => 30, 'price' => '35.00', 'freeze' => 7, 'sort' => 5],
        ['name' => '2-Month Unlimited', 'duration_days' => 60, 'price' => '85.00', 'freeze' => 10, 'sort' => 6],
        ['name' => '3-Month Unlimited', 'duration_days' => 90, 'price' => '120.00', 'freeze' => 15, 'sort' => 7],
        ['name' => '6-Month Unlimited', 'duration_days' => 180, 'price' => '210.00', 'freeze' => 30, 'sort' => 8],
        ['name' => 'Annual Unlimited', 'duration_days' => 365, 'price' => '400.00', 'freeze' => 30, 'sort' => 9],
    ];

    private const MEMBER_NAMES = [
        ['Γιώργος', 'Παπαδόπουλος'], ['Μαρία', 'Παππά'], ['Νίκος', 'Γεωργίου'], ['Ελένη', 'Δημητρίου'],
        ['Δημήτρης', 'Αντωνίου'], ['Σοφία', 'Νικολάου'], ['Κώστας', 'Πέτρου'], ['Άννα', 'Μακρή'],
        ['Παναγιώτης', 'Οικονόμου'], ['Κατερίνα', 'Αλεξίου'], ['Θανάσης', 'Καραγιάννης'], ['Λaura', 'Κωνσταντίνου'],
        ['Στέλιος', 'Βασιλείου'], ['Δάφνη', 'Σταύρου'], ['Μιχάλης', 'Ζαφειρίου'], ['Ραφαέλα', 'Πανταζή'],
        ['Άγγελος', 'Ρήγα'], ['Ιωάννα', 'Λάμπρου'], ['Βαγγέλης', 'Σαμαρά'], ['Χριστίνα', 'Ντόβα'],
        ['Αλέξανδρος', 'Κατσάρου'], ['Ζωή', 'Φλώρου'], ['Μαρίνα', 'Ηλιάδου'], ['Πέτρος', 'Μαυρίδης'],
        ['Γεωργία', 'Τσάκου'], ['Χρήστος', 'Αθανασίου'], ['Ευαγγελία', 'Μιχαήλ'], ['Ανδρέας', 'Λαζάρου'],
        ['Δέσποινα', 'Κυριακού'], ['Γιάννης', 'Στεφάνου'], ['Αθηνά', 'Παπανικολάου'], ['Σπύρος', 'Δούκας'],
        ['Χριστίνα', 'Αναγνώστου'], ['Νικόλαος', 'Βλάχος'], ['Ειρήνη', 'Καλογήρου'], ['Μάριος', 'Χατζής'],
        ['Αγγελική', 'Σωτηρίου'], ['Πέτρος', 'Ιωαννίδης'], ['Ελένη', 'Κωνσταντίνου'], ['Βασίλης', 'Ράπτης'],
        ['Κατερίνα', 'Δημάκη'], ['Θοδωρής', 'Λαμπρόπουλος'], ['Μαριάννα', 'Σταθοπούλου'], ['Αλέξης', 'Γεωργιάδης'],
        ['Ναταλία', 'Μάρκου'], ['Στέφανος', 'Παυλίδης'], ['Ιωάννα', 'Χριστοδούλου'], ['Κωνσταντίνος', 'Αλεξίου'],
        ['Σοφία', 'Αντωνιάδου'], ['Δημήτρης', 'Καραλής'], ['Φωτεινή', 'Νικολαΐδη'], ['Μιχάλης', 'Τριανταφύλλου'],
        ['Αννα', 'Σπυροπούλου'], ['Γιώργος', 'Μανωλάς'], ['Ελισάβετ', 'Κομνηνού'],
    ];

    /** Walk-in portal registrations still waiting for reception to assign a package. */
    private const SIGNUP_NAMES = [
        ['Ειρήνη', 'Βασιλάκη'],
        ['Λευτέρης', 'Μανιάτης'],
        ['Χαρά', 'Παπαδάκη'],
        ['Ορέστης', 'Ζήκος'],
        ['Μυρτώ', 'Λαμπρινού'],
        ['Σάββας', 'Ηλιόπουλος'],
    ];

    /** Days from today for birthdays that should appear on the reception desk. */
    private const BIRTHDAY_IN_DAYS = [0, 0, 1, 2, 3, 5, 7];

    private const TRAINERS = [
        ['first' => 'Χρήστος', 'last' => 'Ανεστόπουλος', 'specialty' => 'HIIT & Functional'],
        ['first' => 'Δέσποινα', 'last' => 'Καλαϊτζή', 'specialty' => 'Yoga & Pilates'],
        ['first' => 'Μανώλης', 'last' => 'Κουρκουτάκης', 'specialty' => 'Boxing & Strength'],
    ];

    private const CLASS_TYPES = [
        ['name' => 'Yoga', 'duration' => 60, 'capacity' => 18, 'color' => '#38bdf8'],
        ['name' => 'HIIT', 'duration' => 45, 'capacity' => 20, 'color' => '#ef4444'],
        ['name' => 'Spinning', 'duration' => 45, 'capacity' => 15, 'color' => '#f59e0b'],
        ['name' => 'Pilates', 'duration' => 55, 'capacity' => 14, 'color' => '#a78bfa'],
        ['name' => 'Boxing', 'duration' => 60, 'capacity' => 12, 'color' => '#84cc16'],
    ];

    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@melos.local')->firstOrFail();

        $users = $this->seedUsers();
        $plans = $this->seedPlans();
        $staff = $this->seedStaff($users);
        $members = $this->seedMembers($admin);
        $members = array_merge($members, $this->seedSignupRequests($admin, count($members)));
        $memberships = $this->seedMemberships($members, $plans, $admin);
        $this->seedInvoicesAndPayments($memberships, $admin);
        $this->seedVisits($memberships);
        $this->seedMeasurements($members, $admin);
        $this->seedClasses($staff, $memberships);
        $this->seedExpenses($admin);
        $this->seedAnnouncementsAndNotifications($admin);
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $byRole = [];
        foreach (['manager' => 'manager@melos.local', 'receptionist' => 'reception@melos.local', 'trainer' => 'trainer@melos.local'] as $roleSlug => $email) {
            $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
            $byRole[$roleSlug] = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'password' => 'password',
                    'role_id' => $role->id,
                    'is_active' => true,
                ],
            );
        }

        return $byRole;
    }

    /**
     * @return array<string, MembershipPlan>
     */
    private function seedPlans(): array
    {
        $plans = [];

        foreach (self::PLANS as $plan) {
            $plans[$plan['name']] = MembershipPlan::query()->updateOrCreate(
                ['slug' => Str::slug($plan['name'])],
                [
                    'name' => $plan['name'],
                    'description' => sprintf('%d days access to the gym and group classes.', $plan['duration_days']),
                    'duration_days' => $plan['duration_days'],
                    'price_cents' => Money::fromDecimal($plan['price'])->cents,
                    'vat_rate' => 24.0,
                    'freeze_days_allowed' => $plan['freeze'],
                    'is_active' => true,
                    'sort_order' => $plan['sort'],
                ],
            );
        }

        return $plans;
    }

    /**
     * @return array<int, StaffMember>
     */
    private function seedStaff(array $users): array
    {
        $staff = [];

        foreach (self::TRAINERS as $trainer) {
            $staff[] = StaffMember::query()->updateOrCreate(
                ['email' => mb_strtolower(Str::ascii($trainer['first'])).'.'.mb_strtolower(Str::ascii($trainer['last'])).'@melos.local'],
                [
                    'first_name' => $trainer['first'],
                    'last_name' => $trainer['last'],
                    'position' => StaffPosition::Trainer->value,
                    'email' => mb_strtolower(Str::ascii($trainer['first'])).'.'.mb_strtolower(Str::ascii($trainer['last'])).'@melos.local',
                    'phone' => '+30 69 '.rand(10000000, 99999999),
                    'specialty' => $trainer['specialty'],
                    'hired_at' => CarbonImmutable::today()->subYears(rand(1, 4))->toDateString(),
                    'is_active' => true,
                ],
            );
        }

        $staff[] = StaffMember::query()->updateOrCreate(
            ['email' => 'reception@melos.local'],
            [
                'user_id' => $users['receptionist']->id,
                'first_name' => 'Νίκος',
                'last_name' => 'Ρέππας',
                'position' => StaffPosition::Receptionist->value,
                'email' => 'reception@melos.local',
                'phone' => '+30 69 44123322',
                'hired_at' => CarbonImmutable::today()->subYear()->toDateString(),
                'is_active' => true,
            ],
        );

        return $staff;
    }

    /**
     * @return array<int, Member>
     */
    private function seedMembers(User $admin): array
    {
        $members = [];
        $memberRole = Role::query()->where('slug', Role::MEMBER)->firstOrFail();

        foreach (self::MEMBER_NAMES as $index => [$first, $last]) {
            $status = match (true) {
                $index === 22 => MemberStatus::Inactive,
                $index === 23 => MemberStatus::Blacklisted,
                default => MemberStatus::Active,
            };

            $transliterated = mb_strtolower(Str::ascii($first)).'.'.mb_strtolower(Str::ascii($last));
            $email = $index % 3 !== 0 ? $transliterated.'@example.com' : null;
            $phone = '+30 69 '.sprintf('%08d', 10000000 + $index);

            $user = User::query()->updateOrCreate(
                ['phone' => $phone],
                [
                    'email' => $email,
                    'password' => 'password',
                    'portal_pin' => '1234',
                    'role_id' => $memberRole->id,
                    'is_active' => $status !== MemberStatus::Inactive,
                ],
            );

            $members[$index] = Member::query()->updateOrCreate(
                ['code' => sprintf('M-%04d', $index + 1)],
                [
                    'user_id' => $user->id,
                    'uuid' => Str::uuid()->toString(),
                    'first_name' => $first,
                    'last_name' => $last,
                    'birth_date' => $this->seedBirthDate($index),
                    'gender' => $index % 2 === 0 ? 'male' : 'female',
                    'status' => $status->value,
                    'card_status' => $index === 22 ? 'lost' : 'active',
                    'joined_at' => $this->seedJoinedAt($index),
                    'card_number' => $index < 8 ? sprintf('CARD-%03d', $index + 1) : null,
                    'created_by' => $admin->id,
                ],
            );
        }

        return $members;
    }

    /**
     * Portal walk-ins with onboarding answers and no package, so the desk
     * "sign-ups" tab and the members signup filter are not empty.
     *
     * @return array<int, Member>
     */
    private function seedSignupRequests(User $admin, int $codeOffset): array
    {
        $members = [];
        $memberRole = Role::query()->where('slug', Role::MEMBER)->firstOrFail();

        foreach (self::SIGNUP_NAMES as $index => [$first, $last]) {
            $phone = '+30 69 '.sprintf('%08d', 20000000 + $index);
            $joinedAt = CarbonImmutable::today()->subDays($index)->toDateString();

            $user = User::query()->updateOrCreate(
                ['phone' => $phone],
                [
                    'email' => mb_strtolower(Str::ascii($first)).'.'.mb_strtolower(Str::ascii($last)).'@example.com',
                    'password' => 'password',
                    'portal_pin' => '1234',
                    'role_id' => $memberRole->id,
                    'is_active' => true,
                ],
            );

            $members[] = Member::query()->updateOrCreate(
                ['code' => sprintf('M-%04d', $codeOffset + $index + 1)],
                [
                    'user_id' => $user->id,
                    'uuid' => Str::uuid()->toString(),
                    'first_name' => $first,
                    'last_name' => $last,
                    'birth_date' => CarbonImmutable::today()->addDays($index + 1)->subYears(rand(19, 36))->toDateString(),
                    'gender' => $index % 2 === 0 ? 'female' : 'male',
                    'status' => MemberStatus::Active->value,
                    'card_status' => 'active',
                    'joined_at' => $joinedAt,
                    'notes' => 'Signed up from the portal. No package yet.',
                    'onboarding' => [
                        'health' => [
                            'chest' => false,
                            'asthma' => $index % 2 === 0,
                            'medication' => false,
                            'medication_note' => null,
                        ],
                        'consents' => [
                            'rules' => true,
                            'privacy' => true,
                            'photo' => $index % 3 !== 0,
                        ],
                    ],
                    'created_by' => $admin->id,
                    'created_at' => $joinedAt,
                ],
            );
        }

        return $members;
    }

    private function seedBirthDate(int $index): string
    {
        if (isset(self::BIRTHDAY_IN_DAYS[$index])) {
            return CarbonImmutable::today()
                ->addDays(self::BIRTHDAY_IN_DAYS[$index])
                ->subYears(rand(20, 48))
                ->toDateString();
        }

        return CarbonImmutable::today()->subYears(rand(18, 55))->subDays(rand(0, 300))->toDateString();
    }

    private function seedJoinedAt(int $index): string
    {
        // Keep a handful of recent registrations so this month is not empty.
        $recent = [9 => 1, 13 => 3, 21 => 6, 25 => 0, 26 => 2, 27 => 4, 28 => 8, 29 => 11];
        if (isset($recent[$index])) {
            return CarbonImmutable::today()->subDays($recent[$index])->toDateString();
        }

        if ($index >= 25) {
            return CarbonImmutable::today()->subDays(rand(12, 80))->toDateString();
        }

        return CarbonImmutable::today()->subDays(rand(30, 540))->toDateString();
    }

    /**
     * Staggered membership history: monthly plans get realistic renewal
     * chains, longer plans single terms; members 3 & 9 expire within days,
     * member 5 is frozen, member 0 holds a future renewal.
     *
     * @param  array<int, Member>  $members
     * @param  array<string, MembershipPlan>  $plans
     * @return array<int, Membership>
     */
    private function seedMemberships(array $members, array $plans, User $admin): array
    {
        $planNames = array_keys($plans);
        $all = [];

        foreach ($members as $index => $member) {
            if ($member->status === MemberStatus::Blacklisted || $this->isSignupRequest($member)) {
                continue;
            }

            $planName = $planNames[$index % count($planNames)];
            $plan = $plans[$planName];
            $isMonthly = $plan->duration_days <= 31;
            $terms = $isMonthly ? rand(2, 6) : 1;
            // Monthly chains are anchored so the last term starts days before
            // today (recent, mostly-active memberships with recent payments);
            // single longer terms spread over the last four months.
            $startsAt = CarbonImmutable::today()->subDays(
                $isMonthly ? $plan->duration_days * ($terms - 1) + rand(2, 24) : rand(10, 110),
            );

            for ($term = 0; $term < $terms; $term++) {
                $endsAt = $startsAt->addDays($plan->duration_days)->subDay();

                // Never chain further than ~45 days into the future.
                if ($startsAt->isAfter(CarbonImmutable::today()->addDays(45))) {
                    break;
                }

                $status = match (true) {
                    $endsAt->isPast() => MembershipStatus::Expired,
                    $startsAt->isFuture() => MembershipStatus::Pending,
                    default => MembershipStatus::Active,
                };

                $all[] = Membership::query()->create([
                    'member_id' => $member->id,
                    'plan_id' => $plan->id,
                    'status' => $status->value,
                    'starts_at' => $startsAt->toDateString(),
                    'ends_at' => $endsAt->toDateString(),
                    'price_cents' => $plan->price_cents,
                    'vat_rate' => $plan->vat_rate,
                    'created_by' => $admin->id,
                    'created_at' => $startsAt,
                ]);

                $startsAt = $endsAt->addDay();
            }
        }

        // Targeted states for the dashboard: expiring soon (members 3 & 9),
        // frozen (member 5) and a future renewal (member 0).
        $this->forceExpiringSoon($all, $members[3]->id);
        $this->forceExpiringSoon($all, $members[9]->id);
        $this->forceFrozen($all, $members[5]->id);
        $this->forceFutureRenewal($all, $members[0]->id, $plans['Annual Unlimited'], $admin);

        return $all;
    }

    private function forceExpiringSoon(array &$memberships, int $memberId): void
    {
        $latest = $this->latestFor($memberships, $memberId);

        if ($latest === null) {
            return;
        }

        $endsAt = CarbonImmutable::today()->addDays(rand(2, 6));
        $latest->forceFill([
            'status' => MembershipStatus::Active->value,
            'starts_at' => CarbonImmutable::today()->subDays(rand(20, 28))->toDateString(),
            'ends_at' => $endsAt->toDateString(),
        ])->save();
    }

    /**
     * Body-measurement history for the first 14 members: a six-month trend
     * (weight slowly down, muscle mass up) recorded by reception staff —
     * feeds the progress charts on the dashboard and the member portal.
     *
     * @param  array<int, Member>  $members
     */
    private function seedMeasurements(array $members, User $admin): void
    {
        $count = 0;

        foreach ($members as $member) {
            if ($member->status === MemberStatus::Blacklisted || $this->isSignupRequest($member) || $count >= 14) {
                continue;
            }
            $count++;

            $weight = (float) rand(6200, 10500) / 100;      // 62.00–105.00 kg
            $bodyFat = (float) rand(1400, 3200) / 100;       // 14.00–32.00 %
            $muscle = (float) rand(2800, 4500) / 100;        // 28.00–45.00 kg
            $waist = (float) rand(7000, 11000) / 100;        // 70–110 cm

            foreach ([168, 140, 112, 84, 56, 28, 0] as $daysAgo) {
                $weight -= (float) rand(20, 90) / 100;
                $bodyFat -= (float) rand(5, 30) / 100;
                $muscle += (float) rand(5, 35) / 100;
                $waist -= (float) rand(10, 60) / 100;

                \App\Modules\Members\Models\BodyMeasurement::query()->create([
                    'member_id' => $member->id,
                    'measured_at' => CarbonImmutable::today()->subDays($daysAgo)->toDateString(),
                    'weight_kg' => round($weight, 2),
                    'body_fat_pct' => round($bodyFat, 2),
                    'muscle_mass_kg' => round($muscle, 2),
                    'waist_cm' => round($waist, 2),
                    'chest_cm' => round($waist + (float) rand(800, 1800) / 100, 2),
                    'arm_cm' => round((float) rand(2800, 4000) / 100, 2),
                    'thigh_cm' => round((float) rand(4800, 6200) / 100, 2),
                    'notes' => $daysAgo === 0 ? 'Bioanalysis at reception' : null,
                    'created_by' => $admin->id,
                ]);
            }
        }
    }

    private function forceFrozen(array &$memberships, int $memberId): void
    {
        $latest = $this->latestFor($memberships, $memberId);

        if ($latest === null) {
            return;
        }

        $latest->forceFill([
            'status' => MembershipStatus::Frozen->value,
            'starts_at' => CarbonImmutable::today()->subDays(rand(30, 60))->toDateString(),
            'ends_at' => CarbonImmutable::today()->addDays(rand(20, 40))->toDateString(),
            'frozen_at' => CarbonImmutable::today()->subDays(4)->toDateString(),
            'freeze_days_used' => 4,
        ])->save();
    }

    private function forceFutureRenewal(array &$memberships, int $memberId, MembershipPlan $plan, User $admin): void
    {
        $latest = $this->latestFor($memberships, $memberId);

        if ($latest === null) {
            return;
        }

        $startsAt = CarbonImmutable::parse($latest->ends_at->toDateString())->addDay();

        if ($startsAt->isAfter(CarbonImmutable::today()->addDays(45))) {
            return;
        }

        $memberships[] = Membership::query()->create([
            'member_id' => $memberId,
            'plan_id' => $plan->id,
            'status' => MembershipStatus::Pending->value,
            'starts_at' => $startsAt->toDateString(),
            'ends_at' => $startsAt->addDays($plan->duration_days)->subDay()->toDateString(),
            'price_cents' => $plan->price_cents,
            'vat_rate' => $plan->vat_rate,
            'created_by' => $admin->id,
            'created_at' => now(),
        ]);
    }

    private function latestFor(array $memberships, int $memberId): ?Membership
    {
        return collect($memberships)
            ->first(fn (Membership $membership) => $membership->member_id === $memberId && $membership->status !== MembershipStatus::Expired);
    }

    /**
     * Invoices for every membership; payments settle most of them, a few
     * remain open/partial/overdue to populate the debts view.
     *
     * @param  array<int, Membership>  $memberships
     */
    private function seedInvoicesAndPayments(array $memberships, User $admin): void
    {
        $methods = [PaymentMethod::Cash, PaymentMethod::Card, PaymentMethod::Card, PaymentMethod::BankTransfer, PaymentMethod::Web];
        $sequence = 0;
        $openTargets = [];

        // Deterministic debts: the latest invoice of these members stays open
        // (members 17 & 23 partially paid, 11 & 20 fully unpaid).
        $openMembershipIds = collect($memberships)
            ->filter(fn (Membership $membership) => in_array($membership->member_id, [11, 17, 20, 23], true))
            ->groupBy('member_id')
            ->map(fn ($group) => $group->sortByDesc('created_at')->first()->id)
            ->values()
            ->all();

        foreach ($memberships as $membership) {
            $plan = $membership->plan;
            $gross = Money::fromCents($membership->price_cents);
            $breakdown = $gross->splitIncludingVat($membership->vat_rate);

            $sequence++;
            $issueDate = CarbonImmutable::parse($membership->created_at);
            $dueDate = $issueDate->addDays(14);

            $invoice = Invoice::query()->create([
                'number' => sprintf('INV-%s-%04d', $issueDate->format('Y'), $sequence),
                'member_id' => $membership->member_id,
                'status' => InvoiceStatus::Issued->value,
                'issue_date' => $issueDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'subtotal_cents' => $breakdown->net->cents,
                'vat_cents' => $breakdown->vat->cents,
                'total_cents' => $breakdown->gross->cents,
                'paid_cents' => 0,
                'notes' => sprintf('Membership: %s (%s – %s)', $plan->name, $membership->starts_at->toDateString(), $membership->ends_at->toDateString()),
                'created_by' => $admin->id,
            ]);

            InvoiceItem::query()->create([
                'invoice_id' => $invoice->id,
                'description' => sprintf('%s — %d days', $plan->name, $plan->duration_days),
                'quantity' => 1,
                'unit_price_cents' => $gross->cents,
                'vat_rate' => $plan->vat_rate,
                'total_cents' => $gross->cents,
                'membership_id' => $membership->id,
            ]);

            // Payment behaviour: most pay fully; the targeted latest invoices stay open.
            if (in_array($membership->id, $openMembershipIds, true)) {
                $openTargets[] = [
                    'invoice' => $invoice,
                    'membership' => $membership,
                    'partial' => in_array($membership->member_id, [17, 23], true),
                ];
                continue;
            }

            $paidAt = $issueDate->addHours(rand(1, 72));
            $method = $methods[array_rand($methods)];

            Payment::query()->create([
                'uuid' => Str::uuid()->toString(),
                'member_id' => $membership->member_id,
                'membership_id' => $membership->id,
                'invoice_id' => $invoice->id,
                'type' => PaymentType::Charge->value,
                'amount_cents' => $gross->cents,
                'method' => $method->value,
                'paid_at' => $paidAt,
                'reference' => 'SEED-'.$invoice->number,
                'received_by' => $admin->id,
                'created_at' => $paidAt,
            ]);

            $invoice->forceFill([
                'paid_cents' => $gross->cents,
                'status' => InvoiceStatus::Paid->value,
            ])->save();
        }

        foreach ($openTargets as $target) {
            /** @var Invoice $invoice */
            $invoice = $target['invoice'];

            if ($target['partial']) {
                $half = intdiv($invoice->total_cents, 2);
                $method = PaymentMethod::Cash;
                Payment::query()->create([
                    'uuid' => Str::uuid()->toString(),
                    'member_id' => $invoice->member_id,
                    'membership_id' => $target['membership']->id,
                    'invoice_id' => $invoice->id,
                    'type' => PaymentType::Charge->value,
                    'amount_cents' => $half,
                    'method' => $method->value,
                    'paid_at' => CarbonImmutable::parse($invoice->issue_date)->addHours(3),
                    'reference' => 'SEED-PARTIAL-'.$invoice->number,
                    'received_by' => $admin->id,
                    'created_at' => CarbonImmutable::parse($invoice->issue_date)->addHours(3),
                ]);
                $invoice->forceFill([
                    'paid_cents' => $half,
                    'status' => $invoice->due_date->isPast() ? InvoiceStatus::Overdue->value : InvoiceStatus::PartiallyPaid->value,
                ])->save();
            } else {
                $invoice->forceFill([
                    'status' => $invoice->due_date->isPast() ? InvoiceStatus::Overdue->value : InvoiceStatus::Issued->value,
                ])->save();
            }
        }

        // One refund to exercise the refund path in reports.
        $refundable = Payment::query()->where('type', PaymentType::Charge->value)->orderBy('id')->first();
        if ($refundable !== null) {
            Payment::query()->create([
                'uuid' => Str::uuid()->toString(),
                'member_id' => $refundable->member_id,
                'membership_id' => $refundable->membership_id,
                'invoice_id' => null,
                'type' => PaymentType::Refund->value,
                'amount_cents' => 2000,
                'method' => $refundable->method->value,
                'paid_at' => CarbonImmutable::parse($refundable->paid_at)->addDays(2),
                'reference' => 'REFUND-'.$refundable->uuid,
                'notes' => 'Goodwill refund (seed data)',
                'refund_of' => $refundable->id,
                'received_by' => $admin->id,
                'created_at' => CarbonImmutable::parse($refundable->paid_at)->addDays(2),
            ]);
        }
    }

    /**
     * ~90 days of attendance for members with usable memberships.
     * Each member also gets their own trail so the member card is not empty.
     * Entrance logs are what the attendance screens and member history read.
     *
     * @param  array<int, Membership>  $memberships
     */
    private function seedVisits(array $memberships): void
    {
        $byMember = collect($memberships)
            ->filter(fn (Membership $membership) => $membership->status !== MembershipStatus::Cancelled)
            ->groupBy('member_id');

        $members = Member::query()
            ->with('user')
            ->whereIn('id', $byMember->keys())
            ->get()
            ->keyBy('id');
        $allMembers = Member::query()->with('user')->get();

        foreach (range(1, 90) as $daysAgo) {
            $day = CarbonImmutable::today()->subDays($daysAgo);

            // Busier weekdays, a full Saturday, and a quieter but still populated Sunday.
            $dailyVisits = match ($day->dayOfWeek) {
                0 => rand(12, 18),
                6 => rand(18, 26),
                default => rand(24, 36),
            };

            $usable = $byMember->flatten()->filter(
                fn (Membership $membership) => $day->between($membership->starts_at, $membership->ends_at),
            )->values();

            if ($usable->isNotEmpty()) {
                foreach (range(1, $dailyVisits) as $visitIndex) {
                    $membership = $usable->random();
                    $member = $members->get($membership->member_id);
                    if ($member === null) {
                        continue;
                    }

                    $this->recordSeedVisit($membership, $member, $this->gymTime($day));
                }
            }

            if (rand(0, 2) === 0) {
                $this->recordRejectedVisit($allMembers, $this->gymTime($day));
            }
        }

        // A personal history for every member: some weekdays across the last six weeks.
        foreach ($byMember as $memberId => $memberMemberships) {
            $member = $members->get($memberId);
            if ($member === null) {
                continue;
            }

            foreach (range(1, 42) as $daysAgo) {
                $day = CarbonImmutable::today()->subDays($daysAgo);
                if ($day->dayOfWeek === 0 || rand(1, 100) > 35) {
                    continue;
                }

                $membership = $memberMemberships->first(
                    fn (Membership $membership) => $day->between($membership->starts_at, $membership->ends_at),
                );
                if ($membership === null) {
                    continue;
                }

                $this->recordSeedVisit($membership, $member, $this->gymTime($day));
            }
        }

        // Visits today, anchored safely in the past relative to now(), plus
        // two members currently inside the gym.
        $now = now();
        $usableToday = $byMember->flatten()->filter(
            fn (Membership $membership) => CarbonImmutable::today()->between($membership->starts_at, $membership->ends_at),
        )->values();

        if ($usableToday->isNotEmpty()) {
            foreach (range(1, min(18, $usableToday->count())) as $visitToday) {
                $membership = $usableToday->random();
                $member = $members->get($membership->member_id);
                if ($member === null) {
                    continue;
                }
                $checkedInAt = $this->gymTime(CarbonImmutable::today(), (int) $now->format('G'));
                if ($checkedInAt->greaterThan($now)) {
                    $checkedInAt = $now->copy()->subMinutes(rand(5, 40));
                }
                $this->recordSeedVisit($membership, $member, $checkedInAt);
            }
        }

        $this->recordRejectedVisit($allMembers, $now->copy()->subMinutes(rand(20, 90)));
        $this->recordRejectedVisit($allMembers, $now->copy()->subMinutes(rand(100, 220)));

        $inside = $usableToday->isNotEmpty() ? $usableToday->unique('member_id')->random(min(4, $usableToday->unique('member_id')->count())) : collect();
        foreach ($inside as $membership) {
            $member = $members->get($membership->member_id);
            if ($member === null) {
                continue;
            }
            $checkedInAt = $now->copy()->subMinutes(rand(8, 50));
            $this->recordSeedVisit($membership, $member, $checkedInAt, true);
        }
    }

    private function recordSeedVisit(Membership $membership, Member $member, \Carbon\CarbonInterface $checkedInAt, bool $stillInside = false): void
    {
        $method = [VisitMethod::Qr, VisitMethod::Card, VisitMethod::Manual, VisitMethod::SelfScan][random_int(0, 3)];
        $checkedOutAt = null;
        if (! $stillInside && random_int(0, 4) !== 0) {
            $candidate = $checkedInAt->copy()->addMinutes(random_int(40, 130));
            $checkedOutAt = $candidate->greaterThan(now()) ? null : $candidate;
        }

        Visit::query()->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'method' => $method->value,
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
            'created_at' => $checkedInAt,
        ]);

        $endsAt = CarbonImmutable::parse($membership->ends_at)->startOfDay();
        $daysLeft = (int) CarbonImmutable::parse($checkedInAt)->startOfDay()->diffInDays($endsAt, false);
        $validation = $daysLeft <= 14
            ? EntranceValidationStatus::ExpiringSoon
            : EntranceValidationStatus::Valid;

        EntranceLog::query()->create([
            'member_id' => $member->id,
            'membership_id' => $membership->id,
            'member_name' => trim($member->first_name.' '.$member->last_name),
            'member_phone' => $member->phone,
            'member_status' => $daysLeft < 0 ? 'expired' : ($daysLeft <= 14 ? 'expiring_soon' : 'active'),
            'validation_status' => $validation->value,
            'validation_message' => $validation === EntranceValidationStatus::ExpiringSoon
                ? 'Subscription expires within 14 days.'
                : 'Active subscription.',
            'entrance_type' => EntranceType::fromVisitMethod($method)->value,
            'created_at' => $checkedInAt,
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Member>  $members
     */
    private function recordRejectedVisit($members, \Carbon\CarbonInterface $checkedInAt): void
    {
        $member = $members->first(
            fn (Member $candidate) => $candidate->status !== MemberStatus::Active || $candidate->card_status === CardStatus::Lost,
        ) ?? $members->first();

        if ($member === null) {
            return;
        }

        EntranceLog::query()->create([
            'member_id' => $member->id,
            'membership_id' => null,
            'member_name' => trim($member->first_name.' '.$member->last_name),
            'member_phone' => $member->phone,
            'member_status' => $member->status === MemberStatus::Active ? 'expired' : $member->status->value,
            'validation_status' => EntranceValidationStatus::Invalid->value,
            'validation_message' => $member->card_status?->value === 'lost'
                ? 'Card reported lost.'
                : 'No active subscription.',
            'entrance_type' => EntranceType::QrScan->value,
            'created_at' => $checkedInAt,
        ]);
    }

    private function isSignupRequest(Member $member): bool
    {
        return is_string($member->notes) && str_contains($member->notes, 'Signed up from the portal');
    }

    /** Random timestamp inside opening hours, optionally capped at the current hour. */
    private function gymTime(CarbonImmutable $day, ?int $maxHour = null): CarbonImmutable
    {
        $open = $day->dayOfWeek === 0 || $day->dayOfWeek === 6 ? 9 : 7;
        $close = $day->dayOfWeek === 0 ? 16 : ($day->dayOfWeek === 6 ? 19 : 22);
        if ($maxHour !== null) {
            $close = min($close, max($open, $maxHour));
        }

        return $day->setTime(rand($open, $close), rand(0, 59));
    }

    /**
     * @param  array<int, StaffMember>  $staff
     * @param  array<int, Membership>  $memberships
     */
    private function seedClasses(array $staff, array $memberships): void
    {
        $trainers = collect($staff)->filter(fn (StaffMember $member) => $member->position === StaffPosition::Trainer)->values();
        $types = [];

        foreach (self::CLASS_TYPES as $type) {
            $types[] = ClassType::query()->updateOrCreate(
                ['slug' => Str::slug($type['name'])],
                [
                    'name' => $type['name'],
                    'description' => sprintf('%s group class.', $type['name']),
                    'color' => $type['color'],
                    'default_duration_minutes' => $type['duration'],
                    'capacity' => $type['capacity'],
                    'is_active' => true,
                ],
            );
        }

        $memberIds = collect($memberships)->pluck('member_id')->unique()->values();
        $startOfWeek = CarbonImmutable::today()->subWeeks(2)->startOfWeek();

        foreach (range(0, 3) as $weekOffset) {
            foreach ($types as $typeIndex => $type) {
                // Each type runs twice per week.
                foreach ([1, 4] as $weekday) {
                    $startsAt = $startOfWeek->addWeeks($weekOffset)->addDays($weekday - 1)->setTime(18 + ($typeIndex % 2), 0);

                    $session = ClassSession::query()->create([
                        'class_type_id' => $type->id,
                        'trainer_id' => $trainers[$typeIndex % count($trainers)]->id,
                        'starts_at' => $startsAt,
                        'ends_at' => $startsAt->addMinutes($type->default_duration_minutes),
                        'capacity' => $type->capacity,
                        'status' => SessionStatus::Scheduled->value,
                        'room' => 'Studio '.($typeIndex % 2 + 1),
                        'created_at' => $startsAt->subDays(6),
                    ]);

                    $isPast = $startsAt->isPast();
                    $requested = max(1, min($memberIds->count(), $type->capacity, rand(3, $type->capacity)));
                    $bookings = $memberIds->random($requested);

                    foreach ($bookings as $memberId) {
                        $bookingStatus = $isPast
                            ? (rand(0, 5) === 0 ? 'no_show' : 'attended')
                            : 'booked';

                        ClassBooking::query()->create([
                            'class_session_id' => $session->id,
                            'member_id' => $memberId,
                            'status' => $bookingStatus,
                            'booked_at' => $startsAt->subDays(rand(1, 5)),
                            'created_at' => $startsAt->subDays(rand(1, 5)),
                        ]);
                    }
                }
            }
        }
    }

    private function seedExpenses(User $admin): void
    {
        $categories = [];

        foreach (['Rent', 'Utilities', 'Equipment', 'Supplies', 'Marketing', 'Maintenance'] as $name) {
            $categories[$name] = ExpenseCategory::query()->updateOrCreate(
                ['name' => $name],
                ['description' => $name.' expenses'],
            );
        }

        $amounts = [
            'Rent' => [120000, 120000],
            'Utilities' => [28000, 42000],
            'Equipment' => [8000, 60000],
            'Supplies' => [3000, 9000],
            'Marketing' => [5000, 18000],
            'Maintenance' => [4000, 15000],
        ];

        foreach (range(1, 6) as $monthsAgo) {
            $month = CarbonImmutable::today()->subMonths($monthsAgo);

            foreach ($amounts as $categoryName => [$min, $max]) {
                $count = $categoryName === 'Rent' ? 1 : rand(1, 2);

                foreach (range(1, $count) as $expenseIndex) {
                    $spentAt = $month->setDay(rand(1, 28));

                    if ($spentAt->isFuture()) {
                        continue;
                    }

                    Expense::query()->create([
                        'category_id' => $categories[$categoryName]->id,
                        'description' => sprintf('%s — %s', $categoryName, $spentAt->format('F Y')),
                        'amount_cents' => rand($min, $max),
                        'vat_rate' => 24.0,
                        'spent_at' => $spentAt->toDateString(),
                        'receipt_ref' => sprintf('R-%d%02d-%03d', $spentAt->year, $spentAt->month, $expenseIndex),
                        'created_by' => $admin->id,
                        'created_at' => $spentAt,
                    ]);
                }
            }
        }
    }

    private function seedAnnouncementsAndNotifications(User $admin): void
    {
        Announcement::query()->create([
            'title' => 'Νέα ωράρια λειτουργίας',
            'body' => 'Από την επόμενη εβδομάδα το γυμναστήριο θα είναι ανοιχτά και τις Κυριακές 10:00–16:00.',
            'audience' => 'all',
            'is_active' => true,
            'published_at' => CarbonImmutable::today()->subDays(2),
            'created_by' => $admin->id,
        ]);

        Announcement::query()->create([
            'title' => 'Νέο πρόγραμμα ομάδας HIIT',
            'body' => 'Ξεκινάμε νέα τμήματα HIIT κάθε Τρίτη και Πέμπτη στις 19:00. Κρατήσεις στο γραφείο υποδοχής.',
            'audience' => 'members',
            'is_active' => true,
            'published_at' => CarbonImmutable::today()->subDays(6),
            'created_by' => $admin->id,
        ]);

        Announcement::query()->create([
            'title' => 'Monthly staff meeting',
            'body' => 'The monthly staff meeting takes place on the first Monday of the month at 10:00 in Studio 2.',
            'audience' => 'staff',
            'is_active' => true,
            'published_at' => CarbonImmutable::today()->subDays(10),
            'created_by' => $admin->id,
        ]);

        InAppNotification::query()->create([
            'user_id' => $admin->id,
            'type' => 'membership.expiring',
            'title' => 'Memberships expiring soon',
            'body' => 'Two memberships expire within the next 7 days. Check the dashboard for the list.',
            'data' => null,
        ]);
    }
}
