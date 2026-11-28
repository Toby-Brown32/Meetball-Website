<?php

namespace App\Console\Commands;

use App\Actions\Admin\CreateAdminAction;
use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'admin:create
                            {--name= : The admin\'s display name}
                            {--email= : The email address they log in with}';

    /**
     * @var string
     */
    protected $description = 'Create an admin who can log in at /admin/login';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->secret('Password');
        $passwordConfirmation = $this->secret('Confirm password');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $passwordConfirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.Admin::class.',email'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        CreateAdminAction::run(name: $name, email: $email, password: $password);

        $this->info("Admin {$email} created. They can log in at ".route('admin.login', absolute: false));

        return self::SUCCESS;
    }
}
