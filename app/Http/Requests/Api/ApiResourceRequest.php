<?php

namespace App\Http\Requests\Api;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

abstract class ApiResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    final public function rules(): array
    {
        $rules = $this->resourceRules();

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            foreach ($rules as $field => $fieldRules) {
                $rules[$field] = array_map(
                    static fn (mixed $rule): mixed => $rule === 'required' ? 'sometimes' : $rule,
                    (array) $fieldRules,
                );
            }
        }

        return $rules;
    }

    /** @return array<string, array<mixed>|string> */
    abstract protected function resourceRules(): array;

    protected function authenticatedUser(): User
    {
        /** @var User $user */
        $user = $this->user();

        return $user;
    }

    /** @return list<int>|null Null means unrestricted (administrator). */
    protected function accessibleExploitationIds(): ?array
    {
        return $this->authenticatedUser()->accessibleExploitationIds();
    }
}
