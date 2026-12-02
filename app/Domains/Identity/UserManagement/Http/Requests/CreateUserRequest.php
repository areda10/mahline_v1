<?php

declare(strict_types=1);

namespace App\Domains\Identity\UserManagement\Http\Requests;

use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && Gate::forUser($this->user())->allows('create', User::class);
    }

    public function rules(): array
    {
        $actor = $this->user();

        $allowedRoles = $actor?->hasRole('super_admin_root')
            ? ['super_admin', 'cooperative_admin', 'user', 'delivery_carrier']
            : ($actor?->hasRole('super_admin') ? ['cooperative_admin', 'user'] : []);

        $roleRequiresCooperative = in_array(
            $this->input('role_slug'),
            ['cooperative_admin', 'user'],
            true,
        );

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'telephone' => ['required', 'string', 'max:255'],
            'role_slug' => [
                'required',
                'string',
                Rule::in($allowedRoles),
                Rule::exists('roles', 'slug')->where('is_active', true),
            ],
            'status' => [
                'required',
                Rule::in([UserStatus::Pending->value]),
            ],
            'cooperative_id' => [
                Rule::requiredIf($roleRequiresCooperative),
                $roleRequiresCooperative ? 'string' : 'prohibited',
                'nullable',
                'size:26',
                Rule::exists('cooperatives', 'id')->whereNull('deleted_at'),
                ...($actor?->hasRole('super_admin') ? [
                    Rule::exists('super_admin_cooperative', 'cooperative_id')
                        ->where('super_admin_id', $actor->getKey()),
                ] : []),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Le prénom est obligatoire.',
            'last_name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L’adresse e-mail est obligatoire.',
            'email.email' => 'L’adresse e-mail est invalide.',
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'telephone.required' => 'Le téléphone est obligatoire.',
            'role_slug.required' => 'Le rôle est obligatoire.',
            'status.required' => 'Le statut initial est obligatoire.',
            'status.in' => 'Un nouveau compte doit obligatoirement être créé en attente.',
            'role_slug.in' => 'Ce rôle ne peut pas être attribué par votre compte.',
            'role_slug.exists' => 'Ce rôle est indisponible.',
            'cooperative_id.required' => 'La coopérative est obligatoire pour ce rôle.',
            'cooperative_id.exists' => 'La coopérative sélectionnée est invalide.',
            'cooperative_id.prohibited' => 'Ce rôle ne doit pas être associé directement à une coopérative.',
        ];
    }
}
