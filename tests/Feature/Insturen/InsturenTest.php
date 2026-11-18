<?php

namespace Tests\Feature\Insturen;

use App\Enums\ItemType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Enums\UploadStatus;
use App\Events\InboxUpdated;
use App\Livewire\Insturen\Inbox;
use App\Models\RundownHour;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InsturenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Event::fake([InboxUpdated::class]);
    }

    private function reporter(): User
    {
        return User::factory()->role(Role::Verslaggever)->create();
    }

    private function createSubmission(User $user, array $sizes): array
    {
        $response = $this->actingAs($user)->postJson(route('insturen.items.store'), [
            'title' => 'Aankomst Calais',
            'context' => 'Interview met teamleider',
            'files' => collect($sizes)->map(fn ($s, $i) => ['name' => "f$i.mp3", 'size' => $s, 'type' => 'audio/mpeg', 'duration' => 90])->all(),
        ])->assertCreated();

        return $response->json();
    }

    public function test_page_is_for_reporters_only(): void
    {
        $this->actingAs(User::factory()->role(Role::Redactie)->create())->get(route('insturen.create'))->assertForbidden();
        $this->actingAs($this->reporter())->get(route('insturen.create'))->assertOk()->assertSee('Insturen');
    }

    public function test_rejects_non_media_and_too_large_files(): void
    {
        $this->actingAs($this->reporter())->postJson(route('insturen.items.store'), [
            'title' => 'x', 'files' => [['name' => 'a.exe', 'size' => 10, 'type' => 'application/x-msdownload']],
        ])->assertUnprocessable();
    }

    public function test_chunked_upload_resumes_and_completes_submission(): void
    {
        $user = $this->reporter();
        $created = $this->createSubmission($user, [10, 4]);
        [$a, $b] = array_column($created['files'], 'key');

        // Eerste stukje van bestand A.
        $this->actingAs($user)->call('PATCH', route('insturen.uploads.chunk', $a), [], [], [], ['HTTP_X_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream'], '0123')
            ->assertOk()->assertJsonPath('received', 4);

        // Verbinding weg: verkeerde offset geeft 409 met de echte stand.
        $this->actingAs($user)->call('PATCH', route('insturen.uploads.chunk', $a), [], [], [], ['HTTP_X_OFFSET' => '0'], '0123')
            ->assertStatus(409)->assertJsonPath('received', 4);

        $this->actingAs($user)->getJson(route('insturen.uploads.status', $a))->assertJsonPath('received', 4);

        $this->actingAs($user)->call('PATCH', route('insturen.uploads.chunk', $a), [], [], [], ['HTTP_X_OFFSET' => '4'], '456789')
            ->assertOk()->assertJsonPath('complete', true);

        $submission = Submission::first();
        $this->assertSame(SubmissionStatus::Uploading, $submission->status);

        $this->actingAs($user)->call('PATCH', route('insturen.uploads.chunk', $b), [], [], [], ['HTTP_X_OFFSET' => '0'], 'abcd')->assertOk();

        $this->assertSame(SubmissionStatus::New, $submission->fresh()->status);
        $file = $submission->files()->where('upload_key', $a)->first();
        $this->assertSame(UploadStatus::Complete, $file->upload_status);
        $this->assertSame('0123456789', Storage::disk('local')->get($file->path));
        Event::assertDispatched(InboxUpdated::class);
    }

    public function test_chunk_beyond_declared_size_is_refused_and_other_reporters_cannot_touch_it(): void
    {
        $user = $this->reporter();
        $key = $this->createSubmission($user, [4])['files'][0]['key'];

        $this->actingAs($user)->call('PATCH', route('insturen.uploads.chunk', $key), [], [], [], ['HTTP_X_OFFSET' => '0'], '123456')->assertStatus(422);
        $this->actingAs($this->reporter())->call('PATCH', route('insturen.uploads.chunk', $key), [], [], [], ['HTTP_X_OFFSET' => '0'], '12')->assertNotFound();
    }

    public function test_inbox_is_for_regie_and_places_item_in_flex_block(): void
    {
        $user = $this->reporter();
        $created = $this->createSubmission($user, [3]);
        $this->actingAs($user)->call('PATCH', route('insturen.uploads.chunk', $created['files'][0]['key']), [], [], [], ['HTTP_X_OFFSET' => '0'], 'abc')->assertOk();

        $this->actingAs($user)->get(route('regie.inbox'))->assertForbidden();

        $hour = RundownHour::create(['starts_at' => now()->addHour()->startOfHour()]);
        $flex = $hour->items()->create(['position' => 0, 'type' => ItemType::Flex, 'title' => 'Vrij blok', 'planned_duration_seconds' => 600]);

        $regie = User::factory()->role(Role::Regie)->create();
        $this->actingAs($regie)->get(route('regie.inbox'))->assertOk()->assertSee('Aankomst Calais');

        $submission = Submission::first();
        Livewire::actingAs($regie)->test(Inbox::class)
            ->call('select', $submission->id)
            ->assertSet('minutes', 1)->assertSet('seconds', 30)->assertSet('flexId', $flex->id)
            ->call('place')
            ->assertHasNoErrors();

        $this->assertSame(SubmissionStatus::Scheduled, $submission->fresh()->status);
        $this->assertSame(['Aankomst Calais', 'Vrij blok'], $hour->items()->pluck('title')->all());
        $this->assertSame(510, $flex->fresh()->planned_duration_seconds);

        $this->actingAs($regie)->get(route('regie.inbox.file', $submission->files->first()))->assertOk();
    }
}
