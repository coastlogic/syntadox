<?php

namespace Tests;

use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Syntadox\Docs\DocsServiceProvider;
use Tests\Fixtures\User;

#[WithMigration]
abstract class TestCase extends BaseTestCase
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            DocsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('s', 32)));
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('mail.default', 'array');
        $app['config']->set('syntadox.locales', [
            'en' => 'English',
            'de' => 'Deutsch',
        ]);
        $app['config']->set('syntadox.install.enabled', false);
        $app['config']->set('syntadox.auth.enabled', false);
        $app['config']->set('syntadox.auth.password_reset_email', true);
        $app['config']->set('syntadox.auth.manage_users', true);
        $app['config']->set('syntadox.auth.password_self_service', true);
    }
}
