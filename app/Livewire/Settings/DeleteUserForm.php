<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        // Staff and administrator accounts may contain official audit references.
        // They must be deactivated by another administrator, not self-deleted.
        throw ValidationException::withMessages([
            'password' => 'Government staff accounts cannot be self-deleted. Ask the barangay administrator to disable access.',
        ]);

    }
}
