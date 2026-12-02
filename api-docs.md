# License Validation API

Use this endpoint from the customer’s application to validate a license key issued in the admin panel.

## Endpoint

```text
POST https://<license-server-host>/api/licenses/validate
```

Replace `<license-server-host>` with the host running this license-billing application. The endpoint does not require a separate API token; the license key is sent in the request body. Use HTTPS in production and keep the key secret.

## Request

Send a JSON body with the license key and a persistent installation ID. Include these headers:

```http
Content-Type: application/json
Accept: application/json
```

### Body fields

| Field | Type | Required | Description |
| --- | --- | --- | --- |
| `license_key` | string | Yes | The license key copied from the customer panel; maximum 128 characters. |
| `installation_id` | UUID | Yes | A unique ID generated and stored by the licensed application for this installation. Reuse it for every validation from this installation; do not copy it to another installation. |

### Example with cURL

```bash
curl -X POST 'https://<license-server-host>/api/licenses/validate' \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d '{"license_key":"LIC-your-license-key","installation_id":"f94c0c90-633e-4e16-a3a6-c0b8d2e9710b"}'
```

### Example from another Laravel application

```php
use Illuminate\Support\Facades\Http;

$response = Http::acceptJson()
    ->post('https://<license-server-host>/api/licenses/validate', [
        'license_key' => config('services.license.key'),
        'installation_id' => config('services.license.installation_id'),
    ]);

if ($response->successful() && $response->json('valid') === true) {
    $license = $response->json('license');
    // The license is valid; use the returned details as needed.
} else {
    // Treat the license as invalid or handle the request error.
}
```

Generate a UUID once for each installation of the client application and persist it locally; send the same value on every validation. Do not copy this ID when cloning or installing the application on another computer. Store the license key securely in the client application’s configuration or secret store, not in source control or publicly accessible code.

## Successful response

An accepted key returns HTTP `200 OK`. On its first successful validation, the license is bound to the supplied `installation_id` and activated: `starts_at` is set to the current time and `expires_at` is calculated from the validity selected by the administrator. Later validations from that same installation do not change these dates, but update `last_validated_at`. A different installation ID is rejected with `401 Unauthorized`.

```json
{
  "valid": true,
  "license": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "customer": {
      "id": "6ba7b810-9dad-11d1-80b4-00c04fd430c8",
      "name": "Example Customer"
    },
    "validity": "thirty_days",
    "validity_label": "30 days",
    "status": "active",
    "starts_at": "2026-11-29T14:41:00+00:00",
    "expires_at": "2026-12-29T14:41:00+00:00",
    "last_validated_at": "2026-11-29T14:41:00+00:00"
  }
}
```

The `license.id` and `customer.id` fields are UUID strings.

Date/time fields use ISO 8601 with a timezone offset. The example timestamps are illustrative; actual values reflect the license server’s clock and timezone.

Possible `validity` values are:

| Value | Duration |
| --- | --- |
| `one_day` | 1 day |
| `three_days` | 3 days |
| `seven_days` | 7 days |
| `fifteen_days` | 15 days |
| `thirty_days` | 30 days |
| `half_yearly` | 6 months |
| `one_year` | 1 year |

## Error responses

### Invalid, unknown, expired, or revoked key — `401 Unauthorized`

The API uses the same response for these cases:

```json
{
  "valid": false,
  "message": "License key is invalid or inactive."
}
```

### Missing or invalid request field — `422 Unprocessable Content`

For example, omitting `installation_id` returns a JSON validation error:

```json
{
  "message": "The installation id field is required.",
  "errors": {
    "installation_id": [
      "The installation id field is required."
    ]
  }
}
```

`license_key` must be a string and cannot exceed 128 characters. `installation_id` must be a valid UUID.

### Rate limit exceeded — `429 Too Many Requests`

The endpoint allows up to 60 requests per minute. If the limit is exceeded, wait before retrying.