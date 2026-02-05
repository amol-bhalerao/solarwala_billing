# API Smoke Tests

These tests are simple smoke checks for the backend API. They require the backend to be running locally and, for authenticated endpoints, a valid admin session token or credentials.

Prerequisites:

- PHP server running the backend (e.g., `php -S localhost:8000 -t backend`)
- Node.js installed (tests use `node`)

Install test dependencies:

cd tests
npm install

Run tests (provide credentials or token if needed):

# Use env vars

BASE_URL=http://localhost:8000/api TOKEN=<your_token> npm test

# Or with username/password (login will be attempted to obtain token):

TEST_USER=admin@example.com TEST_PASS=secret npm test

The script will attempt to call:

- GET /auth/check-admin
- GET /invoice
- POST /invoice (create an invoice with an inline item — item_id omitted)
- GET /invoice/:id (for created invoice)
- PUT /auth/profile (if authenticated)

If you see DB errors for adding items, ensure migrations have been applied to make `item_id` nullable and restart your server.
