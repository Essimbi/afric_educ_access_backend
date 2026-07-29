<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Tout utilisateur authentifié peut modifier son propre profil
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],

            // Mot de passe — optionnel : ignoré si new_password absent
            'current_password'      => ['required_with:new_password', 'string'],
            'new_password'          => ['nullable', 'string', 'min:8', 'confirmed'],
            'new_password_confirmation' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Le nom est obligatoire.',
            'email.required'             => 'L\'adresse email est obligatoire.',
            'email.email'                => 'L\'adresse email n\'est pas valide.',
            'email.unique'               => 'Cette adresse email est déjà utilisée par un autre compte.',
            'current_password.required_with' => 'Le mot de passe actuel est requis pour changer le mot de passe.',
            'new_password.min'           => 'Le nouveau mot de passe doit comporter au moins 8 caractères.',
            'new_password.confirmed'     => 'La confirmation du nouveau mot de passe ne correspond pas.',
        ];
    }
}
