<?php

namespace Tests\Feature;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_can_register_as_farmer_and_complete_farmer_profile(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Pak Joko Tani',
            'email' => 'joko@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'farmer',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $this->assertAuthenticated();

        $user = User::where('email', 'joko@example.com')->firstOrFail();
        $this->assertEquals('farmer', $user->role);
        $this->assertFalse($user->hasCompleteProfile());

        // Lengkapi profil petani
        $this->post(route('profile.farmer.update'), [
            'farm_name' => 'Kebun Segar Jaya',
            'address' => 'Jl. Raya Garut No. 88',
            'village' => 'Samarang',
            'district' => 'Samarang',
            'city' => 'Garut',
            'province' => 'Jawa Barat',
            'phone' => '081299988877',
            'latitude' => -7.2162,
            'longitude' => 107.8321,
        ])->assertRedirect(route('profile.edit'));

        $this->assertTrue($user->fresh()->hasCompleteProfile());
        $this->assertDatabaseHas('farmer_profiles', [
            'user_id' => $user->id,
            'farm_name' => 'Kebun Segar Jaya',
            'city' => 'Garut',
        ]);
    }

    public function test_guest_can_register_as_buyer_and_complete_buyer_profile(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Warung Sehat',
            'email' => 'warung@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'buyer',
        ])->assertRedirect(route('profile.edit'));

        $user = User::where('email', 'warung@example.com')->firstOrFail();
        $this->assertEquals('buyer', $user->role);

        $this->post(route('profile.buyer.update'), [
            'business_name' => 'CV Warung Sehat Nusantara',
            'business_type' => 'Kuliner',
            'address' => 'Jl. Asia Afrika No. 12, Bandung',
            'phone' => '089811122233',
        ])->assertRedirect(route('profile.edit'));

        $this->assertTrue($user->fresh()->hasCompleteProfile());
        $this->assertDatabaseHas('buyer_profiles', [
            'user_id' => $user->id,
            'business_name' => 'CV Warung Sehat Nusantara',
        ]);
    }

    public function test_register_rejects_admin_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Fake Admin',
            'email' => 'fakeadmin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertNull(User::where('email', 'fakeadmin@example.com')->first());
    }

    public function test_user_can_login_update_account_password_and_logout(): void
    {
        $user = User::where('email', 'petani@farmbridge.com')->firstOrFail();

        $this->post(route('login.attempt'), [
            'email' => 'petani@farmbridge.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => 'petani@farmbridge.com',
            'password' => 'password',
        ])->assertRedirect(route('farmbridge.index'));
        $this->assertAuthenticatedAs($user);

        // Update nama & password
        $this->post(route('profile.account.update'), [
            'name' => 'Pak Budi Santoso Updated',
            'email' => 'petani@farmbridge.com',
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));

        // Logout
        $this->post(route('logout'))->assertRedirect(route('farmbridge.index'));
        $this->assertGuest();
    }

    public function test_role_middleware_protects_routes_from_guests_and_wrong_roles(): void
    {
        // Guest tidak bisa akses /profile atau aksi transaksi
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->post(route('farmbridge.buy'))->assertRedirect(route('login'));
        $this->post(route('farmbridge.create-listing'))->assertRedirect(route('login'));
        $this->post(route('farmbridge.admin.commodities.store'))->assertRedirect(route('login'));

        // Farmer tidak bisa akses route buyer atau admin
        $farmer = User::where('email', 'petani@farmbridge.com')->firstOrFail();
        $this->actingAs($farmer)->post(route('farmbridge.buy'))->assertRedirect(route('farmbridge.index'));
        $this->actingAs($farmer)->post(route('farmbridge.create-demand'))->assertRedirect(route('farmbridge.index'));
        $this->actingAs($farmer)->post(route('farmbridge.admin.commodities.store'))->assertRedirect(route('farmbridge.index'));

        // Buyer tidak bisa akses route farmer atau admin
        $buyer = User::where('email', 'buyer@farmbridge.com')->firstOrFail();
        $this->actingAs($buyer)->post(route('farmbridge.create-listing'))->assertRedirect(route('farmbridge.index'));
        $this->actingAs($buyer)->post(route('farmbridge.contribute'))->assertRedirect(route('farmbridge.index'));
        $this->actingAs($buyer)->post(route('farmbridge.admin.commodities.store'))->assertRedirect(route('farmbridge.index'));
    }
}
