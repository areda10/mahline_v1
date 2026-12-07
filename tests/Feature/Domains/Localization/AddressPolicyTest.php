<?php

declare(strict_types=1);

namespace Tests\Feature\Domains\Localization;

use App\Domains\Localization\DTOs\UserAddressOwnerData;
use App\Domains\Localization\Policies\AddressPolicy;
use App\Shared\Contracts\SuperAdminCooperativeAssignmentReader;
use App\Shared\DTOs\ActorContext;
use Mockery;
use Tests\TestCase;

final class AddressPolicyTest extends TestCase
{
    public function test_cooperative_admin_cannot_manage_another_members_personal_address(): void
    {
        $assignments = Mockery::mock(SuperAdminCooperativeAssignmentReader::class);
        $policy = new AddressPolicy($assignments);

        $actor = new ActorContext(
            id: '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            actorType: 'user',
            roles: ['cooperative_admin'],
            permissions: ['users.update'],
            cooperativeId: '01ARZ3NDEKTSV4RRFFQ69G5FAW',
            authorized: true,
        );

        $target = new UserAddressOwnerData(
            id: '01ARZ3NDEKTSV4RRFFQ69G5FAX',
            cooperativeId: '01ARZ3NDEKTSV4RRFFQ69G5FAW',
            isCustomer: false,
            authorized: true,
            roles: ['user'],
        );

        self::assertFalse($policy->updateUserAddress($actor, $target));
    }

    public function test_cooperative_admin_can_still_manage_their_own_personal_address(): void
    {
        $policy = new AddressPolicy(
            Mockery::mock(SuperAdminCooperativeAssignmentReader::class),
        );

        $actor = new ActorContext(
            id: '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            actorType: 'user',
            roles: ['cooperative_admin'],
            permissions: [],
            cooperativeId: '01ARZ3NDEKTSV4RRFFQ69G5FAW',
            authorized: true,
        );

        $target = new UserAddressOwnerData(
            id: '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            cooperativeId: '01ARZ3NDEKTSV4RRFFQ69G5FAW',
            isCustomer: false,
            authorized: true,
            roles: ['cooperative_admin'],
        );

        self::assertTrue($policy->updateUserAddress($actor, $target));
    }
}
