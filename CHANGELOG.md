# Changelog

## Unreleased

- Fix: sign-in appeared to do nothing until a refresh when `APP_URL` is https but the proxy reports http (for example Cloudflare Flexible SSL)
- Fix: an empty introduction no longer shows visitors a note meant for the site owner
- Fix: in light mode the hero name, introduction, badge, numbers and outline button are readable over a picture, GIF or video background

## 1.0.0 - 2026-12-07

First tagged release.

- Home page sections you can switch on and off, edit and restyle
- App showcase, blog and unlisted sub-portfolio pages
- Resume button with versions, expiring links and an audit log
- Contact inbox with e-mail notifications, daily limit and blocked senders
- Public, Dev and Private site modes, and an anti-scraping switch
- Up to three admins, two-step sign-in, security headers and a built-in manual
- Ready-made Docker image for trying it on your own computer

**If you used an earlier copy from source:** the local Docker setup now uses ports 8180 and 8181 and new container and
volume names (`portfolio-kit-*`). It starts with an empty database; your old data stays in the old
`agportfolio_*_2026` volumes. Back it up with the old setup before switching.
The ready-made image now opens on port 8180; its data is kept.
