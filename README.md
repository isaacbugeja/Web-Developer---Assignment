## Technologies

- PHP — REST API, validation and authentication
- MariaDB — relational database
- PDO — database connectivity and prepared SQL statements
- Nginx — web server
- Docker and Docker Compose — local development environment
- HTML, CSS and JavaScript — customer-facing frontend
- Postman — API testing

## Setup

### Prerequisites

- Git
- Docker Desktop (or Docker Engine with Docker Compose)
- Postman, for testing the API

### Running locally

1. Clone this project's repository or download its source code.
2. Open a terminal in the project directory containing `docker-compose.yml` (currently `sc-bed-finalproject-isaac`).
3. Start Docker and run:

   ```bash
   docker compose up -d
   ```

4. Check that the services are running:

   ```bash
   docker compose ps
   ```

5. Verify that the `kahuna` database contains the `users`, `products`, `registrations` and `tokens` tables, and that the 10 supplied product records have been inserted. The database creation and seed SQL are kept in the `support/` directory. When using an existing database volume, apply any missing schema changes manually rather than recreating the database or deleting its volume.

   ```sql
   SHOW TABLES FROM kahuna;
   SELECT COUNT(*) FROM kahuna.products;
   SHOW INDEX FROM kahuna.tokens;
   ```

   The initial product count should be 10. The `tokens.user_id` column must have a unique constraint to enforce a single active session per user.

### Accessing the application

- API base URL: `http://localhost:8000/kahuna/api`
- Customer frontend: `http://localhost:8000/client/kahuna-client.html`

By default, the customer frontend is the main url. Accessing the API base URL will redirect to the client page. This can be fixed by altering `\sc-bed-finalproject-isaac\index.php` and uncommenting the currently commented out line.

To stop the development services:

```bash
docker compose down
```

## Project structure

The API follows an MVC-inspired structure. The router delegates requests to controllers, and models handle database operations. The frontend is separate from the PHP backend.

```text
sc-bed-finalproject-isaac/
├── api/
│   ├── index.php
│   └── com/icemalta/kahuna/
│       ├── api/
│       │   └── Kahuna.php
│       ├── controller/
│       │   ├── UserRegistration.php
│       │   ├── UserAuthentication.php
│       │   └── ProductRegistration.php
│       ├── model/
│       │   ├── Users.php
│       │   ├── Token.php
│       │   ├── Products.php
│       │   └── Registration.php
│       └── util/
│           ├── ApiUtil.php
│           └── Database.php
├── client/
│   ├── kahuna-client.html
│   ├── script.js
│   └── styles.css
├── support/
│   ├── db.sql
│   ├── schema.sql
│   └── nginx.conf
├── docker-compose.yml
├── index.php
└── README.md
```

| Component       | Purpose                                                                                                   |
| --------------- | --------------------------------------------------------------------------------------------------------- |
| `api/index.php` | Entry point for API requests.                                                                             |
| `Kahuna.php`    | Extracts request data and routes requests to the appropriate controller.                                  |
| Controllers     | Validate requests, enforce business rules and return JSON responses.                                      |
| Models          | Retrieve and update database records using prepared statements.                                           |
| `Database.php`  | Provides the shared PDO database connection.                                                              |
| `client/`       | Provides account forms and the customer dashboard, communicating with the API using JavaScript `fetch()`. |

## Database design

The MariaDB database is named `kahuna` and consists of four tables.

| Table           | Purpose                                                                                                                                             |
| --------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`         | Stores account details, hashed passwords and client/admin roles. Email addresses are unique.                                                        |
| `products`      | Stores available appliances, identified by unique serial numbers, with their warranty durations.                                                    |
| `registrations` | Links a purchased product to a user and records its purchase and registration dates. Serial numbers are unique, preventing duplicate registrations. |
| `tokens`        | Stores authentication token hashes and expiration dates. The user ID is unique to enforce one token per account.                                    |

### Relationships

- One user can have zero or many product registrations.
- One product can have zero or one registration.
- One user can have zero or one token record.

## API reference

Base URL: `http://localhost:8000/kahuna/api`

The current API accepts POST request bodies as `application/x-www-form-urlencoded` and returns JSON. Protected endpoints require the original login token in the `X-API-KEY` request header.

| Method | Endpoint                              | Access        | Status                                               |
| ------ | ------------------------------------- | ------------- | ---------------------------------------------------- |
| POST   | `/UserRegistration`                   | Public        | Implemented; client registration tested              |
| POST   | `/UserAuthentication/login`           | Public        | Implemented                                          |
| POST   | `/UserAuthentication/logout`          | Authenticated | Implemented                                          |
| POST   | `/ProductRegistration`                | Authenticated | Implemented                                          |
| GET    | `/ProductRegistration`                | Authenticated | Implemented                                          |
| GET    | `/ProductRegistration/{serialNumber}` | Authenticated | Pending: individual details and remaining warranty   |
| POST   | `/ProductRegistration/add`            | Admin only    | Pending: product creation and permission enforcement |

### Create account

`POST /UserRegistration`

Body (form-encoded):

| Key      | Example value        |
| -------- | -------------------- |
| name     | Test Customer        |
| email    | customer@example.com |
| password | ExamplePassword123!  |
| role     | client               |

Expected success: `201 Created`. Email addresses must be unique. Available roles are `client` and `admin`.

### Login

`POST /UserAuthentication/login`

Body (form-encoded):

| Key      | Example value        |
| -------- | -------------------- |
| email    | customer@example.com |
| password | ExamplePassword123!  |

Expected success: `200 OK`.

Example response (illustrative token only):

```json
{
  "data": {
    "message": "Login successful.",
    "token": "GENERATED_AUTHENTICATION_TOKEN",
    "expiresIn": 3600,
    "user": {
      "id": 1,
      "name": "Test Customer",
      "email": "customer@example.com",
      "role": "client"
    }
  }
}
```

### Register product

`POST /ProductRegistration`

Header: `X-API-KEY: {{token}}`

Body (form-encoded):

| Key          | Example value |
| ------------ | ------------- |
| serialNumber | KHWM8199911   |
| purchaseDate | 2026-01-15    |

Expected success: `201 Created`. The product must exist, must not already be registered, and the purchase date must be valid and not in the future.

### View registered products

`GET /ProductRegistration`

Header: `X-API-KEY: {{token}}`

Expected success: `200 OK`. Returns only the authenticated user's registered products. If there are no registrations, the response contains an empty product array:

```json
{
  "data": {
    "products": []
  }
}
```

### Logout

`POST /UserAuthentication/logout`

Header: `X-API-KEY: {{token}}`

No request body is required. Expected success: `200 OK`. The server deletes the matching active token, invalidating that session.

### HTTP response codes

| Code | Description                                                             |
| ---- | ----------------------------------------------------------------------- |
| 200  | Successful login, logout or retrieval                                   |
| 201  | Account or product registration created                                 |
| 400  | Missing or invalid input                                                |
| 401  | Invalid credentials or missing, invalid or expired authentication token |
| 404  | Unknown endpoint or product not found                                   |
| 405  | HTTP method not supported                                               |
| 409  | Duplicate email or product registration                                 |
| 500  | Internal server or database error                                       |

`403 Forbidden` is also intended for administrator-only functionality when an authenticated client lacks permission.

## Authentication and security

- Passwords are hashed with PHP's `password_hash()` and verified using `password_verify()`.
- The API generates a cryptographically random token on successful login. Only its SHA-256 hash is stored in the database.
- Tokens expire after one hour. Repeated login replaces the previous token for the same account while deleting any existing tokens for the same user.
- Protected requests identify the user from the token rather than trusting a user ID supplied by the frontend.
- Logout removes the active token from the database. Expired tokens are rejected even if their database records have not yet been cleaned up.
- Input validation is performed on the server, independently of frontend validation.

**Development limitation:** The admin registration-code check has been temporarily disabled for the assignment's local testing. This permits public registration of admin accounts. Restore protected admin provisioning before deploying the application publicly. Production deployment also requires HTTPS, appropriate database credentials, secret management and login rate limiting. Do not commit credentials, private environment values or live tokens.

## Testing with Postman

Create a Postman environment with these variables:

| Variable       | Value                                             |
| -------------- | ------------------------------------------------- |
| `baseUrl`      | `http://localhost:8000/kahuna/api`                |
| `token`        | Initially empty; populated after login            |
| `serialNumber` | `KHWM8199911` (or another available test product) |

Use a new test account email and an unregistered appliance for successful creation tests.

To automatically capture the latest authentication token, add this script to the login request's post-response script:

```javascript
if (pm.response.code === 200) {
  const response = pm.response.json();
  pm.environment.set("token", response.data.token);
}
```

Set the `X-API-KEY` header to `{{token}}` on all protected requests. Logging in again through the frontend or Postman invalidates the previously issued token for that user.

### Suggested test cases

| Test                                              | Expected result                  |
| ------------------------------------------------- | -------------------------------- |
| Create a valid client account                     | 201                              |
| Register the same email twice                     | 409                              |
| Login using correct credentials                   | 200 and a token                  |
| Login using incorrect credentials                 | 401                              |
| Login again with the same account                 | New token replaces the old token |
| Register an available product                     | 201                              |
| Register the same serial number again             | 409                              |
| Register an unknown serial number                 | 404                              |
| Supply an invalid or future purchase date         | 400                              |
| Retrieve products with a valid token              | 200, only the user's products    |
| Access a protected endpoint without a valid token | 401                              |
| Log out with a valid token                        | 200, token invalidated           |

The full automated Postman test suite and its collection/environment exports are still to be completed.

## Development status

- [x] Database schema and initial product data
- [x] REST API routing and controller/model separation
- [x] User registration and duplicate email prevention
- [x] Login, password verification and token generation
- [x] Single active session per user
- [x] Logout and token invalidation
- [x] View registered products
- [x] Product registration
- [x] Basic customer-facing frontend
- [ ] Final verification of admin account creation and permissions
- [ ] View individual product and calculate remaining warranty
- [ ] Admin-only product creation
- [ ] Complete frontend integration
- [ ] Automated Postman tests and export
- [ ] Final ERD export and documentation review

## Acknowledgements

This project uses the ICE Malta final project starter environment and was developed for the MySuccess Website Developer assignment.
