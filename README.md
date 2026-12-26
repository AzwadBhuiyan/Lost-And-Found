# Lost and Found

[![Access tests](https://github.com/AzwadBhuiyan/Lost-And-Found/actions/workflows/tests.yml/badge.svg)](https://github.com/AzwadBhuiyan/Lost-And-Found/actions/workflows/tests.yml)

A website that brings lost things back to their owners. People post what they lost or found, search by place and category, and contact each other. A university group project at Independent University, Bangladesh, from August 2022.

## What it does

- **Post** a lost or found item with photos, place, category and contact details. The email address is shown only if you allow it.
- **Search** by place, category and words in the title. The closest matches are listed, with urgent posts beside them.
- **Your dashboard** lists your posts, where you can edit them, delete them or mark them as found.
- **Admin dashboard** to archive posts, mark them as urgent, read messages and see a usage chart.

Built with Laravel 9, MySQL and Bootstrap 5.

## Run it

You need PHP 8.0 or 8.1 and MySQL. The PHP packages are included.

```bash
git clone https://github.com/AzwadBhuiyan/Lost-And-Found.git
cd Lost-And-Found
cp .env.example .env              # then fill in your database details
php artisan key:generate
mysql -u root -p -e "CREATE DATABASE lostandfound"
mysql -u root -p lostandfound < lostandfound.sql
php artisan serve
```

Open <http://127.0.0.1:8000> and sign in as `admin@example.com` or `user5@example.com`. The password of the sample accounts is `lost-and-found`. All people, phone numbers and addresses in the sample data are made up.

## Security review, December 2026

Four years later the code was read again, this time for security. Everything looked right in the browser. It was not:

| Finding | Fix |
|---|---|
| **Any signed-in user could change other people's posts.** The delete, "found" and edit addresses contain the post's number, and nothing checked whose post it was | Every change now also asks for the owner |
| **The admin pages had no lock.** The menu item was hidden from normal users, but anyone who typed the address got in, even without an account | A check on the server for every admin page |
| **An address could be registered twice.** Whoever registered with the address of somebody else, the admin included, was treated as that person | Each address can be used once |
| **The admin's email address was written into a page template** | It is a setting now (`ADMIN_EMAIL`). Without it, nobody is admin |
| **The settings file with the app key was in the repo** | Removed. Create your own from `.env.example` |

The first three are broken access control, number one in the [OWASP Top 10](https://owasp.org/Top10/). [12 tests](tests/Feature/AccessControlTest.php) now play the part of a curious user. Ten of them fail on the old code.

Still open: posts are changed through plain links, so a prepared link on another website could trigger one ([CSRF](https://owasp.org/www-community/attacks/csrf)). They should be forms.

## Team

Azwad Bhuiyan, Islam Bin Mursalin, Yeard Morshed, Umme Hani Juhi and Farhan built it in 2022. The review and the fixes of December 2026 came later and are not part of their work.
