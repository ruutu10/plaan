<?php

namespace Tests\Feature;

use App\Enums\PerformanceStaffRole;
use App\Enums\SignupSource;
use App\Enums\TechnicalPlanStatus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

/**
 * The user-facing text the server sends lives in lang/et/*.php, looked up by
 * key. A key with no message would put the key itself on the screen or in the
 * mail, so every one the code asks for must be there.
 *
 * See docs/adr/0008-user-facing-text-in-language-files.md.
 */
class LanguageFilesTest extends TestCase
{
    public function test_every_key_the_code_asks_for_has_a_message(): void
    {
        $missing = collect($this->usedKeys())
            ->reject(fn (string $key): bool => Lang::has($key, 'et', false))
            ->values()
            ->all();

        $this->assertSame([], $missing);
    }

    public function test_the_scan_finds_the_keys_it_is_meant_to(): void
    {
        $this->assertContains('plans.document.no_technician', $this->usedKeys());
        $this->assertContains('emails.plan_submitted.title', $this->usedKeys());
        $this->assertContains('notifications.technician_missing.subject', $this->usedKeys());
    }

    public function test_every_enum_case_has_a_label(): void
    {
        $cases = [
            ...PerformanceStaffRole::cases(),
            ...SignupSource::cases(),
            ...TechnicalPlanStatus::cases(),
        ];

        foreach ($cases as $case) {
            $this->assertStringNotContainsString('enums.', $case->label(), $case::class.'::'.$case->name);
        }
    }

    public function test_another_locale_still_reads_the_estonian_text(): void
    {
        $estonian = [
            __('notifications.team_invitation.subject', ['team' => 'Märtu10'], 'et'),
            trans_choice('notifications.technician_missing.subject', 3, ['count' => 3], 'et'),
            __('enums.technical_plan_status.received', locale: 'et'),
        ];

        app()->setLocale('en');

        $this->assertSame($estonian, [
            __('notifications.team_invitation.subject', ['team' => 'Märtu10']),
            trans_choice('notifications.technician_missing.subject', 3, ['count' => 3]),
            TechnicalPlanStatus::Received->label(),
        ]);
    }

    public function test_a_key_nobody_wrote_is_still_shown_as_the_key(): void
    {
        $this->assertSame('plans.no_such_key', __('plans.no_such_key'));
    }

    public function test_a_count_picks_the_matching_form(): void
    {
        [$one, $many] = explode('|', Lang::get('notifications.technician_missing.subject'));

        $this->assertSame(str_replace(':count', '1', $one), trans_choice('notifications.technician_missing.subject', 1, ['count' => 1]));
        $this->assertSame(str_replace(':count', '3', $many), trans_choice('notifications.technician_missing.subject', 3, ['count' => 3]));
    }

    /**
     * Every literal group key handed to `__()` or `trans_choice()` in the app
     * and its views. Keys built at run time — an enum's own value appended to
     * a prefix — are covered by {@see test_every_enum_case_has_a_label()}.
     *
     * @return list<string>
     */
    private function usedKeys(): array
    {
        $files = [
            ...File::allFiles(app_path()),
            ...File::allFiles(resource_path('views')),
        ];

        return collect($files)
            ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.php'))
            ->flatMap(function (SplFileInfo $file): array {
                preg_match_all("/(?:__|trans_choice)\\('([a-z_]+\\.[a-zA-Z_.]*[a-zA-Z_])'/", $file->getContents(), $matches);

                return $matches[1];
            })
            ->unique()
            ->values()
            ->all();
    }
}
