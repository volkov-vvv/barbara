<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserWordProgress;
use App\Models\Word;
use App\Models\WordSet;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DefaultDictionaryEnrollmentService
{
    public function defaultWordSet(): ?WordSet
    {
        return WordSet::query()
            ->whereNull('created_by')
            ->where('is_default', true)
            ->first();
    }

    /**
     * Mark the given system dictionary as the only default.
     */
    public function makeDefault(WordSet $wordSet): void
    {
        abort_unless($wordSet->created_by === null, 404);

        DB::transaction(function () use ($wordSet): void {
            WordSet::query()
                ->whereNull('created_by')
                ->where('is_default', true)
                ->whereKeyNot($wordSet->id)
                ->update(['is_default' => false]);

            if (! $wordSet->is_default) {
                $wordSet->forceFill(['is_default' => true])->save();
            }
        });
    }

    /**
     * Clear the default flag from a system dictionary.
     */
    public function clearDefault(WordSet $wordSet): void
    {
        if ($wordSet->is_default) {
            $wordSet->forceFill(['is_default' => false])->save();
        }
    }

    /**
     * Enroll a student with up to $count cards from the default dictionary,
     * topping up so they have at least $count progress rows from that set.
     *
     * @return int Number of newly created progress rows
     */
    public function enrollStudent(User $user, ?int $count = null): int
    {
        if ($user->role !== UserRole::Student) {
            return 0;
        }

        $wordSet = $this->defaultWordSet();

        if ($wordSet === null) {
            return 0;
        }

        $target = $count ?? (int) config('learning.default_dictionary_initial_cards', 10);

        if ($target < 1) {
            return 0;
        }

        $alreadyEnrolled = UserWordProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('word', function ($query) use ($wordSet): void {
                $query->where('word_set_id', $wordSet->id);
            })
            ->count();

        $needed = max(0, $target - $alreadyEnrolled);

        if ($needed === 0) {
            return 0;
        }

        $wordIds = Word::query()
            ->where('word_set_id', $wordSet->id)
            ->whereDoesntHave('progress', function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->inRandomOrder()
            ->limit($needed)
            ->pluck('id');

        if ($wordIds->isEmpty()) {
            return 0;
        }

        $now = Carbon::now();

        DB::transaction(function () use ($user, $wordIds, $now): void {
            foreach ($wordIds as $wordId) {
                UserWordProgress::query()->firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'word_id' => (int) $wordId,
                    ],
                    [
                        'repetitions' => 0,
                        'ease_factor' => 2.5,
                        'interval_days' => 0,
                        'next_review_at' => $now,
                        'total_correct' => 0,
                        'total_wrong' => 0,
                    ],
                );
            }
        });

        return $wordIds->count();
    }

    /**
     * Backfill starter packs for every student.
     *
     * @return array{students: int, cards: int}
     */
    public function enrollAllStudents(?int $count = null): array
    {
        $students = 0;
        $cards = 0;

        User::query()
            ->where('role', UserRole::Student)
            ->orderBy('id')
            ->each(function (User $user) use ($count, &$students, &$cards): void {
                $added = $this->enrollStudent($user, $count);

                if ($added > 0) {
                    $students++;
                    $cards += $added;
                }
            });

        return [
            'students' => $students,
            'cards' => $cards,
        ];
    }
}
