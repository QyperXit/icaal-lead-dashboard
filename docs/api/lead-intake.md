# Lead intake API

Websites and forms send new enquiries to `POST /api/leads`. Each one arrives as a New, unallocated lead, ready for a manager to allocate.

## Authentication

Every website or form is a **lead source** with its own API key. Send the key in the `X-Api-Key` header. The key also decides the lead's source name, so a caller can't claim to be another source.

- Create a source and key: `php artisan intake:create-source main-website`. The key is printed once. Only a SHA-256 hash is stored.
- The seed data includes a local demo source, `demo-website`, with the key `demo-intake-key-local-only`. Like the seeded `password` logins, it is for local testing only.
- Each IP address can make 30 requests a minute. The limit applies before the key check, so guessing keys is limited too.

## Request

```
POST /api/leads
X-Api-Key: <key>
Content-Type: application/json
Accept: application/json
```

| Field               | Rules                                                                                     |
| ------------------- | ----------------------------------------------------------------------------------------- |
| `customer.name`     | required, up to 255 characters                                                            |
| `customer.email`    | required, valid email. A known email reuses that customer and keeps their stored details. |
| `customer.phone`    | required, digits, spaces, `+`, `( )` and `-`                                              |
| `customer.address`  | required                                                                                  |
| `customer.postcode` | required, UK postcode. It is stored as `SO14 3JX`.                                        |
| `product`           | required, the product or service enquired about                                           |
| `notes`             | optional, up to 5000 characters                                                           |

The server sets everything else. Status is New, there is no installer, the source comes from the key, and the received date is the server time. Any other fields in the body are ignored.

## Responses

| Status | When                           | Body                                                                                                                                |
| ------ | ------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------- |
| 201    | Lead created                   | `{"data": {"id": 18, "status": "new", "received_at": "2026-12-01T11:40:00+00:00"}}`                                                 |
| 401    | Missing or wrong key           | `{"message": "Missing or invalid API key. Send it in the X-Api-Key header."}`                                                       |
| 422    | Invalid fields                 | `{"message": "...", "errors": {"customer.postcode": ["The customer postcode must be a valid UK postcode, for example SO14 3JX."]}}` |
| 429    | More than 30 requests a minute | `{"message": "Too Many Attempts."}`                                                                                                 |

The 201 response doesn't echo the customer's details back.

## Example (curl)

With the app running locally (`composer run dev`) and the database seeded:

```bash
curl -i -X POST http://localhost:8001/api/leads \
  -H "X-Api-Key: demo-intake-key-local-only" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "customer": {
      "name": "Jo Bloggs",
      "email": "jo.bloggs@example.com",
      "phone": "07700 900123",
      "address": "5 Elm Road, Bath",
      "postcode": "BA1 1AA"
    },
    "product": "Windows",
    "notes": "Six windows, would like a quote."
  }'
```

The new lead then appears in the management portal under Leads, with the source "demo-website".

## Postman

Import `docs/api/lead-intake.postman_collection.json`. It holds a valid request, an invalid one and one without a key. The `baseUrl` and `apiKey` variables default to the local values above.
