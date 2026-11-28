# Implementation Plan: Fase 6 - Diagnosis Kesehatan Tanaman

## Context Summary

Based on codebase exploration:
- **Migration**: `diagnoses` table already exists (`2026_10_28_061640_create_diagnoses_table.php`) with correct structure
- **Model**: `Diagnosis.php` exists but has bugs (references `Users` and `Budidayas` instead of `User` and `Budidaya`)
- **Config**: `config/sipentar.php` already has `diagnosis_recommendations` and `cv_service_url` configured
- **ENV**: `.env.example` already has `CV_SERVICE_URL=http://localhost:5000`
- **Pattern**: Follow BudidayaController pattern - uses Form Request, API Resource, Service class, Swagger annotations, and ApiResponse trait
- **Testing**: Pest PHP with RefreshDatabase trait
- **Build command**: `php artisan test` or `composer test`
- **Verification**: Feature tests in `tests/Feature/Api/V1/DiagnosisTest.php`

## Implementation Steps

- [ ] 1. Fix Diagnosis model relationship bugs
      **What**: Correct the `user()` and `budidaya()` relationships in `app/Models/Diagnosis.php` - change `Users::class` to `User::class` and `Budidayas::class` to `Budidaya::class`
      **Files**: `app/Models/Diagnosis.php`
      **Verify**: Run `php artisan test` - existing tests should still pass without relationship errors

- [ ] 2. Create DiagnosisServiceInterface contract
      **What**: Create service interface at `app/Services/Contracts/DiagnosisServiceInterface.php` with single method `classify(string $imagePath): array` that returns `['hasil' => string, 'confidence' => float]`. This interface defines the contract for any diagnosis service implementation (stub or HTTP).
      **Files**: `app/Services/Contracts/DiagnosisServiceInterface.php` (new)
      **Verify**: Interface file exists and is syntactically valid - run `php artisan about` to confirm no autoload errors

- [ ] 3. Create DiagnosisStubService for immediate use
      **What**: Implement stub service at `app/Services/DiagnosisStubService.php` that implements `DiagnosisServiceInterface`. The `classify()` method returns fake results cycling through the four diagnosis types (`sehat`, `busuk_batang`, `cacar_daun`, `busuk_akar`) with random confidence between 75.00 and 99.99. Add a comment explaining this is temporary until the Python CV service is ready.
      **Files**: `app/Services/DiagnosisStubService.php` (new)
      **Verify**: Run `php artisan tinker` and test: `app(App\Services\Contracts\DiagnosisServiceInterface::class)->classify('test.jpg')` returns expected array structure

- [ ] 4. Create DiagnosisHttpService for future Python integration
      **What**: Implement HTTP service at `app/Services/DiagnosisHttpService.php` that implements `DiagnosisServiceInterface`. Use Laravel's `Http` facade to POST the image to `config('sipentar.cv_service_url') . '/api/diagnose'` with multipart form data. Handle timeouts (30s), connection errors, and invalid responses. If service unavailable, throw descriptive exception. Map Python response `{result, confidence}` to `['hasil' => result, 'confidence' => confidence]`. Add docblock explaining the expected Python API contract.
      **Files**: `app/Services/DiagnosisHttpService.php` (new)
      **Verify**: Code is syntactically valid and uses correct HTTP client pattern - run `php artisan about` to confirm no errors

- [ ] 5. Register DiagnosisStubService in AppServiceProvider
      **What**: In `app/Providers/AppServiceProvider.php` `register()` method, bind `DiagnosisServiceInterface::class` to `DiagnosisStubService::class` using `$this->app->bind()`. Add comment explaining that this should be switched to `DiagnosisHttpService` when Python service is deployed. The binding allows easy swapping between stub and real implementation without changing controller code.
      **Files**: `app/Providers/AppServiceProvider.php`
      **Verify**: Run `php artisan tinker` and confirm `app(App\Services\Contracts\DiagnosisServiceInterface::class)` resolves to `DiagnosisStubService` instance

- [ ] 6. Create DiagnosisStoreRequest form request
      **What**: Create `app/Http/Requests/Api/V1/DiagnosisStoreRequest.php` following BudidayaStoreRequest pattern. Rules: `image` (required, image, mimes:jpg,jpeg,png, max:5120 KB), `budidaya_id` (required, integer, exists:budidayas,id). Override `validated()` to auto-fill `user_id` from `auth()->id()`. Include Indonesian validation messages.
      **Files**: `app/Http/Requests/Api/V1/DiagnosisStoreRequest.php` (new)
      **Verify**: Run `php artisan test` - validation tests in DiagnosisTest should pass

- [ ] 7. Create DiagnosisResource API resource
      **What**: Create `app/Http/Resources/Api/V1/DiagnosisResource.php` following BudidayaResource pattern. Return: `id`, `user_id`, `budidaya_id`, `image_path`, `hasil`, `confidence` (formatted to 2 decimals), `rekomendasi`, `tanggal_diagnosis` (ISO format), `disclaimer` (not from model - hardcoded string "Hasil ini hanya informasi pendukung, bukan pengganti pemeriksaan langsung."), `user` (UserResource whenLoaded), `budidaya` (BudidayaResource whenLoaded), `created_at`, `updated_at`.
      **Files**: `app/Http/Resources/Api/V1/DiagnosisResource.php` (new)
      **Verify**: Run `php artisan test` - resource transformation tests should pass

- [ ] 8. Create DiagnosisController with three endpoints
      **What**: Create `app/Http/Controllers/Api/V1/DiagnosisController.php` following BudidayaController pattern. Use ApiResponse trait and constructor-inject DiagnosisServiceInterface. 
      
      **POST /api/v1/diagnosis**: Accept DiagnosisStoreRequest (multipart), store uploaded image to `storage/app/public/diagnosis` with random filename using `Storage::disk('public')->put('diagnosis', $request->file('image'))`, call `$service->classify($storedPath)`, get recommendation from `config('sipentar.diagnosis_recommendations')[$hasil]`, create Diagnosis record with all fields including `tanggal_diagnosis` = now(), load relationships, return DiagnosisResource with 201. Apply `throttle:10,1` middleware to prevent upload abuse.
      
      **GET /api/v1/diagnosis**: Paginated list (default 15 per page) with eager loading of user and budidaya. Support filters: `budidaya_id`, `hasil` (enum validation), `from`/`to` dates on `tanggal_diagnosis`. Order by `tanggal_diagnosis` desc. Return DiagnosisResource collection.
      
      **GET /api/v1/diagnosis/{id}**: Single record with eager loading, return DiagnosisResource.
      
      Add full Swagger/OpenAPI annotations following BudidayaController pattern - include all parameters, request bodies (multipart for POST), response schemas with examples, 200/201/401/404/422 responses.
      **Files**: `app/Http/Controllers/Api/V1/DiagnosisController.php` (new)
      **Verify**: Run `php artisan test` - all DiagnosisTest endpoint tests should pass

- [ ] 9. Register diagnosis routes in api.php
      **What**: Add three diagnosis routes in `routes/api.php` within the `auth:sanctum` middleware group (accessible to both pemilik and pegawai per PRD table 4). Place after notifikasi routes, before profil routes. POST route should include `throttle:10,1` middleware. Use pattern: `Route::post('/diagnosis', [DiagnosisController::class, 'store'])->middleware('throttle:10,1');` and similar for GET routes.
      **Files**: `routes/api.php`
      **Verify**: Run `php artisan route:list --path=diagnosis` - three diagnosis routes should appear

- [ ] 10. Create comprehensive feature tests
      **What**: Create `tests/Feature/Api/V1/DiagnosisTest.php` following BudidayaTest pattern. Use RefreshDatabase, create pemilik and pegawai users in beforeEach. Test: (1) both roles can access list and create diagnosis, (2) image upload validation (required, type, size), (3) budidaya_id validation (required, exists), (4) successful diagnosis creation with stub service returns correct structure including disclaimer, (5) confidence is decimal between 0-100, (6) hasil is one of four valid values, (7) rekomendasi matches config, (8) filters work (budidaya_id, hasil, from/to), (9) pagination works, (10) show endpoint returns single record. Use `UploadedFile::fake()->image()` for file testing.
      **Files**: `tests/Feature/Api/V1/DiagnosisTest.php` (new)
      **Verify**: Run `php artisan test --filter=DiagnosisTest` - all tests should pass green

- [ ] 11. Update .env.example if needed
      **What**: Verify `.env.example` contains `CV_SERVICE_URL=http://localhost:5000`. It already does per exploration, but double-check and ensure it's in the SIPENTAR Configuration section with a comment explaining it's for the Python CV service.
      **Files**: `.env.example`
      **Verify**: Grep for `CV_SERVICE_URL` in `.env.example` - should exist with correct default

- [ ] 12. Create integration documentation
      **What**: Create `docs/DIAGNOSIS_INTEGRATION.md` documenting: (1) Current state: stub service active, returns fake results for testing, (2) Python service contract: POST /api/diagnose endpoint expecting multipart `image` file, returning JSON `{result: string (sehat|busuk_batang|cacar_daun|busuk_akar), confidence: float (0-100)}`, (3) Switching to production: change AppServiceProvider binding from DiagnosisStubService to DiagnosisHttpService, set CV_SERVICE_URL in .env to Python service URL, restart Laravel (php artisan config:clear), (4) Error handling: HTTP service throws exceptions on timeout/connection errors - these surface as 500 errors (consider adding try-catch in controller for better UX), (5) Testing: how to test with real Python service vs stub.
      **Files**: `docs/DIAGNOSIS_INTEGRATION.md` (new, create docs directory if needed)
      **Verify**: Documentation file exists and is readable

- [ ] 13. Generate Swagger documentation
      **What**: Run `php artisan l5-swagger:generate` to regenerate OpenAPI spec with new diagnosis endpoints. Verify the generated Swagger UI includes diagnosis endpoints under a "Diagnosis" tag with proper schemas.
      **Files**: `storage/api-docs/api-docs.json` (auto-generated)
      **Verify**: Visit `/api/documentation` in browser - diagnosis endpoints appear with correct request/response schemas

- [ ] 14. Final integration test
      **What**: Run full test suite with `php artisan test` to ensure diagnosis implementation doesn't break existing features. Test actual API flow: login as pemilik, create budidaya, POST diagnosis with image, verify response has all required fields and disclaimer, GET list to see the diagnosis, GET single diagnosis by ID.
      **Files**: N/A (testing only)
      **Verify**: All tests pass, manual API test with Postman/curl succeeds, image is stored in `storage/app/public/diagnosis`, database record created with correct data structure

## Notes for Implementation

**Decision**: Use stub service initially rather than failing on missing Python service. This allows frontend development to proceed in parallel while Python team completes CV model. The interface pattern makes swapping trivial - just one line change in AppServiceProvider.

**Decision**: Store images in `storage/app/public/diagnosis` rather than root public directory. This follows Laravel conventions and allows proper access control if needed later. Images are publicly accessible via `/storage/diagnosis/filename.jpg` after `php artisan storage:link`.

**Decision**: Use `throttle:10,1` on POST to prevent abuse - 10 uploads per minute per user is reasonable for real usage but prevents spam. Adjust if needed based on actual usage patterns.

**Decision**: Calculate `tanggal_diagnosis` on server (now()) rather than accepting from client. This prevents timestamp manipulation and ensures timezone consistency (Asia/Jakarta per PRD).

**Decision**: No DELETE endpoint for diagnosis per PRD patterns - most modules don't have delete except where explicitly mentioned. Diagnosis is audit data that should be retained.

**Known Issue**: Diagnosis model already has wrong class references - this will cause errors if any code tries to use those relationships. Fix in step 1 is critical before proceeding.

**Integration Guidance**: When Python service is ready, the team needs to: (1) Ensure Python endpoint matches documented contract, (2) Update AppServiceProvider binding, (3) Set CV_SERVICE_URL in production .env, (4) Test with real images, (5) Consider adding controller try-catch for better error messages when service is down.

## File Summary

**Modified (2)**:
- `app/Models/Diagnosis.php` - fix relationship class names
- `app/Providers/AppServiceProvider.php` - register service binding
- `routes/api.php` - add diagnosis routes
- `.env.example` - verify CV_SERVICE_URL exists

**Created (8)**:
- `app/Services/Contracts/DiagnosisServiceInterface.php` - service interface
- `app/Services/DiagnosisStubService.php` - stub implementation
- `app/Services/DiagnosisHttpService.php` - HTTP implementation for future
- `app/Http/Requests/Api/V1/DiagnosisStoreRequest.php` - validation
- `app/Http/Resources/Api/V1/DiagnosisResource.php` - response formatting
- `app/Http/Controllers/Api/V1/DiagnosisController.php` - API endpoints
- `tests/Feature/Api/V1/DiagnosisTest.php` - comprehensive tests
- `docs/DIAGNOSIS_INTEGRATION.md` - integration documentation

**Existing (no changes needed)**:
- `database/migrations/2026_10_28_061640_create_diagnoses_table.php` - already correct
- `config/sipentar.php` - already has recommendations and cv_service_url
- `database/factories/DiagnosisFactory.php` - already exists for testing

**Total**: 3 modifications + 8 new files = 11 file operations
