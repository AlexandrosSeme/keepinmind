<?php

declare(strict_types=1);

namespace App\Modules\Members\Controllers;

use App\Core\Audit\Services\AuditTrail;
use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Members\DTOs\MemberData;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Requests\ImportMembersRequest;
use App\Modules\Members\Requests\StoreMemberRequest;
use App\Modules\Members\Requests\UpdateMemberRequest;
use App\Modules\Members\Resources\MemberResource;
use App\Modules\Members\Services\MemberImportService;
use App\Modules\Members\Services\MemberMedicalDocumentService;
use App\Modules\Members\Services\MemberService;
use App\Modules\Portal\Services\PortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberService $members,
        private readonly MemberImportService $imports,
        private readonly MemberMedicalDocumentService $documents,
        private readonly PortalAuthService $portalAuth,
        private readonly AuditTrail $audit,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['status', 'membership', 'visited_this_week', 'unpaid']);

        return MemberResource::collection($this->members->paginate($params));
    }

    public function import(ImportMembersRequest $request): JsonResponse
    {
        $file = $request->file('file');

        if ($file === null) {
            return $this->message('Choose a spreadsheet to import.', 422);
        }

        $result = $this->imports->import(
            (string) $file->getRealPath(),
            (int) $request->user()->id,
            $file->getClientOriginalExtension() ?: 'csv',
        );

        $this->audit->record('member.imported', Member::class, null, $result, $request);

        return response()->json(['data' => $result]);
    }

    public function store(StoreMemberRequest $request): JsonResponse
    {
        $member = $this->members->create(
            MemberData::fromArray($this->normalized($request)),
            (int) $request->user()->id,
        );

        $this->audit->record('member.created', Member::class, (int) $member->id, [
            'code' => $member->code,
            'name' => $member->name,
        ], $request);

        return $this->created(new MemberResource($member->loadMissing(['user', 'currentMembership.plan'])));
    }

    public function show(Member $member): JsonResponse
    {
        return $this->ok(new MemberResource(
            $member->loadMissing(['user', 'currentMembership.plan'])->load('portalDevices'),
        ));
    }

    public function update(UpdateMemberRequest $request, Member $member): JsonResponse
    {
        $member = $this->members->update($member, MemberData::fromArray($this->mergedForUpdate($member, $this->normalized($request))));

        $this->audit->record('member.updated', Member::class, (int) $member->id, [
            'code' => $member->code,
            'changes' => array_keys($request->validated()),
        ], $request);

        return $this->ok(new MemberResource($member->loadMissing(['user', 'currentMembership.plan'])));
    }

    public function resetPortalPin(Member $member): JsonResponse
    {
        $this->portalAuth->resetPin($member);

        return $this->ok(new MemberResource(
            $member->fresh()?->loadMissing(['user', 'currentMembership.plan'])->load('portalDevices')
                ?? $member->loadMissing(['user', 'currentMembership.plan']),
        ));
    }

    public function destroy(Member $member): JsonResponse
    {
        $this->members->delete($member);

        try {
            $this->documents->delete($member);
        } catch (\Throwable) {
            // The member is already gone. Leftover files can be cleaned later.
        }

        $this->audit->record('member.deleted', Member::class, (int) $member->id, [
            'code' => $member->code,
        ]);

        return $this->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function normalized(StoreMemberRequest|UpdateMemberRequest $request): array
    {
        $data = $request->validated();

        if ($request instanceof StoreMemberRequest) {
            $data['joined_at'] = $data['joined_at'] ?? now()->toDateString();
        }

        return $data;
    }

    /**
     * Partial updates must not wipe profile or login fields that were not sent.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function mergedForUpdate(Member $member, array $payload): array
    {
        $payload['first_name'] ??= $member->first_name;
        $payload['last_name'] ??= $member->last_name;

        if (! array_key_exists('email', $payload) && $member->email !== null) {
            $payload['email'] = $member->email;
        }

        if (! array_key_exists('phone', $payload) && $member->phone !== null) {
            $payload['phone'] = $member->phone;
        }

        if (! array_key_exists('home_phone', $payload)) {
            $payload['home_phone'] = $member->home_phone;
        }

        if (! array_key_exists('status', $payload)) {
            $payload['status'] = $member->status->value;
        }

        if (! array_key_exists('gender', $payload) && $member->gender !== null) {
            $payload['gender'] = $member->gender;
        }

        if (! array_key_exists('address', $payload) && $member->address !== null) {
            $payload['address'] = $member->address;
        }

        if (! array_key_exists('notes', $payload) && $member->notes !== null) {
            $payload['notes'] = $member->notes;
        }

        if (! array_key_exists('card_number', $payload) && $member->card_number !== null) {
            $payload['card_number'] = $member->card_number;
        }

        if (! array_key_exists('birth_date', $payload) && $member->birth_date !== null) {
            $payload['birth_date'] = $member->birth_date->toDateString();
        }

        if (! array_key_exists('joined_at', $payload) && $member->joined_at !== null) {
            $payload['joined_at'] = $member->joined_at->toDateString();
        }

        if (! array_key_exists('card_status', $payload) && $member->card_status !== null) {
            $payload['card_status'] = $member->card_status->value;
        }

        return $payload;
    }
}
