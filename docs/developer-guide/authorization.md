# Users & access

Syntadox has no role system. The rules are deliberately simple:

| Who | May |
| --- | --- |
| Guests | Read published pages of public versions, search |
| Signed-in users | Everything else: edit, publish, set up the project, create and delete versions and pages, browse drafts, manage users |

Everything published is public. A version is hidden from readers until it is marked **public** (`is_public`).

## Draft view

Signed-in users can open the public layout with `?draft=1` while a version has saved drafts. Guests get 403. Adding `?draft=1` by hand does not grant access.

## Users

With package auth on (`SYNTADOX_AUTH=true`), **Users** in the editor header lists every account in the host `users` table. Anyone signed in can add users, edit them, send a password reset email and delete other users. You cannot delete your own account or the last remaining user.

> [!WARNING]
> Only give accounts to people who should be able to publish.
