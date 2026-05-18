# API Reference

Base URL comes from `.env` `APP_URL`.

## `POST /api/inquiry`

Creates a lead and writes notification/autoreply entries to `logs/emails.log`.

Required: `_csrf`, `name`, `phone`

Optional: `email`, `visit_date`, `message`, `source`

## `POST /api/newsletter`

Subscribes an email address.

Required: `_csrf`, `email`

## `GET /api/data/{type}`

Returns dynamic public data.

Types: `properties`, `amenities`, `blogs`, `faqs`

## Authenticated Admin Routes

Admin pages are session protected:

- `/admin`
- `/admin/module/{module}`
- `/admin/edit/{module}/{id?}`
- `/admin/leads/export`

Admin form mutations require CSRF tokens.
