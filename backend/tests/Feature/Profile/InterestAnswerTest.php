<?php

namespace Tests\Feature\Profile;

use App\Models\Interest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterestAnswerTest extends TestCase
{
    use RefreshDatabase;

    private function interest(string $name, bool $active = true): Interest
    {
        return Interest::factory()->create(['short_name' => $name, 'question_text' => "هل تحب {$name}؟", 'is_active' => $active]);
    }

    private function save(User $user, array $answers)
    {
        return $this->actingAs($user)->putJson(route('profile.interests.update'), ['answers' => $answers]);
    }

    public function test_unanswered_interests_come_back_as_null(): void
    {
        $history = $this->interest('التاريخ');
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($tourist)->getJson(route('profile.interests.show'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $history->id)
            ->assertJsonPath('data.0.short_name', 'التاريخ')
            ->assertJsonPath('data.0.answer', null);
    }

    public function test_answers_are_saved_and_a_replacement_leaves_unlisted_interests_unanswered(): void
    {
        $history = $this->interest('التاريخ');
        $nature = $this->interest('الطبيعة');
        $food = $this->interest('الطعام');
        $tourist = User::factory()->tourist()->create();

        $this->save($tourist, [
            ['interest_id' => $history->id, 'answer' => true],
            ['interest_id' => $nature->id, 'answer' => false],
        ])->assertOk()
            ->assertJsonPath('data.0.answer', true)
            ->assertJsonPath('data.1.answer', false)
            ->assertJsonPath('data.2.answer', null);

        $this->save($tourist, [['interest_id' => $food->id, 'answer' => true]])->assertOk()
            ->assertJsonPath('data.0.answer', null)
            ->assertJsonPath('data.1.answer', null)
            ->assertJsonPath('data.2.answer', true);

        $this->assertDatabaseCount('user_interests', 1);
        $this->assertDatabaseMissing('user_interests', ['user_id' => $tourist->id, 'interest_id' => $nature->id]);

        $this->save($tourist, [])->assertOk()->assertJsonPath('data.2.answer', null);
        $this->assertDatabaseCount('user_interests', 0);
    }

    public function test_answers_belong_to_each_tourist(): void
    {
        $history = $this->interest('التاريخ');
        $first = User::factory()->tourist()->create();
        $second = User::factory()->tourist()->create();

        $this->save($first, [['interest_id' => $history->id, 'answer' => true]])->assertOk();

        $this->actingAs($second)->getJson(route('profile.interests.show'))->assertJsonPath('data.0.answer', null);
        $this->save($second, [['interest_id' => $history->id, 'answer' => false]])->assertOk();
        $this->assertDatabaseHas('user_interests', ['user_id' => $first->id, 'interest_id' => $history->id, 'answer' => true]);
    }

    public function test_unknown_and_inactive_interest_ids_are_rejected(): void
    {
        $retired = $this->interest('قديم', false);
        $tourist = User::factory()->tourist()->create();

        $this->save($tourist, [['interest_id' => 9999, 'answer' => true]])
            ->assertUnprocessable()->assertJsonValidationErrors('answers.0.interest_id');
        $this->save($tourist, [['interest_id' => $retired->id, 'answer' => true]])
            ->assertUnprocessable()->assertJsonValidationErrors('answers.0.interest_id');
    }

    public function test_duplicate_ids_and_malformed_answers_are_rejected(): void
    {
        $history = $this->interest('التاريخ');
        $tourist = User::factory()->tourist()->create();

        $this->save($tourist, [
            ['interest_id' => $history->id, 'answer' => true],
            ['interest_id' => $history->id, 'answer' => false],
        ])->assertUnprocessable()->assertJsonValidationErrors(['answers.0.interest_id', 'answers.1.interest_id']);

        $this->save($tourist, [['interest_id' => $history->id, 'answer' => 'maybe']])
            ->assertUnprocessable()->assertJsonValidationErrors('answers.0.answer');
        $this->save($tourist, [['interest_id' => $history->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('answers.0.answer');
        $this->actingAs($tourist)->putJson(route('profile.interests.update'), [])
            ->assertUnprocessable()->assertJsonValidationErrors('answers');
        $this->assertDatabaseCount('user_interests', 0);
    }

    public function test_a_deactivated_interest_is_hidden_but_keeps_its_saved_answer(): void
    {
        $history = $this->interest('التاريخ');
        $nature = $this->interest('الطبيعة');
        $tourist = User::factory()->tourist()->create();

        $this->save($tourist, [
            ['interest_id' => $history->id, 'answer' => true],
            ['interest_id' => $nature->id, 'answer' => true],
        ])->assertOk();

        $history->update(['is_active' => false]);

        $this->actingAs($tourist)->getJson(route('profile.interests.show'))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $nature->id);

        $this->save($tourist, [['interest_id' => $nature->id, 'answer' => false]])
            ->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('user_interests', ['user_id' => $tourist->id, 'interest_id' => $history->id, 'answer' => true]);

        $history->update(['is_active' => true]);

        $this->actingAs($tourist)->getJson(route('profile.interests.show'))
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $history->id)
            ->assertJsonPath('data.0.answer', true)
            ->assertJsonPath('data.1.answer', false);
    }

    public function test_only_verified_tourists_may_use_the_endpoints(): void
    {
        $history = $this->interest('التاريخ');
        $payload = ['answers' => [['interest_id' => $history->id, 'answer' => true]]];

        $this->getJson(route('profile.interests.show'))->assertUnauthorized();

        foreach ([User::factory()->provider()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->getJson(route('profile.interests.show'))->assertForbidden();
            $this->actingAs($user)->putJson(route('profile.interests.update'), $payload)->assertForbidden();
        }

        $unverified = User::factory()->tourist()->unverified()->create();
        $this->actingAs($unverified)->getJson(route('profile.interests.show'))
            ->assertForbidden()->assertJsonPath('reason', 'email_unverified');
        $this->actingAs($unverified)->putJson(route('profile.interests.update'), $payload)->assertForbidden();
        $this->assertDatabaseCount('user_interests', 0);
    }
}
