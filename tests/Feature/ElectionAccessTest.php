<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\ElectionEligibility;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElectionAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('formatStudentLoginEmail', false)
            ->assertSee('dash appears after the first 2 digits');
    }

    public function test_voter_cannot_access_admin_election_management(): void
    {
        $voter = User::factory()->create(['role' => 'voter', 'is_active' => true]);
        $this->actingAs($voter)->get('/admin/elections')->assertForbidden();
    }

    public function test_manager_dashboard_displays_the_election_status_changer(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create(['block_id' => $block->id, 'title' => 'Block Election', 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'open']);
        $election->statusLogs()->create([
            'from_status' => 'draft',
            'to_status' => 'open',
            'changed_by' => $manager->id,
            'changed_at' => now(),
        ]);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($manager->name)
            ->assertSee($election->title);
    }

    public function test_voter_can_view_only_published_results_for_their_block(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $otherBlock = Block::create(['program' => 'BSIT', 'section' => 'B', 'year_level' => 1, 'semester' => 1]);
        $voter = User::factory()->create(['role' => 'voter', 'block_id' => $block->id, 'is_verified' => true, 'is_active' => true]);
        $publishedElection = Election::create(['block_id' => $block->id, 'title' => 'Published Election', 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'published']);
        ElectionEligibility::create(['election_id' => $publishedElection->id, 'voter_id' => $voter->id, 'block_id' => $block->id]);
        $closedElection = Election::create(['block_id' => $block->id, 'title' => 'Closed Election', 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'closed']);
        $otherElection = Election::create(['block_id' => $otherBlock->id, 'title' => 'Other Election', 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'published']);

        $this->actingAs($voter)->get(route('voter.results.show', $publishedElection))->assertOk();
        $this->actingAs($voter)->get(route('voter.results.show', $closedElection))->assertNotFound();
        $this->actingAs($voter)->get(route('voter.results.show', $otherElection))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $voter->id,
            'election_id' => $publishedElection->id,
            'action' => 'results_viewed',
        ]);
    }

    public function test_verified_voters_from_different_blocks_can_access_all_cics_election(): void
    {
        $blockA = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $blockB = Block::create(['program' => 'BSIT', 'section' => 'B', 'year_level' => 2, 'semester' => 1]);
        $voterA = User::factory()->create(['role' => 'voter', 'block_id' => $blockA->id, 'is_verified' => true, 'is_active' => true]);
        $voterB = User::factory()->create(['role' => 'voter', 'block_id' => $blockB->id, 'is_verified' => true, 'is_active' => true]);
        $election = Election::create(['scope' => 'all_cics', 'block_id' => null, 'title' => 'CICS Student Council Election', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'status' => 'open']);
        ElectionEligibility::create(['election_id' => $election->id, 'voter_id' => $voterA->id, 'block_id' => $blockA->id]);
        ElectionEligibility::create(['election_id' => $election->id, 'voter_id' => $voterB->id, 'block_id' => $blockB->id]);

        $this->actingAs($voterA)
            ->get(route('voter.elections'))
            ->assertOk()
            ->assertSee($election->title)
            ->assertSeeText('College-wide · All CICS students')
            ->assertDontSeeText('BSIT — · Year 1');
        $this->actingAs($voterB)->get(route('voter.elections'))->assertOk()->assertSee($election->title);
    }

    public function test_all_cics_results_include_verified_active_voters_across_blocks(): void
    {
        $blockA = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $blockB = Block::create(['program' => 'BSIT', 'section' => 'B', 'year_level' => 2, 'semester' => 1]);
        $voterA = User::factory()->create(['role' => 'voter', 'block_id' => $blockA->id, 'is_verified' => true, 'is_active' => true]);
        $voterB = User::factory()->create(['role' => 'voter', 'block_id' => $blockB->id, 'is_verified' => true, 'is_active' => true]);
        User::factory()->create(['role' => 'voter', 'block_id' => $blockB->id, 'is_verified' => false, 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create(['scope' => 'all_cics', 'block_id' => null, 'title' => 'CICS Student Council Election', 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'closed']);
        ElectionEligibility::create(['election_id' => $election->id, 'voter_id' => $voterA->id, 'block_id' => $blockA->id]);
        ElectionEligibility::create(['election_id' => $election->id, 'voter_id' => $voterB->id, 'block_id' => $blockB->id]);

        $this->actingAs($manager)->get(route('admin.results.show', $election))->assertOk()->assertSee('Eligible voters')->assertSee('2');
    }

    public function test_voter_cannot_access_manager_results_or_audit_log(): void
    {
        $voter = User::factory()->create(['role' => 'voter', 'is_active' => true]);

        $this->actingAs($voter)->get(route('admin.results.index'))->assertForbidden();
        $this->actingAs($voter)->get(route('admin.audit-log.index'))->assertForbidden();
    }

    public function test_manager_closing_and_publishing_election_creates_audit_and_result_snapshot(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create(['block_id' => $block->id, 'title' => 'Block Election', 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => 'open']);

        $this->actingAs($manager)->post(route('admin.elections.transition', $election))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['election_id' => $election->id, 'action' => 'election_closed']);

        $this->actingAs($manager)->post(route('admin.elections.transition', $election->fresh()))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['election_id' => $election->id, 'action' => 'results_published']);
        $this->assertDatabaseCount('election_result_snapshots', 1);
    }

    public function test_manager_cannot_open_an_election_when_a_position_has_no_active_candidate(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create(['block_id' => $block->id, 'title' => 'Block Election', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'status' => 'configured']);
        Position::create(['election_id' => $election->id, 'name' => 'President', 'max_votes' => 1, 'is_required' => true]);

        $this->actingAs($manager)
            ->post(route('admin.elections.transition', $election))
            ->assertStatus(422);

        $this->assertSame('configured', $election->fresh()->status);
    }

    public function test_opening_a_block_election_freezes_only_eligible_students_in_that_block(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $otherBlock = Block::create(['program' => 'BSIT', 'section' => 'B', 'year_level' => 1, 'semester' => 1]);
        $eligible = User::factory()->create([
            'email' => 'eligible@g.batstate-u.edu.ph',
            'role' => 'voter',
            'block_id' => $block->id,
            'is_verified' => true,
            'is_active' => true,
        ]);
        $differentBlockVoter = User::factory()->create([
            'email' => 'other-block@g.batstate-u.edu.ph',
            'role' => 'voter',
            'block_id' => $otherBlock->id,
            'is_verified' => true,
            'is_active' => true,
        ]);
        $nonCicsEmail = User::factory()->create([
            'email' => 'outside@example.com',
            'role' => 'voter',
            'block_id' => $block->id,
            'is_verified' => true,
            'is_active' => true,
        ]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create([
            'block_id' => $block->id,
            'title' => 'Block Election',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDay(),
            'status' => 'configured',
        ]);
        $position = Position::create(['election_id' => $election->id, 'name' => 'President', 'max_votes' => 1, 'is_required' => true]);
        Candidate::create(['position_id' => $position->id, 'full_name' => 'Candidate One', 'is_active' => true]);

        $this->actingAs($manager)->post(route('admin.elections.transition', $election))->assertRedirect();

        $this->assertSame('open', $election->fresh()->status);
        $this->assertDatabaseHas('election_eligibilities', ['election_id' => $election->id, 'voter_id' => $eligible->id, 'block_id' => $block->id]);
        $this->assertDatabaseMissing('election_eligibilities', ['election_id' => $election->id, 'voter_id' => $differentBlockVoter->id]);
        $this->assertDatabaseMissing('election_eligibilities', ['election_id' => $election->id, 'voter_id' => $nonCicsEmail->id]);

        $lateVoter = User::factory()->create([
            'email' => 'late@g.batstate-u.edu.ph',
            'role' => 'voter',
            'block_id' => $block->id,
            'is_verified' => true,
            'is_active' => true,
        ]);
        $this->assertTrue($election->fresh()->isEligible($eligible));
        $this->assertFalse($election->fresh()->isEligible($lateVoter));
    }

    public function test_opening_a_cics_election_freezes_eligible_students_across_blocks(): void
    {
        $blockA = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $blockB = Block::create(['program' => 'BSIT', 'section' => 'B', 'year_level' => 2, 'semester' => 1]);
        $voterA = User::factory()->create(['email' => 'a@g.batstate-u.edu.ph', 'role' => 'voter', 'block_id' => $blockA->id, 'is_verified' => true, 'is_active' => true]);
        $voterB = User::factory()->create(['email' => 'b@g.batstate-u.edu.ph', 'role' => 'voter', 'block_id' => $blockB->id, 'is_verified' => true, 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create([
            'scope' => 'all_cics',
            'block_id' => null,
            'title' => 'CICS Election',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDay(),
            'status' => 'configured',
        ]);
        $position = Position::create(['election_id' => $election->id, 'name' => 'President', 'max_votes' => 1, 'is_required' => true]);
        Candidate::create(['position_id' => $position->id, 'full_name' => 'Candidate One', 'is_active' => true]);

        $this->actingAs($manager)->post(route('admin.elections.transition', $election))->assertRedirect();

        $this->assertDatabaseCount('election_eligibilities', 2);
        $this->assertTrue($election->fresh()->isEligible($voterA));
        $this->assertTrue($election->fresh()->isEligible($voterB));
    }

    public function test_election_cannot_open_without_eligible_students(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create([
            'block_id' => $block->id,
            'title' => 'Block Election',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDay(),
            'status' => 'configured',
        ]);
        $position = Position::create(['election_id' => $election->id, 'name' => 'President', 'max_votes' => 1, 'is_required' => true]);
        Candidate::create(['position_id' => $position->id, 'full_name' => 'Candidate One', 'is_active' => true]);

        $this->actingAs($manager)
            ->post(route('admin.elections.transition', $election))
            ->assertStatus(422);

        $this->assertSame('configured', $election->fresh()->status);
        $this->assertDatabaseCount('election_eligibilities', 0);
    }

    public function test_admin_cannot_delete_a_voter_or_block_in_a_frozen_election(): void
    {
        $block = Block::create(['program' => 'BSIT', 'section' => 'A', 'year_level' => 1, 'semester' => 1]);
        $voter = User::factory()->create(['role' => 'voter', 'block_id' => $block->id, 'is_verified' => true, 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $election = Election::create([
            'scope' => 'all_cics',
            'block_id' => null,
            'title' => 'CICS Election',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDay(),
            'status' => 'open',
        ]);
        ElectionEligibility::create(['election_id' => $election->id, 'voter_id' => $voter->id, 'block_id' => $block->id]);

        $this->from(route('admin.students.index'))
            ->actingAs($manager)
            ->delete(route('admin.students.destroy', $voter))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('error', 'A voter included in an opened election cannot be removed.');

        $this->assertDatabaseHas('users', ['id' => $voter->id]);

        $this->from(route('admin.blocks.index'))
            ->delete(route('admin.blocks.destroy', $block))
            ->assertRedirect(route('admin.blocks.index'))
            ->assertSessionHas('error', 'Blocks linked to an election cannot be deleted.');

        $this->assertDatabaseHas('blocks', ['id' => $block->id]);
        $this->assertDatabaseHas('election_eligibilities', [
            'election_id' => $election->id,
            'voter_id' => $voter->id,
            'block_id' => $block->id,
        ]);
    }
}
