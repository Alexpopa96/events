<?php

namespace Tests\Feature;

use App\Models\AssistantMessage;
use App\Models\ClientEvent;
use App\Models\User;
use App\Support\Assistant\Model;
use App\Support\Assistant\Tools;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PlanningAssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private ClientEvent $event;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 2]);

        $this->client = User::factory()->create();
        $this->client->givePermissionTo(Permission::findOrCreate('submit quote request'));
        $this->event = ClientEvent::create(['user_id' => $this->client->id, 'event_type' => 'nunta']);
        $this->event->update(['plus_at' => now()]);
    }

    /** A model that asks for the checklist, then answers. */
    private function fakeModel(bool $fails = false): object
    {
        $model = new class($fails) implements Model
        {
            public array $requests = [];

            public function __construct(private bool $fails) {}

            public function turn(string $system, array $tools, array $messages, Closure $onText): array
            {
                if ($this->fails) {
                    throw new RuntimeException('down');
                }

                $this->requests[] = $messages;

                if (count($this->requests) === 1) {
                    return ['stop' => 'tool_use', 'content' => [], 'calls' => [['id' => 't1', 'name' => 'get_checklist', 'input' => []]]];
                }

                $onText('Începe cu bugetul.');

                return ['stop' => 'end_turn', 'content' => [], 'calls' => []];
            }
        };

        $this->app->instance(Model::class, $model);

        return $model;
    }

    private function ask(string $message = 'Ce am de făcut?')
    {
        return $this->actingAs($this->client)->postJson(route('planning.assistant.send'), ['message' => $message]);
    }

    public function test_it_answers_using_the_event_data_and_keeps_the_conversation(): void
    {
        $model = $this->fakeModel();

        $stream = $this->ask()->assertOk()->streamedContent();

        $this->assertStringContainsString('Începe cu bugetul.', $stream);
        $this->assertStringContainsString('event: done', $stream);
        $this->assertStringContainsString('Stabiliți bugetul', $model->requests[1][2]['content'][0]['content']);
        $this->assertSame(['user', 'assistant'], AssistantMessage::orderBy('id')->pluck('role')->all());
    }

    public function test_the_panel_gets_the_conversation_and_can_clear_it(): void
    {
        $this->fakeModel();
        $this->ask()->streamedContent();

        $this->actingAs($this->client)->getJson(route('planning.assistant'))
            ->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('remaining', 1);

        $this->actingAs($this->client)->delete(route('planning.assistant.clear'))->assertNoContent();
        $this->actingAs($this->client)->getJson(route('planning.assistant'))->assertJsonCount(0, 'messages');
    }

    public function test_the_daily_limit_survives_clearing_the_chat(): void
    {
        $this->fakeModel();

        $this->ask()->assertOk()->streamedContent();
        $this->ask()->assertOk()->streamedContent();
        $this->actingAs($this->client)->delete(route('planning.assistant.clear'));

        $this->ask()->assertStatus(429);
    }

    public function test_a_failed_answer_does_not_count(): void
    {
        $this->fakeModel(fails: true);

        $this->assertStringContainsString('event: failed', $this->ask()->streamedContent());
        $this->assertSame(0, AssistantMessage::count());
    }

    public function test_guest_names_and_phones_are_never_sent(): void
    {
        $this->event->guests()->create(['name' => 'Ion Popescu', 'phone' => '0722000000', 'party_size' => 2]);

        $result = json_encode((new Tools($this->client, $this->event))->run('get_guests', []));

        $this->assertStringContainsString('"people_invited":2', $result);
        $this->assertStringNotContainsString('Ion', $result);
        $this->assertStringNotContainsString('0722', $result);
    }

    public function test_it_needs_eveniment_plus(): void
    {
        $this->event->update(['plus_at' => null]);

        $this->actingAs($this->client)->getJson(route('planning.assistant'))->assertForbidden();
        $this->ask()->assertForbidden();
        $this->assertSame(0, AssistantMessage::count());
    }

    public function test_it_is_hidden_without_a_key(): void
    {
        config(['services.anthropic.key' => null]);

        $this->actingAs($this->client)->get(route('planning.assistant'))->assertNotFound();
        $this->ask()->assertNotFound();
    }
}
