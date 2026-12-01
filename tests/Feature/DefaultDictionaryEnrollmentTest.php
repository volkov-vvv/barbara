<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\User;
use App\Models\UserWordProgress;
use App\Models\Word;
use App\Models\WordSet;
use App\Services\DefaultDictionaryEnrollmentService;
use Illuminate\Support\Facades\Artisan;

function seedDefaultDictionary(int $wordCount = 15): WordSet
{
    $language = Language::query()->create(['code' => 'en', 'name' => 'English']);
    $wordSet = WordSet::query()->create([
        'language_id' => $language->id,
        'title' => '3 класс',
        'description' => 'Grade 3 starter',
        'created_by' => null,
        'is_default' => true,
    ]);

    for ($i = 1; $i <= $wordCount; $i++) {
        Word::query()->create([
            'word_set_id' => $wordSet->id,
            'text' => "word-{$i}",
            'translation' => "перевод-{$i}",
            'example_sentence' => '',
        ]);
    }

    return $wordSet;
}

test('creating a student enrolls ten cards from the default dictionary', function (): void {
    seedDefaultDictionary(15);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'first_name' => 'Иван',
            'last_name' => 'Иванов',
            'email' => 'ivan@example.com',
            'password' => 'password',
            'role' => UserRole::Student->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    $student = User::query()->where('email', 'ivan@example.com')->firstOrFail();

    expect(
        UserWordProgress::query()->where('user_id', $student->id)->count(),
    )->toBe(10);
});

test('creating a non-student does not enroll default dictionary cards', function (): void {
    seedDefaultDictionary(12);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'first_name' => 'Ольга',
            'last_name' => 'Родитель',
            'email' => 'parent@example.com',
            'password' => 'password',
            'role' => UserRole::Parent->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    $parent = User::query()->where('email', 'parent@example.com')->firstOrFail();

    expect(
        UserWordProgress::query()->where('user_id', $parent->id)->count(),
    )->toBe(0);
});

test('admin can mark a system dictionary as default', function (): void {
    $language = Language::query()->create(['code' => 'en', 'name' => 'English']);
    $first = WordSet::query()->create([
        'language_id' => $language->id,
        'title' => 'Old default',
        'description' => 'Was default',
        'created_by' => null,
        'is_default' => true,
    ]);
    $second = WordSet::query()->create([
        'language_id' => $language->id,
        'title' => '3 класс',
        'description' => 'New default',
        'created_by' => null,
        'is_default' => false,
    ]);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.word-sets.update', $second), [
            'language_id' => $second->language_id,
            'title' => $second->title,
            'description' => $second->description,
            'is_default' => true,
        ])
        ->assertRedirect();

    expect($second->fresh()->is_default)->toBeTrue()
        ->and($first->fresh()->is_default)->toBeFalse();
});

test('enrollment tops up existing students to the starter pack size', function (): void {
    $wordSet = seedDefaultDictionary(20);
    $student = User::factory()->student()->create();
    $words = $wordSet->words()->orderBy('id')->take(3)->get();

    foreach ($words as $word) {
        UserWordProgress::query()->create([
            'user_id' => $student->id,
            'word_id' => $word->id,
            'repetitions' => 0,
            'ease_factor' => 2.5,
            'interval_days' => 0,
            'next_review_at' => now(),
            'total_correct' => 0,
            'total_wrong' => 0,
        ]);
    }

    $added = app(DefaultDictionaryEnrollmentService::class)->enrollStudent($student);

    expect($added)->toBe(7)
        ->and(
            UserWordProgress::query()->where('user_id', $student->id)->count(),
        )->toBe(10);
});

test('artisan command enrolls existing students', function (): void {
    seedDefaultDictionary(12);
    $student = User::factory()->student()->create();

    expect(
        UserWordProgress::query()->where('user_id', $student->id)->count(),
    )->toBe(0);

    Artisan::call('students:enroll-default-dictionary');

    expect(
        UserWordProgress::query()->where('user_id', $student->id)->count(),
    )->toBe(10);
});
