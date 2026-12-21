<?php

namespace AndreasElia\PostmanGenerator\Tests\Feature;

use AndreasElia\PostmanGenerator\Tests\Fixtures\CollectionHelpersTrait;
use AndreasElia\PostmanGenerator\Tests\Fixtures\ExampleValuesFormRequest;
use AndreasElia\PostmanGenerator\Tests\TestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

class ExportPostmanTest extends TestCase
{
    use CollectionHelpersTrait;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('api-postman.filename', 'test.json');

        Storage::disk()->deleteDirectory('postman');
    }

    #[DataProvider('providerFormDataEnabled')]
    public function test_standard_export_works(bool $formDataEnabled)
    {
        config()->set('api-postman.enable_formdata', $formDataEnabled);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $routes = $this->exportableRoutes();

        $collectionItems = $collection['item'];

        $totalCollectionItems = $this->countCollectionItems($collection['item']);

        $this->assertEquals(count($routes), $totalCollectionItems);

        foreach ($routes as $route) {
            $methods = $route->methods();

            $collectionRoutes = Arr::where($collectionItems, function ($item) use ($route) {
                return $item['name'] == $route->uri();
            });

            $collectionRoute = Arr::first($collectionRoutes);

            if (! in_array($collectionRoute['request']['method'], $methods)) {
                $methods = collect($collectionRoutes)->pluck('request.method')->toArray();
            }

            $this->assertNotNull($collectionRoute);
            $this->assertTrue(in_array($collectionRoute['request']['method'], $methods));
        }
    }

    #[DataProvider('providerFormDataEnabled')]
    public function test_bearer_export_works(bool $formDataEnabled)
    {
        config()->set('api-postman.enable_formdata', $formDataEnabled);

        $this->artisan('export:postman --bearer=1234567890')->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $routes = $this->exportableRoutes();

        $collectionVariables = $collection['variable'];

        foreach ($collectionVariables as $variable) {
            if ($variable['key'] != 'token') {
                continue;
            }

            $this->assertEquals($variable['value'], '1234567890');
        }

        $this->assertCount(2, $collectionVariables);

        $totalCollectionItems = $this->countCollectionItems($collection['item']);

        $this->assertEquals(count($routes), $totalCollectionItems);

        foreach ($routes as $route) {
            $methods = $route->methods();

            $collectionRoutes = Arr::where($collection['item'], function ($item) use ($route) {
                return $item['name'] == $route->uri();
            });

            $collectionRoute = Arr::first($collectionRoutes);

            if (! in_array($collectionRoute['request']['method'], $methods)) {
                $methods = collect($collectionRoutes)->pluck('request.method')->toArray();
            }

            $this->assertNotNull($collectionRoute);
            $this->assertTrue(in_array($collectionRoute['request']['method'], $methods));
        }
    }

    #[DataProvider('providerFormDataEnabled')]
    public function test_basic_export_works(bool $formDataEnabled)
    {
        config()->set('api-postman.enable_formdata', $formDataEnabled);

        $this->artisan('export:postman --basic=username:password1234')->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $routes = $this->exportableRoutes();

        $collectionVariables = $collection['variable'];

        foreach ($collectionVariables as $variable) {
            if ($variable['key'] != 'token') {
                continue;
            }

            $this->assertEquals($variable['value'], 'username:password1234');
        }

        $this->assertCount(2, $collectionVariables);

        $totalCollectionItems = $this->countCollectionItems($collection['item']);

        $this->assertEquals(count($routes), $totalCollectionItems);

        foreach ($routes as $route) {
            $methods = $route->methods();

            $collectionRoutes = Arr::where($collection['item'], function ($item) use ($route) {
                return $item['name'] == $route->uri();
            });

            $collectionRoute = Arr::first($collectionRoutes);

            if (! in_array($collectionRoute['request']['method'], $methods)) {
                $methods = collect($collectionRoutes)->pluck('request.method')->toArray();
            }

            $this->assertNotNull($collectionRoute);
            $this->assertTrue(in_array($collectionRoute['request']['method'], $methods));
        }
    }

    #[DataProvider('providerFormDataEnabled')]
    public function test_structured_export_works(bool $formDataEnabled)
    {
        config([
            'api-postman.structured' => true,
            'api-postman.enable_formdata' => $formDataEnabled,
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $routes = $this->exportableRoutes();

        $totalCollectionItems = $this->countCollectionItems($collection['item']);

        $this->assertEquals(count($routes), $totalCollectionItems);
    }

    public function test_rules_printing_export_works()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.print_rules' => true,
            'api-postman.rules_to_human_readable' => false,
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeWithFormRequest')
            ->first();

        $fields = collect($targetRequest['request']['body']['urlencoded']);
        $this->assertCount(1, $fields->where('key', 'field_1')->where('description', 'required'));
        $this->assertCount(1, $fields->where('key', 'field_2')->where('description', 'required, integer'));
        $this->assertCount(1, $fields->where('key', 'field_5')->where('description', 'required, integer, max:30, min:1'));
        $this->assertCount(1, $fields->where('key', 'field_6')->where('description', 'in:"1","2","3"'));
        $this->assertCount(1, $fields->where('key', 'field_10')->where('description', 'required'));
    }

    public function test_rules_printing_get_export_works()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.print_rules' => true,
            'api-postman.rules_to_human_readable' => false,
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $this->assertTrue(true);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/getWithFormRequest')
            ->first();

        $this->assertEqualsCanonicalizing([
            'raw' => '{{base_url}}/example/getWithFormRequest',
            'host' => [
                '{{base_url}}',
            ],
            'path' => [
                'example',
                'getWithFormRequest',
            ],
            'variable' => [],
        ], array_slice($targetRequest['request']['url'], 0, 4));

        $fields = collect($targetRequest['request']['url']['query']);
        $this->assertCount(1, $fields->where('key', 'field_1')->where('description', 'required'));
        $this->assertCount(1, $fields->where('key', 'field_2')->where('description', 'required, integer'));
        $this->assertCount(1, $fields->where('key', 'field_5')->where('description', 'required, integer, max:30, min:1'));
        $this->assertCount(1, $fields->where('key', 'field_6')->where('description', 'in:"1","2","3"'));

        // Check for the required structure of the get request query
        foreach ($fields as $field) {
            $this->assertEqualsCanonicalizing([
                'key' => $field['key'],
                'value' => null,
                'disabled' => false,
                'description' => $field['description'],
            ], $field);
        }
    }

    public function test_rules_printing_export_to_human_readable_works()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.print_rules' => true,
            'api-postman.rules_to_human_readable' => true,
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeWithFormRequest')
            ->first();

        $fields = collect($targetRequest['request']['body']['urlencoded']);
        $this->assertCount(1, $fields->where('key', 'field_1')->where('description', 'The field 1 field is required.'));
        $this->assertCount(1, $fields->where('key', 'field_2')->where('description', 'The field 2 field is required., The field 2 field must be an integer.'));
        $this->assertCount(1, $fields->where('key', 'field_3')->where('description', '(Optional), The field 3 field must be an integer.'));
        $this->assertCount(1, $fields->where('key', 'field_4')->where('description', '(Nullable), The field 4 field must be an integer.'));
        // the below fails locally, but passes on GitHub actions?
        $this->assertCount(1, $fields->where('key', 'field_5')->where('description', 'The field 5 field is required., The field 5 field must be an integer., The field 5 field must not be greater than 30., The field 5 field must be at least 1.'));

        /** This looks bad, but this is the default message in lang/en/validation.php, you can update to:.
         *
         * "'in' => 'The selected :attribute is invalid. Allowable values: :values',"
         **/
        $this->assertCount(1, $fields->where('key', 'field_6')->where('description', 'The selected field 6 is invalid.'));
        $this->assertCount(1, $fields->where('key', 'field_7')->where('description', 'The field 7 field is required.'));
        $this->assertCount(1, $fields->where('key', 'field_8')->where('description', 'The field 8 field must be uppercase.'));
        $this->assertCount(1, $fields->where('key', 'field_9')->where('description', 'The field 9 field is required., The field 9 field must be a string.'));
        $this->assertCount(1, $fields->where('key', 'field_10')->where('description', 'The field 10 field is required.'));
    }

    public function test_event_export_works()
    {
        $eventScriptPath = 'tests/Fixtures/ExampleEvent.js';

        config([
            'api-postman.prerequest_script' => $eventScriptPath,
            'api-postman.test_script' => $eventScriptPath,
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['event']);

        $events = $collection
            ->whereIn('listen', ['prerequest', 'test'])
            ->all();

        $this->assertCount(2, $events);

        $content = file_get_contents($eventScriptPath);

        foreach ($events as $event) {
            $this->assertEquals($event['script']['exec'], $content);
        }
    }

    public function test_php_doc_comment_export()
    {
        config([
            'api-postman.include_doc_comments' => true,
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/phpDocRoute')
            ->first();

        $this->assertSame('This is the php doc route. Which is also multi-line. and has a blank line.', $targetRequest['request']['description']);
    }

    public function test_uri_is_correct()
    {
        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/phpDocRoute')
            ->first();

        $this->assertEquals($targetRequest['name'], 'example/phpDocRoute');
        $this->assertEquals($targetRequest['request']['url']['raw'], '{{base_url}}/example/phpDocRoute');
    }

    public function test_api_resource_routes_set_parameters_correctly_with_hyphens()
    {
        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/users/{user}/audit-logs/{audit_log}')
            ->where('request.method', 'PATCH')
            ->first();

        $this->assertEquals($targetRequest['name'], 'example/users/{user}/audit-logs/{audit_log}');
        $this->assertEquals($targetRequest['request']['url']['raw'], '{{base_url}}/example/users/:user/audit-logs/:audit_log');
    }

    public function test_api_resource_routes_set_parameters_correctly_with_underscores()
    {
        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/users/{user}/other_logs/{other_log}')
            ->where('request.method', 'PATCH')
            ->first();

        $this->assertEquals($targetRequest['name'], 'example/users/{user}/other_logs/{other_log}');
        $this->assertEquals($targetRequest['request']['url']['raw'], '{{base_url}}/example/users/:user/other_logs/:other_log');
    }

    public function test_api_resource_routes_set_parameters_correctly_with_camel_case()
    {
        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/users/{user}/someLogs/{someLog}')
            ->where('request.method', 'PATCH')
            ->first();

        $this->assertEquals($targetRequest['name'], 'example/users/{user}/someLogs/{someLog}');
        $this->assertEquals($targetRequest['request']['url']['raw'], '{{base_url}}/example/users/:user/someLogs/:someLog');
    }

    public function test_auth_header_is_only_added_to_routes_with_auth_middleware()
    {
        $this->artisan('export:postman --bearer=1234567890')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $securedRequest = $collection->where('name', 'example/secured')->first();
        $sanctumRequest = $collection->where('name', 'example/sanctum')->first();
        $publicRequest = $collection->where('name', 'example/index')->first();

        $this->assertContains(['key' => 'Authorization', 'value' => 'Bearer 1234567890'], $securedRequest['request']['header']);
        $this->assertContains(['key' => 'Authorization', 'value' => 'Bearer 1234567890'], $sanctumRequest['request']['header']);
        $this->assertNotContains('Authorization', array_column($publicRequest['request']['header'], 'key'));
    }

    public function test_configured_auth_is_used_when_no_option_is_given()
    {
        config()->set('api-postman.authentication', ['method' => 'bearer', 'token' => 'config-token']);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $securedRequest = collect($collection['item'])->where('name', 'example/secured')->first();

        $this->assertContains(['key' => 'Authorization', 'value' => 'Bearer config-token'], $securedRequest['request']['header']);
        $this->assertContains(['key' => 'token', 'value' => 'config-token'], $collection['variable']);
    }

    public function test_auth_option_overrides_configured_auth()
    {
        config()->set('api-postman.authentication', ['method' => 'basic', 'token' => 'username:password1234']);

        $this->artisan('export:postman --bearer=1234567890')->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $securedRequest = collect($collection['item'])->where('name', 'example/secured')->first();

        $this->assertContains(['key' => 'Authorization', 'value' => 'Bearer 1234567890'], $securedRequest['request']['header']);
        $this->assertContains(['key' => 'token', 'value' => '1234567890'], $collection['variable']);
    }

    public function test_auth_method_without_token_uses_token_variable()
    {
        config()->set('api-postman.authentication', ['method' => 'bearer', 'token' => null]);

        $this->artisan('export:postman')
            ->expectsOutput('No authentication token configured, the {{token}} collection variable will be used instead.')
            ->assertExitCode(0);

        $collection = json_decode(Storage::get('postman/'.config('api-postman.filename')), true);

        $securedRequest = collect($collection['item'])->where('name', 'example/secured')->first();

        $this->assertContains(['key' => 'Authorization', 'value' => 'Bearer {{token}}'], $securedRequest['request']['header']);
        $this->assertContains(['key' => 'token', 'value' => ''], $collection['variable']);
    }

    public function test_unsupported_auth_method_throws_a_clear_exception()
    {
        config()->set('api-postman.authentication', ['method' => 'oauth', 'token' => 'abc']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported authentication method [oauth], use bearer or basic.');

        $this->artisan('export:postman');
    }

    public function test_url_variables_are_set_for_route_parameters()
    {
        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/users/{user}/audit-logs/{audit_log}')
            ->where('request.method', 'PATCH')
            ->first();

        $this->assertEquals([
            ['key' => 'user', 'value' => ''],
            ['key' => 'audit_log', 'value' => ''],
        ], $targetRequest['request']['url']['variable']);

        $optionalRequest = $collection
            ->where('name', 'example/optional/{id?}')
            ->first();

        $this->assertEquals('{{base_url}}/example/optional/:id', $optionalRequest['request']['url']['raw']);
        $this->assertEquals([['key' => 'id', 'value' => '']], $optionalRequest['request']['url']['variable']);
    }

    public function test_export_message_shows_path_on_configured_disk()
    {
        $path = Storage::disk(config('api-postman.disk'))->path('postman/'.config('api-postman.filename'));

        $this->artisan('export:postman')
            ->expectsOutput('Postman Collection Exported: '.$path)
            ->assertExitCode(0);
    }

    public function test_json_body_mode_export_works()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.body_mode' => 'json',
            'api-postman.formdata' => [
                'field_1' => 'value_1',
            ],
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeWithFormRequest')
            ->first();

        $this->assertEquals('raw', $targetRequest['request']['body']['mode']);
        $this->assertEquals('json', $targetRequest['request']['body']['options']['raw']['language']);

        $body = json_decode($targetRequest['request']['body']['raw'], true);

        $this->assertSame('value_1', $body['field_1']);
        $this->assertSame(1, $body['field_2']);
        $this->assertSame(1, $body['field_5']);
        $this->assertSame('1', $body['field_6']);
        $this->assertSame('', $body['field_8']);
        $this->assertSame('string', $body['field_9']);
        $this->assertSame('', $body['field_10']);
    }

    public function test_json_body_mode_builds_nested_structures_from_the_rules()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.body_mode' => 'json',
            'api-postman.formdata' => [
                'user.email' => 'jane@example.com',
            ],
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeNested')
            ->first();

        $this->assertEquals('raw', $targetRequest['request']['body']['mode']);

        $this->assertSame([
            'user' => [
                'name' => 'string',
                'email' => 'jane@example.com',
            ],
            'items' => [
                [
                    'price' => 0,
                    'quantity' => 1,
                ],
            ],
            'tags' => ['string'],
            'status' => 'draft',
            'published_at' => '2026-01-01',
            'active' => true,
        ], json_decode($targetRequest['request']['body']['raw'], true));
    }

    public function test_json_body_mode_example_values_pass_the_validation_rules()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.body_mode' => 'json',
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeValues')
            ->first();

        $body = json_decode($targetRequest['request']['body']['raw'], true);

        $this->assertSame([
            'starts_on' => '2026-01-01',
            'starts_at' => '2026-01-01 00:00:00',
            'size' => 'small,medium',
            'nickname' => 'say "hi"',
            'status' => 'draft',
        ], $body);

        $validator = validator($body, (new ExampleValuesFormRequest)->rules());

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->all()));
    }

    public function test_auto_body_mode_picks_the_mode_from_the_rules()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.body_mode' => 'auto',
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $flatRequest = $collection->where('name', 'example/storeWithFormRequest')->first();
        $nestedRequest = $collection->where('name', 'example/storeNested')->first();
        $uploadRequest = $collection->where('name', 'example/upload')->first();

        $this->assertEquals('urlencoded', $flatRequest['request']['body']['mode']);
        $this->assertEquals('raw', $nestedRequest['request']['body']['mode']);
        $this->assertEquals('formdata', $uploadRequest['request']['body']['mode']);

        $fields = collect($uploadRequest['request']['body']['formdata']);

        $this->assertCount(1, $fields->where('key', 'title')->where('type', 'text'));
        $this->assertCount(1, $fields->where('key', 'avatar')->where('type', 'file')->where('src', ''));
    }

    public function test_formdata_body_mode_export_works()
    {
        config([
            'api-postman.enable_formdata' => true,
            'api-postman.body_mode' => 'formdata',
            'api-postman.formdata' => [
                'field_1' => 'value_1',
            ],
        ]);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeWithFormRequest')
            ->first();

        $this->assertEquals('formdata', $targetRequest['request']['body']['mode']);

        $fields = collect($targetRequest['request']['body']['formdata']);

        $this->assertCount(10, $fields);
        $this->assertCount(10, $fields->where('type', 'text'));
        $this->assertCount(1, $fields->where('key', 'field_1')->where('value', 'value_1'));
    }

    public function test_urlencoded_fields_keep_the_text_type()
    {
        config()->set('api-postman.enable_formdata', true);

        $this->artisan('export:postman')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeWithFormRequest')
            ->first();

        $this->assertEquals('urlencoded', $targetRequest['request']['body']['mode']);

        $fields = collect($targetRequest['request']['body']['urlencoded']);

        $this->assertCount(10, $fields);
        $this->assertCount(10, $fields->where('type', 'text'));
    }

    public function test_body_mode_option_overrides_the_configured_mode()
    {
        config()->set('api-postman.enable_formdata', true);

        $this->artisan('export:postman --body-mode=json')->assertExitCode(0);

        $collection = collect(json_decode(Storage::get('postman/'.config('api-postman.filename')), true)['item']);

        $targetRequest = $collection
            ->where('name', 'example/storeWithFormRequest')
            ->first();

        $this->assertEquals('raw', $targetRequest['request']['body']['mode']);
    }

    public function test_unsupported_body_mode_throws_a_clear_exception()
    {
        config()->set('api-postman.body_mode', 'xml');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported body mode [xml], use urlencoded, formdata, json or auto.');

        $this->artisan('export:postman');
    }

    public static function providerFormDataEnabled(): array
    {
        return [
            [
                false,
            ],
            [
                true,
            ],
        ];
    }
}
