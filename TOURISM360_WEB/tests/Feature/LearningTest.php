<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Destination;
use App\Models\Role;
use App\Models\User;
use App\Services\Learning\Simulation;
use Database\Seeders\DestinationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_and_student_can_complete_a_case_from_draft_to_feedback_export(): void
    {
        $lecturer = $this->withRole(RoleName::Lecturer);
        $student = $this->withRole(RoleName::Student);
        $this->seed(DestinationSeeder::class);
        $destination = Destination::query()->where('slug', 'ubud')->firstOrFail();
        $data = [
            'destination_id' => $destination->id,
            'meeting_no' => 4,
            'title' => 'Penataan kunjungan Ubud',
            'scenario_name' => 'Kenaikan permintaan akhir pekan',
        ] + Simulation::DATASET_DEFAULTS + Simulation::PARAMETERS_DEFAULTS;

        $this->actingAs($lecturer)->get(route('learning.lecturer.index'))->assertOk()->assertSee('Antrean penilaian');
        $this->get(route('learning.lecturer.create'))->assertOk()->assertSee('Dataset sintetis');
        $this->post(route('learning.lecturer.store'), $data)->assertRedirect();
        $caseId = DB::table('cases')->soleValue('id');
        $scenarioId = DB::table('scenarios')->soleValue('id');
        $this->assertDatabaseHas('cases', ['id' => $caseId, 'status' => 'draft']);

        $this->actingAs($student)->get(route('learning.student.scenario', $scenarioId))->assertNotFound();
        $this->post(route('learning.student.run', $scenarioId), Simulation::PARAMETERS_DEFAULTS)->assertNotFound();

        $this->actingAs($lecturer)->post(route('learning.lecturer.dataset', $caseId), [
            'scenario_name' => 'Penyesuaian kapasitas',
            'capacity_change_pct' => 30,
        ] + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('datasets', ['case_id' => $caseId, 'version' => 2, 'synthetic' => true]);
        $this->get(route('learning.lecturer.show', $caseId))->assertOk()->assertSee('Penyesuaian kapasitas');
        $this->post(route('learning.lecturer.publish', $caseId))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cases', ['id' => $caseId, 'status' => 'published']);

        $this->actingAs($student)->get(route('learning.student.index'))->assertOk()->assertSee('Kenaikan permintaan akhir pekan');
        $this->get(route('learning.student.scenario', $scenarioId))->assertOk()->assertSee('Jalankan simulasi');
        $this->post(route('learning.student.run', $scenarioId), ['duration_days' => 0] + Simulation::PARAMETERS_DEFAULTS)
            ->assertSessionHasErrors('duration_days');
        $this->post(route('learning.student.run', $scenarioId), Simulation::PARAMETERS_DEFAULTS)->assertSessionHasNoErrors()->assertRedirect();
        $run = DB::table('simulation_runs')->sole();
        $results = Simulation::decode($run->results_json);
        $this->assertSame(3500, $results['total_admitted']);
        $this->assertSame(28, $results['unserved_demand']);
        $this->assertSame(525_000_000, $results['estimated_revenue']);
        $this->assertSame(1, Simulation::decode($run->inputs_json)['dataset_version']);
        $this->get(route('learning.student.show', $run->id))->assertOk()->assertSee('Melebihi kapasitas');
        $submit = route('learning.student.submit', $run->id);
        $this->post($submit, ['intent' => 'submit'])->assertSessionHasErrors(['problem', 'requirements']);
        $this->post($submit, ['intent' => 'draft', 'problem' => 'Permintaan melampaui kapasitas.'])->assertSessionHasNoErrors()->assertRedirect();
        $submissionId = DB::table('submissions')->soleValue('id');
        $this->assertDatabaseHas('submissions', ['id' => $submissionId, 'status' => 'draft']);

        $this->actingAs($lecturer)->get(route('learning.lecturer.review', $submissionId))->assertNotFound();

        $this->actingAs($student)->post($submit, [
            'intent' => 'submit',
            'problem' => 'Permintaan melampaui kapasitas.',
            'requirements' => "Bagi jam kunjungan\nHitung sisa kapasitas",
            'prototype_url' => 'https://example.com/prototipe',
            'roadmap' => [['action' => 'Uji slot kunjungan', 'target_date' => '2026-12-21']],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('submissions', ['id' => $submissionId, 'status' => 'submitted']);
        $this->assertDatabaseHas('roadmap_items', ['submission_id' => $submissionId, 'priority' => 1]);

        $this->actingAs($lecturer)->get(route('learning.lecturer.review', $submissionId))->assertOk()->assertSee('Uji slot kunjungan');
        $this->post(route('learning.lecturer.assess', $submissionId), ['score' => 102, 'feedback' => 'Perbaiki asumsi.'])
            ->assertSessionHasErrors('score');
        $this->post(route('learning.lecturer.assess', $submissionId), ['score' => 89.5, 'feedback' => '=Perbaiki asumsi biaya.'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('submissions', ['id' => $submissionId, 'status' => 'assessed']);
        $export = $this->get(route('learning.lecturer.export', $submissionId));
        $export->assertOk()->assertDownload("penilaian-{$submissionId}.csv");
        $this->assertStringContainsString("'=Perbaiki asumsi biaya.", $export->streamedContent());

        $this->actingAs($student)->get(route('learning.student.show', $run->id))->assertOk()->assertSee('Umpan balik dosen')->assertSee('89,50');
        $this->post($submit, ['intent' => 'draft', 'problem' => 'Percobaan ubah penilaian.'])->assertSessionHasErrors('intent');
        $this->assertDatabaseHas('submissions', ['id' => $submissionId, 'problem' => 'Permintaan melampaui kapasitas.']);

        $this->actingAs($lecturer)->post(route('learning.lecturer.archive', $caseId))->assertRedirect();
        $this->actingAs($student)->get(route('learning.student.scenario', $scenarioId))->assertNotFound();
        $this->get(route('learning.student.show', $run->id))->assertOk()->assertSee('89,50');
    }

    public function test_other_users_cannot_open_or_modify_private_learning_records(): void
    {
        $lecturer = $this->withRole(RoleName::Lecturer);
        $otherLecturer = $this->withRole(RoleName::Lecturer);
        $student = $this->withRole(RoleName::Student);
        $otherStudent = $this->withRole(RoleName::Student);
        $this->seed(DestinationSeeder::class);
        $this->actingAs($lecturer)->post(route('learning.lecturer.store'), [
            'destination_id' => Destination::query()->value('id'),
            'meeting_no' => 1,
            'title' => 'Studi terisolasi',
            'scenario_name' => 'Skenario pesisir',
        ] + Simulation::DATASET_DEFAULTS + Simulation::PARAMETERS_DEFAULTS)->assertSessionHasNoErrors();
        $caseId = DB::table('cases')->soleValue('id');
        $scenarioId = DB::table('scenarios')->soleValue('id');
        $this->post(route('learning.lecturer.publish', $caseId))->assertRedirect();

        $this->actingAs($student)->post(route('learning.student.run', $scenarioId), Simulation::PARAMETERS_DEFAULTS)->assertSessionHasNoErrors();
        $runId = DB::table('simulation_runs')->soleValue('id');
        $this->post(route('learning.student.submit', $runId), ['intent' => 'submit', 'problem' => 'Permintaan berlebih.', 'requirements' => 'Jadwal kuota.'])->assertSessionHasNoErrors();
        $submissionId = DB::table('submissions')->soleValue('id');

        $this->actingAs($otherLecturer)->get(route('learning.lecturer.show', $caseId))->assertNotFound();
        $this->post(route('learning.lecturer.publish', $caseId))->assertNotFound();
        $this->get(route('learning.lecturer.review', $submissionId))->assertNotFound();
        $this->get(route('learning.lecturer.export', $submissionId))->assertNotFound();
        $this->post(route('learning.lecturer.assess', $submissionId), ['score' => 100, 'feedback' => 'Bukan peserta kelas saya.'])->assertNotFound();
        $this->assertDatabaseCount('assessments', 0);

        $this->actingAs($otherStudent)->get(route('learning.student.show', $runId))->assertNotFound();
        $this->post(route('learning.student.submit', $runId), ['intent' => 'draft'])->assertNotFound();
        $this->get(route('learning.lecturer.index'))->assertForbidden();
        $this->actingAs($lecturer)->get(route('learning.student.index'))->assertForbidden();
    }

    private function withRole(RoleName $role): User
    {
        return User::factory()->create([
            'role_id' => Role::query()->firstOrCreate(['name' => $role->value])->id,
        ]);
    }
}
