<?php

namespace App\Http\Requests;

use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Shared by the three user management pages. Only name, email, role and password are read.
 * The account being edited comes from the URL ({manager}, {user} or {member}), already
 * limited to the admin's own team by route binding.
 */
class UserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        $target = $this->target();

        return $target !== null
            ? $this->user()?->can('update', $target) ?? false
            : $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $target = $this->target();

        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($target?->id),
            'role' => ['required', Rule::enum(Role::class), $this->ownRoleIsUnchanged($target)],
            'password' => [$target === null ? 'required' : 'nullable', 'string', Password::default()],
        ];
    }

    /**
     * @return array{name: string, email: string, password: string|null}
     */
    public function details(): array
    {
        return [
            'name' => $this->string('name')->value(),
            'email' => $this->string('email')->value(),
            'password' => $this->filled('password') ? $this->string('password')->value() : null,
        ];
    }

    public function role(): Role
    {
        return Role::from($this->string('role')->value());
    }

    public function target(): ?User
    {
        foreach (['manager', 'user', 'member'] as $parameter) {
            $user = $this->route($parameter);

            if ($user instanceof User) {
                return $user;
            }
        }

        return null;
    }

    private function ownRoleIsUnchanged(?User $target): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($target): void {
            if ($target !== null && $target->is($this->user()) && $value !== $target->role->value) {
                $fail("You can't change your own role.");
            }
        };
    }
}
