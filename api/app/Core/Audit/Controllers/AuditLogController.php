<?php

declare(strict_types=1);

namespace App\Core\Audit\Controllers;

use App\Core\Audit\Models\AuditLog;
use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogController extends Controller
{
    public function index(\Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'created_at', ['action', 'actor_user_id']);

        $logs = AuditLog::query()
            ->with('actor')
            ->when(isset($params->filters['action']), fn ($query) => $query->where('action', $params->filters['action']))
            ->when(isset($params->filters['actor_user_id']), fn ($query) => $query->where('actor_user_id', (int) $params->filters['actor_user_id']))
            ->orderBy($params->sort === 'created_at' ? 'created_at' : 'id', $params->direction)
            ->paginate($params->perPage, page: $params->page);

        return JsonResource::collection($logs);
    }
}
