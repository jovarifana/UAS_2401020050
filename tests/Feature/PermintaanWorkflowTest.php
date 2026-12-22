<?php

namespace Tests\Feature;

use App\Models\Dataset;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermintaanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_pemohon_sees_only_own_requests_and_can_submit_a_request(): void
    {
        $pemohon = User::where('email', 'pemohon1@example.com')->firstOrFail();
        $dataset = Dataset::where('kode', 'DS02')->firstOrFail();

        $this->actingAs($pemohon)
            ->get(route('permintaan.index'))
            ->assertOk()
            ->assertSee('AK01')
            ->assertDontSee('AK02');

        $this->actingAs($pemohon)
            ->post(route('permintaan.store'), [
                'dataset_id' => $dataset->id,
                'catatan' => 'Analisis tutupan lahan',
            ])
            ->assertRedirect(route('permintaan.index'));

        $createdRequest = Permintaan::where('user_id', $pemohon->id)
            ->where('dataset_id', $dataset->id)
            ->where('catatan', 'Analisis tutupan lahan')
            ->firstOrFail();

        $this->assertDatabaseHas('permintaans', [
            'user_id' => $pemohon->id,
            'dataset_id' => $dataset->id,
            'catatan' => 'Analisis tutupan lahan',
            'status' => 'menunggu',
        ]);

        $this->actingAs($pemohon)
            ->get(route('permintaan.index'))
            ->assertOk()
            ->assertSee('AK01')
            ->assertSee($createdRequest->kode);
    }

    public function test_seeded_demo_user_can_log_in(): void
    {
        $pemohon = User::where('email', 'pemohon1@example.com')->firstOrFail();

        $this->post(route('login'), [
            'email' => 'pemohon1@example.com',
            'password' => 'password',
        ])->assertRedirect(route('permintaan.index'));

        $this->assertAuthenticatedAs($pemohon);
    }

    public function test_admin_sees_every_request_and_can_decide_once_from_detail(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $permintaan = Permintaan::where('kode', 'AK02')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('permintaan.index'))
            ->assertOk()
            ->assertSee('AK01')
            ->assertSee('AK02');

        $this->actingAs($admin)
            ->get(route('permintaan.show', $permintaan))
            ->assertOk()
            ->assertSee('name="catatan_admin"', false)
            ->assertSee('Citra Mangrove');

        $this->actingAs($admin)
            ->patch(route('permintaan.putuskan', $permintaan), [
                'status' => 'disetujui',
            ])
            ->assertSessionHasErrors('catatan_admin');

        $payload = [
            'status' => 'disetujui',
            'catatan_admin' => 'Data dapat digunakan.',
        ];

        $this->actingAs($admin)
            ->patch(route('permintaan.putuskan', $permintaan), $payload)
            ->assertRedirect(route('permintaan.index'));

        $this->assertDatabaseHas('permintaans', [
            'id' => $permintaan->id,
            'status' => 'disetujui',
            'catatan_admin' => 'Data dapat digunakan.',
        ]);

        $this->actingAs(User::where('email', 'pemohon2@example.com')->firstOrFail())
            ->delete(route('permintaan.destroy', $permintaan))
            ->assertStatus(409);

        $this->actingAs($admin)
            ->patch(route('permintaan.putuskan', $permintaan), [
                'status' => 'ditolak',
                'catatan_admin' => 'Perubahan kedua.',
            ])
            ->assertStatus(409);

        $this->actingAs($admin)
            ->get(route('permintaan.show', $permintaan))
            ->assertOk()
            ->assertDontSee('name="catatan_admin"', false);

        $this->assertDatabaseHas('permintaans', [
            'id' => $permintaan->id,
            'status' => 'disetujui',
            'catatan_admin' => 'Data dapat digunakan.',
        ]);

        $rejectedRequest = Permintaan::where('kode', 'AK01')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('permintaan.putuskan', $rejectedRequest), [
                'status' => 'ditolak',
                'catatan_admin' => 'Data tidak sesuai kebutuhan.',
            ])
            ->assertRedirect(route('permintaan.index'));

        $this->assertDatabaseHas('permintaans', [
            'id' => $rejectedRequest->id,
            'status' => 'ditolak',
            'catatan_admin' => 'Data tidak sesuai kebutuhan.',
        ]);
    }

    public function test_pemohon_can_see_own_detail_but_not_another_users_detail(): void
    {
        $pemohon = User::where('email', 'pemohon1@example.com')->firstOrFail();
        $ownRequest = Permintaan::where('kode', 'AK01')->firstOrFail();
        $otherRequest = Permintaan::where('kode', 'AK02')->firstOrFail();

        $this->actingAs($pemohon)
            ->get(route('permintaan.show', $ownRequest))
            ->assertOk()
            ->assertSee('Data Cuaca Pesisir');

        $this->actingAs($pemohon)
            ->get(route('permintaan.show', $otherRequest))
            ->assertStatus(403);
    }

    public function test_only_the_owner_can_cancel_a_pending_request(): void
    {
        $pemohon1 = User::where('email', 'pemohon1@example.com')->firstOrFail();
        $pemohon2 = User::where('email', 'pemohon2@example.com')->firstOrFail();
        $ownRequest = Permintaan::where('kode', 'AK01')->firstOrFail();
        $otherRequest = Permintaan::where('kode', 'AK02')->firstOrFail();

        $this->actingAs($pemohon2)
            ->delete(route('permintaan.destroy', $ownRequest))
            ->assertStatus(403);

        $this->actingAs($pemohon1)
            ->delete(route('permintaan.destroy', $ownRequest))
            ->assertRedirect(route('permintaan.index'));

        $this->assertDatabaseMissing('permintaans', ['id' => $ownRequest->id]);

        $this->actingAs($pemohon2)
            ->delete(route('permintaan.destroy', $otherRequest))
            ->assertRedirect(route('permintaan.index'));

        $this->assertDatabaseMissing('permintaans', ['id' => $otherRequest->id]);
    }

    public function test_non_admin_cannot_decide_a_request(): void
    {
        $pemohon = User::where('email', 'pemohon1@example.com')->firstOrFail();
        $permintaan = Permintaan::where('kode', 'AK02')->firstOrFail();

        $this->actingAs($pemohon)
            ->patch(route('permintaan.putuskan', $permintaan), [
                'status' => 'disetujui',
                'catatan_admin' => 'Tidak boleh.',
            ])
            ->assertStatus(403);

        $this->assertDatabaseHas('permintaans', [
            'id' => $permintaan->id,
            'status' => 'menunggu',
            'catatan_admin' => null,
        ]);
    }

    public function test_request_validation_requires_existing_dataset_and_notes_of_at_most_200_characters(): void
    {
        $pemohon = User::where('email', 'pemohon1@example.com')->firstOrFail();
        $dataset = Dataset::where('kode', 'DS02')->firstOrFail();

        $this->actingAs($pemohon)
            ->post(route('permintaan.store'), [
                'dataset_id' => 999999,
                'catatan' => '',
            ])
            ->assertSessionHasErrors(['dataset_id', 'catatan']);

        $this->actingAs($pemohon)
            ->post(route('permintaan.store'), [
                'dataset_id' => $dataset->id,
                'catatan' => str_repeat('a', 201),
            ])
            ->assertSessionHasErrors('catatan');
    }
}
