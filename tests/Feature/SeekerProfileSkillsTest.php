<?php

namespace Tests\Feature;

use App\Models\SeekerProfile;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeekerProfileSkillsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeker_profile_edit_renders_skills_relation_even_when_legacy_column_is_null_or_string(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true]);
        $profile = SeekerProfile::create([
            'user_id' => $user->id,
            'skills' => 'Legacy text value',
            'is_public' => true,
        ]);
        $profile->skills()->create([
            'skill_name' => 'Laravel',
            'proficiency_level' => 'advanced',
        ]);

        $this->actingAs($user)
            ->get(route('seeker.profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Seeker/Profile/Edit')
                ->has('profileData.skills', 1)
                ->where('profileData.skills.0.name', 'Laravel')
                ->where('profileData.skills.0.level', 'Mahir')
            );
    }

    public function test_seeker_can_store_skill_using_indonesian_or_enum_levels(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        $cases = [
            ['name' => 'PHP', 'input' => 'Pemula', 'expected' => 'beginner'],
            ['name' => 'SQL', 'input' => 'Menengah', 'expected' => 'intermediate'],
            ['name' => 'Vue', 'input' => 'Mahir', 'expected' => 'advanced'],
            ['name' => 'Docker', 'input' => 'Ahli', 'expected' => 'expert'],
            ['name' => 'Redis', 'input' => 'expert', 'expected' => 'expert'],
        ];

        foreach ($cases as $case) {
            $this->actingAs($user)
                ->post(route('seeker.profile.skill.store'), [
                    'name' => $case['name'],
                    'level' => $case['input'],
                ])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $this->assertDatabaseHas('skills', [
                'skill_name' => $case['name'],
                'proficiency_level' => $case['expected'],
            ]);
        }
    }

    public function test_invalid_skill_level_fails_validation_instead_of_sql_truncation(): void
    {
        $user = User::factory()->create(['role' => 'seeker', 'is_active' => true]);

        $this->actingAs($user)
            ->post(route('seeker.profile.skill.store'), [
                'name' => 'Laravel',
                'level' => 'InvalidLevel',
            ])
            ->assertSessionHasErrors('level');

        $this->assertSame(0, Skill::count());
    }
}
