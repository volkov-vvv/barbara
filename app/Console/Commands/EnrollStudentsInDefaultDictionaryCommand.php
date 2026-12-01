<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DefaultDictionaryEnrollmentService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('students:enroll-default-dictionary {--count= : Override starter pack size}')]
#[Description('Enroll existing students with cards from the default system dictionary')]
class EnrollStudentsInDefaultDictionaryCommand extends Command
{
    public function handle(DefaultDictionaryEnrollmentService $enrollment): int
    {
        $wordSet = $enrollment->defaultWordSet();

        if ($wordSet === null) {
            $this->error('No default system dictionary is set.');

            return self::FAILURE;
        }

        $countOption = $this->option('count');
        $count = is_numeric($countOption) ? (int) $countOption : null;

        $result = $enrollment->enrollAllStudents($count);

        $this->info(sprintf(
            'Default dictionary «%s»: enrolled %d card(s) for %d student(s).',
            $wordSet->title,
            $result['cards'],
            $result['students'],
        ));

        return self::SUCCESS;
    }
}
