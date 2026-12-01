<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleTest extends TestCase
{
    public function test_role_hierarchy_and_permissions(): void
    {
        $this->assertTrue(Role::Admin->canManageUsers());
        $this->assertFalse(Role::Leader->canManageUsers());

        $this->assertTrue(Role::Admin->canManageData());
        $this->assertFalse(Role::Leader->canManageData());
        $this->assertFalse(Role::Pengerja->canManageData());
        $this->assertFalse(Role::Jemaat->canManageData());

        $this->assertTrue(Role::Admin->canDeleteData());
        $this->assertFalse(Role::Leader->canDeleteData());
        $this->assertFalse(Role::Pengerja->canDeleteData());
        $this->assertFalse(Role::Jemaat->canDeleteData());

        $this->assertTrue(Role::Admin->canViewBirthDate());
        $this->assertTrue(Role::Leader->canViewBirthDate());
        $this->assertFalse(Role::Pengerja->canViewBirthDate());
        $this->assertTrue(Role::Jemaat->canViewBirthDate());

        $this->assertTrue(Role::Admin->canViewBirthdays());
        $this->assertTrue(Role::Leader->canViewBirthdays());
        $this->assertFalse(Role::Pengerja->canViewBirthdays());
        $this->assertTrue(Role::Jemaat->canViewBirthdays());

        $this->assertTrue(Role::Admin->canDownloadFamilyCard());
        $this->assertTrue(Role::Leader->canDownloadFamilyCard());
        $this->assertFalse(Role::Pengerja->canDownloadFamilyCard());
        $this->assertTrue(Role::Jemaat->canDownloadFamilyCard());

        $this->assertTrue(Role::Jemaat->isStaff() === false);
        $this->assertTrue(Role::Pengerja->isStaff());
    }

    public function test_options_are_ordered_from_highest_to_lowest_access(): void
    {
        $this->assertSame([
            1 => 'Admin',
            2 => 'Leader',
            3 => 'Pengerja',
            4 => 'Jemaat',
        ], Role::options());
    }
}
