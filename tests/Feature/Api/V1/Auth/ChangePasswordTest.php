<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create([
        'username' => 'testuser',
        'password' => 'oldpassword123',
        'role' => UserRole::PEGAWAI,
    ]);
});

test('user can change password with valid credentials', function () {
    $response = $this->actingAs($this->user)
        ->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'newpassword123',
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);

    // Verify password was actually changed
    $this->user->refresh();
    expect(Hash::check('newpassword123', $this->user->password))->toBeTrue();
    expect(Hash::check('oldpassword123', $this->user->password))->toBeFalse();
});

test('change password requires authentication', function () {
    $response = $this->putJson('/api/v1/auth/change-password', [
        'current_password' => 'oldpassword123',
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ]);

    $response->assertStatus(401);
});

test('change password fails with incorrect current password', function () {
    $response = $this->actingAs($this->user)
        ->putJson('/api/v1/auth/change-password', [
            'current_password' => 'wrongpassword',
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'newpassword123',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['current_password']);

    // Verify password was NOT changed
    $this->user->refresh();
    expect(Hash::check('oldpassword123', $this->user->password))->toBeTrue();
});

test('new password must be confirmed', function () {
    $response = $this->actingAs($this->user)
        ->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'differentpassword',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['new_password']);
});

test('new password must be at least 8 characters', function () {
    $response = $this->actingAs($this->user)
        ->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'short',
            'new_password_confirmation' => 'short',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['new_password']);
});

test('new password must be different from current password', function () {
    $response = $this->actingAs($this->user)
        ->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword123',
            'new_password' => 'oldpassword123',
            'new_password_confirmation' => 'oldpassword123',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['new_password']);
});

test('all fields are required', function () {
    $response = $this->actingAs($this->user)
        ->putJson('/api/v1/auth/change-password', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['current_password', 'new_password']);
});

test('pemilik can also change password', function () {
    $pemilik = User::factory()->create([
        'username' => 'pemilik',
        'password' => 'oldpass123',
        'role' => UserRole::PEMILIK,
    ]);

    $response = $this->actingAs($pemilik)
        ->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpass123',
            'new_password' => 'newpass123',
            'new_password_confirmation' => 'newpass123',
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);

    $pemilik->refresh();
    expect(Hash::check('newpass123', $pemilik->password))->toBeTrue();
});
