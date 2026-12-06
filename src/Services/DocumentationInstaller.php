<?php

namespace Syntadox\Docs\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use PDO;
use Throwable;

class DocumentationInstaller
{
    public function __construct(private DocumentationAuth $auth) {}

    public function enabled(): bool
    {
        return (bool) config('syntadox.install.enabled', true);
    }

    public function needsInstall(): bool
    {
        if (! $this->enabled() || $this->isLocked()) {
            return false;
        }

        return ! $this->hasExistingUsers();
    }

    public function isLocked(): bool
    {
        return is_file($this->lockPath());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $emailRules = ['required', 'email', 'max:255'];

        try {
            $table = $this->auth->userModel()->getTable();

            if (Schema::hasTable($table)) {
                $emailRules[] = Rule::unique($table, 'email');
            }
        } catch (Throwable) {
            // The database is not reachable until the installer writes credentials.
        }

        return [
            'database_driver' => ['required', 'in:mysql,pgsql,sqlite'],
            'database_host' => ['required_unless:database_driver,sqlite', 'nullable', 'string', 'max:255'],
            'database_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'database_name' => ['required', 'string', 'max:255'],
            'database_username' => ['required_unless:database_driver,sqlite', 'nullable', 'string', 'max:255'],
            'database_password' => ['nullable', 'string', 'max:255'],
            'mail_mailer' => ['required', 'in:log,smtp'],
            'mail_host' => ['required_if:mail_mailer,smtp', 'nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_encryption' => ['nullable', 'in:tls,ssl'],
            'mail_from_address' => ['required_if:mail_mailer,smtp', 'nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'package_auth' => ['required', 'boolean'],
            'user_name' => ['required', 'string', 'max:255'],
            'user_email' => $emailRules,
            'user_password' => ['required', 'confirmed', Password::defaults()],
            'imprint_url' => ['nullable', 'url:http,https', 'max:2048'],
            'privacy_url' => ['nullable', 'url:http,https', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function formDefaults(): array
    {
        $connection = (string) config('database.default', 'mysql');
        $connectionConfig = config("database.connections.{$connection}", []);
        $mailer = (string) config('mail.default', 'log');

        return [
            'database_driver' => in_array($connection, ['mysql', 'pgsql', 'sqlite'], true)
                ? $connection
                : 'mysql',
            'database_host' => (string) ($connectionConfig['host'] ?? '127.0.0.1'),
            'database_port' => (string) ($connectionConfig['port'] ?? ''),
            'database_name' => (string) ($connectionConfig['database'] ?? 'laravel'),
            'database_username' => (string) ($connectionConfig['username'] ?? ''),
            'database_password' => '',
            'mail_mailer' => $mailer === 'smtp' ? 'smtp' : 'log',
            'mail_host' => (string) config('mail.mailers.smtp.host', ''),
            'mail_port' => (string) config('mail.mailers.smtp.port', '587'),
            'mail_username' => (string) config('mail.mailers.smtp.username', ''),
            'mail_password' => '',
            'mail_encryption' => (string) config('mail.mailers.smtp.encryption', 'tls'),
            'mail_from_address' => (string) config('mail.from.address', ''),
            'mail_from_name' => (string) config('mail.from.name', config('syntadox.branding.name', 'Documentation')),
            'package_auth' => '1',
            'user_name' => '',
            'user_email' => '',
            'imprint_url' => (string) config('syntadox.legal_links.imprint', ''),
            'privacy_url' => (string) config('syntadox.legal_links.privacy', ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function install(array $input): Authenticatable
    {
        return Cache::lock('syntadox-install', 120)->block(10, function () use ($input) {
            if (! $this->needsInstall()) {
                abort(404);
            }

            $packageAuth = $this->boolean($input, 'package_auth');
            $sendsResetEmail = $packageAuth && ($input['mail_mailer'] ?? '') === 'smtp';
            $driver = (string) $input['database_driver'];

            if (! app()->runningUnitTests()) {
                $this->assertDatabaseConnection($input);
                $this->prepareSqliteDatabase($input);
                $this->applyDatabaseConfig($input);
                $this->ensureApplicationKey();
                $this->migrate($driver);
                $this->writeEnvironment($this->environmentValues(
                    $input,
                    $packageAuth,
                    $sendsResetEmail,
                ));
            }

            $this->applyAuthAndMailConfig($input, $packageAuth, $sendsResetEmail);
            $this->applyLegalLinksConfig($input);

            if (app()->runningUnitTests()) {
                $this->migrate((string) config('database.default'));
            }

            $user = $this->auth->provisionUser(
                (string) $input['user_email'],
                (string) $input['user_name'],
                (string) $input['user_password'],
            );

            $this->lock();

            return $user;
        });
    }

    public function lockPath(): string
    {
        $configured = config('syntadox.install.lock_path');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        if (app()->runningUnitTests()) {
            return storage_path('framework/testing/syntadox.installed');
        }

        return storage_path('app/syntadox.installed');
    }

    private function hasExistingUsers(): bool
    {
        try {
            $model = $this->auth->userModel();

            if (! $model instanceof Model || ! Schema::hasTable($model->getTable())) {
                return false;
            }

            return $model::query()->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertDatabaseConnection(array $input): void
    {
        $driver = (string) $input['database_driver'];

        try {
            if ($driver === 'sqlite') {
                $database = (string) $input['database_name'];

                if ($database === ':memory:') {
                    return;
                }

                new PDO(
                    'sqlite:'.$this->absoluteSqlitePath($database),
                    options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );

                return;
            }

            $host = (string) $input['database_host'];
            $port = (string) ($input['database_port'] ?: ($driver === 'pgsql' ? '5432' : '3306'));
            $name = (string) $input['database_name'];
            $dsn = $driver === 'pgsql'
                ? "pgsql:host={$host};port={$port};dbname={$name}"
                : "mysql:host={$host};port={$port};dbname={$name}";

            new PDO(
                $dsn,
                (string) ($input['database_username'] ?? ''),
                (string) ($input['database_password'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ],
            );
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'database_name' => __('syntadox::ui.install.database_failed', [
                    'message' => $exception->getMessage(),
                ]),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function prepareSqliteDatabase(array $input): void
    {
        if (($input['database_driver'] ?? '') !== 'sqlite') {
            return;
        }

        $database = (string) $input['database_name'];

        if ($database === ':memory:') {
            return;
        }

        $path = $this->absoluteSqlitePath($database);

        if (is_file($path)) {
            return;
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, '');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function environmentValues(
        array $input,
        bool $packageAuth,
        bool $sendsResetEmail,
    ): array {
        $driver = (string) $input['database_driver'];
        $sqlite = $driver === 'sqlite';
        $smtp = ($input['mail_mailer'] ?? '') === 'smtp';

        return [
            'DB_CONNECTION' => $driver,
            'DB_HOST' => $sqlite ? '127.0.0.1' : (string) ($input['database_host'] ?? ''),
            'DB_PORT' => $sqlite
                ? '3306'
                : (string) ($input['database_port'] ?: ($driver === 'pgsql' ? '5432' : '3306')),
            'DB_DATABASE' => (string) $input['database_name'],
            'DB_USERNAME' => $sqlite ? 'root' : (string) ($input['database_username'] ?? ''),
            'DB_PASSWORD' => $sqlite ? '' : (string) ($input['database_password'] ?? ''),
            'MAIL_MAILER' => $smtp ? 'smtp' : 'log',
            'MAIL_HOST' => $smtp ? (string) ($input['mail_host'] ?? '') : '127.0.0.1',
            'MAIL_PORT' => $smtp ? (string) ($input['mail_port'] ?: '587') : '2525',
            'MAIL_USERNAME' => $smtp ? (string) ($input['mail_username'] ?? '') : '',
            'MAIL_PASSWORD' => $smtp ? (string) ($input['mail_password'] ?? '') : '',
            'MAIL_ENCRYPTION' => $smtp ? (string) ($input['mail_encryption'] ?? 'tls') : 'null',
            'MAIL_FROM_ADDRESS' => $smtp
                ? (string) ($input['mail_from_address'] ?? '')
                : 'hello@example.com',
            'MAIL_FROM_NAME' => $smtp
                ? (string) ($input['mail_from_name'] ?: config('syntadox.branding.name', 'Documentation'))
                : 'Example',
            'SYNTADOX_AUTH' => $packageAuth ? 'true' : 'false',
            'SYNTADOX_AUTH_PASSWORD_RESET_EMAIL' => $sendsResetEmail ? 'true' : 'false',
            'SYNTADOX_AUTH_MANAGE_USERS' => $packageAuth ? 'true' : 'false',
            'SYNTADOX_AUTH_PASSWORD_SELF_SERVICE' => $packageAuth ? 'true' : 'false',
            'SYNTADOX_IMPRINT_URL' => (string) ($input['imprint_url'] ?? ''),
            'SYNTADOX_PRIVACY_URL' => (string) ($input['privacy_url'] ?? ''),
        ];
    }

    /**
     * @param  array<string, string>  $values
     */
    private function writeEnvironment(array $values): void
    {
        $path = app()->environmentFilePath();

        if (! is_file($path)) {
            throw ValidationException::withMessages([
                'database_name' => __('syntadox::ui.install.env_missing'),
            ]);
        }

        if (! is_writable($path)) {
            throw ValidationException::withMessages([
                'database_name' => __('syntadox::ui.install.env_not_writable'),
            ]);
        }

        $content = (string) file_get_contents($path);

        foreach ($values as $key => $value) {
            $line = $key.'='.$this->formatEnvValue($value);
            $pattern = '/^'.preg_quote($key, '/').'=.*/m';

            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace_callback(
                    $pattern,
                    fn () => $line,
                    $content,
                    1,
                );
            } else {
                $content = rtrim($content, "\r\n").PHP_EOL.$line.PHP_EOL;
            }
        }

        file_put_contents($path, $content);
        Artisan::call('config:clear');
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function applyDatabaseConfig(array $input): void
    {
        $driver = (string) $input['database_driver'];
        $previous = (string) config('database.default');

        if ($driver === 'sqlite') {
            config([
                'database.connections.sqlite.database' => (string) $input['database_name'] === ':memory:'
                    ? ':memory:'
                    : $this->absoluteSqlitePath((string) $input['database_name']),
            ]);
        } else {
            config([
                "database.connections.{$driver}.host" => (string) ($input['database_host'] ?? ''),
                "database.connections.{$driver}.port" => (string) ($input['database_port'] ?: ($driver === 'pgsql' ? '5432' : '3306')),
                "database.connections.{$driver}.database" => (string) $input['database_name'],
                "database.connections.{$driver}.username" => (string) ($input['database_username'] ?? ''),
                "database.connections.{$driver}.password" => (string) ($input['database_password'] ?? ''),
            ]);
        }

        config(['database.default' => $driver]);
        DB::setDefaultConnection($driver);

        foreach (array_unique([$previous, $driver]) as $connection) {
            DB::purge($connection);
        }

        DB::reconnect($driver);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function applyAuthAndMailConfig(
        array $input,
        bool $packageAuth,
        bool $sendsResetEmail,
    ): void {
        config([
            'syntadox.auth.enabled' => $packageAuth,
            'syntadox.auth.manage_users' => $packageAuth,
            'syntadox.auth.password_self_service' => $packageAuth,
            'syntadox.auth.password_reset_email' => $sendsResetEmail,
            'mail.default' => ($input['mail_mailer'] ?? '') === 'smtp' ? 'smtp' : 'log',
        ]);

        if (($input['mail_mailer'] ?? '') === 'smtp') {
            config([
                'mail.mailers.smtp.host' => (string) ($input['mail_host'] ?? ''),
                'mail.mailers.smtp.port' => (int) ($input['mail_port'] ?: 587),
                'mail.mailers.smtp.username' => (string) ($input['mail_username'] ?? ''),
                'mail.mailers.smtp.password' => (string) ($input['mail_password'] ?? ''),
                'mail.mailers.smtp.encryption' => ($input['mail_encryption'] ?? '') ?: null,
                'mail.from.address' => (string) ($input['mail_from_address'] ?? ''),
                'mail.from.name' => (string) ($input['mail_from_name'] ?: config('syntadox.branding.name', 'Documentation')),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function applyLegalLinksConfig(array $input): void
    {
        config([
            'syntadox.legal_links.imprint' => (string) ($input['imprint_url'] ?? ''),
            'syntadox.legal_links.privacy' => (string) ($input['privacy_url'] ?? ''),
        ]);
    }

    private function ensureApplicationKey(): void
    {
        if (filled(config('app.key'))) {
            return;
        }

        Artisan::call('key:generate', ['--force' => true]);
    }

    private function migrate(string $connection): void
    {
        try {
            Artisan::call('migrate', [
                '--force' => true,
                '--database' => $connection,
            ]);

            $table = $this->auth->userModel()->getTable();

            if (! Schema::connection($connection)->hasTable($table)) {
                throw ValidationException::withMessages([
                    'database_name' => __('syntadox::ui.install.migrate_failed', [
                        'message' => "The [{$table}] table was not created.",
                    ]),
                ]);
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'database_name' => __('syntadox::ui.install.migrate_failed', [
                    'message' => $exception->getMessage(),
                ]),
            ]);
        }
    }

    private function lock(): void
    {
        $path = $this->lockPath();

        File::ensureDirectoryExists(dirname($path));
        File::put($path, now()->toIso8601String().PHP_EOL);
    }

    private function absoluteSqlitePath(string $database): string
    {
        if (
            str_starts_with($database, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\\/]/', $database) === 1
        ) {
            return $database;
        }

        return base_path($database);
    }

    private function formatEnvValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $value = str_replace(["\r\n", "\n", "\r"], '\\n', $value);

        if (
            in_array($value, ['true', 'false', 'null'], true)
            || preg_match('/^[A-Za-z0-9_.:\\/-]+$/', $value) === 1
        ) {
            return $value;
        }

        return '"'.str_replace(
            ['\\', '"', '$'],
            ['\\\\', '\\"', '\\$'],
            $value,
        ).'"';
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function boolean(array $input, string $key): bool
    {
        return filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
