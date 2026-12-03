Controls what happens around the contact form.

### Turning the form on or off

Go to [Home Page Content](#section-contact), Contact section, switch *Show the message form*. Switching off the whole Contact section also stops messages. When off, the form is not shown and sending is refused.

### Email notifications

1. Turn on **Email new messages to admins** (the master switch).
2. Each admin who wants emails turns on their own switch: yourself in [My profile](#profile), others in [Admin users](#admin-users).
3. Press *Send a test email to me*.

*Receiving now* lists who will get the next message. Messages are always saved in [Messages](#messages), even when email fails. If you are told the mailer is `log`, the server mail settings have not been filled in yet, so nothing is delivered.

### Daily limit

The number of messages one visitor (IP address) may send per day. The default is 3, which is also the minimum; the maximum is 100.

### Blocked senders

Stops addresses such as no-reply and bot mailboxes from using the form.

| Entry | Blocks |
|---|---|
| `name@site.com` | that one address |
| `@site.com` | everyone at that domain |
| `noreply@` | that mailbox name at any domain |
| `*promo*@` | any mailbox containing "promo" (`*` is a wildcard) |

- **Add**: type one or many, one per line or separated by commas.
- **Upload CSV**: download the template first. The columns are *pattern* and *note*. The file is added to the list, or replaces it if you tick the box. Up to 512 KB and 5000 rows.
- **Export** downloads the current list.
- **Search**, **Show 20 / 40 / 50 per page** and *Previous* / *Next* help with long lists.
- **Remove**: tick entries and press *Remove ticked*.
