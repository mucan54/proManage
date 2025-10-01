<?php

namespace App\Http\Requests\Comment;

use App\Http\Requests\AbstractRequest;

abstract class AbstractCommentRequest extends AbstractRequest
{
    /**
     * @var string
     */
    protected string $modelName = 'comment';
    /**
     * @var string
     */
    protected string $modelClass = \App\Models\Comment::class;
}