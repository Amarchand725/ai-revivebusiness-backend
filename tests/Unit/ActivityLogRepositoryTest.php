<?php

namespace Tests\Unit;

use App\DTOs\RequestParams;
use App\Repositories\Eloquents\ActivityLogRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject');
            $table->string('event')->nullable();
            $table->nullableMorphs('causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });
    }

    public function test_activity_page_eager_loads_subjects_and_causers_without_per_row_queries(): void
    {
        $subjectId = DB::table('users')->insertGetId(['name' => 'Subject user']);
        $causerIds = [];

        for ($i = 1; $i <= 10; $i++) {
            $causerIds[] = DB::table('users')->insertGetId(['name' => "Causer {$i}"]);
        }

        foreach ($causerIds as $index => $causerId) {
            DB::table('activity_log')->insert([
                'log_name' => 'test',
                'description' => 'Updated record',
                'subject_type' => 'App\\Models\\User',
                'subject_id' => $subjectId,
                'event' => 'updated',
                'causer_type' => 'App\\Models\\User',
                'causer_id' => $causerId,
                'properties' => json_encode(['attributes' => ['name' => 'Updated name']]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $repository = new ActivityLogRepository(new Activity());
        DB::enableQueryLog();
        $result = $repository->getAll(new RequestParams(perPage: 10))->response()->getData(true);
        $queries = array_values(array_filter(DB::getQueryLog(), fn ($query) =>
            str_contains($query['query'], 'from "activity_log"') ||
            str_contains($query['query'], 'from "users"')
        ));
        DB::disableQueryLog();

        $this->assertCount(10, $result['data']);
        $this->assertCount(4, $queries, implode("\n", array_column($queries, 'query')));
        $this->assertSame('Causer 10', $result['data'][0]['causer']['name']);
        $this->assertSame($subjectId, $result['data'][0]['subject']['id']);
        $this->assertSame('Updated name', $result['data'][0]['properties']['attributes']['name']);
    }
}
