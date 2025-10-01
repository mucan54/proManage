<?php

namespace App\Http\Requests\Project;

use App\Http\Requests\AbstractRequest;

abstract class AbstractProjectRequest extends AbstractRequest
{
    /**
     * @var string
     */
    protected string $modelName = 'project';
    /**
     * @var string
     */
    protected string $modelClass = \App\Models\Project::class;
}
