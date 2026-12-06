<?php

namespace Tests\Feature\Event;

use App\Enums\EventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The event write path — the add/edit form, the status workflow and the audit
 * row every mutation writes (concept/pages/event-management.md:14-23, :34-39;
 * concept/05-event-management.md:9-23).
 *
 * The form only offers the legal next states; the server refuses anything
 * else, so a crafted payload never moves an event illegally. Every mutation
 * and its audit row commit together, and a read-only account gets 403 on the
 * screens and on the two POST routes alike: a hidden control is never the
 * authority.
 */
class EventFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver. The bilingual
        // error assertions read the flashed failure keys back on a later
        // request, so the tests run the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_a_manager_can_create_an_event(): void
    {
        $manager = $this->manager();
        $client = User::factory()->create(['peran' => Role::Client, 'nama' => 'Budi Santoso']);

        $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
            'client_id' => (string) $client->id,
        ]));

        // The house redirects silently: no flash message, no confirmation
        // screen — the updated list is the confirmation.
        $response->assertRedirect(route('events.index'));
        $response->assertSessionHasNoErrors();

        $event = Event::query()->sole();

        $this->assertSame('Seminar Teknologi', $event->nama_event);
        $this->assertSame('2026-11-12', $event->tanggal_event->toDateString());
        $this->assertSame('Bandung', $event->lokasi);
        $this->assertSame('Seminar tahunan untuk mitra.', $event->deskripsi);
        // A new event is always planned: the screen offers no other state and
        // the server would refuse one.
        $this->assertSame(EventStatus::Direncanakan, $event->status_event);
        $this->assertSame($client->id, $event->client_id);

        // One creation row, on the closed vocabulary's `event` entity.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);

        // A creation has no before state at all.
        $this->assertNull($log->before_value, 'A creation row carries no before state.');

        // The payload holds the six editable facts and nothing else.
        $this->assertSame([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::Direncanakan->value,
            'client_id' => $client->id,
        ], $log->after_value);
    }

    public function test_a_staff_member_with_event_write_access_can_create_an_event(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $response = $this->actingAs($staff)->post(route('events.store'), $this->createPayload());

        $response->assertRedirect(route('events.index'));

        $event = Event::query()->sole();

        $this->assertSame('Seminar Teknologi', $event->nama_event);
        $this->assertSame(EventStatus::Direncanakan, $event->status_event);
        $this->assertNull($event->client_id, 'An unlinked event was given a client.');

        // The actor is the signed-in Staff account, never the event.
        $log = AuditLog::query()->sole();

        $this->assertSame($staff->id, $log->actor_id);
        $this->assertSame(Role::Staff, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);
        $this->assertSame([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::Direncanakan->value,
            'client_id' => null,
        ], $log->after_value);
    }

    public function test_the_event_name_is_required(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
            'nama_event' => '',
        ]));

        $response->assertRedirect(route('events.create'));
        $response->assertSessionHasErrors(['nama_event' => 'Nama event wajib diisi']);

        // A refused submission writes neither the event nor an audit row: a
        // row without its audit is what the audit log exists to prevent.
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('events.create'))
            ->assertOk()
            ->assertSeeInOrder(['Nama event wajib diisi', 'The event name is required']);
    }

    public function test_the_event_date_must_be_a_valid_date(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
            'tanggal_event' => 'bukan-tanggal',
        ]));

        $response->assertRedirect(route('events.create'));
        $response->assertSessionHasErrors(['tanggal_event' => 'Tanggal event harus berupa tanggal yang valid']);

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $page = $this->withSessionCookie()->get(route('events.create'));

        $page->assertOk();
        $page->assertSeeInOrder([
            'Tanggal event harus berupa tanggal yang valid',
            'The event date must be a valid date',
        ]);

        // A failed submission keeps what the visitor typed: the form must not
        // lose their work and make them start again.
        $html = $this->html($page->getContent());

        $this->assertTrue(str_contains($html, 'value="Seminar Teknologi"'), 'The failed submission lost the typed event name.');
        $this->assertTrue(str_contains($html, 'value="Bandung"'), 'The failed submission lost the typed location.');
    }

    public function test_the_event_location_is_required(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
            'lokasi' => '',
        ]));

        $response->assertRedirect(route('events.create'));
        $response->assertSessionHasErrors(['lokasi' => 'Lokasi wajib diisi']);

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->withSessionCookie()
            ->get(route('events.create'))
            ->assertOk()
            ->assertSeeInOrder(['Lokasi wajib diisi', 'The location is required']);
    }

    public function test_the_description_is_optional(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
            'deskripsi' => null,
        ]));

        $response->assertRedirect(route('events.index'));
        $response->assertSessionHasNoErrors();

        $event = Event::query()->sole();

        $this->assertNull($event->deskripsi, 'An event without a description carries one.');
        $this->assertSame('Seminar Teknologi', $event->nama_event);

        // The audit row records the absence as an absence, so the payload
        // always carries the same six keys.
        $log = AuditLog::query()->sole();

        $this->assertArrayHasKey('deskripsi', $log->after_value);
        $this->assertNull($log->after_value['deskripsi']);
    }

    public function test_a_crafted_status_on_creation_is_refused(): void
    {
        $manager = $this->manager();

        // A new event is always Direncanakan: the create screen does not offer
        // a status, and a crafted one is refused rather than silently ignored.
        $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
            'status_event' => EventStatus::Berlangsung->value,
        ]));

        $response->assertRedirect(route('events.create'));
        $response->assertSessionHasErrors(['status_event' => 'Event baru selalu berstatus Direncanakan']);

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->withSessionCookie()
            ->get(route('events.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Event baru selalu berstatus Direncanakan',
                'A new event is always planned',
            ]);
    }

    public function test_the_linked_client_must_be_a_client_account(): void
    {
        $manager = $this->manager();

        // One account of every other role: none of them is a Client, so the
        // link is refused for each.
        $accounts = [
            'manager' => $manager,
            'owner' => User::factory()->create(['peran' => Role::Owner]),
            'staff' => User::factory()->create(['peran' => Role::Staff]),
            'web manager' => User::factory()->create(['peran' => Role::WebManager]),
        ];

        foreach ($accounts as $role => $account) {
            $response = $this->actingAs($manager)->post(route('events.store'), $this->createPayload([
                'client_id' => (string) $account->id,
            ]));

            $response->assertRedirect(route('events.create'));
            $response->assertSessionHasErrors([
                'client_id' => 'Pelanggan terkait harus berupa akun Client',
            ]);
        }

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_manager_can_edit_an_event(): void
    {
        $manager = $this->manager();
        $clientBefore = User::factory()->create(['peran' => Role::Client, 'nama' => 'Budi Santoso']);
        $clientAfter = User::factory()->create(['peran' => Role::Client, 'nama' => 'Ani Lestari']);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::Direncanakan,
            'client_id' => $clientBefore->id,
        ]);

        $response = $this->actingAs($manager)->post(route('events.update', $event), [
            'nama_event' => 'Seminar Teknologi 2027',
            'tanggal_event' => '2027-02-03',
            'lokasi' => 'Surabaya',
            'deskripsi' => 'Diperbarui untuk mitra baru.',
            'status_event' => EventStatus::Direncanakan->value,
            'client_id' => (string) $clientAfter->id,
        ]);

        $response->assertRedirect(route('events.index'));
        $response->assertSessionHasNoErrors();

        $event->refresh();

        $this->assertSame('Seminar Teknologi 2027', $event->nama_event);
        $this->assertSame('2027-02-03', $event->tanggal_event->toDateString());
        $this->assertSame('Surabaya', $event->lokasi);
        $this->assertSame('Diperbarui untuk mitra baru.', $event->deskripsi);
        $this->assertSame($clientAfter->id, $event->client_id);

        // The edit is one `ubah` row — a status change would be one too.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('ubah', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);

        // The before values are the ones the event held, never the new ones.
        $this->assertSame([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::Direncanakan->value,
            'client_id' => $clientBefore->id,
        ], $log->before_value);

        // And the after values are the ones applied.
        $this->assertSame([
            'nama_event' => 'Seminar Teknologi 2027',
            'tanggal_event' => '2027-02-03',
            'lokasi' => 'Surabaya',
            'deskripsi' => 'Diperbarui untuk mitra baru.',
            'status_event' => EventStatus::Direncanakan->value,
            'client_id' => $clientAfter->id,
        ], $log->after_value);
    }

    public function test_the_status_can_move_to_a_legal_next_state(): void
    {
        $manager = $this->manager();
        $event = $this->plannedEvent();

        $response = $this->actingAs($manager)->post(route('events.update', $event), $this->editPayload($event, [
            'status_event' => EventStatus::DalamPersiapan->value,
        ]));

        $response->assertRedirect(route('events.index'));
        $response->assertSessionHasNoErrors();

        $this->assertSame(EventStatus::DalamPersiapan, $event->refresh()->status_event);

        // A status change is an ordinary `ubah` row: the vocabulary has no
        // separate action for it.
        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(EventStatus::Direncanakan->value, $log->before_value['status_event']);
        $this->assertSame(EventStatus::DalamPersiapan->value, $log->after_value['status_event']);
    }

    public function test_an_illegal_status_transition_is_refused(): void
    {
        $manager = $this->manager();
        $event = $this->plannedEvent();

        // Direncanakan → Selesai skips two states: the server refuses it.
        $response = $this->actingAs($manager)->post(route('events.update', $event), $this->editPayload($event, [
            'status_event' => EventStatus::Selesai->value,
            'nama_event' => 'Seminar Teknologi Palsu',
        ]));

        $response->assertRedirect(route('events.edit', $event));
        $response->assertSessionHasErrors([
            'status_event' => 'Status event tidak dapat berpindah ke status tersebut',
        ]);

        $event->refresh();

        // The event keeps its status, and the refused payload applied nothing
        // else either.
        $this->assertSame(EventStatus::Direncanakan, $event->status_event, 'The illegal transition moved the event.');
        $this->assertSame('Seminar Teknologi', $event->nama_event, 'A refused submission applied its other fields.');

        // Nothing changed, so nothing was audited.
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_rejected_status_is_reachable_before_the_event_is_ongoing(): void
    {
        $manager = $this->manager();
        $event = $this->plannedEvent();

        // Direncanakan → Ditolak is one of the two legal moves from the
        // starting state.
        $this->actingAs($manager)
            ->post(route('events.update', $event), $this->editPayload($event, [
                'status_event' => EventStatus::Ditolak->value,
            ]))
            ->assertRedirect(route('events.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(EventStatus::Ditolak, $event->refresh()->status_event);

        $log = AuditLog::query()->sole();

        $this->assertSame(EventStatus::Direncanakan->value, $log->before_value['status_event']);
        $this->assertSame(EventStatus::Ditolak->value, $log->after_value['status_event']);

        // Once the event is ongoing, the rejection is no longer reachable.
        $ongoing = Event::factory()->create([
            'nama_event' => 'Pameran Produk',
            'status_event' => EventStatus::Berlangsung,
        ]);

        $response = $this->actingAs($manager)->post(route('events.update', $ongoing), $this->editPayload($ongoing, [
            'status_event' => EventStatus::Ditolak->value,
        ]));

        $response->assertRedirect(route('events.edit', $ongoing));
        $response->assertSessionHasErrors([
            'status_event' => 'Status event tidak dapat berpindah ke status tersebut',
        ]);

        $this->assertSame(EventStatus::Berlangsung, $ongoing->refresh()->status_event, 'An ongoing event was rejected.');
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_a_read_only_role_cannot_reach_the_form(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = $this->plannedEvent();

        // The Owner reviews and tracks: it reads the list and reaches neither
        // screen nor either POST route.
        $this->actingAs($owner)->get(route('events.create'))->assertForbidden();
        $this->actingAs($owner)->get(route('events.edit', $event))->assertForbidden();

        $this->actingAs($owner)
            ->post(route('events.store'), $this->createPayload())
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('events.update', $event), $this->editPayload($event, [
                'status_event' => EventStatus::DalamPersiapan->value,
                'nama_event' => 'Seminar Teknologi Palsu',
            ]))
            ->assertForbidden();

        // No forged request changed anything, created anything or was audited.
        $event->refresh();

        $this->assertSame('Seminar Teknologi', $event->nama_event);
        $this->assertSame(EventStatus::Direncanakan, $event->status_event);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_staff_member_without_event_write_access_is_refused(): void
    {
        // The account may read the module and may not write it: the screens
        // and the POST routes answer 403, so the hidden control is never the
        // authority.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $event = $this->plannedEvent();

        $this->actingAs($staff)->get(route('events.create'))->assertForbidden();
        $this->actingAs($staff)->get(route('events.edit', $event))->assertForbidden();

        $this->actingAs($staff)
            ->post(route('events.store'), $this->createPayload())
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('events.update', $event), $this->editPayload($event, [
                'status_event' => EventStatus::DalamPersiapan->value,
                'nama_event' => 'Seminar Teknologi Palsu',
            ]))
            ->assertForbidden();

        $event->refresh();

        $this->assertSame('Seminar Teknologi', $event->nama_event);
        $this->assertSame(EventStatus::Direncanakan, $event->status_event);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_edit_form_shows_the_event_current_values(): void
    {
        $manager = $this->manager();
        $client = User::factory()->create([
            'peran' => Role::Client,
            'nama' => 'Budi Santoso',
            'email' => 'budi@tendaroder.test',
        ]);
        $otherClient = User::factory()->create([
            'peran' => Role::Client,
            'nama' => 'Ani Lestari',
            'email' => 'ani@tendaroder.test',
        ]);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi Industri',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::DalamPersiapan,
            'client_id' => $client->id,
        ]);

        $response = $this->actingAs($manager)->get(route('events.edit', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The event's identity is context only.
        $this->assertTrue(
            str_contains($html, 'Event #'.$event->id),
            'The edit screen does not name the event it edits.',
        );

        // The fields carry the stored values, not the empty state.
        $this->assertTrue(str_contains($html, 'value="Seminar Teknologi Industri"'), 'The name field lost the stored name.');
        $this->assertTrue(str_contains($html, 'value="2026-11-12"'), 'The date field lost the stored date.');
        $this->assertTrue(str_contains($html, 'value="Bandung"'), 'The location field lost the stored location.');
        $this->assertMatchesRegularExpression(
            '/<textarea[^>]*name="deskripsi"[^>]*>\s*Seminar tahunan untuk mitra\.\s*<\/textarea>/',
            $html,
            'The description textarea lost the stored description.',
        );

        // The linked client is the selected option, the other one is not.
        $this->assertTrue(
            str_contains($html, 'value="'.$client->id.'" selected'),
            'The linked client is not the selected option.',
        );
        $this->assertFalse(
            str_contains($html, 'value="'.$otherClient->id.'" selected'),
            'A client the event is not linked to is rendered as selected.',
        );

        // The client select lists the Client accounts by name and email, with
        // an empty option first.
        preg_match('/<select[^>]*name="client_id"[^>]*>(.*?)<\/select>/s', $html, $clientSelect);

        $clientOptions = $clientSelect[1] ?? '';

        $this->assertTrue($clientOptions !== '', 'The form has no client select.');
        $this->assertTrue(str_contains($clientOptions, 'Tanpa pelanggan / No client'), 'The client select has no empty option.');
        $this->assertTrue(str_contains($clientOptions, 'Ani Lestari'), 'The client select omits a Client account.');
        $this->assertTrue(str_contains($clientOptions, 'ani@tendaroder.test'), 'The client option does not carry the email.');
        $this->assertTrue(str_contains($clientOptions, 'Budi Santoso'), 'The client select omits the linked Client account.');
        $this->assertTrue(
            (int) strpos($clientOptions, 'Ani Lestari') < (int) strpos($clientOptions, 'Budi Santoso'),
            'The clients are not listed in name order.',
        );

        // The status select offers the current state and its legal
        // successors — and nothing else. The two illegal successors are
        // absent, so saving cannot skip a state.
        preg_match('/<select[^>]*name="status_event"[^>]*>(.*?)<\/select>/s', $html, $statusSelect);

        $statusOptions = $statusSelect[1] ?? '';

        $this->assertTrue($statusOptions !== '', 'The form has no status select.');

        preg_match_all('/value="([^"]*)"/', $statusOptions, $values);

        $this->assertSame([
            EventStatus::DalamPersiapan->value,
            EventStatus::Berlangsung->value,
            EventStatus::Ditolak->value,
        ], $values[1], 'The status select does not offer exactly the current state and its legal successors.');

        $this->assertStringContainsString(
            'value="'.EventStatus::DalamPersiapan->value.'" selected',
            $statusOptions,
            'The current status is not the selected option.',
        );
        $this->assertFalse(
            str_contains($statusOptions, 'value="'.EventStatus::Selesai->value.'"'),
            'The status select offers a state the workflow cannot reach from the current one.',
        );
        $this->assertFalse(
            str_contains($statusOptions, 'value="'.EventStatus::Direncanakan->value.'"'),
            'The status select offers the state the event cannot move back to.',
        );
    }

    public function test_the_event_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the event row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('events.store'), $this->createPayload());

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The event and its audit row commit together or not at all: an event
        // that was never audited is exactly what the audit log exists to
        // prevent.
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_list_gates_the_write_controls_on_write_access_and_offers_the_view_action_to_every_reader(): void
    {
        $manager = $this->manager();

        // The empty register offers the CTA that fills it.
        $empty = $this->actingAs($manager)->get(route('events.index'));

        $empty->assertOk();

        $emptyHtml = $this->html($empty->getContent());
        $emptyState = substr($emptyHtml, (int) strpos($emptyHtml, 'Belum ada event.'));

        $this->assertTrue(
            str_contains($emptyState, 'href="'.route('events.create').'"'),
            'The empty state offers no working create action.',
        );

        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $response = $this->actingAs($manager)->get(route('events.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The header offers the create action, and it resolves to the screen
        // this task delivers.
        $this->assertTrue(str_contains($html, 'Tambah Event'), 'The list does not offer the create action.');
        $this->assertTrue(
            str_contains($html, 'href="'.route('events.create').'"'),
            'The create action does not link to the create screen.',
        );

        // The action column exists, and its one action is Edit.
        $this->assertTrue(str_contains($html, '>Aksi</th>'), 'The list has no Aksi column.');

        $row = $this->rowFor($html, 'Seminar Teknologi');

        $this->assertTrue($row !== '', 'The event row was not found.');
        $this->assertTrue(str_contains($row, 'Edit'), 'The event row offers no Edit action.');
        $this->assertTrue(
            str_contains($row, 'href="'.route('events.edit', $event).'"'),
            'The Edit action does not link to the edit screen.',
        );

        // The Owner reviews and tracks: no create control and no mutation.
        // The action column itself belongs to every reader — Lihat is a read
        // action — so the Owner's row is the five data columns plus its one
        // action.
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $ownerResponse = $this->actingAs($owner)->get(route('events.index'));

        $ownerResponse->assertOk();

        $ownerHtml = $this->html($ownerResponse->getContent());

        $this->assertFalse(str_contains($ownerHtml, 'Tambah Event'), 'The Owner is offered the create action.');
        $this->assertFalse(
            str_contains($ownerHtml, route('events.create')),
            'The Owner\'s list links to the create screen.',
        );
        $this->assertTrue(str_contains($ownerHtml, '>Aksi</th>'), 'The read-only list lost the Aksi column.');
        $this->assertFalse(
            str_contains($ownerHtml, route('events.edit', $event)),
            'The Owner\'s list links to the edit screen.',
        );

        $ownerRow = $this->rowFor($ownerHtml, 'Seminar Teknologi');

        $this->assertTrue($ownerRow !== '', 'The Owner\'s event row was not found.');
        $this->assertTrue(str_contains($ownerRow, 'Lihat'), 'The Owner\'s row offers no view action.');
        $this->assertFalse(str_contains($ownerRow, 'Edit'), 'The Owner\'s row offers the Edit action.');
        $this->assertCount(6, $this->cells($ownerRow), 'The read-only row does not hold the five data columns and the view action.');
    }

    public function test_a_staff_account_with_write_but_not_read_can_still_reach_the_register_and_the_form(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => false, 'write' => true],
            ],
        ]);

        // The stored toggles stay independent, but the capability implies
        // read: the write path redirects to a read-gated screen, so an
        // account that may mutate must be able to see the result.
        $this->assertFalse($staff->staffModulePermission(Module::Event, 'read'));
        $this->assertTrue($staff->moduleCapability(Module::Event, 'read'));
        $this->assertTrue($staff->moduleCapability(Module::Event, 'write'));

        $event = $this->plannedEvent();

        $this->actingAs($staff)->get(route('events.index'))->assertOk();
        $this->actingAs($staff)->get(route('events.create'))->assertOk();
        $this->actingAs($staff)->get(route('events.edit', $event))->assertOk();
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the write path.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * A planned event with the specification's Seminar Teknologi facts.
     */
    private function plannedEvent(): Event
    {
        return Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::Direncanakan,
            'client_id' => null,
        ]);
    }

    /**
     * A create payload, as the browser submits it, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function createPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            // The create screen renders one status option; the browser still
            // submits it.
            'status_event' => EventStatus::Direncanakan->value,
        ], $overrides);
    }

    /**
     * An edit payload that changes nothing, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function editPayload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'nama_event' => $event->nama_event,
            'tanggal_event' => $event->tanggal_event->toDateString(),
            'lokasi' => $event->lokasi,
            'deskripsi' => $event->deskripsi,
            'status_event' => $event->status_event->value,
            'client_id' => $event->client_id === null ? '' : (string) $event->client_id,
        ], $overrides);
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * The rendered table row of one event, or an empty string when no row
     * carries the event's name.
     *
     * The row is isolated so an assertion is about that event's row and not
     * about the whole page, where another element could satisfy it.
     */
    private function rowFor(string $content, string $eventName): string
    {
        foreach (explode('<tr', $content) as $row) {
            if (str_contains($row, $eventName)) {
                return $row;
            }
        }

        return '';
    }

    /**
     * The text of one row's cells, in column order.
     *
     * @return list<string>
     */
    private function cells(string $row): array
    {
        preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $row, $matches);

        return array_map(
            static fn (string $cell): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($cell))),
            $matches[1] ?? [],
        );
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's flashed failures back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
