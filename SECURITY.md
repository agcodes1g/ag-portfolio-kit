# Security

## Reporting a problem

Please **do not open a public issue** for a security problem.

Use **Security -> Report a vulnerability** on this repository's GitHub page. Only the maintainer can read the report.
If that button is not there, open an issue that says only that you have a security report and ask for a private way to send it.

Helpful details:

- what an attacker could do, and what access they need first
- steps to reproduce, using a local copy
- the version or commit you tested

This is a small project maintained in spare time, so no response time is promised.

## Supported versions

Fixes go into the latest release and the `main` branch. Older releases are not patched.

## Scope

In scope: the application code in `app/` and the Docker files in this repository.

Not security problems:

- the `root` / `root` database password in the Docker files, which is for your own computer only
- the anti-scraping switch being bypassed by a determined visitor: it discourages bots, it is not access control
- problems that only appear with `APP_DEBUG=true` or on a server not set up as in [docs/INSTALL.md](docs/INSTALL.md)

Please test only on your own installation, never on someone else's site.
