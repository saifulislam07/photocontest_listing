<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\UserSubscription;

class MemberBulkDeleteTest extends AdminTestCase
{
    public function test_selected_members_are_deleted_with_their_tokens_and_subscriptions(): void
    {
        $this->actingAsAdmin();
        $member = User::factory()->create();
        $member->createToken('phone');
        $subscription = UserSubscription::factory()->create(['user_id' => $member->id]);
        $bystander = User::factory()->create();

        $this->delete(route('admin.members.bulk-destroy'), ['ids' => [$member->id]])
            ->assertRedirect()
            ->assertSessionHas('status', '1 members deleted.')
            ->assertSessionMissing('error');

        $this->assertModelMissing($member);
        $this->assertModelMissing($subscription);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $member->id]);
        $this->assertModelExists($bystander);
    }

    public function test_your_own_account_and_staff_accounts_are_never_deleted(): void
    {
        $me = $this->actingAsAdmin();
        $editor = User::factory()->create()->assignRole('Editor');
        $otherAdmin = User::factory()->create()->assignRole('Super Admin');
        $member = User::factory()->create()->assignRole('Subscriber');

        $this->delete(route('admin.members.bulk-destroy'), ['ids' => [$me->id, $editor->id, $otherAdmin->id, $member->id]])
            ->assertSessionHas('status', '1 members deleted.')
            ->assertSessionHas('error');

        $this->assertModelExists($me);
        $this->assertModelExists($editor);
        $this->assertModelExists($otherAdmin);
        $this->assertModelMissing($member);
    }

    public function test_the_list_offers_checkboxes_only_for_deletable_members(): void
    {
        $me = $this->actingAsAdmin();
        $editor = User::factory()->create()->assignRole('Editor');
        $member = User::factory()->create();

        $this->get(route('admin.members.index'))
            ->assertOk()
            ->assertSee('Delete selected')
            ->assertSee("name=\"ids[]\" value=\"{$member->id}\"", false)
            ->assertDontSee("name=\"ids[]\" value=\"{$editor->id}\"", false)
            ->assertDontSee("name=\"ids[]\" value=\"{$me->id}\"", false)
            ->assertSee('payment history', false);
    }

    public function test_only_roles_that_manage_users_can_delete_members(): void
    {
        $member = User::factory()->create();
        $this->actingAsAdmin('Editor');

        $this->delete(route('admin.members.bulk-destroy'), ['ids' => [$member->id]])->assertForbidden();

        $this->assertModelExists($member);
    }

    public function test_a_selection_is_required(): void
    {
        $this->actingAsAdmin();

        $this->delete(route('admin.members.bulk-destroy'), ['ids' => []])->assertSessionHasErrors('ids');
    }
}
