<?php

declare(strict_types=1);

namespace App\Modules\Classes\Controllers;

use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Classes\Models\ClassType;
use App\Modules\Classes\Requests\StoreClassTypeRequest;
use App\Modules\Classes\Requests\UpdateClassTypeRequest;
use App\Modules\Classes\Resources\ClassTypeResource;
use App\Modules\Classes\Services\ClassTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClassTypeController extends Controller
{
    public function __construct(
        private readonly ClassTypeService $types,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ClassTypeResource::collection($this->types->list($request->boolean('include_inactive')));
    }

    public function store(StoreClassTypeRequest $request): JsonResponse
    {
        return $this->created(new ClassTypeResource($this->types->create($request->validated())));
    }

    public function show(ClassType $class_type): JsonResponse
    {
        return $this->ok(new ClassTypeResource($class_type));
    }

    public function update(UpdateClassTypeRequest $request, ClassType $class_type): JsonResponse
    {
        return $this->ok(new ClassTypeResource($this->types->update($class_type, $request->validated())));
    }
}
