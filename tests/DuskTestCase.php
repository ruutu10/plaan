<?php

namespace Tests;

use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Collection;
use Laravel\Dusk\Dusk;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;

/**
 * The browser tests: a real Chrome clicking through the app as Sail (or CI)
 * serves it, against the environment in .env.dusk.local.
 *
 * The app under test runs in a process of its own. A fake set up here —
 * Mail::fake(), Http::fake(), Queue::fake() — never reaches it, and neither does
 * Tests\TestCase's guard against stray requests. What the browser does is
 * checked through the page and the database the two processes share.
 */
abstract class DuskTestCase extends BaseTestCase
{
    use DatabaseTruncation;

    /**
     * Rows the migrations write, which no factory can put back: the roles and
     * the permissions they carry. Truncating them would leave every account
     * without a role to be given.
     *
     * @var array<int, string>
     */
    protected array $exceptTables = ['roles', 'permissions', 'role_has_permissions'];

    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        static::refuseViteDevServer();
        static::ensureDatabaseFileExists();

        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Selectors written as @name match the data-test attributes the
        // components already carry, rather than a second set of dusk="" ones.
        Dusk::selectorHtmlAttribute('data-test');
    }

    /**
     * Dusk keeps one browser for a whole test class, and with it the cookies
     * and localStorage the last test left behind: a signed-in session, or the
     * wizard's copy of an unsaved plan, which the next test would open onto.
     * Each test gets a fresh browser instead.
     */
    protected function tearDown(): void
    {
        static::closeAll();

        parent::tearDown();
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * A user holding the technician role, which carries the house-wide
     * permissions that see past team boundaries.
     */
    protected function technician(): User
    {
        return User::factory()->create()->assignRole('technician');
    }

    /**
     * A message from the interface's own text in resources/js/locales/et, by
     * the same dotted key the Vue page passes to `$t()`, with `{name}`
     * placeholders filled in. The browser shows this text, not lang/et.
     *
     * @param  array<string, string|int>  $replace
     */
    protected function uiText(string $key, array $replace = []): string
    {
        [$file, $path] = explode('.', $key, 2);

        $messages = json_decode(
            (string) file_get_contents(dirname(__DIR__)."/resources/js/locales/et/{$file}.json"),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $message = data_get($messages, $path);

        if (! is_string($message)) {
            throw new RuntimeException("No interface text for {$key}.");
        }

        foreach ($replace as $name => $value) {
            $message = str_replace('{'.$name.'}', (string) $value, $message);
        }

        return $message;
    }

    /**
     * With `npm run dev` running, the page asks a Vite server on the host's
     * localhost for its scripts. The browser in the Selenium container cannot
     * reach that, so every page would come up blank and every test would fail
     * for a reason it does not name.
     */
    private static function refuseViteDevServer(): void
    {
        if (file_exists(dirname(__DIR__).'/public/hot')) {
            throw new RuntimeException(
                'The Vite dev server is running (public/hot exists). Stop `npm run dev` '
                .'and run `npm run build`: the browser tests use the built assets.'
            );
        }
    }

    /**
     * The SQLite file the test process and the served app share. It has to
     * exist before the first migration runs. The path matches DB_DATABASE in
     * .env.dusk.local and the one the CI workflow writes.
     */
    private static function ensureDatabaseFileExists(): void
    {
        $path = dirname(__DIR__).'/database/dusk.sqlite';

        if (! file_exists($path)) {
            touch($path);
        }
    }
}
