<?php

namespace Syntadox\Docs\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Syntadox\Docs\Services\DocumentationAuth;

class CreateDocumentationUserCommand extends Command
{
    protected $signature = 'syntadox:user
        {email : Login email address}
        {--name= : Display name}
        {--password= : Plain password (generated when omitted)}';

    protected $description =
        'Create or update a Laravel user who can sign in to the documentation editor.';

    public function handle(DocumentationAuth $auth): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $name = trim((string) ($this->option('name') ?: Str::before($email, '@')));
        $password = $this->option('password');
        $generated = false;

        if (! is_string($password) || $password === '') {
            $password = Str::password(20);
            $generated = true;
        }

        $created = $auth->userModel()::query()->where('email', $email)->doesntExist();

        $auth->provisionUser($email, $name, $password);

        $this->info(
            $created
                ? "Created documentation user [{$email}]."
                : "Updated documentation user [{$email}]."
        );

        if ($generated) {
            $this->line("Generated password: {$password}");
            $this->line('The user should change this password after signing in.');
        }

        return self::SUCCESS;
    }
}
