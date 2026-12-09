<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateBarangayAdmin extends Command
{
    protected $signature = 'barangay:create-admin';
    protected $description = 'Interactively create an active barangay administrator (no default credentials)';

    public function handle(): int
    {
        $name = (string) $this->ask('Administrator name');
        $email = strtolower(trim((string) $this->ask('Administrator email')));
        $password = (string) $this->secret('Password (at least 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');
        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:254|unique:users,email',
            'password' => ['required', Password::min(12)],
        ]);
        if ($validator->fails() || $password !== $confirmation) {
            foreach ($validator->errors()->all() as $message) $this->error($message);
            if ($password !== $confirmation) $this->error('Passwords do not match.');
            return self::FAILURE;
        }
        User::create(['name'=>$name,'email'=>$email,'password'=>$password,'role'=>'admin','is_active'=>true,'email_verified_at'=>now()]);
        $this->info('Administrator created. Keep these credentials secure.');
        return self::SUCCESS;
    }
}
