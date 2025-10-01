<?php

namespace App\Http\Requests;

use App\Enums\Permissions;
use Illuminate\Foundation\Http\FormRequest;

abstract class AbstractRequest extends FormRequest
{
    /**
     * @var string
     */
    protected string $modelName;
    /**
     * @var string
     */
    protected string $modelClass;
    /**
     * @var bool
     */
    protected bool $isCollection = false;

    /**
     * @return \Illuminate\Routing\Route|object|string|null
     */
    protected function getTheModel()
    {
        return $this->isCollection ?
            $this->modelClass :
            $this->route($this->modelName);
    }

    abstract protected function authorizePermission(): Permissions;

    public function authorize(): bool
    {
        return $this->user()->can($this->authorizePermission()->value, $this->getTheModel());
    }
}