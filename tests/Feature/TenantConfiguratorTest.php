<?php

use App\Enums\DatasheetAccessory;
use App\Enums\DatasheetCompliance;
use App\Enums\FireSafeTestStandard;
use App\Jobs\GenerateDatasheetPdfJob;
use App\Models\Customer;
use App\Models\GeneratedDatasheet;
use App\Models\Material;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ValveBomTemplate;
use App\Models\ValveDimension;
use App\Models\ValveModel;
use App\Support\TenantPlanLimits;
use Database\Seeders\TenantDatabaseSeeder;
use Database\Seeders\TenantSampleDatasheetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantConfiguratorTest extends TestCase
{
    use RefreshDatabase;

    private array $tenantDatabaseFiles = [];

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        DB::purge('tenant');
        foreach ($this->tenantDatabaseFiles as $path) {
            if (file_exists($path)) {
                unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_dynamic_monthly_quota_blocks_at_configured_limit(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        app(TenantPlanLimits::class)->setLimits($tenant, [
            'monthly_pdfs_limit' => 2,
            'active_users_limit' => null,
            'active_valve_models_limit' => null,
        ]);
        $this->assertSame(2, app(TenantPlanLimits::class)->limit($tenant, 'monthly_pdfs'));
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        for ($number = 1; $number <= 2; $number++) {
            $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
                'client_name' => 'Client '.$number,
                'project_reference' => 'PR-'.$number,
                'valve_model_id' => $model->id,
                'dimension_id' => $dimension->id,
                'bom_materials' => [[
                    'bom_template_id' => $bom->id,
                    'material_id' => $bom->standard_material_id,
                ]],
            ])->assertRedirect(route('tenant.datasheets.index'));
        }

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Blocked Client',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
        ])->assertSessionHasErrors('monthly_pdfs');

        tenancy()->initialize($tenant);
        $this->assertSame(2, GeneratedDatasheet::count());
        tenancy()->end();
    }

    public function test_sample_datasheet_seeder_creates_complete_tenant_data_once(): void
    {
        Queue::fake();
        [$tenant] = $this->createTenantUser('sales');
        [$otherTenant] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        $this->prepareTenantDatabase($otherTenant);

        Artisan::call('app:seed-sample-datasheet');
        Artisan::call('app:seed-sample-datasheet');

        $this->assertFalse(tenancy()->initialized);
        tenancy()->initialize($otherTenant);
        $this->assertSame(0, GeneratedDatasheet::where('document_number', 'SAMPLE-DS-VAL-204-A')->count());
        tenancy()->end();

        tenancy()->initialize($tenant);
        $model = ValveModel::where('name', 'Sample Globe Control Valve - FCV-204')->firstOrFail();
        $datasheet = GeneratedDatasheet::where('document_number', 'SAMPLE-DS-VAL-204-A')->firstOrFail();
        $snapshot = $datasheet->selected_specs;

        $this->assertSame(1, ValveModel::where('name', 'Sample Globe Control Valve - FCV-204')->count());
        $this->assertSame(1, $model->dimensions()->count());
        $this->assertSame(8, $model->bomTemplates()->count());
        $bodyBom = $model->bomTemplates()->where('part_number', 10)->firstOrFail();
        $this->assertSame('Body / Bonnet', $bodyBom->component_group);
        $this->assertSame('Pressure-Retaining Castings', $bodyBom->part_name);
        $this->assertSame('Control / Modulating', $snapshot['model']['valve_category']);
        $this->assertSame('Globe', $snapshot['model']['valve_type']);
        $this->assertSame('PRJ-409-UNIT2', $snapshot['project_reference']);
        $this->assertSame('FCV-204', $snapshot['datasheet_fields']['identification']['equipment_tag']);
        $this->assertSame(8, count($snapshot['bom']));
        $this->assertSame('Issued for Inquiry', $snapshot['datasheet_fields']['document_status']);
        $this->assertSame(1, Queue::pushed(
            GenerateDatasheetPdfJob::class,
            fn ($job, $queue) => $queue === 'high'
                && $job->tenantId === $tenant->id
                && $job->datasheetId === $datasheet->id,
        )->count());
        tenancy()->end();
    }

    public function test_sample_datasheet_seeder_refuses_production_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The sample datasheet seeder can only run in local or testing environments.');

        (new TenantSampleDatasheetSeeder)->run();
    }

    public function test_pdf_job_renders_the_datasheet_without_a_browser(): void
    {
        Queue::fake();
        [$tenant] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        (new TenantSampleDatasheetSeeder)->run();

        tenancy()->initialize($tenant);
        $datasheetId = GeneratedDatasheet::where('document_number', 'SAMPLE-DS-VAL-204-A')
            ->value('id');
        tenancy()->end();

        (new GenerateDatasheetPdfJob((int) $tenant->getKey(), (int) $datasheetId))->handle();

        tenancy()->initialize($tenant);
        $datasheet = GeneratedDatasheet::findOrFail($datasheetId);
        $pdfContents = Storage::disk('tenant_private')->get($datasheet->pdf_path);

        $this->assertSame('generated', $datasheet->status);
        $this->assertStringStartsWith('%PDF-', $pdfContents);
        $this->assertGreaterThan(100, strlen($pdfContents));
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdfContents));
        preg_match('/\/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+([0-9.]+)\s+([0-9.]+)\s*\]/', $pdfContents, $mediaBox);
        $this->assertEqualsWithDelta(595.28, (float) $mediaBox[1], 0.1);
        $this->assertEqualsWithDelta(841.89, (float) $mediaBox[2], 0.1);
        $this->assertEqualsWithDelta(8.27, (float) $mediaBox[1] / 72, 0.01);
        $this->assertEqualsWithDelta(11.69, (float) $mediaBox[2] / 72, 0.01);

        $pageStreams = $this->extractPdfPageStreams($pdfContents);
        preg_match(
            '/([0-9.]+)\s+([0-9.]+)\s+m\s+([0-9.]+)\s+([0-9.]+)\s+l\s+S/',
            $pageStreams[0],
            $firstHeaderLine,
        );
        $this->assertGreaterThanOrEqual(42, (float) $firstHeaderLine[1]);
        $this->assertGreaterThanOrEqual(800, (float) $firstHeaderLine[2]);

        Storage::disk('tenant_private')->deleteDirectory($tenant->tenant_uid);
        tenancy()->end();
    }

    public function test_snapshot_is_immutable_and_revision_has_monotonic_unique_number(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        app(TenantPlanLimits::class)->setLimits($tenant, ['monthly_pdfs_limit' => null]);
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);
        tenancy()->initialize($tenant);
        $model->update(['valve_category' => 'Control / Modulating']);
        $bom->update(['notes' => '<script>alert(1)</script>']);
        tenancy()->end();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Original Client',
            'project_reference' => 'TEND-1',
            'document_number' => 'TDS-TEST',
            'document_revision' => 'Rev 3',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'notes' => 'Original note',
            'datasheet_fields' => [
                'document_status' => 'Issued for Inquiry',
                'identification' => [
                    'equipment_tag' => 'FCV-204',
                    'pid_drawing_number' => 'PID-409-02-014',
                    'service_fluid_name' => 'Boiler feedwater',
                    'piping_line_spec' => '4-BFW-204-C3A',
                    'quantity_required' => '1 No.',
                    'installation_location' => 'Outdoor, Process Area B',
                ],
                'process_conditions' => [
                    'fluid_phase_state' => 'Liquid',
                    'flow_rate' => [
                        'units' => 'm3/h',
                        'minimum' => 35,
                        'normal' => 85,
                        'maximum' => 115,
                    ],
                    'outlet_pressure' => [
                        'units' => 'bar(g)',
                        'minimum' => 32,
                        'normal' => 33.5,
                        'maximum' => 34,
                        'shutoff_delta_p' => 45,
                    ],
                    'density' => [
                        'units' => 'kg/m3',
                        'minimum' => 950,
                        'normal' => 930,
                        'maximum' => 910,
                    ],
                    'specific_gravity' => [
                        'minimum' => 0.95,
                        'normal' => 0.93,
                        'maximum' => 0.91,
                    ],
                    'molecular_weight' => [
                        'units' => 'g/mol',
                        'minimum' => 18,
                        'normal' => 18,
                        'maximum' => 18,
                    ],
                    'viscosity' => [
                        'units' => 'cP',
                        'minimum' => 0.3,
                        'normal' => 0.2,
                        'maximum' => 0.1,
                    ],
                    'vapor_pressure' => [
                        'units' => 'bar(a)',
                        'minimum' => 1.4,
                        'normal' => 3.1,
                        'maximum' => 4.1,
                    ],
                    'design_pressure' => '50 bar(g)',
                    'design_temperature' => '180 C',
                ],
                'additional_process_conditions' => [[
                    'parameter' => 'Differential Pressure',
                    'units' => 'bar',
                    'minimum' => '5-10',
                    'normal' => '12',
                    'maximum' => '25',
                ]],
                'mechanical' => [
                    'line_size' => 'DN100 (4 inch)',
                ],
                'additional_mechanical_specs' => [[
                    'specification' => 'Coating',
                    'value' => 'Epoxy — 250 microns DFT',
                ]],
                'additional_bom_items' => [[
                    'part_name' => 'Instrument Manifold',
                    'material_details' => 'SS316 — Stainless steel 316',
                ]],
                'control_performance' => [
                    'valve_travel' => ['minimum' => 28, 'normal' => 62, 'maximum' => 79],
                    'required_capacity' => [
                        'units' => 'Cv',
                        'minimum' => 12.6,
                        'normal' => 36.8,
                        'maximum' => 58.4,
                    ],
                    'predicted_noise' => '76 dBA @ 1 m',
                    'selected_rated_cv' => 82,
                    'selected_rated_kv' => 70.9,
                    'cavitation_status' => 'Incipient cavitation mitigated',
                ],
                'additional_control_cases' => [[
                    'case_name' => 'Startup',
                    'valve_travel' => '22%',
                    'required_capacity' => 'Cv 42',
                    'predicted_noise' => '73 dBA',
                ]],
                'actuation' => [
                    'actuator_type' => 'Pneumatic spring-diaphragm',
                    'supply_rating' => '4.5 bar(g) instrument air',
                    'fail_safe_action' => 'Fail close — air to open',
                    'stroking_time' => '6 sec open / 5 sec close',
                    'mounted_accessories' => [DatasheetAccessory::SmartPositioner->value],
                ],
                'additional_accessories' => [[
                    'accessory' => 'Air filter regulator',
                    'details' => '1/2 in NPT <img src=x onerror=probe()>',
                ]],
                'testing_compliance' => [
                    'shell_test_standard' => 'ASME B16.34',
                    'seat_test_standard' => 'ANSI FCI 70-2',
                    'material_certification' => 'EN 10204 Type 3.1',
                    'ndt_requirements' => '100% RT on butt welds / PMI',
                    'fire_safe_test_standard' => FireSafeTestStandard::Other->value,
                    'fire_safe_test_standard_other' => 'Customer fire-test specification FS-12',
                    'special_compliance' => [DatasheetCompliance::Iso15848->value],
                    'other_compliance' => '',
                ],
                'additional_compliance' => [[
                    'item' => 'Witness test',
                    'standard' => 'API 598',
                    'status_notes' => 'Purchaser witness',
                ]],
                'additional_quality_planning' => [[
                    'item' => 'FAT',
                    'requirement_notes' => 'Witness hydrotest',
                ]],
                'revision' => [
                    'date' => '2026-11-27',
                    'description' => 'Issued for Design / Inquiry',
                    'prepared_by' => 'R. Patel',
                    'checked_by' => 'S. Mehta',
                    'approved_by' => 'A. Kulkarni',
                ],
            ],
        ])->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $original = GeneratedDatasheet::firstOrFail();
        $original->update(['status' => 'generated']);
        $snapshot = $original->selected_specs;
        $this->assertSame('Rev 3', $original->revision);
        $this->assertSame('2026-11-27', $snapshot['datasheet_fields']['revision']['date']);
        $this->assertSame('Control / Modulating', $snapshot['model']['valve_category']);
        $this->assertSame('Raised face', $snapshot['model']['flange_facing_finish']);
        $this->assertSame('Bolted bonnet', $snapshot['model']['bonnet_cover_type']);
        $this->assertSame('Reduced port', $snapshot['model']['bore_port_configuration']);
        $this->assertSame('Equal Percentage', $snapshot['model']['flow_characteristic']);
        $this->assertSame('ANSI Class V', $snapshot['model']['seat_leakage_class']);
        $this->assertSame('FCV-204', $snapshot['datasheet_fields']['identification']['equipment_tag']);
        $this->assertSame(85, $snapshot['datasheet_fields']['process_conditions']['flow_rate']['normal']);
        $this->assertSame('Differential Pressure', $snapshot['datasheet_fields']['additional_process_conditions'][0]['parameter']);
        $this->assertSame('Coating', $snapshot['datasheet_fields']['additional_mechanical_specs'][0]['specification']);
        $this->assertSame('Epoxy — 250 microns DFT', $snapshot['datasheet_fields']['additional_mechanical_specs'][0]['value']);
        $this->assertArrayNotHasKey('units', $snapshot['datasheet_fields']['additional_mechanical_specs'][0]);
        $this->assertSame('Instrument Manifold', $snapshot['datasheet_fields']['additional_bom_items'][0]['part_name']);
        $this->assertSame('SS316 — Stainless steel 316', $snapshot['datasheet_fields']['additional_bom_items'][0]['material_details']);
        $this->assertArrayNotHasKey('material_code', $snapshot['datasheet_fields']['additional_bom_items'][0]);
        $this->assertSame('Startup', $snapshot['datasheet_fields']['additional_control_cases'][0]['case_name']);
        $this->assertSame('Air filter regulator', $snapshot['datasheet_fields']['additional_accessories'][0]['accessory']);
        $this->assertSame('Witness test', $snapshot['datasheet_fields']['additional_compliance'][0]['item']);
        $this->assertSame('FAT', $snapshot['datasheet_fields']['additional_quality_planning'][0]['item']);
        $this->assertArrayNotHasKey('due_date', $snapshot['datasheet_fields']['additional_quality_planning'][0]);
        $this->assertSame('Gate Ready', $model->fresh()->name);
        $this->assertSame('Body / Bonnet', $snapshot['bom'][0]['component_group']);
        $this->assertSame('1.000', $snapshot['bom'][0]['quantity_per_valve']);
        $this->assertSame('ea', $snapshot['bom'][0]['unit']);
        $this->assertSame('<script>alert(1)</script>', $snapshot['bom'][0]['notes']);
        $this->assertSame('ASTM A216 WCB', $snapshot['bom'][0]['material_code']);
        $this->assertSame([DatasheetAccessory::SmartPositioner->value], $snapshot['datasheet_fields']['actuation']['mounted_accessories']);
        $this->assertSame('ASME B16.34', $snapshot['datasheet_fields']['testing_compliance']['shell_test_standard']);
        $this->assertSame('ANSI FCI 70-2', $snapshot['datasheet_fields']['testing_compliance']['seat_test_standard']);
        $this->assertSame(FireSafeTestStandard::Other->value, $snapshot['datasheet_fields']['testing_compliance']['fire_safe_test_standard']);
        $this->assertSame('Customer fire-test specification FS-12', $snapshot['datasheet_fields']['testing_compliance']['fire_safe_test_standard_other']);
        $this->assertSame([DatasheetCompliance::Iso15848->value], $snapshot['datasheet_fields']['testing_compliance']['special_compliance']);
        $this->assertSame('Gate', $snapshot['model']['valve_type']);

        $pdfHtml = view('tenant.datasheets.pdf', [
            'datasheet' => $original,
            'snapshot' => $snapshot,
        ])->render();
        $this->assertStringContainsString('FCV-204', $pdfHtml);
        $this->assertStringContainsString('Original Client', $pdfHtml);
        $this->assertStringContainsString('<tr><td>Revision:</td><td>Rev 3</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td>Document Status:</td><td>Issued for Inquiry</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td>Date:</td><td>2026-11-27</td></tr>', $pdfHtml);
        $this->assertStringContainsString('Valve Type / Pattern', $pdfHtml);
        $this->assertStringContainsString('Gate / Gate Ready', $pdfHtml);
        $this->assertStringContainsString('PROCESS &amp; OPERATING CONDITIONS', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Density</td><td class="center">kg/m3</td><td class="center">950</td><td class="center">930</td><td class="center">910</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<td class="label">Differential Pressure</td>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Specific Gravity</td><td class="center">—</td><td class="center">0.95</td><td class="center">0.93</td><td class="center">0.91</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Molecular Weight</td><td class="center">g/mol</td><td class="center">18</td><td class="center">18</td><td class="center">18</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Viscosity</td><td class="center">cP</td><td class="center">0.3</td><td class="center">0.2</td><td class="center">0.1</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Vapor Pressure (P<sub>v</sub>)</td><td class="center">bar(a)</td><td class="center">1.4</td><td class="center">3.1</td><td class="center">4.1</td></tr>', $pdfHtml);
        $this->assertStringNotContainsString('Density / Specific<br>Gravity / MW', $pdfHtml);
        $this->assertStringNotContainsString('Viscosity / Vapor<br>Pressure', $pdfHtml);
        $this->assertStringContainsString('Shut-off: 45', $pdfHtml);
        $this->assertStringContainsString('Equal Percentage', $pdfHtml);
        $this->assertStringContainsString('Bolted bonnet', $pdfHtml);
        $this->assertStringContainsString('Coating', $pdfHtml);
        $this->assertStringContainsString('<td colspan="3">Epoxy — 250 microns DFT</td>', $pdfHtml);
        $this->assertStringContainsString('Shell / Body Test Standard', $pdfHtml);
        $this->assertStringContainsString('Seat / Closure Test Standard', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Fire-safe Test Standard</td><td>Customer fire-test specification FS-12</td></tr>', $pdfHtml);
        $this->assertStringNotContainsString('Other: Customer fire-test specification FS-12', $pdfHtml);
        $this->assertStringContainsString('ASME B16.34', $pdfHtml);
        $this->assertStringContainsString('<tr class="subhead"><td>Planning Item</td><td>Requirement / Notes</td></tr>', $pdfHtml);
        $this->assertStringNotContainsString('<td>Due Date</td>', $pdfHtml);
        $this->assertStringContainsString('ANSI FCI 70-2', $pdfHtml);
        $this->assertStringContainsString('CONTROL VALVE SIZING &amp; PERFORMANCE (COMPLETE FOR MODULATING SERVICE)', $pdfHtml);
        $this->assertStringContainsString('ADDITIONAL CONTROL SIZING CASES', $pdfHtml);
        $this->assertStringContainsString('Startup', $pdfHtml);
        $this->assertStringContainsString('S. No.', $pdfHtml);
        $this->assertStringContainsString('Part name', $pdfHtml);
        $this->assertStringContainsString('Material details', $pdfHtml);
        $this->assertStringContainsString('Instrument Manifold', $pdfHtml);
        $this->assertStringContainsString('SS316 — Stainless steel 316', $pdfHtml);
        $this->assertStringNotContainsString('Qty / Unit', $pdfHtml);
        $this->assertStringContainsString('<td class="center">1</td>', $pdfHtml);
        $this->assertStringContainsString('<td class="label">Body</td>', $pdfHtml);
        $this->assertStringNotContainsString('<td class="center">1.000 ea</td>', $pdfHtml);
        $this->assertStringNotContainsString('Body &amp; Bonnet', $pdfHtml);
        $this->assertStringNotContainsString('alert(1)', $pdfHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $pdfHtml);
        $this->assertStringContainsString('Smart Positioner (4-20 mA HART)', $pdfHtml);
        $this->assertStringContainsString('Air filter regulator', $pdfHtml);
        $this->assertStringContainsString('1/2 in NPT &lt;img src=x onerror=probe()&gt;', $pdfHtml);
        $this->assertStringNotContainsString('<img src=x onerror=probe()>', $pdfHtml);
        $this->assertStringContainsString('□ Limit Switches', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">NACE MR0175 (Sour Service)</td><td>NIL</td></tr>', $pdfHtml);
        $this->assertStringNotContainsString('API 607 (Fire Safe)</td><td>NIL', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">ISO 15848-1 (Fugitive Emissions)</td><td>Applicable</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">SIL Certified</td><td>NIL</td></tr>', $pdfHtml);
        $this->assertStringContainsString('Purchaser witness', $pdfHtml);
        $this->assertStringContainsString('Witness hydrotest', $pdfHtml);
        $this->assertStringContainsString('<tr class="subhead"><td>Planning Item</td><td>Requirement / Notes</td></tr>', $pdfHtml);
        $this->assertStringNotContainsString('2026-12-10', $pdfHtml);
        $this->assertStringNotContainsString('□ NACE MR0175', $pdfHtml);
        $this->assertStringContainsString('<td class="center">3</td>', $pdfHtml);
        $this->assertStringContainsString('@page { size: A4 portrait; margin: 0; }', $pdfHtml);
        $this->assertStringContainsString('padding: 12mm 15mm 18mm', $pdfHtml);
        $this->assertStringContainsString('Page <span class="pdf-page-number"></span> of 2', $pdfHtml);
        $this->assertStringNotContainsString('Selected Dimension Measurements', $pdfHtml);
        $this->assertStringContainsString('R. Patel', $pdfHtml);

        $legacySnapshot = $snapshot;
        unset(
            $legacySnapshot['datasheet_fields']['testing_compliance']['fire_safe_test_standard'],
            $legacySnapshot['datasheet_fields']['testing_compliance']['fire_safe_test_standard_other'],
        );
        $legacySnapshot['datasheet_fields']['testing_compliance']['special_compliance'][] = FireSafeTestStandard::LEGACY_SPECIAL_COMPLIANCE_VALUE;
        $legacyPdfHtml = view('tenant.datasheets.pdf', [
            'datasheet' => $original,
            'snapshot' => $legacySnapshot,
        ])->render();
        $this->assertStringContainsString('<tr><td class="label">Fire-safe Test Standard</td><td>API 607</td></tr>', $legacyPdfHtml);

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Duplicate Number Client',
            'document_number' => 'TDS-TEST',
            'document_revision' => 'Rev 3',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
        ])->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $duplicate = GeneratedDatasheet::where('document_number', 'TDS-TEST-1')
            ->where('revision', 'Rev 3')
            ->firstOrFail();
        $this->assertSame('TDS-TEST-1', $duplicate->document_number);
        $this->assertSame('Rev 3', $duplicate->revision);

        $model->update(['name' => 'Renamed Model']);
        $bom->update(['part_name' => 'Renamed Part']);
        tenancy()->end();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.revision', $original))
            ->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $revision = GeneratedDatasheet::where('revision', 'Rev 4')->firstOrFail();
        $this->assertSame('TDS-TEST', $revision->document_number);
        $this->assertSame($original->id, $revision->parent_datasheet_id);
        $this->assertSame($snapshot, $revision->selected_specs);
        $this->assertSame('Original note', $revision->selected_specs['notes']);
        tenancy()->end();
    }

    public function test_rejects_cross_model_datasheet_references_and_inactive_materials(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        tenancy()->initialize($tenant);
        $otherModel = ValveModel::create([
            'name' => 'Other Model',
            'valve_category' => 'Control / Modulating',
            'valve_type' => 'Globe',
            'design_standard' => 'BS 1414',
            'testing_standard' => 'API 598',
            'is_active' => true,
        ]);
        $otherDimension = ValveDimension::create([
            'valve_model_id' => $otherModel->id,
            'size_inch' => '8"',
            'pressure_class' => 'Class 300',
            'end_connection' => 'RTJ',
        ]);
        $otherBom = ValveBomTemplate::create([
            'valve_model_id' => $otherModel->id,
            'part_number' => 1,
            'part_name' => 'Other Model Body',
            'component_group' => 'Body / Bonnet',
            'quantity_per_valve' => 1,
            'unit' => 'ea',
            'notes' => null,
            'standard_material_id' => $bom->standard_material_id,
        ]);
        $inactive = Material::create([
            'code' => 'INACTIVE-X',
            'name' => 'Inactive',
            'category' => 'Trim/Stem',
            'is_active' => false,
        ]);
        tenancy()->end();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Invalid',
            'valve_model_id' => $model->id,
            'dimension_id' => $otherDimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $inactive->id,
            ]],
        ])->assertSessionHasErrors('dimension_id');

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Inactive BOM Material',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $inactive->id,
            ]],
        ])->assertSessionHasErrors('bom_materials');

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Cross-model BOM Template',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $otherBom->id,
                'material_id' => $bom->standard_material_id,
            ]],
        ])->assertSessionHasErrors('bom_materials');

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Empty BOM',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [],
        ])->assertSessionHasErrors('bom_materials');

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        tenancy()->end();
    }

    public function test_datasheet_rejects_invalid_revision_and_date_values(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Invalid Revision Metadata',
            'document_revision' => 'Revision A',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'datasheet_fields' => [
                'revision' => ['date' => 'next week'],
            ],
        ])->assertSessionHasErrors([
            'document_revision',
            'datasheet_fields.revision.date',
        ]);

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        $this->assertSame(0, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
        tenancy()->end();
    }

    public function test_custom_datasheet_rows_are_capped_at_twenty_per_section(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);
        Queue::fake();

        $rows = [];
        for ($index = 0; $index < 21; $index++) {
            $rows[] = ['parameter' => 'Custom parameter '.$index];
        }

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Too Many Custom Rows',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'datasheet_fields' => [
                'additional_process_conditions' => $rows,
            ],
        ])->assertSessionHasErrors('datasheet_fields.additional_process_conditions');

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        $this->assertSame(0, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
        tenancy()->end();
    }

    public function test_custom_datasheet_rows_reject_unrecognized_fields(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);
        Queue::fake();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Unexpected Custom Row Field',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'datasheet_fields' => [
                'additional_process_conditions' => [[
                    'parameter' => 'Differential pressure',
                    'unexpected' => 'must not be persisted',
                ]],
            ],
        ])->assertSessionHasErrors('datasheet_fields.additional_process_conditions.0');

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        $this->assertSame(0, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
        tenancy()->end();
    }

    public function test_datasheet_rejects_invalid_process_and_planning_values_and_unknown_accessories(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Invalid Engineering Inputs',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'datasheet_fields' => [
                'process_conditions' => [
                    'flow_rate' => ['minimum' => 'not-a-number'],
                ],
                'control_performance' => ['predicted_noise' => '76 dBA'],
                'additional_control_cases' => [['case_name' => 'Startup']],
                'actuation' => [
                    'mounted_accessories' => ['Unknown accessory'],
                ],
                'quality_planning' => [
                    'itp_required' => 'Sometimes',
                    'required_on_site_date' => 'next week',
                ],
            ],
            'snapshot_edits' => [
                'model' => ['is_active' => false],
            ],
        ])->assertSessionHasErrors([
            'datasheet_fields.process_conditions.flow_rate.minimum',
            'datasheet_fields.control_performance',
            'datasheet_fields.additional_control_cases',
            'datasheet_fields.actuation.mounted_accessories.0',
            'datasheet_fields.quality_planning.itp_required',
            'datasheet_fields.quality_planning.required_on_site_date',
            'snapshot_edits.model',
        ]);
    }

    public function test_datasheet_requires_a_custom_fire_safe_standard_when_other_is_selected(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'Custom Fire-safe Standard',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'datasheet_fields' => [
                'testing_compliance' => [
                    'fire_safe_test_standard' => FireSafeTestStandard::Other->value,
                ],
            ],
        ])->assertSessionHasErrors('datasheet_fields.testing_compliance.fire_safe_test_standard_other');
    }

    public function test_new_datasheet_uses_compact_setup_and_opens_editor_without_creating_a_record(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension] = $this->createReadyModel($tenant);
        tenancy()->initialize($tenant);
        $model->update(['end_connection_standard' => 'ASME B16.5']);
        tenancy()->end();

        $this->actingAs($sales, 'web')
            ->get(route('tenant.datasheets.create'))
            ->assertOk()
            ->assertSee('Step 1 of 2')
            ->assertSee('name="client_name"', false)
            ->assertSee('name="customer_id"', false)
            ->assertSee('data-load-url="'.route('tenant.contacts.lookup').'"', false)
            ->assertSee('data-open-modal="datasheet-client-quick-create-modal"', false)
            ->assertSee('Add new contact')
            ->assertSee('name="project_reference"', false)
            ->assertSee('name="document_number"', false)
            ->assertSee('valve_model_id', false)
            ->assertSee('dimension_id', false)
            ->assertSee('Next')
            ->assertDontSee('datasheet_fields[process_conditions][flow_rate][minimum]', false)
            ->assertDontSee('BOM materials');

        $response = $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'client_name' => 'Setup Client',
            'project_reference' => 'SETUP-204',
            'document_number' => 'TDS-SETUP',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
        ]);
        $response->assertRedirect();
        $editorUrl = $response->headers->get('Location');
        $draftId = basename((string) parse_url($editorUrl, PHP_URL_PATH));

        $this->actingAs($sales, 'web')->get($editorUrl)
            ->assertOk()
            ->assertSee('Step 2 of 2')
            ->assertSee('data-mode="edit"', false)
            ->assertSee('id="editor-mode-edit"', false)
            ->assertSee('id="editor-mode-preview"', false)
            ->assertSee('<button id="editor-mode-preview" type="button" class="editor-mode-button" aria-pressed="false" data-preview-url="'.route('tenant.datasheets.preview', $draftId).'">Preview</button>', false)
            ->assertSee('id="datasheet-preview-section"', false)
            ->assertSee('id="datasheet-editor-body"', false)
            ->assertSee('data-preview-url="'.route('tenant.datasheets.preview', $draftId).'"', false)
            ->assertSee('id="datasheet-preview-frame"', false)
            ->assertSee('sandbox hidden', false)
            ->assertDontSee('datasheet-preview-dialog', false)
            ->assertDontSee('PDF Preview')
            ->assertDontSee('id="datasheet-section-nav"', false)
            ->assertDontSee('href="#section-h"', false)
            ->assertSee('class="datasheet-table editor-section document-details-section"', false)
            ->assertSee('>DOCUMENT DETAILS</th>', false)
            ->assertSee('name="document_revision"', false)
            ->assertSee('id="document-revision-input"', false)
            ->assertSee('name="datasheet_fields[revision][date]"', false)
            ->assertSee('type="date" name="datasheet_fields[revision][date]"', false)
            ->assertSee('document-project-reference-input', false)
            ->assertSee('>Revision</td>', false)
            ->assertSee('>Date</td>', false)
            ->assertSee('>Document Status</td>', false)
            ->assertSee('>Project Reference</td>', false)
            ->assertSee('class="document-brand-cell w-[55%]"', false)
            ->assertSee('class="datasheet-table editor-section identification-section"', false)
            ->assertSee('class="datasheet-table editor-section process-conditions-section"', false)
            ->assertSee('class="datasheet-table editor-section bom-section"', false)
            ->assertSee('class="datasheet-table editor-section quality-planning-section"', false)
            ->assertSee('data-repeatable-add="additional_process_conditions"', false)
            ->assertSee('data-repeatable-add="additional_mechanical_specs"', false)
            ->assertSee('data-repeatable-add="additional_bom_items"', false)
            ->assertSee('data-bom-row', false)
            ->assertSee('data-bom-remove', false)
            ->assertSee('data-bom-undo', false)
            ->assertSee('data-lucide="minus" class="h-4 w-4" aria-hidden="true"', false)
            ->assertSee('data-repeatable-add="additional_control_cases"', false)
            ->assertSee('data-repeatable-add="additional_accessories"', false)
            ->assertSee('data-repeatable-add="additional_compliance"', false)
            ->assertSee('data-repeatable-add="additional_quality_planning"', false)
            ->assertSee('name="datasheet_fields[additional_process_conditions][__INDEX__][parameter]"', false)
            ->assertSee('name="datasheet_fields[additional_mechanical_specs][__INDEX__][specification]"', false)
            ->assertSee('name="datasheet_fields[additional_mechanical_specs][__INDEX__][value]"', false)
            ->assertDontSee('name="datasheet_fields[additional_mechanical_specs][__INDEX__][units]"', false)
            ->assertSee('name="datasheet_fields[additional_bom_items][__INDEX__][material_details]"', false)
            ->assertDontSee('name="datasheet_fields[additional_bom_items][__INDEX__][material_code]"', false)
            ->assertSee('name="datasheet_fields[additional_quality_planning][__INDEX__][requirement_notes]"', false)
            ->assertDontSee('name="datasheet_fields[additional_quality_planning][__INDEX__][due_date]"', false)
            ->assertSee('type="date" name="datasheet_fields[quality_planning][required_on_site_date]"', false)
            ->assertSee('>Valve Type</td>', false)
            ->assertSee('>Valve Model / Pattern</td>', false)
            ->assertSee('name="client_name"', false)
            ->assertSee('placeholder="Client Name"', false)
            ->assertSee('name="datasheet_fields[process_conditions][flow_rate][minimum]"', false)
            ->assertSee('type="text" name="datasheet_fields[process_conditions][flow_rate][minimum]"', false)
            ->assertSee('class="control-performance-edit-row"', false)
            ->assertDontSee('control-performance-preview-row', false)
            ->assertSee('name="datasheet_fields[control_performance][valve_travel][minimum]"', false)
            ->assertSee('name="datasheet_fields[control_performance][required_capacity][units]"', false)
            ->assertSee('name="datasheet_fields[control_performance][selected_rated_cv]"', false)
            ->assertSee('placeholder="Min"', false)
            ->assertSee('placeholder="Flow Rate"', false)
            ->assertSee('placeholder="Inlet Pressure"', false)
            ->assertSee('placeholder="Specific Gravity"', false)
            ->assertSee('class="process-condition-edit-row"', false)
            ->assertDontSee('process-condition-preview-row', false)
            ->assertSee('Vapor Pressure (Pv)', false)
            ->assertDontSee('type="number"', false)
            ->assertSee('placeholder="Custom Fire-safe Standard"', false)
            ->assertSee('placeholder="Witness / Hold Points"', false)
            ->assertDontSee('placeholder="Enter', false)
            ->assertDontSee('id="sidebar"', false)
            ->assertDontSee('id="mobileMenuBtn"', false)
            ->assertDontSee('ValveTDS · Technical documentation made simple')
            ->assertSee('name="snapshot_edits[model][name]"', false)
            ->assertSee('value="Gate Ready"', false)
            ->assertSee('name="datasheet_fields[mechanical][nominal_size]"', false)
            ->assertSee('value="(4&quot;) Body"', false)
            ->assertSee('name="datasheet_fields[mechanical][end_connections]"', false)
            ->assertSee('value="Flanged RF (ASME B16.5)"', false)
            ->assertDontSee('name="snapshot_edits[dimension][end_connection]"', false)
            ->assertDontSee('name="snapshot_edits[model][end_connection_standard]"', false)
            ->assertSee('name="datasheet_fields[testing_compliance][shell_test_standard]"', false)
            ->assertSee('name="datasheet_fields[testing_compliance][seat_test_standard]"', false)
            ->assertSee('H. QUALITY &amp; PROJECT PLANNING', false)
            ->assertSee('name="datasheet_fields[quality_planning][itp_required]"', false)
            ->assertSee('name="datasheet_fields[quality_planning][third_party_inspection_required]"', false)
            ->assertSee('name="datasheet_fields[quality_planning][witness_hold_points]"', false)
            ->assertSee('name="datasheet_fields[quality_planning][quality_documents_required]"', false)
            ->assertSee('name="datasheet_fields[quality_planning][required_on_site_date]"', false)
            ->assertSee('name="datasheet_fields[quality_planning][vendor_document_submission_due_date]"', false)
            ->assertSee('name="datasheet_fields[quality_planning][inspection_fat_target_date]"', false)
            ->assertSee('name="datasheet_fields[testing_compliance][fire_safe_test_standard]"', false)
            ->assertSee('value="API 607"', false)
            ->assertSee('value="API 6FA"', false)
            ->assertSee('value="ISO 10497"', false)
            ->assertSee('value="Other"', false)
            ->assertSee('name="datasheet_fields[testing_compliance][fire_safe_test_standard_other]"', false)
            ->assertDontSee('name="datasheet_fields[testing_compliance][hydrostatic_seat_test_standard]"', false)
            ->assertDontSee('name="snapshot_edits[dimension][size_dn]"', false)
            ->assertDontSee('name="snapshot_edits[dimension][size_inch]"', false)
            ->assertDontSee('name="datasheet_fields[mechanical][line_size]"', false)
            ->assertSee('name="snapshot_edits[bom][0][part_name]"', false)
            ->assertSee('name="snapshot_edits[bom][0][material_details]"', false)
            ->assertSee('value="ASTM A216 WCB — Carbon Steel Cast"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][material_code]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][material_name]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][component_group]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][notes]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][quantity_and_unit]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][quantity_per_valve]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][unit]"', false)
            ->assertSee('>S. No.</td>', false)
            ->assertSee('>Part name</td>', false)
            ->assertSee('>Material details</td>', false)
            ->assertDontSee('>Qty / Unit</td>', false)
            ->assertSee('Create datasheet');

        $this->actingAs($sales, 'web')
            ->post(route('tenant.datasheets.editor.back', $draftId))
            ->assertRedirect(route('tenant.datasheets.create'));
        $this->actingAs($sales, 'web')->get(route('tenant.datasheets.create'))
            ->assertOk()
            ->assertSee('value="Setup Client"', false)
            ->assertSee('value="SETUP-204"', false);

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        $this->assertSame(0, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
        tenancy()->end();
    }

    public function test_datasheet_preview_renders_current_values_with_the_pdf_layout_without_persisting(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);
        $draft = '3a58efc3-74ea-4c7a-badc-3fcb7f789c11';
        $payload = [
            'draft_id' => $draft,
            'client_name' => '',
            'document_number' => '',
            'document_revision' => '',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'snapshot_edits' => [
                'model' => ['name' => '<script>alert(1)</script>'],
                'bom' => [0 => ['part_name' => 'Project Body']],
            ],
        ];

        $response = $this->actingAs($sales, 'web')
            ->withSession([
                'tenant_datasheet_drafts' => [
                    $draft => [
                        'valve_model_id' => $model->id,
                        'dimension_id' => $dimension->id,
                    ],
                ],
            ])
            ->postJson(route('tenant.datasheets.preview', $draft), $payload);

        $response->assertOk()
            ->assertSee('<title>PREVIEW — Industrial Valve Engineering Datasheet</title>', false)
            ->assertSee('Project Body')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('A. IDENTIFICATION &amp; GENERAL DATA', false);

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        tenancy()->end();
        $this->assertSame(0, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
    }

    public function test_datasheet_preview_returns_validation_errors_for_an_invalid_revision(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);
        $draft = '3a58efc3-74ea-4c7a-badc-3fcb7f789c11';

        $response = $this->actingAs($sales, 'web')
            ->withSession([
                'tenant_datasheet_drafts' => [
                    $draft => [
                        'valve_model_id' => $model->id,
                        'dimension_id' => $dimension->id,
                    ],
                ],
            ])
            ->postJson(route('tenant.datasheets.preview', $draft), [
                'draft_id' => $draft,
                'client_name' => '',
                'document_revision' => 'Revision A',
                'valve_model_id' => $model->id,
                'dimension_id' => $dimension->id,
                'bom_materials' => [[
                    'bom_template_id' => $bom->id,
                    'material_id' => $bom->standard_material_id,
                ]],
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('document_revision')
            ->assertJsonPath('errors.document_revision.0', 'The document revision field format is invalid.');

        tenancy()->initialize($tenant);
        $this->assertSame(0, GeneratedDatasheet::count());
        tenancy()->end();
        $this->assertSame(0, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
    }

    public function test_datasheet_editor_displays_bom_serial_number_without_quantity_column(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);
        tenancy()->initialize($tenant);
        $bom->update(['part_name' => 'Body & Bonnet']);
        tenancy()->end();

        $response = $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'client_name' => 'Duplicate Label Client',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
        ]);
        $draftId = basename((string) parse_url((string) $response->headers->get('Location'), PHP_URL_PATH));

        $this->actingAs($sales, 'web')
            ->get(route('tenant.datasheets.editor', $draftId))
            ->assertOk()
            ->assertSee('type="text" name="snapshot_edits[bom][0][part_name]"', false)
            ->assertSee('value="Body &amp; Bonnet"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][component_group]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][quantity_and_unit]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][quantity_per_valve]"', false)
            ->assertDontSee('name="snapshot_edits[bom][0][unit]"', false)
            ->assertSee('>S. No.</td>', false)
            ->assertSee('<td class="text-center">1</td>', false)
            ->assertDontSee('>Qty / Unit</td>', false)
            ->assertDontSee('>Quantity</td>', false)
            ->assertDontSee('>Unit</td>', false);
    }

    public function test_removing_a_catalog_bom_row_only_changes_the_new_datasheet_snapshot(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        tenancy()->initialize($tenant);
        $originalMaterialId = $bom->standard_material_id;
        $bom->update(['part_name' => 'Removed Catalog Part']);
        $removedMaterial = Material::create([
            'code' => 'REMOVE-ME',
            'name' => 'Material for removed row',
            'category' => 'Trim/Stem',
            'is_active' => true,
        ]);
        $bom->update(['standard_material_id' => $removedMaterial->id]);
        $remainingBom = ValveBomTemplate::create([
            'valve_model_id' => $model->id,
            'part_number' => 2,
            'part_name' => 'Remaining Catalog Part',
            'component_group' => 'Trim',
            'quantity_per_valve' => 1,
            'unit' => 'ea',
            'notes' => null,
            'standard_material_id' => $originalMaterialId,
        ]);
        tenancy()->end();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'client_name' => 'BOM Removal Project',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $remainingBom->id,
                'material_id' => $remainingBom->standard_material_id,
            ]],
        ])->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $datasheet = GeneratedDatasheet::firstOrFail();
        $snapshot = $datasheet->selected_specs;
        $pdfHtml = view('tenant.datasheets.pdf', [
            'datasheet' => $datasheet,
            'snapshot' => $snapshot,
        ])->render();

        $this->assertCount(1, $snapshot['bom']);
        $this->assertSame(2, $snapshot['bom'][0]['part_number']);
        $this->assertSame('Remaining Catalog Part', $snapshot['bom'][0]['part_name']);
        $this->assertStringContainsString('Remaining Catalog Part', $pdfHtml);
        $this->assertStringNotContainsString('Removed Catalog Part', $pdfHtml);
        $this->assertStringNotContainsString('REMOVE-ME', $pdfHtml);
        $this->assertSame('Gate Ready', ValveModel::findOrFail($model->id)->name);
        $this->assertSame('4"', ValveDimension::findOrFail($dimension->id)->size_inch);
        $this->assertSame('Removed Catalog Part', $bom->fresh()->part_name);
        $this->assertSame($removedMaterial->id, $bom->fresh()->standard_material_id);
        $this->assertSame('Remaining Catalog Part', $remainingBom->fresh()->part_name);
        $this->assertSame('Material for removed row', $removedMaterial->fresh()->name);
        $this->assertSame(1, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
        tenancy()->end();
    }

    public function test_datasheet_editor_preloads_engineering_values_and_keeps_step_one_details(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        tenancy()->initialize($tenant);
        $otherDimension = ValveDimension::create([
            'valve_model_id' => $model->id,
            'size_inch' => '6"',
            'pressure_class' => 'Class 300',
            'end_connection' => 'Flanged RF',
        ]);
        $preloadedMaterial = Material::create([
            'code' => 'PRELOAD-SS316',
            'name' => 'Preloaded stainless steel',
            'category' => 'Trim/Stem',
            'is_active' => true,
        ]);
        $bom->update(['optional_material_ids' => [$preloadedMaterial->id]]);

        $createDatasheet = function (
            string $documentNumber,
            string $revision,
            string $status,
            array $snapshot,
        ) use ($model, $sales): void {
            GeneratedDatasheet::create([
                'created_by_user_id' => $sales->id,
                'valve_model_id' => $model->id,
                'document_number' => $documentNumber,
                'revision' => $revision,
                'client_name' => 'Previous client',
                'project_reference' => 'PREVIOUS-PROJECT',
                'selected_specs' => $snapshot,
                'status' => $status,
            ]);
        };
        $latestSnapshot = [
            'model' => [
                'name' => 'Latest Project Valve',
                'design_standard' => 'Latest Project Standard',
            ],
            'dimension' => [
                'id' => $dimension->id,
                'size_inch' => 'Latest Size Override',
                'pressure_class' => 'Latest Pressure Override',
            ],
            'bom' => [[
                'part_number' => $bom->part_number,
                'part_name' => 'Latest Body Override',
                'material_code' => $preloadedMaterial->code,
                'material_details' => 'Latest custom material detail',
            ]],
            'client_name' => 'Previous client',
            'project_reference' => 'PREVIOUS-PROJECT',
            'notes' => 'Previous project vendor notes',
            'datasheet_fields' => [
                'document_status' => 'Previous document status',
                'identification' => [
                    'equipment_tag' => 'PREVIOUS-TAG',
                    'pid_drawing_number' => 'PREVIOUS-PID',
                    'piping_line_spec' => 'PREVIOUS-LINE',
                    'service_fluid_name' => 'Latest process fluid',
                    'quantity_required' => '8',
                    'installation_location' => 'Previous location',
                ],
                'process_conditions' => [
                    'fluid_phase_state' => 'Latest engineering fluid',
                    'flow_rate' => ['units' => 'm³/h', 'normal' => 88],
                ],
                'additional_mechanical_specs' => [[
                    'specification' => 'Coating',
                    'value' => 'Latest coating value',
                ]],
                'quality_planning' => ['witness_hold_points' => 'Previous project hold point'],
                'revision' => [
                    'date' => '2025-01-02',
                    'description' => 'Previous revision description',
                    'prepared_by' => 'Previous preparer',
                    'checked_by' => 'Previous checker',
                    'approved_by' => 'Previous approver',
                ],
            ],
        ];

        $createDatasheet('TDS-OLDER', 'Rev 1', 'generated', [
            'dimension' => ['id' => $dimension->id],
            'model' => ['name' => 'Older Project Valve'],
        ]);
        $createDatasheet('TDS-LATEST', 'Rev 7', 'generated', $latestSnapshot);
        $createDatasheet('TDS-QUEUED', 'Rev 1', 'queued', [
            'dimension' => ['id' => $dimension->id],
            'model' => ['name' => 'Queued project leak'],
        ]);
        $createDatasheet('TDS-FAILED', 'Rev 1', 'failed', [
            'dimension' => ['id' => $dimension->id],
            'model' => ['name' => 'Failed project leak'],
        ]);
        $createDatasheet('TDS-OTHER-DIMENSION', 'Rev 1', 'generated', [
            'dimension' => ['id' => $otherDimension->id],
            'model' => ['name' => 'Wrong dimension leak'],
        ]);
        tenancy()->end();

        $setup = $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'client_name' => 'Setup Client',
            'project_reference' => 'SETUP-PROJECT',
            'document_number' => 'TDS-SETUP',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
        ]);
        $draftId = basename((string) parse_url((string) $setup->headers->get('Location'), PHP_URL_PATH));

        $this->actingAs($sales, 'web')->get(route('tenant.datasheets.editor', $draftId))
            ->assertOk()
            ->assertSee('Engineering values preloaded from TDS-LATEST (Rev 7).')
            ->assertSee('value="Latest Project Valve"', false)
            ->assertSee('value="Latest Project Standard"', false)
            ->assertSee('value="(Latest Size Override) Body"', false)
            ->assertSee('value="Latest Pressure Override"', false)
            ->assertSee('value="Latest Body Override"', false)
            ->assertSee('value="Latest custom material detail"', false)
            ->assertSee('value="Latest engineering fluid"', false)
            ->assertSee('value="Latest coating value"', false)
            ->assertSee('name="datasheet_fields[identification][service_fluid_name]" value="Latest process fluid"', false)
            ->assertSee('name="bom_materials[0][material_id]" value="'.$preloadedMaterial->id.'"', false)
            ->assertSee('name="document_number" value="TDS-SETUP"', false)
            ->assertSee('name="client_name" value="Setup Client"', false)
            ->assertSee('name="project_reference" value="SETUP-PROJECT"', false)
            ->assertSee('name="document_revision" value="Rev 0"', false)
            ->assertSee('type="date" name="datasheet_fields[revision][date]" value=""', false)
            ->assertSee('name="datasheet_fields[document_status]" value=""', false)
            ->assertSee('name="datasheet_fields[identification][equipment_tag]" value=""', false)
            ->assertSee('name="datasheet_fields[identification][pid_drawing_number]" value=""', false)
            ->assertSee('name="datasheet_fields[identification][piping_line_spec]" value=""', false)
            ->assertSee('name="datasheet_fields[identification][quantity_required]" value=""', false)
            ->assertSee('name="datasheet_fields[identification][installation_location]" value=""', false)
            ->assertSee('name="datasheet_fields[revision][prepared_by]" value=""', false)
            ->assertDontSee('Previous project vendor notes')
            ->assertDontSee('PREVIOUS-TAG')
            ->assertDontSee('Previous project hold point')
            ->assertDontSee('Previous revision description')
            ->assertDontSee('Queued project leak')
            ->assertDontSee('Failed project leak')
            ->assertDontSee('Wrong dimension leak')
            ->assertDontSee('Older Project Valve');

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'draft_id' => $draftId,
            'client_name' => 'New Datasheet Client',
            'project_reference' => 'NEW-PROJECT',
            'document_number' => 'TDS-NEW',
            'document_revision' => 'Rev 0',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $preloadedMaterial->id,
            ]],
            'snapshot_edits' => [
                'model' => ['name' => 'Edited New Valve'],
                'dimension' => ['pressure_class' => 'Edited Pressure Class'],
                'bom' => [[
                    'part_name' => 'Edited New Body',
                    'material_details' => 'Edited new material detail',
                ]],
            ],
            'notes' => 'New project vendor notes',
            'datasheet_fields' => [
                'identification' => ['service_fluid_name' => 'Edited process fluid'],
                'process_conditions' => ['fluid_phase_state' => 'Edited process phase'],
            ],
        ])->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $newDatasheet = GeneratedDatasheet::where('document_number', 'TDS-NEW')->firstOrFail();
        $sourceDatasheet = GeneratedDatasheet::where('document_number', 'TDS-LATEST')->firstOrFail();

        $this->assertSame('Edited New Valve', $newDatasheet->selected_specs['model']['name']);
        $this->assertSame('Edited Pressure Class', $newDatasheet->selected_specs['dimension']['pressure_class']);
        $this->assertSame('Edited New Body', $newDatasheet->selected_specs['bom'][0]['part_name']);
        $this->assertSame('Edited new material detail', $newDatasheet->selected_specs['bom'][0]['material_details']);
        $this->assertSame('Edited process fluid', $newDatasheet->selected_specs['datasheet_fields']['identification']['service_fluid_name']);
        $this->assertSame('Edited process phase', $newDatasheet->selected_specs['datasheet_fields']['process_conditions']['fluid_phase_state']);
        $this->assertSame('New project vendor notes', $newDatasheet->selected_specs['notes']);
        $this->assertSame($latestSnapshot, $sourceDatasheet->selected_specs);
        $this->assertSame(1, Queue::pushed(GenerateDatasheetPdfJob::class)->count());
        tenancy()->end();
    }

    public function test_datasheet_editor_does_not_preload_another_tenants_datasheet(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension] = $this->createReadyModel($tenant);

        [$otherTenant, $otherSales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($otherTenant);
        [$otherModel, $otherDimension] = $this->createReadyModel($otherTenant);

        tenancy()->initialize($otherTenant);
        GeneratedDatasheet::create([
            'created_by_user_id' => $otherSales->id,
            'valve_model_id' => $otherModel->id,
            'document_number' => 'TDS-OTHER-TENANT',
            'revision' => 'Rev 1',
            'client_name' => 'Other tenant client',
            'selected_specs' => [
                'model' => ['name' => 'Other Tenant Valve'],
                'dimension' => ['id' => $otherDimension->id],
                'bom' => [],
                'datasheet_fields' => [],
            ],
            'status' => 'generated',
        ]);
        tenancy()->end();

        $setup = $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'client_name' => 'Setup Client',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
        ]);
        $draftId = basename((string) parse_url((string) $setup->headers->get('Location'), PHP_URL_PATH));

        $this->actingAs($sales, 'web')->get(route('tenant.datasheets.editor', $draftId))
            ->assertOk()
            ->assertSee('value="Gate Ready"', false)
            ->assertDontSee('Engineering values preloaded from')
            ->assertDontSee('TDS-OTHER-TENANT')
            ->assertDontSee('Other Tenant Valve');
    }

    public function test_datasheet_editor_persists_edits_only_in_snapshot(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        $response = $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'client_name' => 'Initial Client',
            'project_reference' => 'INITIAL-204',
            'document_number' => 'TDS-INITIAL',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
        ]);
        $draftId = basename((string) parse_url((string) $response->headers->get('Location'), PHP_URL_PATH));
        $this->actingAs($sales, 'web')->get(route('tenant.datasheets.editor', $draftId))->assertOk();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'draft_id' => $draftId,
            'client_name' => 'Edited Project Client',
            'project_reference' => 'EDITED-204',
            'document_number' => 'TDS-EDITED',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
            'snapshot_edits' => [
                'model' => [
                    'name' => 'Project-Specific Valve',
                    'valve_category' => 'Control / Modulating',
                    'valve_type' => 'Globe',
                    'design_standard' => 'Project ASME Standard',
                    'end_connection_standard' => 'ASME B16.5',
                ],
                'dimension' => [
                    'size_inch' => '6"',
                    'size_dn' => 'DN150',
                    'pressure_class' => 'Class 300',
                    'end_connection' => 'Flanged RF',
                ],
                'bom' => [
                    [
                        'part_name' => 'Project Body',
                        'material_details' => 'PROJECT-WCB — Project Carbon Steel',
                        'quantity_and_unit' => '2 set',
                        'notes' => 'Project-specific BOM note',
                    ],
                ],
            ],
            'notes' => 'Project-specific vendor notes',
            'datasheet_fields' => [
                'document_status' => 'Issued for Approval',
                'process_conditions' => [
                    'fluid_phase_state' => 'Liquid, clean water',
                    'flow_rate' => [
                        'units' => 'm³/h',
                        'minimum' => 10,
                        'normal' => 20,
                        'maximum' => 30,
                    ],
                ],
                'mechanical' => [
                    'nominal_size' => 'DN150 (6") Body / 4" Line',
                    'end_connections' => 'Project End Connection (ASME B16.20)',
                ],
                'control_performance' => [
                    'predicted_noise' => '72 dBA',
                ],
                'testing_compliance' => [
                    'shell_test_standard' => '',
                    'seat_test_standard' => '',
                    'seat_leakage_class' => '',
                ],
                'quality_planning' => [
                    'itp_required' => 'Required',
                    'third_party_inspection_required' => 'Not Required',
                    'witness_hold_points' => 'Client witness for shell and seat tests.',
                    'quality_documents_required' => 'Material certificates, RT reports, PMI report.',
                    'required_on_site_date' => '2027-03-15',
                    'vendor_document_submission_due_date' => '2027-02-01',
                    'inspection_fat_target_date' => '2027-02-20',
                ],
            ],
        ])->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $datasheet = GeneratedDatasheet::where('document_number', 'TDS-EDITED')->firstOrFail();
        $snapshot = $datasheet->selected_specs;

        $this->assertSame('Edited Project Client', $datasheet->client_name);
        $this->assertSame('Project-Specific Valve', $snapshot['model']['name']);
        $this->assertSame('Control / Modulating', $snapshot['model']['valve_category']);
        $this->assertSame('6"', $snapshot['dimension']['size_inch']);
        $this->assertSame('Flanged RF', $snapshot['dimension']['end_connection']);
        $this->assertSame('ASME B16.5', $snapshot['model']['end_connection_standard']);
        $this->assertSame('DN150 (6") Body / 4" Line', $snapshot['datasheet_fields']['mechanical']['nominal_size']);
        $this->assertSame('Project End Connection (ASME B16.20)', $snapshot['datasheet_fields']['mechanical']['end_connections']);
        $this->assertSame('Body / Bonnet', $snapshot['bom'][0]['component_group']);
        $this->assertSame('Project Body', $snapshot['bom'][0]['part_name']);
        $this->assertSame('PROJECT-WCB — Project Carbon Steel', $snapshot['bom'][0]['material_details']);
        $this->assertSame('2', $snapshot['bom'][0]['quantity_per_valve']);
        $this->assertSame('set', $snapshot['bom'][0]['unit']);
        $this->assertSame('Liquid, clean water', $snapshot['datasheet_fields']['process_conditions']['fluid_phase_state']);
        $this->assertSame('72 dBA', $snapshot['datasheet_fields']['control_performance']['predicted_noise']);
        $this->assertSame('Required', $snapshot['datasheet_fields']['quality_planning']['itp_required']);
        $this->assertSame('Not Required', $snapshot['datasheet_fields']['quality_planning']['third_party_inspection_required']);
        $this->assertSame('Client witness for shell and seat tests.', $snapshot['datasheet_fields']['quality_planning']['witness_hold_points']);
        $this->assertSame('Material certificates, RT reports, PMI report.', $snapshot['datasheet_fields']['quality_planning']['quality_documents_required']);
        $this->assertSame('2027-03-15', $snapshot['datasheet_fields']['quality_planning']['required_on_site_date']);
        $this->assertSame('2027-02-01', $snapshot['datasheet_fields']['quality_planning']['vendor_document_submission_due_date']);
        $this->assertSame('2027-02-20', $snapshot['datasheet_fields']['quality_planning']['inspection_fat_target_date']);
        $this->assertNull($snapshot['datasheet_fields']['testing_compliance']['shell_test_standard']);
        $this->assertNull($snapshot['datasheet_fields']['testing_compliance']['seat_test_standard']);
        $this->assertNull($snapshot['datasheet_fields']['testing_compliance']['seat_leakage_class']);
        $this->assertSame('Gate Ready', ValveModel::findOrFail($model->id)->name);
        $this->assertNull(ValveModel::findOrFail($model->id)->end_connection_standard);
        $this->assertSame('4"', ValveDimension::findOrFail($dimension->id)->size_inch);
        $this->assertSame('Flanged RF', ValveDimension::findOrFail($dimension->id)->end_connection);
        $this->assertSame('Body', $bom->fresh()->part_name);
        $pdfHtml = view('tenant.datasheets.pdf', [
            'datasheet' => $datasheet,
            'snapshot' => $snapshot,
        ])->render();
        $this->assertStringContainsString('DN150 (6&quot;) Body / 4&quot; Line', $pdfHtml);
        $this->assertStringContainsString('<td>Project End Connection (ASME B16.20)</td>', $pdfHtml);
        $this->assertStringContainsString('H. QUALITY &amp; PROJECT PLANNING', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Inspection &amp; Test Plan (ITP)</td><td>Required</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Third-party Inspection (TPI)</td><td>Not Required</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Witness / Hold Points</td><td>Client witness for shell and seat tests.</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Required Quality Documents</td><td>Material certificates, RT reports, PMI report.</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Required On-site Date</td><td>2027-03-15</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Vendor Document Submission Due Date</td><td>2027-02-01</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<tr><td class="label">Inspection / FAT Target Date</td><td>2027-02-20</td></tr>', $pdfHtml);
        $this->assertStringContainsString('<td class="label">Project Body</td>', $pdfHtml);
        $this->assertStringContainsString('PROJECT-WCB — Project Carbon Steel', $pdfHtml);
        $this->assertStringNotContainsString('2 set', $pdfHtml);
        $this->assertStringNotContainsString('API 598', $pdfHtml);
        $this->assertStringNotContainsString('ANSI Class V', $pdfHtml);
        $this->assertSame(1, Queue::pushed(
            GenerateDatasheetPdfJob::class,
            fn ($job, $queue) => $queue === 'high'
                && $job->tenantId === $tenant->id
                && $job->datasheetId === $datasheet->id,
        )->count());
        tenancy()->end();
    }

    public function test_datasheet_setup_selects_contact_and_persists_client_link(): void
    {
        Queue::fake();
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension, $bom] = $this->createReadyModel($tenant);

        tenancy()->initialize($tenant);
        $customer = Customer::create([
            'name' => 'Gujarat Process Valves',
            'code' => 'GPV-001',
            'gstin' => '24AABCG1234A1Z9',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'billing_address' => 'Vadodara, Gujarat',
            'is_active' => true,
        ]);
        tenancy()->end();

        $this->actingAs($sales, 'web')
            ->get(route('tenant.datasheets.create'))
            ->assertOk()
            ->assertSee('data-load-url="'.route('tenant.contacts.lookup').'"', false)
            ->assertSee('Add new contact');

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.store'), [
            'customer_id' => $customer->id,
            'project_reference' => 'GPV-204',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
            'bom_materials' => [[
                'bom_template_id' => $bom->id,
                'material_id' => $bom->standard_material_id,
            ]],
        ])->assertRedirect(route('tenant.datasheets.index'));

        tenancy()->initialize($tenant);
        $datasheet = GeneratedDatasheet::firstOrFail();
        $this->assertSame($customer->id, $datasheet->customer_id);
        $this->assertSame('Gujarat Process Valves', $datasheet->client_name);
        $this->assertSame('24AABCG1234A1Z9', $datasheet->selected_specs['client']['gstin']);
        $this->assertSame('Vadodara, Gujarat', $datasheet->selected_specs['client']['billing_address']);
        tenancy()->end();
    }

    public function test_datasheet_editor_shows_selected_contact_details_read_only(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model, $dimension] = $this->createReadyModel($tenant);

        tenancy()->initialize($tenant);
        $customer = Customer::create([
            'name' => 'Gujarat Process Valves',
            'code' => 'GPV-001',
            'gstin' => '24AABCG1234A1Z9',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'billing_address' => 'Vadodara, Gujarat',
            'is_active' => true,
        ]);
        tenancy()->end();

        $setup = $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'customer_id' => $customer->id,
            'project_reference' => 'GPV-204',
            'document_number' => 'TDS-GPV-204',
            'valve_model_id' => $model->id,
            'dimension_id' => $dimension->id,
        ]);

        $setup->assertRedirect();
        $editorUrl = $setup->headers->get('Location');

        $this->actingAs($sales, 'web')
            ->get($editorUrl)
            ->assertOk()
            ->assertSee('Selected client')
            ->assertSee('24AABCG1234A1Z9')
            ->assertSee('24 - Gujarat')
            ->assertSee('Vadodara, Gujarat')
            ->assertDontSee('name="selected_client_gstin"', false)
            ->assertDontSee('name="selected_client_state"', false)
            ->assertDontSee('name="selected_client_address"', false);
    }

    public function test_setup_rejects_a_dimension_from_another_model(): void
    {
        [$tenant, $sales] = $this->createTenantUser('sales');
        $this->prepareTenantDatabase($tenant);
        [$model] = $this->createReadyModel($tenant);

        tenancy()->initialize($tenant);
        $otherModel = ValveModel::create([
            'name' => 'Other Model',
            'valve_category' => 'Manual Isolation',
            'valve_type' => 'Ball',
            'design_standard' => 'API 6D',
            'testing_standard' => 'API 598',
            'is_active' => true,
        ]);
        $otherDimension = ValveDimension::create([
            'valve_model_id' => $otherModel->id,
            'size_inch' => '8"',
            'pressure_class' => 'Class 300',
            'end_connection' => 'RF Flange',
        ]);
        tenancy()->end();

        $this->actingAs($sales, 'web')->post(route('tenant.datasheets.prepare'), [
            'client_name' => 'Invalid Setup',
            'valve_model_id' => $model->id,
            'dimension_id' => $otherDimension->id,
        ])->assertSessionHasErrors('dimension_id');
    }

    private function extractPdfPageStreams(string $pdfContents): array
    {
        preg_match_all('/(\d+) 0 obj(.*?)endobj/s', $pdfContents, $objects, PREG_SET_ORDER);
        $streams = [];
        $pages = [];

        foreach ($objects as $object) {
            $streams[(int) $object[1]] = $object[2];
            if (preg_match('/\/Type\s*\/Page\b/', $object[2])) {
                $pages[] = $object[2];
            }
        }

        return array_map(function (string $page) use ($streams): string {
            preg_match('/\/Contents\s+(\d+) 0 R/', $page, $contentsReference);
            preg_match('/stream\r?\n(.*?)\r?\nendstream/s', $streams[(int) $contentsReference[1]], $streamMatch);
            $decoded = @gzuncompress($streamMatch[1]);

            return $decoded === false ? $streamMatch[1] : $decoded;
        }, $pages);
    }

    private function createTenantUser(string $role): array
    {
        $tenant = Tenant::factory()->create([
            'company_name' => 'Configurator Plant',
        ]);
        $user = User::create([
            'tenant_id' => $tenant->tenant_uid,
            'name' => 'Tenant '.$role,
            'email' => $role.'-'.str_replace('-', '', $tenant->tenant_uid).'@example.test',
            'password' => 'secure-password',
            'role' => $role,
            'is_active' => true,
        ]);

        return [$tenant, $user];
    }

    private function prepareTenantDatabase(Tenant $tenant): void
    {
        $databasePath = database_path($tenant->database()->getName());
        $this->tenantDatabaseFiles[] = $databasePath;
        file_put_contents($databasePath, '');

        tenancy()->initialize($tenant);
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => database_path('migrations/tenant'),
            '--realpath' => true,
            '--force' => true,
            '--no-interaction' => true,
        ]);
        app(TenantDatabaseSeeder::class)->run();
        tenancy()->end();
    }

    private function createReadyModel(Tenant $tenant): array
    {
        tenancy()->initialize($tenant);
        $model = ValveModel::create([
            'name' => 'Gate Ready',
            'valve_category' => 'Manual Isolation',
            'valve_type' => 'Gate',
            'design_standard' => 'API 600',
            'testing_standard' => 'API 598',
            'flange_facing_finish' => 'Raised face',
            'bonnet_cover_type' => 'Bolted bonnet',
            'bore_port_configuration' => 'Reduced port',
            'flow_characteristic' => 'Equal Percentage',
            'seat_leakage_class' => 'ANSI Class V',
            'is_active' => true,
        ]);
        $dimension = ValveDimension::create([
            'valve_model_id' => $model->id,
            'size_inch' => '4"',
            'pressure_class' => 'Class 150',
            'end_connection' => 'Flanged RF',
            'weight_kg' => 12.50,
        ]);
        $material = Material::where('is_active', true)->firstOrFail();
        $bom = ValveBomTemplate::create([
            'valve_model_id' => $model->id,
            'part_number' => 1,
            'part_name' => 'Body',
            'component_group' => 'Body / Bonnet',
            'quantity_per_valve' => 1,
            'unit' => 'ea',
            'notes' => 'Standard body material',
            'standard_material_id' => $material->id,
        ]);
        tenancy()->end();

        return [$model, $dimension, $bom];
    }
}
