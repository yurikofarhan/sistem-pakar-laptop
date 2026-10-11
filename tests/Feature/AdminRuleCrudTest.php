<?php

namespace Tests\Feature;

use App\Models\Rule;
use App\Models\RuleCondition;
use App\Models\RuleConclusion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRuleCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budget Student',
            'description' => 'Rekomendasi untuk mahasiswa budget',
            'priority' => 50,
            'is_active' => true,
            'activation' => 'once',
            'conditions' => [
                ['fact_key' => 'usage', 'operator' => 'equals', 'expected_value' => 'kuliah'],
            ],
            'conclusions' => [
                ['conclusion_code' => 'laptop_category', 'conclusion_value' => 'budget_student'],
            ],
        ], $overrides);
    }

    public function test_admin_can_create_rule(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.rules.store'), $this->validPayload());

        $response->assertRedirect();
        $this->assertDatabaseHas('rules', ['name' => 'Budget Student', 'priority' => 50]);
        $this->assertDatabaseHas('rule_conditions', ['fact_key' => 'usage', 'operator' => 'equals']);
        $this->assertDatabaseHas('rule_conclusions', ['conclusion_code' => 'laptop_category']);
    }

    public function test_rule_creation_fails_without_conditions(): void
    {
        $admin = $this->admin();
        $payload = $this->validPayload();
        $payload['conditions'] = [];

        $response = $this->actingAs($admin)
            ->from(route('admin.rules.create'))
            ->post(route('admin.rules.store'), $payload);

        $response->assertSessionHasErrors('conditions');
    }

    public function test_rule_creation_fails_with_unsupported_operator(): void
    {
        $admin = $this->admin();
        $payload = $this->validPayload();
        $payload['conditions'] = [
            ['fact_key' => 'budget', 'operator' => 'fuzzy_match', 'expected_value' => '10000000'],
        ];

        $response = $this->actingAs($admin)
            ->from(route('admin.rules.create'))
            ->post(route('admin.rules.store'), $payload);

        $response->assertSessionHasErrors('conditions.0.operator');
    }

    public function test_in_operator_requires_array_value(): void
    {
        $admin = $this->admin();
        $payload = $this->validPayload();
        $payload['conditions'] = [
            ['fact_key' => 'usage', 'operator' => 'in', 'expected_value' => 'kuliah'],
        ];

        $response = $this->actingAs($admin)
            ->from(route('admin.rules.create'))
            ->post(route('admin.rules.store'), $payload);

        $response->assertSessionHasErrors('conditions.0.expected_value');
    }

    public function test_admin_can_update_rule_replacing_conditions_and_conclusions(): void
    {
        $admin = $this->admin();
        $rule = Rule::create([
            'name' => 'Old Rule',
            'priority' => 10,
            'is_active' => true,
            'activation' => 'once',
        ]);
        RuleCondition::create([
            'rule_id' => $rule->id,
            'fact_key' => 'old_fact',
            'operator' => 'equals',
            'expected_value' => 'old',
        ]);
        RuleConclusion::create([
            'rule_id' => $rule->id,
            'conclusion_code' => 'old_code',
            'conclusion_value' => 'old_value',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.rules.update', $rule), $this->validPayload([
            'name' => 'New Rule',
        ]));

        $response->assertRedirect();
        $this->assertDatabaseHas('rules', ['id' => $rule->id, 'name' => 'New Rule']);
        $this->assertDatabaseMissing('rule_conditions', ['fact_key' => 'old_fact']);
        $this->assertDatabaseHas('rule_conditions', ['rule_id' => $rule->id, 'fact_key' => 'usage']);
    }

    public function test_admin_can_delete_rule(): void
    {
        $admin = $this->admin();
        $rule = Rule::create([
            'name' => 'To Delete',
            'priority' => 5,
            'is_active' => true,
            'activation' => 'once',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.rules.destroy', $rule));

        $response->assertRedirect(route('admin.rules.index'));
        $this->assertDatabaseMissing('rules', ['id' => $rule->id]);
    }
}
