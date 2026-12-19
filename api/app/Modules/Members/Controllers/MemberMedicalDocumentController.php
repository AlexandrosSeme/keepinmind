<?php

declare(strict_types=1);

namespace App\Modules\Members\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Requests\StoreMedicalDocumentRequest;
use App\Modules\Members\Resources\MemberResource;
use App\Modules\Members\Services\MemberMedicalDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MemberMedicalDocumentController extends Controller
{
    public function __construct(
        private readonly MemberMedicalDocumentService $documents,
    ) {}

    public function store(StoreMedicalDocumentRequest $request, Member $member): JsonResponse
    {
        /** @var array<int, \Illuminate\Http\UploadedFile> $pages */
        $pages = $request->file('pages', []);

        try {
            $member = $this->documents->store($member, $pages);
        } catch (\InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'medical_document_invalid',
            ], 422);
        }

        return $this->ok(new MemberResource($member->loadMissing('currentMembership.plan')));
    }

    public function destroy(Request $request, Member $member): JsonResponse
    {
        $member = $this->documents->delete($member);

        return $this->ok(new MemberResource($member->loadMissing('currentMembership.plan')));
    }

    public function show(Request $request, Member $member, int $page): Response
    {
        try {
            $document = $this->documents->read($member, $page);
        } catch (\RuntimeException) {
            abort(404);
        }

        return response($document['content'], 200, [
            'Content-Type' => $document['mime'],
            'Content-Length' => strlen($document['content']),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
