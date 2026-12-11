<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    /** The route's `can:` middleware authorizes. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->input('email'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $actor = $this->user();
        // `{user}` on a company admin's page, `{member}` on the super admin's.
        $target = $this->route('user') ?? $this->route('member');

        $roles = $actor->role->assignableRoles();

        // Keeping your own role is not assigning it.
        if ($target && $actor->is($target)) {
            $roles[] = $actor->role;
        }

        return [
            'name'     => ['required', 'string', 'max:255'],
            // Unique across all companies: the email is the sign-in name.
            'email'    => ['required', 'email', 'max:255', Rule::unique('users')->ignore($target)],
            'role'     => ['required', Rule::in(array_column($roles, 'value'))],
            'password' => [$target ? 'nullable' : 'required', 'string', Password::defaults()],
        ];
    }
}
