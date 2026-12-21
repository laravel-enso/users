<?php

namespace LaravelEnso\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Password;
use LaravelEnso\Core\Rules\DistinctPassword;

class ValidateUser extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $email = App::runningUnitTests() ? 'email:rfc' : 'email:rfc,dns';

        return [
            'person_id' => ['exists:people,id', $this->personUnique()],
            'group_id' => 'required|exists:user_groups,id',
            'role_id' => ['bail', 'required', 'integer', $this->role()],
            'email' => [$email, 'required', $this->emailUnique()],
            'password' => $this->password(),
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.exists' => Lang::get('Please select an active role'),
        ];
    }

    private function role(): Exists
    {
        $user = $this->route('user');
        $assigning = $user?->role_id !== $this->integer('role_id');
        $activating = $this->boolean('is_active') && $user?->isInactive();

        return Rule::exists('roles', 'id')
            ->when($assigning || $activating, fn (Exists $rule) => $rule->where('is_active', true));
    }

    protected function emailUnique()
    {
        return Rule::unique('people', 'email')
            ->ignore($this->get('person_id'));
    }

    protected function personUnique()
    {
        return Rule::unique('users', 'person_id')
            ->ignore($this->route('user'));
    }

    private function password(): array
    {
        $rules = ['nullable', 'confirmed', Password::defaults()];

        if ($this->route('user')) {
            $rules[] = new DistinctPassword($this->route('user'));
        }

        return $rules;
    }
}
