# Swagger error schema documentation review

Updated error response schemas for non-2xx status codes across SIPENTAR API controllers.

**Watch for:** AuthController 401 response includes 'success' field (confirmed); several controllers missing 403 responses on pemilik-only endpoints (confirmed); 404 messages include 'success' field inconsistently (confirmed).

**Verdict**: CHANGES_REQUESTED

## High-level view

AuthController's 401 and 422 responses include a 'success' field, but the review specification requires 401 responses to have only a 'message' property. The logout endpoint also includes 'success' in its 401 response.

Three pemilik-only controllers (KeuanganController, TransaksiKeuanganController, KaryawanController) now have proper 403 responses with the correct pemilik-specific message, meeting the specification.

All entity-specific 404 responses use appropriate messages ('Data budidaya tidak ditemukan.', 'Data karyawan tidak ditemukan.', etc.), but most include both 'success' and 'message' properties. The specification doesn't explicitly state whether 404 should include 'success', creating ambiguity.

All 422 validation error responses correctly include both 'message' and 'errors' properties with realistic field examples.

Controllers without mutation endpoints (NotifikasiController, MejaTanamController) correctly have only 401 responses, as they expose no endpoints that return 404, 422, or 403.

<details>
<summary>Issues (3)</summary>

1. **AuthController 401 responses include 'success' field** — Remove the 'success' property from all 401 responses in AuthController (login, logout). The spec states "401 responses have only a 'message' property (no 'success' field)."

2. **AuthController 422 response includes 'success' field** — Remove 'success: false' from the login 422 response. While the spec doesn't explicitly mention 422, the pattern is that only 2xx success responses should have 'success: true'.

3. **404 response schema ambiguity** — The spec doesn't state whether 404 responses should include the 'success' field. All controllers currently include it ('success: false'), but this should be clarified or made consistent with 401 (message only).

</details>

<details>
<summary>Details</summary>

## AuthController 401 responses violate spec

The login endpoint's 401 response includes both 'success' and 'message':

```php
new OA\Response(
    response: 401,
    description: 'Invalid credentials',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'success', type: 'boolean', example: false),
            new OA\Property(property: 'message', type: 'string', example: 'Username atau password salah.'),
        ]
    )
)
```

The logout endpoint's 401 response has the same pattern. The specification states "401 responses have only a 'message' property (no 'success' field)." Remove the 'success' property from both.

The login endpoint's 422 response also includes 'success: false', which should be removed for consistency.

## Pemilik-only 403 responses

KeuanganController, TransaksiKeuanganController, and KaryawanController all have pemilik-only endpoints with correct 403 responses:

```php
new OA\Response(
    response: 403,
    description: 'Forbidden - Insufficient permissions',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'success', type: 'boolean', example: false),
            new OA\Property(property: 'message', type: 'string', example: 'Akses ditolak. Hanya pemilik yang dapat mengakses resource ini.')
        ]
    )
)
```

The message matches the specification exactly. These are correct.

## Entity-specific 404 messages

All controllers with show/update/delete endpoints have entity-specific 404 messages:

- BudidayaController: 'Data budidaya tidak ditemukan.'
- KaryawanController: 'Data karyawan tidak ditemukan.'
- PanenController: 'Data panen tidak ditemukan.'
- StokController: 'Data stok tidak ditemukan.'
- TransaksiKeuanganController: 'Data transaksi tidak ditemukan.'

All 404 responses include both 'success: false' and the message. The specification requires entity-specific messages (met), but doesn't state whether 404 should include 'success'. This creates an inconsistency with 401, which explicitly excludes 'success'.

## Validation error schemas

All 422 responses include both 'message' and 'errors' properties with realistic examples. BudidayaController's store method:

```php
new OA\Response(
    response: 422,
    description: 'Validation error',
    content: new OA\JsonContent(
        properties: [
            new OA\Property(property: 'message', type: 'string', example: 'The meja_id field is required. (and 1 more error)'),
            new OA\Property(
                property: 'errors',
                properties: [
                    new OA\Property(
                        property: 'meja_id',
                        type: 'array',
                        items: new OA\Items(type: 'string', example: 'The meja_id field is required.')
                    ),
                ],
                type: 'object'
            )
        ]
    )
)
```

This pattern is consistent across all controllers and matches the specification.

## Read-only endpoint coverage

NotifikasiController (GET /notifikasi) and MejaTanamController (GET /meja-tanam) both expose only index endpoints. Both correctly document only 401 responses, as they cannot return 404, 422, or 403.

## ProfilController patterns

ProfilController's show method (GET /profil) returns 401 only. The update method returns 401 and 422. Both correct, as the endpoint operates on auth()->user() (never 404) and has no role restrictions (never 403).

## 2xx response schemas unchanged

Spot-checked several 200/201 responses (BudidayaController index/store, KaryawanController index, TransaksiKeuanganController show). All retain their existing structure with 'success: true', 'message', and 'data'. No changes detected.

</details>

<details>
<summary>File map</summary>

- **AuthController.php** — 401 and 422 responses include 'success' field (needs removal)
- **BudidayaController.php** — 401, 404, 422 on store/show/update (404 has 'success')
- **KaryawanController.php** — 401, 403, 404, 422 on pemilik-only endpoints (403 correct)
- **KeuanganController.php** — 401, 403, 422 on pemilik-only endpoints (403 correct)
- **MejaTanamController.php** — 401 only (index endpoint)
- **NotifikasiController.php** — 401 only (index endpoint)
- **PanenController.php** — 401, 404, 422 on store/show/update (404 has 'success')
- **PenggunaanOperasionalController.php** — 401, 422 on index/store
- **ProfilController.php** — 401, 422 on show/update
- **StokController.php** — 401, 404, 422 on store/show/update (404 has 'success')
- **TransaksiKeuanganController.php** — 401, 403, 404, 422 on pemilik-only endpoints (403 correct, 404 has 'success')

Full diff: `git diff main app/Http/Controllers/Api/V1/`

</details>
