# Authentication

Syntadox always uses the host `users` table. It does not add another users table.

## Package owns auth

Enable only when the Laravel app has no login UI of its own (typical docs-only install):

```env
SYNTADOX_AUTH=true
```

Then the package registers:

```text
/docs/login
/docs/logout
/docs/forgot-password
/docs/reset-password/{token}
/docs/account/password
/docs/users
```

Signed-in users can create, update and delete Laravel users on **Users**, and change their own password. **Log out** appears in the header.

### Password reset email vs manual password

When `syntadox.auth.password_reset_email` is `true` (default), new users get a reset mail and the login page shows **Forgot password?**.

When it is `false` (no mailer), a signed-in user sets the password on **Users** and shares it. **Forgot password?** is hidden.

The GUI installer sets this from the mail choice: SMTP → email reset; log mailer → manual password.

## Host owns auth

Leave `SYNTADOX_AUTH` false (the default). Login, logout, registration and password change stay in the host app. Package login routes and **Users** return 404.

> [!WARNING]
> Syntadox treats **every** user who is signed in on the configured guard as an editor. If the host app has users who must not edit the documentation (customers, for example), give Syntadox its own guard with `SYNTADOX_AUTH_GUARD`, or keep the docs in a separate app.

> [!NOTE]
> `syntadox.auth.manage_users` and password self-service only apply when package auth is enabled. They cannot leak host-owned login into the package UI.
