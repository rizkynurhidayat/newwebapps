<?php

use App\Enums\BatchStatus;
use App\Enums\DefectSeverity;
use App\Enums\InspectionResult;
use App\Enums\InspectionStage;
use App\Enums\IshikawaCategory;
use App\Enums\ProductionShift;
use App\Enums\UserRole;
use App\Models\DefectCategory;
use App\Models\DefectType;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\ProductionLine;
use App\Models\QualityInspection;
use App\Models\User;
use App\Services\ProductionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Admin Test',
        'role' => UserRole::Admin,
        'is_active' => true,
    ]);

    $this->qc = User::factory()->create([
        'name' => 'QC Inspector Test',
        'role' => UserRole::Qc,
        'is_active' => true,
    ]);

    $this->product = Product::create([
        'part_number' => 'BSL-7110-RH',
        'name' => 'Bracket Seat Leg Front RH',
        'raw_material' => 'Plat Baja SPCC 2.0 mm',
        'unit' => 'pcs',
        'defect_opportunities_per_unit' => 5,
        'standard_cycle_time' => 18.0,
        'is_active' => true,
    ]);

    $this->line = ProductionLine::create([
        'line_code' => 'LINE-STAMP-01',
        'name' => 'Mesin Stamping Press 250 Ton',
        'status' => 'operational',
    ]);

    $this->batch = ProductionBatch::create([
        'batch_number' => 'LOT-202611-0001',
        'product_id' => $this->product->id,
        'production_line_id' => $this->line->id,
        'supervisor_id' => $this->admin->id,
        'production_date' => now()->toDateString(),
        'shift' => ProductionShift::Shift1,
        'target_qty' => 500,
        'actual_qty' => 0,
        'status' => BatchStatus::InProduction,
    ]);

    $this->category = DefectCategory::create([
        'code' => 'CAT-STAMP',
        'name' => 'Stamping Defects',
    ]);

    $this->defectExcrap = DefectType::create([
        'defect_category_id' => $this->category->id,
        'code' => 'DEF-EXC',
        'name' => 'excrap',
        'severity' => DefectSeverity::Major,
        'default_5m_category' => IshikawaCategory::Machine,
        'is_active' => true,
    ]);

    $this->defectKarat = DefectType::create([
        'defect_category_id' => $this->category->id,
        'code' => 'DEF-RST',
        'name' => 'karat',
        'severity' => DefectSeverity::Critical,
        'default_5m_category' => IshikawaCategory::Environment,
        'is_active' => true,
    ]);
});

function createSampleInspection(User $inspector, ProductionBatch $batch, DefectType $defectType, int $defectiveUnits = 4): QualityInspection
{
    return app(ProductionService::class)->recordInspection([
        'production_batch_id' => $batch->id,
        'inspector_id' => $inspector->id,
        'inspection_time' => '2026-10-08 09:00:00',
        'inspection_year' => 2026,
        'inspection_month' => 10,
        'inspection_week' => 2,
        'inspection_stage' => InspectionStage::InProcess->value,
        'sample_size_inspected' => 100,
        'defective_units_qty' => $defectiveUnits,
        'notes' => 'Catatan awal pemeriksaan',
        'defects' => $defectiveUnits > 0 ? [
            [
                'defect_type_id' => $defectType->id,
                'defect_qty' => $defectiveUnits,
                'root_cause_category' => IshikawaCategory::Machine->value,
                'root_cause_notes' => 'Temuan awal',
            ],
        ] : [],
    ]);
}

test('admin and qc inspector can render edit page with existing inspection data', function () {
    $inspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 4);

    $this->actingAs($this->qc)
        ->get(route('admin.inspections.edit', $inspection))
        ->assertOk()
        ->assertSee($inspection->inspection_number)
        ->assertSee('Ubah Hasil Pemeriksaan (QC)')
        ->assertSee('Catatan awal pemeriksaan');

    $this->actingAs($this->admin)
        ->get(route('admin.inspections.edit', $inspection))
        ->assertOk()
        ->assertSee($inspection->inspection_number);
});

test('qc inspector and admin can update inspection data, sync defects, and recalculate six sigma metrics', function () {
    $inspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 10);
    $originalNumber = $inspection->inspection_number;

    $response = $this->actingAs($this->qc)->put(route('admin.inspections.update', $inspection), [
        'inspection_year' => 2026,
        'inspection_month' => 11,
        'inspection_week' => 3,
        'sample_size_inspected' => 200,
        'defective_units_qty' => 2,
        'notes' => 'Catatan sudah direvisi oleh QC',
        'complete_batch' => '1',
        'defects' => [
            [
                'defect_type_id' => $this->defectKarat->id,
                'defect_qty' => 2,
                'root_cause_category' => IshikawaCategory::Environment->value,
                'root_cause_notes' => 'Kelembaban ruang penyimpanan',
            ],
        ],
    ]);

    $response->assertRedirect(route('admin.inspections.show', $inspection));

    $updated = $inspection->fresh(['inspectionDefects', 'productionBatch']);

    expect($updated->inspection_number)->toBe($originalNumber)
        ->and($updated->inspector_id)->toBe($this->qc->id)
        ->and($updated->inspection_year)->toBe(2026)
        ->and($updated->inspection_month)->toBe(11)
        ->and($updated->inspection_week)->toBe(3)
        ->and($updated->sample_size_inspected)->toBe(200)
        ->and($updated->passed_qty)->toBe(198)
        ->and($updated->defective_units_qty)->toBe(2)
        ->and($updated->total_defects_count)->toBe(2)
        ->and((float) $updated->dpu)->toBe(0.01)
        ->and((float) $updated->dpmo)->toBe(2000.0)
        ->and((float) $updated->yield_percentage)->toBe(99.0)
        ->and($updated->result_status)->toBe(InspectionResult::Conditional)
        ->and($updated->notes)->toBe('Catatan sudah direvisi oleh QC')
        ->and($updated->productionBatch->status)->toBe(BatchStatus::Completed)
        ->and($updated->productionBatch->actual_qty)->toBe(198);

    expect($updated->inspectionDefects)->toHaveCount(1);
    $this->assertDatabaseHas('inspection_defects', [
        'quality_inspection_id' => $inspection->id,
        'defect_type_id' => $this->defectKarat->id,
        'defect_qty' => 2,
        'root_cause_category' => IshikawaCategory::Environment->value,
    ]);
    $this->assertDatabaseMissing('inspection_defects', [
        'quality_inspection_id' => $inspection->id,
        'defect_type_id' => $this->defectExcrap->id,
    ]);

    // Admin can also clear all itemized defects on update (zero defect)
    $adminResponse = $this->actingAs($this->admin)->put(route('admin.inspections.update', $inspection), [
        'inspection_year' => 2026,
        'inspection_month' => 11,
        'inspection_week' => 4,
        'sample_size_inspected' => 100,
        'defective_units_qty' => 0,
        'notes' => 'Re-inspeksi lolos 100%',
    ]);

    $adminResponse->assertRedirect(route('admin.inspections.show', $inspection));
    $zeroDefect = $inspection->fresh(['inspectionDefects']);
    expect($zeroDefect->result_status)->toBe(InspectionResult::Passed)
        ->and((float) $zeroDefect->sigma_level)->toBe(6.0)
        ->and($zeroDefect->inspectionDefects)->toHaveCount(0);
});

test('update inspection validates sample size, defective units, and period bounds', function () {
    $inspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 4);

    $this->actingAs($this->qc)
        ->put(route('admin.inspections.update', $inspection), [
            'inspection_year' => 2026,
            'inspection_month' => 13,
            'inspection_week' => 5,
            'sample_size_inspected' => 50,
            'defective_units_qty' => 60,
        ])
        ->assertSessionHasErrors([
            'inspection_month',
            'inspection_week',
            'defective_units_qty',
        ]);
});

test('admin can soft delete a single quality inspection and dashboard excludes deleted inspection defects', function () {
    $inspectionToDelete = createSampleInspection($this->qc, $this->batch, $this->defectKarat, 6);
    $remainingInspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 2);

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.inspections.destroy', $inspectionToDelete));

    $response->assertRedirect(route('admin.inspections.index'));
    $this->assertSoftDeleted('quality_inspections', ['id' => $inspectionToDelete->id]);
    expect(QualityInspection::find($remainingInspection->id))->not->toBeNull();

    // Dashboard Pareto/Ishikawa must exclude defects from soft-deleted inspections
    $dashboardResponse = $this->actingAs($this->admin)->get(route('dashboard'));
    $dashboardResponse->assertOk();
    $paretoData = $dashboardResponse->viewData('paretoData');
    expect($paretoData['total_defects'])->toBe(2);
    expect(collect($paretoData['items'])->pluck('defect_code')->all())->toBe(['DEF-EXC']);
});

test('admin can bulk delete selected quality inspections while keeping unselected records', function () {
    $ins1 = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 2);
    $ins2 = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 3);
    $ins3 = createSampleInspection($this->qc, $this->batch, $this->defectKarat, 1);

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.inspections.bulk-destroy'), [
            'ids' => [$ins1->id, $ins3->id],
        ]);

    $response->assertRedirect(route('admin.inspections.index'));
    $response->assertSessionHas('success');

    $this->assertSoftDeleted('quality_inspections', ['id' => $ins1->id]);
    $this->assertSoftDeleted('quality_inspections', ['id' => $ins3->id]);
    $this->assertNotSoftDeleted('quality_inspections', ['id' => $ins2->id]);
});

test('bulk delete validates empty or invalid selected ids', function () {
    $this->actingAs($this->admin)
        ->delete(route('admin.inspections.bulk-destroy'), ['ids' => []])
        ->assertSessionHasErrors(['ids']);

    $this->actingAs($this->admin)
        ->delete(route('admin.inspections.bulk-destroy'), ['ids' => [999999]])
        ->assertSessionHasErrors(['ids.0']);
});

test('admin can soft delete all quality inspections and create new inspection without number collision', function () {
    $ins1 = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 2);
    $ins2 = createSampleInspection($this->qc, $this->batch, $this->defectKarat, 3);

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.inspections.destroy-all'));

    $response->assertRedirect(route('admin.inspections.index'));
    $response->assertSessionHas('success');

    $this->assertSoftDeleted('quality_inspections', ['id' => $ins1->id]);
    $this->assertSoftDeleted('quality_inspections', ['id' => $ins2->id]);
    expect(QualityInspection::count())->toBe(0);

    // Deleting all when already empty returns error message gracefully
    $emptyResponse = $this->actingAs($this->admin)
        ->delete(route('admin.inspections.destroy-all'));
    $emptyResponse->assertRedirect(route('admin.inspections.index'));
    $emptyResponse->assertSessionHas('error');

    // Creating a new inspection after soft-delete must generate next sequential number without unique collision
    $newInspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 1);
    expect($newInspection->inspection_number)->not->toBe($ins1->inspection_number)
        ->and($newInspection->inspection_number)->not->toBe($ins2->inspection_number);
});

test('qc inspector is forbidden from deleting inspections and cannot see delete controls on index', function () {
    $inspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 2);

    // QC sees Edit but not delete controls on index
    $indexResponse = $this->actingAs($this->qc)->get(route('admin.inspections.index'));
    $indexResponse->assertOk()
        ->assertSee(route('admin.inspections.edit', $inspection))
        ->assertDontSee('Hapus Semua')
        ->assertDontSee('Hapus Terpilih');

    // Admin sees delete controls on index
    $adminIndexResponse = $this->actingAs($this->admin)->get(route('admin.inspections.index'));
    $adminIndexResponse->assertOk()
        ->assertSee('Hapus Semua')
        ->assertSee('Hapus Terpilih');

    // QC is forbidden (403) on all delete routes
    $this->actingAs($this->qc)
        ->delete(route('admin.inspections.destroy', $inspection))
        ->assertForbidden();

    $this->actingAs($this->qc)
        ->delete(route('admin.inspections.bulk-destroy'), ['ids' => [$inspection->id]])
        ->assertForbidden();

    $this->actingAs($this->qc)
        ->delete(route('admin.inspections.destroy-all'))
        ->assertForbidden();

    $this->assertNotSoftDeleted('quality_inspections', ['id' => $inspection->id]);
});

test('guest is redirected to login for edit, update, and delete endpoints', function () {
    $inspection = createSampleInspection($this->qc, $this->batch, $this->defectExcrap, 2);

    $this->get(route('admin.inspections.edit', $inspection))->assertRedirect(route('login'));
    $this->put(route('admin.inspections.update', $inspection), [])->assertRedirect(route('login'));
    $this->delete(route('admin.inspections.destroy', $inspection))->assertRedirect(route('login'));
    $this->delete(route('admin.inspections.bulk-destroy'), ['ids' => [$inspection->id]])->assertRedirect(route('login'));
    $this->delete(route('admin.inspections.destroy-all'))->assertRedirect(route('login'));
});
