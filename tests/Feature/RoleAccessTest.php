<?php

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\Role;
use App\Models\Family;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_jemaat_can_only_view_own_family(): void
    {
        $ownFamily = Family::query()->create([
            'kkj_id' => 'TEST-OWN',
            'head_name' => 'Keluarga Sendiri',
        ]);

        $otherFamily = Family::query()->create([
            'kkj_id' => 'TEST-OTHER',
            'head_name' => 'Keluarga Lain',
        ]);

        $member = Member::query()->create([
            'family_id' => $ownFamily->id,
            'full_name' => 'Anggota Sendiri',
            'family_status' => 'Kepala Keluarga',
            'gender' => Gender::Pria,
        ]);

        $user = User::query()->create([
            'name' => 'Jemaat',
            'email' => 'jemaat@example.test',
            'password' => 'password',
            'role' => Role::Jemaat,
            'member_id' => $member->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('families.show', $ownFamily))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('families.show', $otherFamily))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('members.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_pengerja_can_view_but_cannot_manage_data(): void
    {
        $family = Family::query()->create([
            'kkj_id' => 'TEST-STAFF',
            'head_name' => 'Keluarga Staff',
        ]);

        $member = Member::query()->create([
            'family_id' => $family->id,
            'full_name' => 'Anggota Staff',
            'family_status' => 'Kepala Keluarga',
        ]);

        $user = User::query()->create([
            'name' => 'Pengerja',
            'email' => 'pengerja@example.test',
            'password' => 'password',
            'role' => Role::Pengerja,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('members.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('families.show', $family))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('families.card', $family))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('families.card.download', $family))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('members.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('members.edit', $member))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('families.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('families.edit', $family))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('members.store'), [
                'family_id' => $family->id,
                'family_status' => 'Kepala Keluarga',
                'gender' => Gender::Pria->value,
                'full_name' => 'Anggota Baru',
                'birth_date' => '1990-01-01',
                'marital_status' => 'Belum Menikah',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->put(route('members.update', $member), [
                'family_id' => $family->id,
                'family_status' => 'Kepala Keluarga',
                'gender' => Gender::Pria->value,
                'full_name' => 'Anggota Staff Diubah',
                'birth_date' => '1990-01-01',
                'marital_status' => 'Belum Menikah',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('members.destroy', $member))
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('families.destroy', $family))
            ->assertForbidden();
    }

    public function test_pengerja_cannot_see_birth_date_on_member_profile(): void
    {
        $family = Family::query()->create([
            'kkj_id' => 'TEST-PRIVASI-LAHIR',
            'head_name' => 'Keluarga Privasi Lahir',
        ]);

        $member = Member::query()->create([
            'family_id' => $family->id,
            'full_name' => 'Anggota Privasi Lahir',
            'family_status' => 'Kepala Keluarga',
            'gender' => Gender::Pria,
            'birth_date' => '1990-05-15',
        ]);

        $pengerja = User::query()->create([
            'name' => 'Pengerja Privasi',
            'email' => 'pengerja.privasi@example.test',
            'password' => 'password',
            'role' => Role::Pengerja,
            'is_active' => true,
        ]);

        $formattedBirthDate = $member->birth_date->translatedFormat('d F Y');

        $this->actingAs($pengerja)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee('Disembunyikan')
            ->assertDontSee($formattedBirthDate);

        $admin = User::query()->create([
            'name' => 'Admin Privasi',
            'email' => 'admin.privasi@example.test',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('members.show', $member))
            ->assertOk()
            ->assertSee($formattedBirthDate);
    }

    public function test_pengerja_cannot_see_birthday_widget(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));

        $nextBirthday = now()->addDays(5)->startOfDay();

        $family = Family::query()->create([
            'kkj_id' => 'TEST-ULANG-TAHUN',
            'head_name' => 'Keluarga Ulang Tahun',
        ]);

        Member::query()->create([
            'family_id' => $family->id,
            'full_name' => 'Anggota Ulang Tahun',
            'family_status' => 'Kepala Keluarga',
            'gender' => Gender::Pria,
            'birth_date' => $nextBirthday->copy()->subYears(30)->toDateString(),
        ]);

        $pengerja = User::query()->create([
            'name' => 'Pengerja Ulang Tahun',
            'email' => 'pengerja.ultah@example.test',
            'password' => 'password',
            'role' => Role::Pengerja,
            'is_active' => true,
        ]);

        $this->actingAs($pengerja)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Ulang tahun terdekat')
            ->assertDontSee('Anggota Ulang Tahun')
            ->assertDontSee('· 30 tahun')
            ->assertDontSee($nextBirthday->translatedFormat('d M'));

        $admin = User::query()->create([
            'name' => 'Admin Ulang Tahun',
            'email' => 'admin.ultah@example.test',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Anggota Ulang Tahun')
            ->assertSee('· 30 tahun')
            ->assertSee($nextBirthday->translatedFormat('d M'));
    }

    public function test_super_admin_cannot_be_edited_or_deleted_by_another_admin(): void
    {
        $superAdmin = User::query()->create([
            'name' => 'Admin Utama',
            'email' => 'admin.utama@example.test',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        $otherAdmin = User::query()->create([
            'name' => 'Admin Lain',
            'email' => 'admin.lain@example.test',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($otherAdmin->isSuperAdmin());

        $payload = [
            'name' => 'Admin Utama Diubah',
            'email' => 'admin.utama@example.test',
            'role' => Role::Admin->value,
            'is_active' => true,
        ];

        $this->actingAs($otherAdmin)
            ->get(route('users.edit', $superAdmin))
            ->assertForbidden();

        $this->actingAs($otherAdmin)
            ->put(route('users.update', $superAdmin), $payload)
            ->assertForbidden();

        $this->actingAs($otherAdmin)
            ->delete(route('users.destroy', $superAdmin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $superAdmin->id,
            'name' => 'Admin Utama',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('users.edit', $otherAdmin))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->put(route('users.update', $otherAdmin), [
                'name' => 'Admin Lain Diubah',
                'email' => 'admin.lain@example.test',
                'role' => Role::Admin->value,
                'is_active' => true,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $otherAdmin->id,
            'name' => 'Admin Lain Diubah',
        ]);

        $this->actingAs($superAdmin)
            ->delete(route('users.destroy', $otherAdmin))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $otherAdmin->id]);
    }

    public function test_admin_can_manage_users(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => Role::Admin,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pengerja Baru',
                'email' => 'pengerja.baru@example.test',
                'role' => Role::Pengerja->value,
                'is_active' => true,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'pengerja.baru@example.test',
            'role' => Role::Pengerja->value,
        ]);
    }

    public function test_leader_can_view_but_cannot_manage_data_or_users(): void
    {
        $family = Family::query()->create([
            'kkj_id' => 'TEST-LEADER',
            'head_name' => 'Keluarga Leader',
        ]);

        $member = Member::query()->create([
            'family_id' => $family->id,
            'full_name' => 'Anggota Leader',
            'family_status' => 'Kepala Keluarga',
        ]);

        $leader = User::query()->create([
            'name' => 'Leader',
            'email' => 'leader@example.test',
            'password' => 'password',
            'role' => Role::Leader,
            'is_active' => true,
        ]);

        $this->actingAs($leader)
            ->get(route('members.index'))
            ->assertOk();

        $this->actingAs($leader)
            ->get(route('families.show', $family))
            ->assertOk();

        $this->actingAs($leader)
            ->get(route('members.create'))
            ->assertForbidden();

        $this->actingAs($leader)
            ->get(route('families.create'))
            ->assertForbidden();

        $this->actingAs($leader)
            ->get(route('members.edit', $member))
            ->assertForbidden();

        $this->actingAs($leader)
            ->get(route('families.edit', $family))
            ->assertForbidden();

        $this->actingAs($leader)
            ->delete(route('members.destroy', $member))
            ->assertForbidden();

        $this->actingAs($leader)
            ->delete(route('families.destroy', $family))
            ->assertForbidden();

        $this->assertDatabaseHas('members', ['id' => $member->id]);
        $this->assertDatabaseHas('families', ['id' => $family->id]);

        $this->actingAs($leader)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_jemaat_cannot_view_another_family_member_profile(): void
    {
        $family = Family::query()->create([
            'kkj_id' => 'TEST-PRIVACY',
            'head_name' => 'Keluarga Privasi',
        ]);

        $self = Member::query()->create([
            'family_id' => $family->id,
            'full_name' => 'Anggota Sendiri',
            'family_status' => 'Kepala Keluarga',
        ]);

        $other = Member::query()->create([
            'family_id' => $family->id,
            'full_name' => 'Anggota Lain',
            'family_status' => 'Anak',
        ]);

        $user = User::query()->create([
            'name' => 'Jemaat',
            'email' => 'privasi@example.test',
            'password' => 'password',
            'role' => Role::Jemaat,
            'member_id' => $self->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('members.show', $self))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('members.show', $other))
            ->assertForbidden();
    }
}
