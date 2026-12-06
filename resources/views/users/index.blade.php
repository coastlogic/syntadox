@php
    $isCreateOpen = $openDialog === 'docs-access-user-create';
@endphp
<!doctype html>
<html lang="{{ config('syntadox.default_locale', 'en') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Documentation users</title>
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'docs.css']) }}">
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'admin.css']) }}">
    @include('syntadox::partials.favicon')
    @include('syntadox::partials.branding-variables')
</head>
<body
    class="docs-access-body"
    @if($openDialog)
        data-docs-access-dialog="{{ $openDialog }}"
    @endif
>
<header
    class="docs-header"
    data-docs-sticky-header
    role="banner"
>
    @include('syntadox::partials.brand', [
        'brandHref' => route('syntadox.editor.index'),
        'brandBadge' => 'Users',
    ])

    <div class="docs-header-right">
        <a
            class="docs-header-action docs-header-action-primary"
            href="{{ route('syntadox.editor.index') }}"
        >
            Back to editor
        </a>

        @include('syntadox::partials.account-actions')
    </div>
</header>

@include('syntadox::partials.header-menus-script')
@include('syntadox::partials.sticky-header-script')

<main class="docs-access-main">
    <div class="docs-access-intro">
        <h1>Users</h1>
        <p>Everyone listed here can sign in, edit, publish and manage the documentation.</p>
    </div>

    @if(session('docs_users_saved'))
        <div class="docs-saved">{{ session('docs_users_saved') }}</div>
    @endif

    @if($errors->any())
        <div class="docs-notice">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="docs-access-panel">
        <div class="docs-access-panel-head">
            <div>
                <h2>Accounts</h2>
                <p>Accounts live in Laravel’s <code>users</code> table. Edit them in a dialog so the list stays readable.</p>
            </div>

            <button
                class="docs-header-action docs-header-action-primary"
                type="button"
                data-docs-open-dialog="docs-access-user-create"
            >
                Add user
            </button>
        </div>

        @if($users->isEmpty())
            <div class="docs-access-empty">No users were found in the configured Laravel auth provider.</div>
        @else
            <div class="docs-access-table-wrap">
                <table class="docs-access-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            @php
                                $authId = (string) $user->getAuthIdentifier();
                                $primary = data_get($user, $primaryField) ?? $authId;
                                $secondary = data_get($user, $secondaryField);
                                $isCurrentUser = auth()->user()
                                    && auth()->user()::class === $user::class
                                    && (string) auth()->id() === $authId;
                            @endphp

                            <tr>
                                <td>
                                    <strong>{{ $primary }}</strong>
                                    @if($isCurrentUser)
                                        <span class="docs-access-you">You</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="docs-access-muted">{{ $secondary ?: '—' }}</span>
                                </td>
                                <td class="docs-access-row-actions">
                                    <button
                                        class="docs-header-action docs-header-action-secondary"
                                        type="button"
                                        data-docs-open-dialog="docs-access-user-edit-{{ $user->getKey() }}"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>

@foreach($users as $user)
    @php
        $authId = (string) $user->getAuthIdentifier();
        $isCurrentUser = auth()->user()
            && auth()->user()::class === $user::class
            && (string) auth()->id() === $authId;
        $dialogId = 'docs-access-user-edit-'.$user->getKey();
        $isDialogOpen = $openDialog === $dialogId;
    @endphp

    <dialog id="{{ $dialogId }}" class="docs-dialog">
        <form
            method="post"
            action="{{ route('syntadox.users.update', ['userId' => $user->getKey()]) }}"
            class="docs-dialog-form"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_access_dialog" value="{{ $dialogId }}">

            <div class="docs-dialog-head">
                <div>
                    <h2>Edit user</h2>
                    <p>#{{ $authId }}</p>
                </div>
                <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
            </div>

            <div class="docs-dialog-body">
                <label>
                    Name
                    <input
                        name="name"
                        value="{{ $isDialogOpen ? old('name', $user->name) : $user->name }}"
                        required
                    >
                </label>
                <label>
                    Email
                    <input
                        name="email"
                        type="email"
                        value="{{ $isDialogOpen ? old('email', $user->email) : $user->email }}"
                        required
                    >
                </label>
                @if($sendsPasswordResetEmail)
                    <p class="docs-dialog-hint">
                        Users choose their own password. Send a reset email if they need a new one.
                    </p>
                @else
                    <p class="docs-dialog-hint">
                        Password reset email is off. Set a password here and share it yourself.
                        The user should change it after signing in.
                    </p>
                    <label>
                        New password
                        <input name="password" type="password" autocomplete="new-password" placeholder="Leave blank to keep the current password">
                    </label>
                    <label>
                        Confirm password
                        <input name="password_confirmation" type="password" autocomplete="new-password">
                    </label>
                @endif
            </div>

            <div class="docs-dialog-actions">
                @if(! $isCurrentUser && $users->count() > 1)
                    <button
                        class="docs-danger"
                        type="submit"
                        form="docs-access-user-delete-{{ $user->getKey() }}"
                    >
                        Delete
                    </button>
                @endif
                @if($sendsPasswordResetEmail)
                    <button
                        class="docs-button"
                        type="submit"
                        form="docs-access-user-reset-{{ $user->getKey() }}"
                    >
                        Send password reset email
                    </button>
                @endif
                <button type="button" class="docs-button" onclick="this.closest('dialog').close()">Cancel</button>
                <button class="primary" type="submit">Save user</button>
            </div>
        </form>

        @if($sendsPasswordResetEmail)
            <form
                id="docs-access-user-reset-{{ $user->getKey() }}"
                method="post"
                action="{{ route('syntadox.users.password.reset', ['userId' => $user->getKey()]) }}"
            >
                @csrf
                <input type="hidden" name="_access_dialog" value="{{ $dialogId }}">
            </form>
        @endif

        @if(! $isCurrentUser && $users->count() > 1)
            <form
                id="docs-access-user-delete-{{ $user->getKey() }}"
                method="post"
                action="{{ route('syntadox.users.destroy', ['userId' => $user->getKey()]) }}"
                onsubmit="return confirm('Delete this user permanently?');"
            >
                @csrf
                @method('DELETE')
            </form>
        @endif
    </dialog>
@endforeach

<dialog id="docs-access-user-create" class="docs-dialog">
    <form
        method="post"
        action="{{ route('syntadox.users.store') }}"
        class="docs-dialog-form"
    >
        @csrf
        <input type="hidden" name="_access_dialog" value="docs-access-user-create">

        <div class="docs-dialog-head">
            <div>
                <h2>Add user</h2>
                <p>
                    @if($sendsPasswordResetEmail)
                        Creates a Laravel user. They receive an email to choose their own password.
                    @else
                        Creates a Laravel user. Set a password and share it yourself.
                    @endif
                </p>
            </div>
            <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
        </div>

        <div class="docs-dialog-body">
            <label>
                Name
                <input name="name" value="{{ $isCreateOpen ? old('name') : '' }}" required>
            </label>
            <label>
                Email
                <input name="email" type="email" value="{{ $isCreateOpen ? old('email') : '' }}" required>
            </label>
            @if($sendsPasswordResetEmail)
                <p class="docs-dialog-hint">
                    No password is set here. The user chooses one from the email link.
                </p>
            @else
                <label>
                    Password
                    <input name="password" type="password" required autocomplete="new-password">
                </label>
                <label>
                    Confirm password
                    <input name="password_confirmation" type="password" required autocomplete="new-password">
                </label>
                <p class="docs-dialog-hint">
                    Share this password yourself. The user should change it after signing in.
                </p>
            @endif
        </div>

        <div class="docs-dialog-actions">
            <button type="button" class="docs-button" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="primary" type="submit">Add user</button>
        </div>
    </form>
</dialog>

<script>
    (() => {
        const openId = document.body.getAttribute('data-docs-access-dialog');

        if (openId) {
            document.getElementById(openId)?.showModal();
        }

        document.querySelectorAll('.docs-dialog').forEach((dialog) => {
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });
    })();
</script>
</body>
</html>
