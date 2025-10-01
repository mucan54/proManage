<?php

namespace App\Http\Requests\Task;

use App\Http\Requests\AbstractRequest;

abstract class AbstractTaskRequest extends AbstractRequest
{
    /**
     * @var string
     */
    protected string $modelName = 'task';
    /**
     * @var string
     */
    protected string $modelClass = \App\Models\Task::class;
}
