# Product Management REST API

A Laravel 13 REST API for managing products. It provides CRUD operations, PostgreSQL persistence through Eloquent ORM, request validation, pagination, and resource-style routing.

## Technologies

- PHP 8.3+
- Laravel 13
- PostgreSQL
- Eloquent ORM
- PHPUnit 12

## Requirements and installation

Requirements: PHP 8.3+, Composer, Git, PostgreSQL, and the PHP `pdo_pgsql` extension.

```bash
git clone <repository-url>
cd ogbon-products-api
composer install
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.

Create the PostgreSQL database before migrating, then configure `.env`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
DB_SSLMODE=prefer
```

The values above are placeholders. Never commit `.env` or real credentials. Clear cached configuration after changing the file:

```bash
php artisan config:clear
php artisan migrate
php artisan serve
```

The development server is available at `http://127.0.0.1:8000` by default.

## Database structure

The schema is defined in `database/migrations/2026_12_28_000000_create_products_table.php`.

| Field | Type | Purpose and constraints |
| --- | --- | --- |
| `id` | bigint | Auto-incrementing primary key. |
| `name` | varchar | Required product name; request validation allows up to 255 characters. |
| `description` | text | Optional product description. |
| `price` | integer | Required positive price; the model casts it to an integer. |
| `sku` | varchar | Required unique stock keeping unit. |
| `status` | varchar | Defaults to `active`; allowed values are `active` and `inactive`. |
| `created_at` | timestamp | Laravel creation timestamp. |
| `updated_at` | timestamp | Laravel update timestamp. |

PostgreSQL check constraints enforce `price > 0` and restrict `status` to `active` or `inactive`. `sku` is also unique at the database level.

## API documentation

All endpoints use the `/api` prefix. Send JSON bodies with `Content-Type: application/json` and use `Accept: application/json` when JSON validation errors are required.

### Request fields

| Field | Create | Update | Rules |
| --- | --- | --- | --- |
| `name` | Required | Optional when supplied | String, max 255 characters. |
| `description` | Optional | Optional when supplied | Nullable string. |
| `price` | Required | Optional when supplied | Integer greater than zero. |
| `sku` | Required | Optional when supplied | String and unique; the current SKU is allowed during update. |
| `status` | Required | Optional when supplied | `active` or `inactive`. |

### `GET /api/products`

Lists products, 10 per page. Successful response (`200 OK`):

```json
{
  "success": true,
  "message": "Products retrieved successfully.",
  "data": [{ "id": 1, "name": "Example Product", "description": "An example product.", "price": 2500, "sku": "EXAMPLE-001", "status": "active", "created_at": "2026-12-28T12:00:00.000000Z", "updated_at": "2026-12-28T12:00:00.000000Z" }],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 10, "total": 1 }
}
```

### `POST /api/products`

Creates a product. `name`, `price`, `sku`, and `status` are required; `description` is optional.

```json
{
  "name": "Example Product",
  "description": "An example product.",
  "price": 2500,
  "sku": "EXAMPLE-001",
  "status": "active"
}
```

Success returns `201 Created` with `success: true`, message `Product created successfully.`, and the created product in `data`. The product object has the same fields shown in the list response.

### `GET /api/products/{product}`

Retrieves one product through implicit route model binding. Success returns `200 OK` with `success: true`, message `Product retrieved successfully.`, and the product in `data`. A missing product returns `404 Not Found`.

### `PUT /api/products/{product}`

Updates the supplied fields using the same selective rules as `PATCH`; omitted fields remain unchanged. Example request:

```json
{
  "name": "Updated Product",
  "description": "Updated description.",
  "price": 3000,
  "sku": "EXAMPLE-001",
  "status": "inactive"
}
```

Success returns `200 OK` with `success: true`, message `Product updated successfully.`, and the refreshed product in `data`. Missing products return `404 Not Found`; invalid input returns `422 Unprocessable Entity`.

### `PATCH /api/products/{product}`

Partially updates a product. Only included fields are validated and changed.

```json
{ "price": 2750, "status": "active" }
```

The successful response has the same `200 OK` structure and message as `PUT`.

### `DELETE /api/products/{product}`

Deletes a product. Success returns `200 OK`:

```json
{
  "success": true,
  "message": "Product deleted successfully.",
  "data": null
}
```

A missing product returns `404 Not Found`.

## Validation and error responses

Laravel Form Requests validate create and update requests. A JSON validation failure normally returns `422 Unprocessable Entity` using Laravel's standard structure:

```json
{
  "message": "The price field must be an integer.",
  "errors": { "price": ["The price field must be an integer."] }
}
```

For example, `price: 0` fails `gt:0`, an existing `sku` fails the create unique rule, and a status other than `active` or `inactive` fails validation.

## Pagination

The controller calls `Product::query()->paginate(10)`, so listing uses a fixed page size of 10. Request another page with `GET /api/products?page=2`. Products are in `data`; `meta` contains `current_page`, `last_page`, `per_page`, and `total`.

## Testing

Run the configured PHPUnit suite with:

```bash
php artisan test
composer test
```

`phpunit.xml` configures an isolated in-memory SQLite test database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), not the PostgreSQL development database. To use a separate test database, update the test environment first and never use production credentials.

The checked-in `tests` directory currently contains Laravel's default example feature test and unit test. No product-specific API feature tests were found in the inspected repository; verify that they are committed if required by the assessment.

## Project structure

- `app/Models/Product.php` — Product model, fillable fields, integer price cast, and price accessor/mutator.
- `app/Http/Controllers/Api/ProductController.php` — List, create, retrieve, update, and delete actions.
- `app/Http/Requests/StoreProductRequest.php` — Create validation rules.
- `app/Http/Requests/UpdateProductRequest.php` — Partial-update rules and current-product SKU uniqueness handling.
- `database/migrations/2026_12_28_000000_create_products_table.php` — Products schema, unique SKU, and PostgreSQL checks.
- `routes/api.php` — `Route::apiResource('products', ProductController::class)` registration.
- `tests/` — PHPUnit test suites (`Feature/ExampleTest.php`, `Unit/ExampleTest.php`, and `TestCase.php`).

## Implementation notes

- **Eloquent ORM:** `Product` extends Eloquent `Model`; the controller uses `create`, `update`, `fresh`, `delete`, and `paginate`.
- **Form Request validation:** Request classes centralize authorization and rules; writes use only `$request->validated()` data.
- **Implicit route model binding:** `Product $product` resolves `/api/products/{product}` to a model or produces not found.
- **Accessors and mutators:** The `price()` `Attribute` converts values to integers when reading and writing; the model also declares an integer cast.
- **RESTful conventions:** `Route::apiResource` maps standard HTTP verbs to controller actions; responses use `success`, `message`, `data`, and list `meta` envelopes.

## Manual verification before submission

1. Replace `<repository-url>` with the real clone URL if available.
2. Confirm PostgreSQL, the database, credentials, and `pdo_pgsql` are available.
3. Run migrations and exercise every endpoint with valid and invalid payloads.
4. Verify timestamp formatting and Laravel validation/not-found payloads in the target environment.
5. Confirm product-specific API feature tests are committed; the inspected test directory currently contains only default examples.
6. Run `php artisan test` and record the result.

