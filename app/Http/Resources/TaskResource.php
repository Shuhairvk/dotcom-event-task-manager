<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date' => $this->due_date?->format('d M Y'),
            'project' => [
                'id' => $this->project_id,
                'name' => $this->project->name,
            ],
            'tags' => $this->tags->pluck('name'),
            'url' => route('projects.tasks.show', [$this->project_id, $this->id]),
            'status_url' => route('projects.tasks.status', [$this->project_id, $this->id]),
        ];
    }
}