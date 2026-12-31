<?php

declare(strict_types=1);

namespace Tests;

use PromptIgniter\App;
use PromptIgniter\Backup;
use PromptIgniter\Csrf;
use PromptIgniter\Migrator;
use PromptIgniter\Model;
use PromptIgniter\ReadyCheck;
use PromptIgniter\Redirect;
use PromptIgniter\Router;
use PromptIgniter\Validator;
use PromptIgniter\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** The framework's own promises. If one of these fails, something in core/ broke. */
final class CoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->router->get('/_test/item/{id<\d+>}', [CoreTestController::class, 'item'], '_test.item');
        $this->app->router->post('/_test/save', [CoreTestController::class, 'save'], '_test.save');
        $this->app->router->get('/_test/form', [CoreTestController::class, 'form'], '_test.form');
        $this->app->router->post('/_test/form', [CoreTestController::class, 'submitForm'], '_test.form.submit');
        $this->app->router->get('/_test/boom', [CoreTestController::class, 'boom'], '_test.boom');
    }

    public function test_placeholders_are_passed_and_arrays_become_json(): void
    {
        $response = $this->get('/_test/item/42');

        $this->assertStatus(200, $response);
        self::assertSame('{"id":42,"path":"\/_test\/item\/42"}', $response->getContent());
        self::assertSame('/_test/item/7', $this->app->router->url('_test.item', ['id' => 7]));
    }

    public function test_unknown_pages_and_bad_placeholders_are_404(): void
    {
        $this->assertStatus(404, $this->get('/nope'));
        $this->assertStatus(404, $this->get('/_test/item/abc'));
    }

    public function test_wrong_method_is_405(): void
    {
        $response = $this->get('/_test/save');

        $this->assertStatus(405, $response);
        self::assertSame('POST', $response->headers->get('Allow'));
    }

    public function test_posts_need_a_valid_csrf_token(): void
    {
        $this->assertStatus(200, $this->post('/_test/save'));
        $this->assertStatus(419, $this->post('/_test/save', ['_token' => 'wrong']));
        $this->assertStatus(419, $this->post('/_test/save', ['_token' => ['array']]));
        $this->assertStatus(419, $this->app->handle(Request::create('/_test/save', 'POST')));
    }

    public function test_templates_escape_output_and_provide_the_csrf_field(): void
    {
        $view = new View($this->app, new Csrf($this->session), new Request());
        $twig = (new \ReflectionProperty($view, 'twig'))->getValue($view);
        $html = $twig->createTemplate('{{ text }}{{ csrf_field() }}')->render(['text' => '<script>']);

        self::assertSame(
            '&lt;script&gt;<input type="hidden" name="_token" value="' . $this->session->get('_csrf') . '">',
            $html,
        );
    }

    public function test_errors_only_show_details_in_debug_mode(): void
    {
        $log = ini_set('error_log', '/dev/null');
        try {
            self::assertStringContainsString('secret detail', (string) $this->get('/_test/boom')->getContent());

            $live = new App($this->app->root, ['debug' => false] + $this->app->config, $this->session);
            $live->router->get('/_test/boom', [CoreTestController::class, 'boom'], '_test.boom');
            $response = $live->handle(Request::create('/_test/boom'));
        } finally {
            ini_set('error_log', (string) $log);
        }

        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('secret detail', (string) $response->getContent());
    }

    public function test_invalid_forms_come_back_with_errors_and_input_but_never_passwords(): void
    {
        $page = $this->submit('/_test/form', ['email' => '"><b>nope', 'password' => 'hunter2', 'extra' => ['x']]);

        $this->assertSee('The email field must be a valid email address.', $page);
        $this->assertSee('"><b>nope', $page);
        $this->assertDontSee('hunter2', $page);
        $this->assertDontSee('must be a valid', $this->get('/_test/form'));
    }

    public function test_validated_data_is_trimmed_and_limited_to_the_rules(): void
    {
        $response = $this->post('/_test/form', ['email' => ' a@example.com ', 'password' => ' pass ', 'phone' => ' ', 'admin' => '1']);

        self::assertSame(
            ['email' => 'a@example.com', 'password' => ' pass ', 'phone' => null],
            json_decode((string) $response->getContent(), true),
        );
    }

    public function test_messages_show_once(): void
    {
        $redirect = new Redirect($this->app->router, $this->session);
        self::assertSame('/', $redirect->to('home', message: 'Saved <it>.')->headers->get('Location'));

        $this->assertSee('Saved <it>.', $this->get('/'));
        $this->assertDontSee('Saved <it>.', $this->get('/'));
    }

    public function test_looking_at_a_page_does_not_start_a_session(): void
    {
        $this->app->handle(Request::create('/'));

        self::assertFalse($this->session->isStarted());
    }

    public function test_templates_can_read_empty_model_fields(): void
    {
        $model = new class extends Model {
            protected $fillable = ['phone'];
        };

        self::assertTrue(isset($model->phone));
        self::assertNull($model->phone);
        self::assertFalse(isset($model->typo));
    }

    public function test_migrations_can_rebuild_linked_tables_but_not_break_links(): void
    {
        $dir = sys_get_temp_dir() . '/pi_' . bin2hex(random_bytes(6));
        mkdir($dir);
        $db = $this->app->database->getConnection();
        $migrator = new Migrator($this->app->database, $dir);

        try {
            file_put_contents("$dir/001.php", '<?php return function ($schema) {
                $schema->create("parents", fn ($t) => $t->id());
                $schema->create("children", function ($t) { $t->id(); $t->foreignId("parent_id")->constrained(); });
            };');
            $migrator->run();
            $db->table('parents')->insert(['id' => 1]);
            $db->table('children')->insert(['parent_id' => 1]);

            file_put_contents("$dir/002.php", '<?php return fn ($schema) => $schema->table("parents", fn ($t) => $t->foreignId("owner_id")->nullable()->constrained("parents"));');
            self::assertSame(['002'], $migrator->run());
            self::assertSame(1, $db->table('children')->count());

            file_put_contents("$dir/003.php", '<?php return fn ($schema) => $schema->getConnection()->table("parents")->delete();');
            try {
                $migrator->run();
                self::fail('A migration that breaks links should be refused.');
            } catch (\RuntimeException $e) {
                self::assertStringContainsString('003 would leave broken links', $e->getMessage());
            }
            self::assertSame(1, $db->table('parents')->count());
            self::assertSame(1, (int) $db->scalar('PRAGMA foreign_keys'));
        } finally {
            array_map(unlink(...), glob("$dir/*.php"));
            rmdir($dir);
        }
    }

    public function test_api_requests_speak_json_and_skip_the_browser_session(): void
    {
        $this->app->router->post('/api/_test', [CoreTestController::class, 'submitForm'], '_test.api');
        $this->app->router->get('/api/_test/boom', [CoreTestController::class, 'boom'], '_test.api.boom');
        $this->app->router->get('/api/_test/session', [CoreTestController::class, 'session'], '_test.api.session');
        $this->session->set('user_id', 1);
        $send = fn (string $body, string $path = '/api/_test', string $method = 'POST') => $this->app->handle(
            Request::create($path, $method, cookies: [$this->session->getName() => 'test'], server: ['CONTENT_TYPE' => 'application/json'], content: $body),
        );

        self::assertSame('{"email":"a@example.com","password":"x"}', $send('{"email":" a@example.com ","password":"x"}')->getContent());

        $invalid = $send('{"email":"no"}');
        $this->assertStatus(422, $invalid);
        self::assertSame(['email', 'password'], array_keys(json_decode((string) $invalid->getContent(), true)['error']['fields']));

        $this->assertStatus(400, $send('{broken'));
        $this->assertStatus(400, $send('"text"'));
        self::assertSame('{"error":{"message":"Page not found"}}', $send('', '/api/nope', 'GET')->getContent());
        self::assertSame('{"user_id":null}', $send('', '/api/_test/session', 'GET')->getContent());
    }

    public function test_responses_carry_security_headers(): void
    {
        foreach (['/', '/nope'] as $path) {
            self::assertSame('SAMEORIGIN', $this->get($path)->headers->get('X-Frame-Options'));
            self::assertSame('nosniff', $this->get($path)->headers->get('X-Content-Type-Options'));
        }
    }

    public function test_backups_are_complete_and_old_ones_are_removed(): void
    {
        $folder = sys_get_temp_dir() . '/pi_' . bin2hex(random_bytes(6));
        mkdir($folder);
        foreach (range(1, 14) as $day) {
            touch(sprintf('%s/2020-01-%02d_000000.sqlite', $folder, $day));
        }
        $this->app->database->getConnection()->statement('create table things as select 42 as answer');

        try {
            $file = (new Backup($this->app, $folder))->run();

            self::assertSame(42, (int) (new \PDO("sqlite:$file"))->query('select answer from things')->fetchColumn());
            self::assertCount(14, glob("$folder/*.sqlite"));
            self::assertFileDoesNotExist("$folder/2020-01-01_000000.sqlite");
        } finally {
            array_map(unlink(...), glob("$folder/*"));
            rmdir($folder);
        }
    }

    public function test_the_ready_check_finds_problems(): void
    {
        $problems = implode("\n", (new ReadyCheck($this->app))->problems());
        self::assertStringContainsString('APP_DEBUG', $problems);
        self::assertStringContainsString('APP_URL', $problems);
        self::assertStringContainsString('MAILER_DSN', $problems);

        $ready = new App($this->app->root, [
            'debug' => false,
            'url' => 'https://example.com',
            'mail' => ['dsn' => 'smtp://example.com', 'from' => 'hi@example.com'],
        ] + $this->app->config);
        (new Migrator($ready->database, $ready->root . '/app/migrations'))->run();
        self::assertSame([], (new ReadyCheck($ready))->problems());
    }

    public function test_guards_protect_only_the_routes_inside_them(): void
    {
        $this->app->router->guard(CoreTestGuard::class, function (Router $router): void {
            $router->get('/_test/inside/{id<\d+>}', [CoreTestController::class, 'item'], '_test.inside');
        });
        $this->app->router->get('/_test/outside/{id<\d+>}', [CoreTestController::class, 'item'], '_test.outside');

        $this->assertStatus(403, $this->get('/_test/inside/1'));
        $this->assertStatus(200, $this->get('/_test/inside/1?key=yes'));
        $this->assertStatus(200, $this->get('/_test/outside/1'));
    }

    public function test_migrations_run_once_in_order(): void
    {
        $dir = sys_get_temp_dir() . '/pi_' . bin2hex(random_bytes(6));
        mkdir($dir);
        file_put_contents("$dir/002_add.php", '<?php return fn ($schema) => $schema->table("things", fn ($t) => $t->string("name")->nullable());');
        file_put_contents("$dir/001_create.php", '<?php return fn ($schema) => $schema->create("things", fn ($t) => $t->id());');

        try {
            $migrator = new Migrator($this->app->database, $dir);
            self::assertSame(['001_create', '002_add'], $migrator->run());
            self::assertSame([], $migrator->run());
            self::assertTrue($this->app->database->getConnection()->getSchemaBuilder()->hasColumn('things', 'name'));
        } finally {
            array_map(unlink(...), glob("$dir/*.php"));
            rmdir($dir);
        }
    }
}

final class CoreTestGuard
{
    public function check(Request $request): ?Response
    {
        return $request->query->get('key') === 'yes' ? null : new Response('No', 403);
    }
}

final class CoreTestController
{
    public function item(int $id, Request $request): array
    {
        return ['id' => $id, 'path' => $request->getPathInfo()];
    }

    public function save(): string
    {
        return 'saved';
    }

    public function form(View $view): string
    {
        $twig = (new \ReflectionProperty($view, 'twig'))->getValue($view);

        return $twig->createTemplate(
            "{% import 'forms.twig' as form %}{{ form.input('email', 'Email') }}{{ form.input('password', 'Password') }}",
        )->render();
    }

    public function submitForm(Request $request, Validator $validator): array
    {
        return $validator->validate($request, [
            'email' => 'required|email',
            'password' => 'required',
            'phone' => 'nullable|string',
        ]);
    }

    public function session(\Symfony\Component\HttpFoundation\Session\SessionInterface $session): array
    {
        return ['user_id' => $session->get('user_id')];
    }

    public function boom(): never
    {
        throw new \RuntimeException('secret detail');
    }
}
