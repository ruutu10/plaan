<?php

namespace Tests\Feature;

use App\Actions\BuildRecordingDownloadLink;
use App\Actions\SaveTechnicalPlan;
use App\Enums\PerformanceStaffRole;
use App\Enums\RecordingDownloadLinkSource;
use App\Enums\TechnicalPlanStatus;
use App\Http\Resources\PerformanceRecording as PerformanceRecordingResource;
use App\Models\Performance;
use App\Models\PerformanceRecording;
use App\Models\TechnicalPlan;
use App\Models\User;
use App\Services\RecordingFileDetails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use MagicLink\MagicLink;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * Downloading a night's video through a magic link: no Jellyfin account and no
 * login here, only the link.
 */
class PerformanceRecordingDownloadTest extends TestCase
{
    use RefreshDatabase;

    private const ITEM_ID = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.jellyfin.url', 'https://jellyfin.test');
        config()->set('services.jellyfin.api_key', 'test-key');
        config()->set('services.jellyfin.max_concurrent_downloads', 1);
        config()->set('services.jellyfin.download_link_lifetime_days', 30);
    }

    public function test_a_guest_holding_the_link_can_download(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();

        $response = $this->get($this->download($performance));

        $response->assertOk()->assertStreamed();
        $this->assertSame('video-bytes', $response->streamedContent());
        $response->assertHeader('Content-Type', 'video/mp4');
        $response->assertHeader('Content-Length', '11');
        $response->assertHeader('Accept-Ranges', 'bytes');
        $this->assertSame(
            'attachment; filename="Tsikid Reas S01E04.mkv"; filename*=utf-8\'\'T%C5%A1ikid%20Reas%20S01E04.mkv',
            $response->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertGuest();
    }

    public function test_the_link_is_not_guessable(): void
    {
        [$performance] = $this->recorded();

        $url = $this->link($performance);

        [, $secret] = explode('%3A', Str::afterLast($url, '/'));
        $this->assertSame(64, strlen($secret));
    }

    public function test_the_download_is_put_down_to_whom_the_link_was_made_for(): void
    {
        $this->fakeLibrary();
        [$performance, $recording] = $this->recorded();
        $owner = $this->technician();
        $url = $this->start($this->link($performance, $owner));
        $magicLinkId = MagicLink::query()->sole()->getKey();

        $this->withHeaders(['User-Agent' => 'TestBrowser/1.0'])
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->get($url)
            ->streamedContent();

        $activity = Activity::query()->forSubject($recording)->forEvent('recording_downloaded')->sole();
        $this->assertTrue($owner->is($activity->causer));
        $this->assertSame($magicLinkId, $activity->getProperty('magic_link_id'));
        $this->assertSame('copied', $activity->getProperty('source'));
        $this->assertSame('203.0.113.7', $activity->getProperty('ip'));
        $this->assertSame('TestBrowser/1.0', $activity->getProperty('user_agent'));
        $this->assertNull($activity->getProperty('logged_in_user_id'));
    }

    public function test_a_logged_in_downloader_is_noted_beside_the_links_owner(): void
    {
        $this->fakeLibrary();
        [$performance, $recording] = $this->recorded();
        $owner = $this->technician();
        $url = $this->start($this->link($performance, $owner));
        $forwardedTo = User::factory()->create();

        $this->actingAs($forwardedTo)->get($url)->streamedContent();

        $activity = Activity::query()->forSubject($recording)->forEvent('recording_downloaded')->sole();
        $this->assertTrue($owner->is($activity->causer));
        $this->assertSame($forwardedTo->id, $activity->getProperty('logged_in_user_id'));
    }

    public function test_the_download_is_audited_once_and_not_on_resume(): void
    {
        $this->fakeLibrary(status: 206);
        [$performance, $recording] = $this->recorded();
        $url = $this->download($performance);

        $this->get($url)->streamedContent();
        $this->withHeaders(['Range' => 'bytes=4096-'])->get($url)->streamedContent();

        $this->assertSame(1, Activity::query()->forSubject($recording)->forEvent('recording_downloaded')->count());
    }

    public function test_the_link_may_be_followed_many_times(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();
        $url = $this->link($performance);

        foreach (range(1, 5) as $ignored) {
            $this->get($url)->assertOk();
            $this->get($this->start($url))->assertOk()->streamedContent();
        }
    }

    public function test_an_expired_link_says_so(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();
        $url = $this->link($performance);

        $this->travel(31)->days();

        $this->get($url)->assertStatus(410)->assertSee('Link on aegunud');
        $this->postJson($url.'/download')->assertStatus(410)->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'ei kehti enam'));

        Http::assertNothingSent();
    }

    public function test_the_lifetime_follows_the_configuration(): void
    {
        $this->fakeLibrary();
        config()->set('services.jellyfin.download_link_lifetime_days', 2);
        [$performance] = $this->recorded();
        $url = $this->link($performance);

        $this->travel(1)->days();
        $this->get($url)->assertOk();
        $this->get($this->start($url))->assertOk()->streamedContent();

        $this->travel(2)->days();
        $this->get($url)->assertStatus(410);
    }

    public function test_an_unknown_link_is_not_found(): void
    {
        $this->get('/magiclink/'.Str::uuid().'%3A'.Str::random(64))
            ->assertNotFound()
            ->assertSee('Linki ei leitud');
    }

    public function test_a_link_with_a_wrong_secret_is_not_found(): void
    {
        [$performance] = $this->recorded();
        $this->link($performance);
        $id = MagicLink::query()->sole()->getKey();

        $this->get('/magiclink/'.$id.'%3A'.Str::random(64))->assertNotFound();
    }

    public function test_the_link_serves_whichever_recording_the_night_has_now(): void
    {
        $this->fakeLibrary();
        [$performance, $recording] = $this->recorded();
        $url = $this->link($performance);
        $newItem = 'ffffffffffffffffffffffffffffffff';

        // Straight to the table: a re-link through the model would also set off
        // the library sync and the announcement, which are not under test here.
        DB::table('performance_recordings')->where('id', $recording->id)->update(['item_id' => $newItem]);

        $this->get($this->start($url))->assertOk()->streamedContent();

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/Items/'.$newItem.'/Download'));
    }

    public function test_a_night_whose_recording_has_gone_says_so(): void
    {
        [$performance, $recording] = $this->recorded();
        $url = $this->link($performance);

        $recording->delete();

        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('recordings/Download')
            ->where('available', false)
            ->where('file', null));
        $this->postJson($url.'/download')->assertNotFound()->assertJsonPath('message', 'Selle etenduse salvestust pole enam saadaval.');
    }

    public function test_a_recording_gone_after_the_button_was_pressed_says_so(): void
    {
        [$performance, $recording] = $this->recorded();
        $url = $this->download($performance);

        $recording->delete();

        $this->get($url)->assertNotFound()->assertSee('pole enam saadaval');
    }

    // --- The download page ---------------------------------------------------

    public function test_following_the_link_opens_the_page_and_downloads_nothing(): void
    {
        $this->fakeFileDetails();
        [$performance, $recording] = $this->recorded();
        $holder = User::factory()->create(['name' => 'Mari Maasikas', 'email' => 'mari@naide.ee']);
        $url = $this->link($performance, $holder);

        $response = $this->get($url);

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertInertia(fn (Assert $page) => $page
                ->component('recordings/Download')
                ->where('performance.formatName', $performance->displayName())
                ->where('performance.date', $performance->startsAt()->format('d.m.Y'))
                ->where('file.name', 'Tšikid Reas S01E04.mp4')
                ->where('file.sizeLabel', '9.0 GB')
                ->where('available', true)
                ->where('linkHolder', 'Mari Maasikas')
                ->where('source', 'copied')
                ->where('expiresAt', fn (string $expiresAt): bool => str_starts_with($expiresAt, now()->addDays(30)->toDateString()))
                ->etc());

        $this->assertStringNotContainsString('mari@naide.ee', $response->getContent());
        $this->assertSame(0, Activity::query()->forSubject($recording)->forEvent('recording_downloaded')->count());
        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/Download'));
        $this->assertSlotIsFree();
    }

    public function test_a_mailed_link_names_its_recipient(): void
    {
        $this->fakeFileDetails();
        [$performance] = $this->recorded();
        $recipient = User::factory()->create(['name' => 'Jüri']);
        $url = app(BuildRecordingDownloadLink::class)
            ->handle($performance, $recipient, RecordingDownloadLinkSource::Email)
            ->url;

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('linkHolder', 'Jüri')
            ->where('source', 'email')
            ->etc());
    }

    public function test_the_page_names_the_topics_the_night_touched_on(): void
    {
        $this->fakeFileDetails();
        [$performance, $recording] = $this->recorded();
        $recording->forceFill(['plot_tags' => ['armastus', 'laul'], 'plot_summary_generated_at' => now()])->save();

        $this->get($this->link($performance))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('plotTags', ['armastus', 'laul'])
            ->where('plotTagsAreGenerated', true)
            ->etc());
    }

    public function test_topics_typed_in_by_the_crew_are_not_put_down_to_the_model(): void
    {
        $this->fakeFileDetails();
        [$performance, $recording] = $this->recorded();
        $recording->forceFill(['plot_tags' => ['armastus'], 'plot_summary_generated_at' => null])->save();

        $this->get($this->link($performance))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('plotTags', ['armastus'])
            ->where('plotTagsAreGenerated', false)
            ->etc());
    }

    public function test_a_night_without_topics_shows_none(): void
    {
        $this->fakeFileDetails();
        [$performance] = $this->recorded();

        $this->get($this->link($performance))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('plotTags', [])
            ->where('plotTagsAreGenerated', false)
            ->etc());
    }

    public function test_a_library_that_is_down_leaves_the_file_out_but_keeps_the_button(): void
    {
        Http::fake(fn () => throw new ConnectionException('refused'));
        [$performance] = $this->recorded();

        $this->get($this->link($performance))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('file', null)
            ->where('available', true)
            ->etc());
    }

    public function test_no_library_configured_shows_the_page_without_the_button(): void
    {
        [$performance] = $this->recorded();
        $url = $this->link($performance);
        config()->set('services.jellyfin.api_key', null);

        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('available', false)->etc());
        $this->postJson($url.'/download')->assertNotFound();
    }

    public function test_the_button_hands_out_a_signed_address_good_for_a_day(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();
        $download = $this->download($performance);

        $this->assertStringContainsString('/recording-downloads/', $download);
        $this->assertStringContainsString('signature=', $download);

        $this->travel(23)->hours();
        $this->get($download)->assertOk()->streamedContent();

        $this->travel(2)->hours();
        $this->get($download)->assertStatus(410)->assertSee('alusta allalaadimist sealt');
    }

    public function test_the_signed_address_ends_with_the_link(): void
    {
        $this->fakeLibrary();
        config()->set('services.jellyfin.download_link_lifetime_days', 1);
        [$performance] = $this->recorded();
        $url = $this->link($performance);

        $this->travel(20)->hours();
        $download = $this->start($url);

        $this->travel(5)->hours();
        $this->get($download)->assertStatus(410);
    }

    public function test_a_tampered_signed_address_is_refused(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();
        $download = $this->download($performance);

        $this->get(str_replace('signature=', 'signature=0', $download))->assertStatus(410);

        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/Download'));
    }

    public function test_a_link_taken_back_stops_its_signed_addresses(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();
        $download = $this->download($performance);

        MagicLink::query()->delete();

        $this->get($download)->assertNotFound()->assertSee('Linki ei leitud');
    }

    public function test_the_button_needs_a_whole_link(): void
    {
        $this->postJson('/magiclink/'.Str::uuid().'%3A'.Str::random(64).'/download')
            ->assertNotFound()
            ->assertJsonPath('message', 'Seda linki pole olemas.');
    }

    public function test_resuming_a_download_does_not_count_against_the_link_limit(): void
    {
        $this->fakeLibrary(status: 206);
        [$performance] = $this->recorded();
        $download = $this->download($performance);

        foreach (range(1, 35) as $ignored) {
            $this->withHeaders(['Range' => 'bytes=4096-'])->get($download)->assertStatus(206)->streamedContent();
        }
    }

    public function test_the_old_login_only_route_is_gone(): void
    {
        [$performance] = $this->recorded();

        $this->assertFalse(Route::has('performances.recording.download'));
        $this->actingAs($this->technician())
            ->get('/performances/'.$performance->id.'/recording/download')
            ->assertNotFound();
    }

    public function test_a_range_is_passed_through_for_resuming(): void
    {
        $this->fakeLibrary(status: 206, headers: ['Content-Range' => 'bytes 5-15/100']);
        [$performance] = $this->recorded();

        $response = $this->withHeaders(['Range' => 'bytes=5-15', 'If-Range' => 'Fri, 03 Apr 2026 23:36:24 GMT'])
            ->get($this->download($performance));

        $response->assertStatus(206)->assertHeader('Content-Range', 'bytes 5-15/100');
        $response->streamedContent();

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/Download')
            && $request->header('Range') === ['bytes=5-15']
            && $request->header('If-Range') === ['Fri, 03 Apr 2026 23:36:24 GMT']
            && $request->header('Authorization') === ['MediaBrowser Token="test-key"']);
    }

    public function test_a_malformed_range_is_not_forwarded(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();

        $this->withHeaders(['Range' => 'bytes=0-1,5-9'])
            ->get($this->download($performance))
            ->streamedContent();

        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/Download')
            && $request->hasHeader('Range'));
    }

    public function test_an_unsatisfiable_range_is_answered_as_such_and_frees_the_slot(): void
    {
        $this->fakeLibrary(status: 416, headers: ['Content-Range' => 'bytes */100']);
        [$performance] = $this->recorded();

        $this->withHeaders(['Range' => 'bytes=500-'])
            ->get($this->download($performance))
            ->assertStatus(416)
            ->assertHeader('Content-Range', 'bytes */100');

        $this->assertSlotIsFree();
    }

    public function test_the_slot_is_given_back_when_the_stream_ends(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();

        $this->get($this->download($performance))->streamedContent();

        $this->assertSlotIsFree();
    }

    public function test_when_every_slot_is_busy_the_downloader_is_asked_to_come_back(): void
    {
        $this->fakeLibrary();
        [$performance] = $this->recorded();
        $url = $this->download($performance);
        $held = Cache::lock('recording-download-slot-0', 60);
        $held->get();

        $this->get($url)
            ->assertStatus(503)
            ->assertHeader('Retry-After', '120')
            ->assertSee('liiga palju korraga');

        Http::assertNothingSent();
        $held->release();
    }

    public function test_a_library_that_is_down_gets_a_readable_page_and_frees_the_slot(): void
    {
        Http::fake(fn () => throw new ConnectionException('refused'));
        [$performance] = $this->recorded();

        $this->get($this->download($performance))
            ->assertStatus(502)
            ->assertSee('Proovi hiljem uuesti');

        $this->assertSlotIsFree();
    }

    public function test_a_library_error_is_not_passed_on_as_a_file(): void
    {
        $this->fakeLibrary(status: 500);
        [$performance] = $this->recorded();

        $this->get($this->download($performance))->assertStatus(502);

        $this->assertSlotIsFree();
    }

    public function test_a_link_to_something_other_than_an_episode_is_refused(): void
    {
        $this->fakeLibrary(type: 'Series');
        [$performance] = $this->recorded();

        $this->get($this->download($performance))->assertStatus(502);

        Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/Download'));
    }

    public function test_a_head_request_takes_no_slot(): void
    {
        [$performance] = $this->recorded();

        $this->call('HEAD', $this->link($performance))->assertOk();

        $this->assertSlotIsFree();
    }

    public function test_a_library_naming_no_file_falls_back_to_the_night(): void
    {
        Http::fake([
            'jellyfin.test/Items?*' => Http::response(['Items' => [['Id' => self::ITEM_ID, 'Type' => 'Episode']]]),
            'jellyfin.test/Items/*/Download' => Http::response('video-bytes', 200, ['Content-Type' => 'video/mp4']),
        ]);
        [$performance] = $this->recorded();

        $response = $this->get($this->download($performance));
        $response->streamedContent();

        $this->assertStringContainsString(
            $performance->startsAt()->format('Y-m-d').'.mp4',
            $response->headers->get('Content-Disposition'),
        );
    }

    /**
     * The download and the lookup stay inside the cluster, but what a person
     * clicks must be the address they can reach. Strays are refused, so a call
     * to the public address would fail the test.
     */
    public function test_an_internal_address_carries_the_traffic_and_links_stay_public(): void
    {
        config()->set('services.jellyfin.internal_url', 'http://jellyfin.internal:8096');

        Http::fake([
            'jellyfin.internal:8096/Items?*' => Http::response([
                'Items' => [[
                    'Id' => self::ITEM_ID,
                    'Type' => 'Episode',
                    'MediaSources' => [['Path' => '/media/Show S01E01.mp4', 'Size' => 1024]],
                ]],
            ]),
            'jellyfin.internal:8096/Items/*/Download' => Http::response('video-bytes', 200, ['Content-Type' => 'video/mp4']),
        ]);
        [$performance, $recording] = $this->recorded();

        $response = $this->get($this->download($performance));
        $response->assertOk();
        $this->assertSame('video-bytes', $response->streamedContent());

        $this->actingAs($this->technician());
        $resource = (new PerformanceRecordingResource($recording))->toArray(request());
        $this->assertSame('Show S01E01.mp4', $resource['file']['name']);
        $this->assertSame('https://jellyfin.test/web/#/details?id='.self::ITEM_ID, $resource['itemUrl']);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://jellyfin.internal:8096/Items/'.self::ITEM_ID.'/Download');
    }

    public function test_one_address_may_follow_only_so_many_links_in_ten_minutes(): void
    {
        $unknown = '/magiclink/'.Str::uuid().'%3A'.Str::random(64);

        foreach (range(1, 30) as $ignored) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get($unknown)->assertNotFound();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get($unknown)->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.8'])->get($unknown)->assertNotFound();

        $this->travel(11)->minutes();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get($unknown)->assertNotFound();
    }

    // --- Making a link -------------------------------------------------------

    public function test_whoever_can_open_the_night_can_make_a_link(): void
    {
        $this->fakeLibrary();
        [$performance, $recording] = $this->recorded();
        $player = User::factory()->create(['email' => 'guest@gmail.com']);
        $performance->staff()->attach($player, ['role' => PerformanceStaffRole::Performer->value]);

        $response = $this->actingAs($player)->postJson($this->storeUrl($performance));

        $response->assertCreated()->assertJsonStructure(['url', 'expiresAt']);
        $this->assertStringContainsString('/magiclink/', $response->json('url'));
        $this->assertSame(
            now()->addDays(30)->startOfMinute()->toDateString(),
            substr($response->json('expiresAt'), 0, 10),
        );

        $activity = Activity::query()->forSubject($recording)->forEvent('recording_download_link_created')->sole();
        $this->assertTrue($player->is($activity->causer));
        $this->assertSame('copied', $activity->getProperty('source'));
        $this->assertSame(MagicLink::query()->sole()->getKey(), $activity->getProperty('magic_link_id'));

        // And the link it handed over works for anybody.
        auth()->logout();
        $this->get($this->start($response->json('url')))->assertOk()->streamedContent();
    }

    public function test_every_press_makes_a_new_link(): void
    {
        [$performance] = $this->recorded();
        $crew = $this->technician();

        $first = $this->actingAs($crew)->postJson($this->storeUrl($performance))->json('url');
        $second = $this->actingAs($crew)->postJson($this->storeUrl($performance))->json('url');

        $this->assertNotSame($first, $second);
        $this->assertSame(2, MagicLink::query()->count());
    }

    public function test_the_crew_behind_the_night_may_make_one_too(): void
    {
        // Being on the staff in any role opens the night's page, and the
        // recording comes with it — the bar as much as the stage.
        [$performance] = $this->recorded();
        $bar = User::factory()->create();
        $performance->staff()->attach($bar, ['role' => PerformanceStaffRole::Bar->value]);

        $this->actingAs($bar)->postJson($this->storeUrl($performance))->assertCreated();
    }

    public function test_the_author_of_an_approved_plan_can_make_a_link(): void
    {
        [$performance] = $this->recorded();
        $author = User::factory()->create();
        TechnicalPlan::factory()->approved()->for($performance)->for($author, 'user')->create();

        $this->actingAs($author)->postJson($this->storeUrl($performance))->assertCreated();
    }

    /**
     * Anybody with a login can file a plan against any night, so filing one
     * must not open the video.
     *
     * @return array<string, array{TechnicalPlanStatus}>
     */
    public static function unapprovedStatuses(): array
    {
        return [
            'draft' => [TechnicalPlanStatus::Draft],
            'submitted' => [TechnicalPlanStatus::Submitted],
            'archived without approval' => [TechnicalPlanStatus::Archived],
        ];
    }

    #[DataProvider('unapprovedStatuses')]
    public function test_the_author_of_an_unapproved_plan_is_refused(TechnicalPlanStatus $status): void
    {
        [$performance] = $this->recorded();
        $author = User::factory()->create();
        TechnicalPlan::factory()->for($performance)->for($author, 'user')->create(['status' => $status]);

        $this->actingAs($author)->postJson($this->storeUrl($performance))->assertForbidden();

        $this->assertSame(0, MagicLink::query()->count());
    }

    public function test_somebody_unconnected_to_the_night_is_refused(): void
    {
        [$performance] = $this->recorded();

        $this->actingAs(User::factory()->create())->postJson($this->storeUrl($performance))->assertForbidden();
    }

    public function test_a_guest_cannot_make_a_link(): void
    {
        [$performance] = $this->recorded();

        $this->post($this->storeUrl($performance))->assertRedirect(route('login'));

        $this->assertSame(0, MagicLink::query()->count());
    }

    public function test_a_night_with_no_recording_has_no_link_to_make(): void
    {
        $this->actingAs($this->technician())
            ->postJson($this->storeUrl(Performance::factory()->create()))
            ->assertNotFound();
    }

    public function test_no_library_configured_refuses(): void
    {
        [$performance] = $this->recorded();
        config()->set('services.jellyfin.url', '');

        $this->actingAs($this->technician())->postJson($this->storeUrl($performance))->assertForbidden();
    }

    /**
     * Recordings arrive after the show, by when the daily job has archived the
     * plan.
     */
    public function test_approval_survives_archiving(): void
    {
        [$performance] = $this->recorded();
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->for($performance)->for($author, 'user')->create();

        $plan->update(['status' => TechnicalPlanStatus::Archived]);

        $this->assertTrue($author->can('createRecordingDownloadLink', $performance));
    }

    public function test_a_technician_approving_the_plan_grants_access(): void
    {
        [$performance] = $this->recorded();
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->submitted()->for($performance)->for($author, 'user')->create();

        $this->actingAs($this->technician())
            ->patch(route('technical-plans.update-status', $plan), ['status' => TechnicalPlanStatus::Received->value]);

        $this->assertNotNull($plan->refresh()->approved_at);
        $this->assertTrue($author->can('createRecordingDownloadLink', $performance));
    }

    public function test_withdrawing_an_approval_withdraws_access(): void
    {
        [$performance] = $this->recorded();
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->for($performance)->for($author, 'user')->create();

        $plan->update(['status' => TechnicalPlanStatus::Submitted]);

        $this->actingAs($author)->postJson($this->storeUrl($performance))->assertForbidden();
    }

    public function test_an_approved_plan_moved_from_the_wizard_loses_its_approval(): void
    {
        [$target] = $this->recorded();
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->for($author, 'user')->create();

        app(SaveTechnicalPlan::class)->handle($plan, $this->wizardInput($plan, $target), $author, false);

        $this->assertSame($target->id, $plan->refresh()->performance_id);
        $this->assertNull($plan->approved_at);
        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->status);
        $this->assertFalse($author->can('createRecordingDownloadLink', $target));

        $activity = Activity::query()->forSubject($plan)->forEvent('status_changed')->sole();
        $this->assertSame('received', $activity->getProperty('from'));
        $this->assertSame('submitted', $activity->getProperty('to'));
        $this->assertTrue($author->is($activity->causer));
    }

    public function test_an_archived_approved_plan_moved_from_the_wizard_goes_back_to_submitted(): void
    {
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->for($author, 'user')->create();
        $plan->update(['status' => TechnicalPlanStatus::Archived]);

        app(SaveTechnicalPlan::class)->handle($plan, $this->wizardInput($plan, Performance::factory()->create()), $author, false);

        $this->assertSame(TechnicalPlanStatus::Submitted, $plan->refresh()->status);
        $this->assertNull($plan->approved_at);
    }

    public function test_an_unapproved_plan_moved_from_the_wizard_keeps_its_status(): void
    {
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->for($author, 'user')->create();

        app(SaveTechnicalPlan::class)->handle($plan, $this->wizardInput($plan, Performance::factory()->create()), $author, false);

        $this->assertSame(TechnicalPlanStatus::Draft, $plan->refresh()->status);
        $this->assertFalse(Activity::query()->forSubject($plan)->forEvent('status_changed')->exists());
    }

    public function test_saving_an_approved_plan_on_its_own_night_keeps_the_approval(): void
    {
        $author = User::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->for($author, 'user')->create();

        app(SaveTechnicalPlan::class)->handle($plan, $this->wizardInput($plan, $plan->performance), $author, false);

        $this->assertNotNull($plan->refresh()->approved_at);
        $this->assertSame(TechnicalPlanStatus::Received, $plan->status);
    }

    public function test_a_technician_moving_an_approved_plan_keeps_the_approval(): void
    {
        $target = Performance::factory()->create();
        $plan = TechnicalPlan::factory()->approved()->create();

        $plan->update(['performance_id' => $target->id]);

        $this->assertNotNull($plan->refresh()->approved_at);
    }

    public function test_the_backfill_reads_approval_out_of_the_audit_trail(): void
    {
        $approved = $this->archivedPlanWithHistory(['status_changed' => ['from' => 'submitted', 'to' => 'received']]);
        $neverApproved = $this->archivedPlanWithHistory([]);
        $withdrawn = $this->archivedPlanWithHistory([
            'status_changed' => ['from' => 'received', 'to' => 'submitted'],
        ]);
        $resubmitted = $this->archivedPlanWithHistory([
            'status_changed' => ['from' => 'submitted', 'to' => 'received'],
            'submitted' => [],
        ]);
        $received = TechnicalPlan::factory()->approved()->create();
        DB::table('technical_plans')->where('id', $received->id)->update(['approved_at' => null]);

        (require database_path('migrations/2026_11_09_173035_backfill_approved_at_on_technical_plans.php'))->up();

        $this->assertNotNull($approved->refresh()->approved_at);
        $this->assertNull($neverApproved->refresh()->approved_at);
        $this->assertNull($withdrawn->refresh()->approved_at);
        $this->assertNull($resubmitted->refresh()->approved_at);
        $this->assertNotNull($received->refresh()->approved_at);
    }

    // --- The performance page's view of it ----------------------------------

    public function test_the_resource_describes_the_file_to_whoever_may_make_a_link(): void
    {
        $this->fakeFileDetails();
        [, $recording] = $this->recorded();
        $resource = new PerformanceRecordingResource($recording);

        $this->actingAs($this->technician());
        $file = $resource->toArray(request())['file'];

        $this->assertSame('Tšikid Reas S01E04.mp4', $file['name']);
        $this->assertSame('9.0 GB', $file['sizeLabel']);
        $this->assertSame('04.04.2026', $file['addedOn']);

        $this->actingAs(User::factory()->create());
        $this->assertNull($resource->toArray(request())['file']);
    }

    public function test_the_resource_says_who_gets_the_button(): void
    {
        [, $recording] = $this->recorded();
        $resource = new PerformanceRecordingResource($recording);

        $this->actingAs($this->technician());
        $this->assertTrue($resource->toArray(request())['canCreateDownloadLink']);
        $this->assertSame(30, $resource->toArray(request())['downloadLinkLifetimeDays']);

        $this->actingAs(User::factory()->create());
        $this->assertFalse($resource->toArray(request())['canCreateDownloadLink']);
    }

    public function test_the_file_details_are_cached(): void
    {
        $this->fakeFileDetails();
        [, $recording] = $this->recorded();
        $details = app(RecordingFileDetails::class);

        $details->for($recording);
        $details->for($recording);

        Http::assertSentCount(1);
    }

    public function test_a_library_that_is_down_leaves_the_file_details_out(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;

            throw new ConnectionException('refused');
        });
        [, $recording] = $this->recorded();

        $this->assertNull(app(RecordingFileDetails::class)->for($recording));
        $this->assertNull(app(RecordingFileDetails::class)->for($recording));

        $this->assertSame(1, $attempts, 'A library that is down should not be asked again straight away.');
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function fakeLibrary(int $status = 200, string $type = 'Episode', array $headers = []): void
    {
        Http::fake([
            'jellyfin.test/Items?*' => Http::response([
                'Items' => [['Id' => self::ITEM_ID, 'Type' => $type]],
                'TotalRecordCount' => 1,
            ]),
            'jellyfin.test/Items/*/Download' => Http::response('video-bytes', $status, $headers + [
                'Content-Type' => 'video/mp4',
                'Content-Length' => '11',
                'Content-Disposition' => 'attachment; filename="T_ikid Reas S01E04.mkv"; filename*=UTF-8\'\'T%C5%A1ikid%20Reas%20S01E04.mkv',
            ]),
        ]);
    }

    /**
     * The library describing the recording's file, as a real 10.11 server
     * answers: a server path, a size in bytes and the day it was added.
     */
    private function fakeFileDetails(): void
    {
        Http::fake([
            'jellyfin.test/Items?*' => Http::response([
                'Items' => [[
                    'Id' => self::ITEM_ID,
                    'Type' => 'Episode',
                    'DateCreated' => '2026-04-03T23:36:24.0000000Z',
                    'MediaSources' => [[
                        'Path' => '/media/shows/Tšikid reas/Tšikid Reas S01E04.mp4',
                        'Size' => 9712902453,
                    ]],
                ]],
            ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function wizardInput(TechnicalPlan $plan, Performance $performance): array
    {
        return [
            'meta' => ['performanceId' => $performance->id],
            'sound' => $plan->sound,
            'scenes' => $plan->scenes,
            'equipment' => $plan->equipment,
            'extra' => $plan->extra,
        ];
    }

    /**
     * An archived plan from before `approved_at`, with the given audit entries
     * written oldest first.
     *
     * @param  array<string, array<string, string>>  $entries  event => properties
     */
    private function archivedPlanWithHistory(array $entries): TechnicalPlan
    {
        $plan = TechnicalPlan::factory()->archived()->create();

        foreach ($entries as $event => $properties) {
            activity()->performedOn($plan)->event($event)->withProperties($properties)->log($event);
        }

        return $plan;
    }

    /**
     * @return array{0: Performance, 1: PerformanceRecording}
     */
    private function recorded(): array
    {
        $performance = Performance::factory()->create();

        return [$performance, PerformanceRecording::factory()->for($performance)->forItem(self::ITEM_ID)->create()];
    }

    /**
     * A download link for the night, as the copy button would make it.
     */
    private function link(Performance $performance, ?User $owner = null): string
    {
        return app(BuildRecordingDownloadLink::class)
            ->handle($performance, $owner ?? $this->technician(), RecordingDownloadLinkSource::Copied)
            ->url;
    }

    /**
     * Press the download page's button for a link: the signed address the
     * browser is then sent to.
     */
    private function start(string $linkUrl): string
    {
        return $this->postJson($linkUrl.'/download')->assertOk()->json('url');
    }

    /**
     * A signed address that streams the night's video, as a fresh link's
     * download page would hand it out.
     */
    private function download(Performance $performance): string
    {
        return $this->start($this->link($performance));
    }

    private function storeUrl(Performance $performance): string
    {
        return route('performances.recording.download-links.store', $performance);
    }

    private function assertSlotIsFree(): void
    {
        $lock = Cache::lock('recording-download-slot-0', 60);

        $this->assertTrue($lock->get(), 'The download slot should have been released.');

        $lock->release();
    }
}
