# Contributing

Bug reports, ideas and pull requests are welcome. For a security problem, follow [SECURITY.md](SECURITY.md) instead.

## Before you start

For anything bigger than a small fix, open an issue first so we can agree on it before you spend time.

## Set up

Follow [docs/INSTALL.md](docs/INSTALL.md), then read [docs/DEVELOPING.md](docs/DEVELOPING.md) for how the parts connect and the rules the code follows.

## Pull requests

1. Fork the repository and branch from `main`.
2. Keep one change per pull request.
3. Add or update a test in `app/tests/Feature/` when behaviour changes.
4. Run the tests:

   ```bash
   docker exec -it portfolio-kit-app php artisan test
   ```

5. In the description, say what changed and why. For a visual change, add before and after screenshots in both light and dark mode.

## Please do not include

- `.env` files, keys, passwords or database dumps
- real names, e-mail addresses, domains or other personal details: sample content stays made up
- new external fonts, scripts or CDNs: the site is self-contained

By contributing you agree that your work is released under the [MIT licence](LICENSE).
