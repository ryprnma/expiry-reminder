# Assumptions

Decisions made for v0.1 where the brief left room.

## Dates and status

- A manually entered date is valid through the end of that day. The asset is "expired" from the next day.
- An SSL certificate expires at the exact time in the certificate, shown in `APP_TIMEZONE`.
- "Expiring soon" means not yet expired, with 30 calendar days or fewer left.
- "Check failed" is separate from the expiry status. An asset with a failed check is also counted by its last known date.
- New SSL assets have no date until their first check. The dashboard mentions them on a separate line.
- Dates are stored in `APP_TIMEZONE`. After changing it, run `php artisan ssl:check` to refresh certificate times.

## Assets

- "Filter by status" covers both the expiry status and active/inactive.
- Inactive assets are left out of the dashboard, the daily check and reminders. "Check now" still works for them.
- The SSL expiry date cannot be typed in. It always comes from the certificate.
- Changing the hostname or port of an SSL asset clears its date and last check, because they belong to another certificate.
- Hostname is optional for domains and subscriptions. Port only applies to SSL.
- Renewing a domain or subscription means entering its new date. Dates do not move forward by themselves.
- Currency is any three-letter code and is required when a cost is set. Amounts are never converted.

## SSL checks

- Only direct TLS connections are supported, not STARTTLS (used by some mail servers).
- Certificate trust is not verified, because only the date is needed.
- `SSL_CHECK_TIMEOUT` covers connecting and the TLS handshake separately. DNS lookups use the operating system's own timeout.
- Private hostnames and IP addresses are allowed, so internal services can be monitored. Only the admin can add them.

## Reminders

- Each asset gets its own message.
- An asset added inside a window gets that window's reminder on the next run. For example, one added with 20 days left gets the 30-day reminder, which states the real number of days left.
- After a failed send, the next daily run sends whichever reminder is the nearest by then.
- When Telegram asks the app to slow down for up to 60 seconds, the app waits and tries once more in the same run.
- If the app stops between Telegram accepting a message and the app recording it, that message can be sent twice.
- A failed SSL check does not send its own alert. It is shown on the dashboard and mentioned in that asset's reminders.
- The SSL check runs before reminders in one daily job, so a renewed certificate does not trigger a reminder.

## Dashboard

- The 30-day renewal cost includes active assets that expire in the next 30 days. Already expired assets are not included.
- Each asset is counted once, whatever its renewal cycle.

- The timeline covers 90 days and at most five rows. Assets that do not fit are counted and stay visible in the list. It is hidden on phones, where the list shows the same dates.
- The bar in asset lists is full at 90 days or more, or when the asset has expired.

## Navigation

- On desktop, the sidebar is a push navigation: a menu button collapses it to a strip of icons and the content takes the space. The button stays in place; the logo, name and daily schedule are hidden and labels show as tooltips. It starts open, and the browser remembers the choice.
- Phones and small tablets keep the bottom navigation. Without JavaScript the sidebar stays open.

## Account

- Running `admin:create` again replaces the existing email and password. This is also the way to reset a password.
- Passwords need at least 10 characters.
- Five failed logins for one email from one IP address, or 20 from one IP address, block further attempts for up to 5 minutes.

## Project

- Styles are one plain CSS file, so there is no build step. The font (Inter, Latin characters only, SIL Open Font License) is bundled, so pages load nothing from other sites.
- `php artisan migrate --seed` adds sample assets but no admin, so there is never a default password.
- The copyright line in `LICENSE` uses "Expiry Reminder contributors". Replace it with your own name if you prefer.
