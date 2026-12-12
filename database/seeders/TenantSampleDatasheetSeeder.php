<?php

namespace Database\Seeders;

use App\Enums\DatasheetAccessory;
use App\Enums\DatasheetCompliance;
use App\Enums\FireSafeTestStandard;
use App\Enums\ValveComponentGroup;
use App\Jobs\GenerateDatasheetPdfJob;
use App\Enums\SalesOrderStatus;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\GeneratedDatasheet;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderSalesOrderReference;
use App\Models\PurchaseReceipt;
use App\Models\SalesDelivery;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesOrderPurchaseOrderReference;
use App\Models\Tenant;
use App\Models\ValveDimension;
use App\Models\ValveModel;
use App\Support\DatasheetSnapshotBuilder;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TenantSampleDatasheetSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The sample datasheet seeder can only run in local or testing environments.');
        }

        $wasInitialized = tenancy()->initialized;
        $tenant = $wasInitialized
            ? tenancy()->tenant
            : Tenant::on('central')->orderBy('id')->first();

        if (! ($tenant instanceof Tenant)) {
            throw new RuntimeException('No tenant is available to receive the sample datasheet.');
        }

        try {
            if (! $wasInitialized) {
                tenancy()->initialize($tenant);
            }

            $this->seedTenant($tenant);
            $this->seedAdditionalData($tenant);
        } finally {
            if (! $wasInitialized && tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    /**
     * Run ONLY the extra demo data (customers/valves/orders/links).
     * Skips seedTenant(), so the sample datasheet is NOT re-seeded.
     * Used by: php artisan app:seed-sample-datasheet --only-additional
     */
    public function runAdditionalOnly(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The sample datasheet seeder can only run in local or testing environments.');
        }

        $wasInitialized = tenancy()->initialized;
        $tenant = $wasInitialized
            ? tenancy()->tenant
            : Tenant::on('central')->orderBy('id')->first();

        if (! ($tenant instanceof Tenant)) {
            throw new RuntimeException('No tenant is available to receive the additional demo data.');
        }

        try {
            if (! $wasInitialized) {
                tenancy()->initialize($tenant);
            }

            $this->seedAdditionalData($tenant);
        } finally {
            if (! $wasInitialized && tenancy()->initialized) {
                tenancy()->end();
            }
        }
    }

    private function seedTenant(Tenant $tenant): void
    {
        $createdByUserId = $tenant->users()->orderBy('id')->value('id');
        if ($createdByUserId === null) {
            throw new RuntimeException('Create a user for this tenant before seeding the sample datasheet.');
        }

        $createdDatasheetId = null;

        DB::connection('tenant')->transaction(function () use ($createdByUserId, &$createdDatasheetId): void {
            $model = ValveModel::updateOrCreate(
                ['name' => 'Sample Globe Control Valve - FCV-204'],
                [
                    'valve_category' => 'Control / Modulating',
                    'valve_type' => 'Globe',
                    'design_standard' => 'ASME B16.34 / ISA S75.01',
                    'testing_standard' => 'ASME B16.34 / ANSI FCI 70-2',
                    'face_to_face_standard' => 'ISA S75.08.01',
                    'end_connection_standard' => 'ASME B16.5',
                    'flange_facing_finish' => 'Raised Face, 125-250 AARH',
                    'bonnet_cover_type' => 'Bolted Standard Bonnet',
                    'bore_port_configuration' => 'Reduced Port (Anti-Cavitation)',
                    'flow_characteristic' => 'Equal Percentage',
                    'seat_leakage_class' => 'ANSI Class V (Metal Seated)',
                    'custom_attributes' => [
                        'trim_design' => 'Cage-guided, multi-stage anti-cavitation',
                    ],
                    'is_active' => true,
                ],
            );

            $dimension = $model->dimensions()->updateOrCreate(
                [
                    'size_inch' => '3"',
                    'pressure_class' => 'ASME Class 300',
                    'end_connection' => 'RF Flange',
                ],
                [
                    'size_dn' => 'DN80',
                    'face_to_face_mm' => 241.30,
                    'end_to_end_mm' => 285.00,
                    'flange_od_mm' => 323.85,
                    'center_to_top_mm' => 457.00,
                    'weight_kg' => 58.20,
                    'extra_dimensions' => [
                        'line_size_dn' => 'DN100',
                        'line_size_inch' => '4"',
                    ],
                ],
            );

            $components = [
                [
                    'part_number' => 10,
                    'part_name' => 'Pressure-Retaining Castings',
                    'component_group' => ValveComponentGroup::BodyBonnet->value,
                    'material_code' => 'SAMPLE-A216-WCB',
                    'material_name' => 'ASTM A216 Gr. WCB Cast Carbon Steel',
                    'material_category' => 'Body/Bonnet',
                    'quantity' => 1,
                    'unit' => 'ea',
                    'notes' => 'Pressure-retaining cast components.',
                ],
                [
                    'part_number' => 20,
                    'part_name' => 'Stem / Shaft',
                    'component_group' => ValveComponentGroup::StemShaft->value,
                    'material_code' => 'SAMPLE-A564-630',
                    'material_name' => 'ASTM A564 Gr. 630 (17-4PH)',
                    'material_category' => 'Trim/Stem',
                    'quantity' => 1,
                    'unit' => 'ea',
                    'notes' => 'Heat-treated stainless steel.',
                ],
                [
                    'part_number' => 30,
                    'part_name' => 'Multi-Stage Anti-Cavitation Trim',
                    'component_group' => ValveComponentGroup::Trim->value,
                    'material_code' => 'SAMPLE-F316-STELLITE',
                    'material_name' => 'ASTM A182 F316 + Stellite 6',
                    'material_category' => 'Trim/Stem',
                    'quantity' => 1,
                    'unit' => 'set',
                    'notes' => 'Illustrative trim material selection.',
                ],
                [
                    'part_number' => 40,
                    'part_name' => 'Stem Packing / Seals',
                    'component_group' => ValveComponentGroup::SealsGaskets->value,
                    'material_code' => 'SAMPLE-PTFE-V-RING',
                    'material_name' => 'PTFE V-Ring, Low-Emission',
                    'material_category' => 'Seat/Seal',
                    'quantity' => 1,
                    'unit' => 'set',
                    'notes' => 'Low-emission packing set.',
                ],
                [
                    'part_number' => 50,
                    'part_name' => 'Disc / Plug',
                    'component_group' => ValveComponentGroup::DiscBallPlugWedge->value,
                    'material_code' => 'SAMPLE-F316-DISC',
                    'material_name' => 'ASTM A182 F316 + Stellite 6 Overlay',
                    'material_category' => 'Trim/Stem',
                    'quantity' => 1,
                    'unit' => 'ea',
                    'notes' => 'Hard-faced throttling element.',
                ],
                [
                    'part_number' => 60,
                    'part_name' => 'Body Gasket / O-Rings',
                    'component_group' => ValveComponentGroup::SealsGaskets->value,
                    'material_code' => 'SAMPLE-SS316-GRAPHITE-GASKET',
                    'material_name' => 'Spiral-Wound SS316 with Graphite',
                    'material_category' => 'Seat/Seal',
                    'quantity' => 1,
                    'unit' => 'set',
                    'notes' => 'Illustrative pressure-boundary gasket.',
                ],
                [
                    'part_number' => 70,
                    'part_name' => 'Seat / Seat Ring',
                    'component_group' => ValveComponentGroup::SeatSeatRing->value,
                    'material_code' => 'SAMPLE-SS316-SEAT',
                    'material_name' => 'SS316 with Stellite 6 Overlay',
                    'material_category' => 'Seat/Seal',
                    'quantity' => 1,
                    'unit' => 'ea',
                    'notes' => 'Hard-faced seat ring.',
                ],
                [
                    'part_number' => 80,
                    'part_name' => 'Bolting (Studs & Nuts)',
                    'component_group' => ValveComponentGroup::Bolting->value,
                    'material_code' => 'SAMPLE-B7-2H-BOLTING',
                    'material_name' => 'ASTM A193 B7 / A194 Gr. 2H',
                    'material_category' => 'Fasteners',
                    'quantity' => 1,
                    'unit' => 'set',
                    'notes' => 'Stud and nut set.',
                ],
            ];

            $bomMaterials = [];
            foreach ($components as $component) {
                $material = Material::updateOrCreate(
                    ['code' => $component['material_code']],
                    [
                        'name' => $component['material_name'],
                        'category' => $component['material_category'],
                        'is_active' => true,
                    ],
                );

                $bom = $model->bomTemplates()->updateOrCreate(
                    ['part_number' => $component['part_number']],
                    [
                        'part_name' => $component['part_name'],
                        'component_group' => $component['component_group'],
                        'quantity_per_valve' => $component['quantity'],
                        'unit' => $component['unit'],
                        'notes' => $component['notes'],
                        'standard_material_id' => $material->id,
                        'optional_material_ids' => [],
                    ],
                );

                $bomMaterials[] = [
                    'bom_template_id' => $bom->id,
                    'material_id' => $material->id,
                ];
            }

            $companySettings = DB::connection('tenant')
                ->table('company_settings')
                ->where('id', 1)
                ->first();

            $input = [
                'client_name' => 'Example Process Industries',
                'project_reference' => 'PRJ-409-UNIT2',
                'notes' => 'ILLUSTRATIVE SAMPLE ONLY. Verify all ratings, materials, dimensions, and operating values against the approved project design before procurement or use.',
                'datasheet_fields' => [
                    'document_status' => 'Issued for Inquiry',
                    'identification' => [
                        'equipment_tag' => 'FCV-204',
                        'pid_drawing_number' => 'PID-409-02-014',
                        'service_fluid_name' => 'Boiler Feedwater Control',
                        'piping_line_spec' => '4"-BFW-204-C3A',
                        'quantity_required' => '1 No.',
                        'installation_location' => 'Outdoor, Process Area B',
                    ],
                    'process_conditions' => [
                        'fluid_phase_state' => 'Liquid (Clean Demineralized Boiler Feedwater)',
                        'flow_rate' => [
                            'units' => 'm³/h',
                            'minimum' => 35.0,
                            'normal' => 85.0,
                            'maximum' => 115.0,
                        ],
                        'inlet_pressure' => [
                            'units' => 'bar(g)',
                            'minimum' => 42.0,
                            'normal' => 40.5,
                            'maximum' => 39.0,
                        ],
                        'outlet_pressure' => [
                            'units' => 'bar(g)',
                            'minimum' => 32.0,
                            'normal' => 33.5,
                            'maximum' => 34.0,
                            'shutoff_delta_p' => 45.0,
                        ],
                        'operating_temperature' => [
                            'units' => '°C',
                            'minimum' => 110,
                            'normal' => 135,
                            'maximum' => 145,
                        ],
                        'density' => [
                            'units' => 'kg/m³',
                            'minimum' => 951,
                            'normal' => 930,
                            'maximum' => 921,
                        ],
                        'specific_gravity' => [
                            'minimum' => 0.951,
                            'normal' => 0.930,
                            'maximum' => 0.921,
                        ],
                        'molecular_weight' => [
                            'units' => 'g/mol',
                            'minimum' => 18.015,
                            'normal' => 18.015,
                            'maximum' => 18.015,
                        ],
                        'viscosity' => [
                            'units' => 'cP',
                            'minimum' => 0.25,
                            'normal' => 0.20,
                            'maximum' => 0.19,
                        ],
                        'vapor_pressure' => [
                            'units' => 'bar(a)',
                            'minimum' => 1.43,
                            'normal' => 3.13,
                            'maximum' => 4.15,
                        ],
                        'design_pressure' => '50.0 bar(g)',
                        'design_temperature' => '180 °C',
                    ],
                    'mechanical' => [
                        'line_size' => 'DN100 (4 inch)',
                    ],
                    'control_performance' => [
                        'valve_travel' => [
                            'minimum' => 28,
                            'normal' => 62,
                            'maximum' => 79,
                        ],
                        'required_capacity' => [
                            'units' => 'Cv',
                            'minimum' => 12.6,
                            'normal' => 36.8,
                            'maximum' => 58.4,
                        ],
                        'predicted_noise' => '76 dBA @ 1 m (Limit < 85 dBA)',
                        'selected_rated_cv' => 82.0,
                        'selected_rated_kv' => 70.9,
                        'cavitation_status' => 'Incipient Cavitation Mitigated',
                    ],
                    'actuation' => [
                        'actuator_type' => 'Pneumatic Spring-Diaphragm',
                        'supply_rating' => '4.5 bar(g) Instrument Air',
                        'fail_safe_action' => 'Fail Close (FC) — Air to Open',
                        'stroking_time' => '6 sec Open / 5 sec Close',
                        'mounted_accessories' => [
                            DatasheetAccessory::SmartPositioner->value,
                            DatasheetAccessory::AirFilterRegulator->value,
                        ],
                    ],
                    'testing_compliance' => [
                        'shell_test_standard' => 'ASME B16.34',
                        'seat_test_standard' => 'ANSI FCI 70-2',
                        'seat_leakage_class' => 'ANSI Class V (Metal Seated)',
                        'material_certification' => 'EN 10204 Type 3.1',
                        'ndt_requirements' => '100% RT on Butt Welds / PMI',
                        'fire_safe_test_standard' => FireSafeTestStandard::Api607->value,
                        'special_compliance' => [
                            DatasheetCompliance::NaceMr0175->value,
                            DatasheetCompliance::Iso15848->value,
                        ],
                        'other_compliance' => 'Confirm applicability of SIL certification during project engineering.',
                    ],
                    'quality_planning' => [
                        'itp_required' => 'Required',
                        'third_party_inspection_required' => 'Required',
                        'witness_hold_points' => 'Purchaser witness: shell and seat tests.',
                        'quality_documents_required' => 'Material certificates, NDE reports, and final inspection records.',
                        'required_on_site_date' => '2027-03-15',
                        'vendor_document_submission_due_date' => '2027-01-15',
                        'inspection_fat_target_date' => '2027-02-20',
                    ],
                    'revision' => [
                        'description' => 'Issued for Design / Inquiry',
                        'prepared_by' => 'A. Engineer',
                        'checked_by' => 'P. Reviewer',
                        'approved_by' => 'S. Approver',
                    ],
                ],
            ];

            $snapshot = app(DatasheetSnapshotBuilder::class)->build(
                $model,
                $dimension,
                $bomMaterials,
                $companySettings === null ? [] : (array) $companySettings,
                $input,
            );

            $datasheet = GeneratedDatasheet::firstOrCreate(
                [
                    'document_number' => 'SAMPLE-DS-VAL-204-A',
                    'revision' => 'Rev 0',
                ],
                [
                    'created_by_user_id' => (int) $createdByUserId,
                    'valve_model_id' => $model->id,
                    'client_name' => $input['client_name'],
                    'project_reference' => $input['project_reference'],
                    'selected_specs' => $snapshot,
                    'status' => 'queued',
                ],
            );

            if ($datasheet->wasRecentlyCreated) {
                $createdDatasheetId = (int) $datasheet->id;
            }
        });

        if ($createdDatasheetId !== null) {
            GenerateDatasheetPdfJob::dispatch((int) $tenant->getKey(), $createdDatasheetId);
        }
    }

        private function seedAdditionalData(Tenant $tenant): void
        {
            $createdByUserId = (int) ($tenant->users()->orderBy('id')->value('id') ?? 0);

            // Section 1: customers
            $this->seedAdditionalCustomers();

            // Section 2: valve models + dimensions
            $this->seedAdditionalValves();

            // Section 3: sales orders
            $this->seedAdditionalSalesOrders($createdByUserId);

            // Section 4: purchase orders
            $this->seedAdditionalPurchaseOrders($createdByUserId);

            // Section 5: SO<->PO cross links
            $this->seedAdditionalOrderLinks($createdByUserId);

            // Section 6: demo challans / goods receipts (Phase B)
            $this->seedAdditionalDeliveries($createdByUserId);
        }

        /**
         * Compute line money values from qty x price with decimal discount/tax %.
         *
         * @return array{gross: float, discount_amount: float, tax_amount: float, line_total: float}
         */
        private function demoLineMoney(float $unitPrice, float $quantity, float $discountPct, float $taxPct): array
        {
            $gross = round($unitPrice * $quantity, 2);
            $discountAmount = round($gross * $discountPct / 100, 2);
            $taxAmount = round(($gross - $discountAmount) * $taxPct / 100, 2);

            return [
                'gross' => $gross,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'line_total' => round($gross - $discountAmount + $taxAmount, 2),
            ];
        }

        private function seedAdditionalCustomers(): void
        {
            $customerData = [
                ['name' => 'CHK Traders Ltd', 'code' => 'CHK-TRAD', 'is_active' => true],
                ['name' => 'CHK Seller Corp', 'code' => 'CHK-SELL', 'is_active' => true],
                ['name' => 'CHK Buyer Inc', 'code' => 'CHK-BUYR', 'is_active' => true],
                ['name' => 'CHK Dormant Co', 'code' => 'CHK-DORM', 'is_active' => true],
                ['name' => 'CHK Inactive Dual', 'code' => 'CHK-IDEL', 'is_active' => false],
                ['name' => 'PayPulse Technologies', 'code' => 'PAY-PULSE', 'is_active' => true],
                ['name' => 'Nexus Controls', 'code' => 'NEX-CTRL', 'is_active' => true],
                ['name' => 'Global Valve Supplies', 'code' => 'GLO-VALV', 'is_active' => true],
                ['name' => 'HydraTech Ltd', 'code' => 'HYD-TECH', 'is_active' => true],
                ['name' => 'Summit Engineering', 'code' => 'SUM-ENG', 'is_active' => true],
            ];
            foreach ($customerData as $cd) {
                Customer::updateOrCreate(
                    ['code' => $cd['code']],
                    array_merge($cd, ['name' => $cd['name'], 'is_active' => $cd['is_active']])
                );
            }
        }

        private function seedAdditionalValves(): void
        {
            $valveNames = [
                'Ball Valve 2"',
                'Ball Valve 3"',
                'Globe Valve 1 1/2"',
                'Globe Valve 2"',
                'Gate Valve 4"',
                'Gate Valve 6"',
                'Butterfly Valve 8"',
                'Butterfly Valve 10"',
                'Check Valve 2"',
                'Plug Valve 3"',
            ];
            $pccs = ['ASME Class 150', 'ASME Class 300', 'ASME Class 600'];
            $endConns = ['RF Flange', 'BW (Bevelled)', 'NPT (Threaded)'];
            $inchSizes = ['1/2"', '3/4"', '1"', '1-1/4"', '1-1/2"', '2"', '3"', '4"', '6"', '8"', '10"', '12"'];
            $dnSizes = ['DN15', 'DN20', 'DN25', 'DN40', 'DN50', 'DN80', 'DN100', 'DN150', 'DN200', 'DN250', 'DN300', 'DN350'];

            foreach ($valveNames as $idx => $name) {
                if (str_contains($name, 'Ball')) {
                    $cat = 'Ball';
                    $type = 'Ball';
                } elseif (str_contains($name, 'Globe')) {
                    $cat = 'Control / Modulating';
                    $type = 'Globe';
                } elseif (str_contains($name, 'Gate')) {
                    $cat = 'Isolation';
                    $type = 'Gate';
                } elseif (str_contains($name, 'Butterfly')) {
                    $cat = 'Isolation';
                    $type = 'Butterfly';
                } elseif (str_contains($name, 'Check')) {
                    $cat = 'Check';
                    $type = 'Check';
                } else {
                    $cat = 'Control / Modulating';
                    $type = 'Plug';
                }

                $model = ValveModel::updateOrCreate(
                    ['name' => $name],
                    [
                        'valve_category' => $cat,
                        'valve_type' => $type,
                        'design_standard' => 'ASME B16.34 / API 6D',
                        'testing_standard' => 'API 598 / ISO 5208',
                        'is_active' => true,
                    ]
                );

                $dimIdx = $idx % count($inchSizes);
                ValveDimension::updateOrCreate(
                    ['valve_model_id' => $model->id, 'size_inch' => $inchSizes[$dimIdx], 'pressure_class' => $pccs[$idx % count($pccs)], 'end_connection' => $endConns[$idx % count($endConns)]],
                    [
                        'size_dn' => $dnSizes[$dimIdx],
                        'face_to_face_mm' => (10 + $dimIdx * 25),
                        'weight_kg' => round(5 + $dimIdx * 3 + rand(0, 20) / 10, 2),
                    ]
                );

                // Minimal BOM so isReady()/report pruning sees real rows: 1 part -> sample casting material
                $sampleMaterial = Material::updateOrCreate(
                    ['code' => 'SAMPLE-A216-WCB'],
                    ['name' => 'ASTM A216 Gr. WCB Cast Carbon Steel', 'category' => 'Body/Bonnet', 'is_active' => true]
                );
                $model->bomTemplates()->updateOrCreate(
                    ['part_number' => 10],
                    [
                        'part_name' => 'Pressure-Retaining Castings',
                        'component_group' => ValveComponentGroup::BodyBonnet->value,
                        'quantity_per_valve' => 1,
                        'unit' => 'ea',
                        'notes' => 'Demo min BOM so model reads as ready.',
                        'standard_material_id' => $sampleMaterial->id,
                        'optional_material_ids' => [],
                    ]
                );
            }
        }

        private function seedAdditionalSalesOrders(int $createdByUserId): void
        {
            // Idempotent: header keyed on order_number, items on (sales_order_id, line_number),
            // so re-runs update in place instead of duplicating, even with rand().
            $now = Carbon::now();
            $customers = Customer::where('is_active', true)->limit(8)->get();
            $valveModelIds = ValveModel::pluck('id')->toArray();
            $fulfilmentTypes = ['manufacturing', 'trading', 'outsourcing', 'service'];
            $taxRates = [0.00, 5.00, 12.00, 18.00, 28.00];
            $statuses = SalesOrderStatus::cases();

            if ($customers->isEmpty() || $valveModelIds === []) {
                echo "Skipping demo sales orders: no active customers or valve models.\n";

                return;
            }

            for ($i = 1; $i <= 25; $i++) {
                $customer = $customers->random();
                $status = $statuses[$i % count($statuses)];
                $orderDate = $now->copy()->subDays(rand(0, 180));
                $requested = $now->copy()->addDays(rand(5, 45));
                $orderNumber = 'DEMO-SO-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);

                $so = SalesOrder::updateOrCreate(
                    ['order_number' => $orderNumber],
                    [
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name,
                        'customer_code' => $customer->code,
                        'customer_snapshot' => $customer->only(['name', 'code', 'contact_name', 'email', 'phone', 'gstin', 'billing_address', 'shipping_address']),
                        'project_reference' => ($i % 5 === 0) ? 'PRJ-DEMO-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT) : null,
                        'order_date' => $orderDate->format('Y-m-d'),
                        'requested_delivery_date' => $requested->format('Y-m-d'),
                        'status' => $status->value,
                        'notes' => 'Demo sales order for order-report validation.',
                        'created_by_user_id' => $createdByUserId ?: null,
                        'updated_by_user_id' => $createdByUserId ?: null,
                    ]
                );

                $fulfilmentUsed = [];
                $subtotal = 0.0;
                $discountTotal = 0.0;
                $taxTotal = 0.0;

                $lineCount = rand(2, 3);
                for ($li = 1; $li <= $lineCount; $li++) {
                    $vmId = $valveModelIds[array_rand($valveModelIds)];
                    $vdId = ValveDimension::where('valve_model_id', $vmId)->value('id');
                    $fulfilment = $fulfilmentTypes[array_rand($fulfilmentTypes)];
                    $fulfilmentUsed[] = $fulfilment;

                    $unitPrice = round(rand(5000, 80000) / 100, 2);
                    $quantity = rand(1, 20);
                    $taxPct = $taxRates[array_rand($taxRates)];
                    $discountPct = round(rand(0, 2000) / 100, 2);
                    $money = $this->demoLineMoney($unitPrice, (float) $quantity, $discountPct, $taxPct);

                    $subtotal += $money['gross'];
                    $discountTotal += $money['discount_amount'];
                    $taxTotal += $money['tax_amount'];

                    SalesOrderItem::updateOrCreate(
                        ['sales_order_id' => $so->id, 'line_number' => $li],
                        [
                            'valve_model_id' => $vmId,
                            'valve_dimension_id' => $vdId,
                            'description' => 'Demo ' . $fulfilment . ' line ' . $li . ' for ' . $orderNumber,
                            'quantity' => $quantity,
                            'unit' => 'ea',
                            'unit_price' => $unitPrice,
                            'discount_percentage' => $discountPct,
                            'discount_amount' => $money['discount_amount'],
                            'tax_percentage' => $taxPct,
                            'tax_amount' => $money['tax_amount'],
                            'line_total' => $money['line_total'],
                            'fulfilment_type' => $fulfilment,
                            'delivery_date' => in_array($status, [SalesOrderStatus::Delivered, SalesOrderStatus::Cancelled], true)
                                ? $orderDate->format('Y-m-d')
                                : null,
                        ]
                    );
                }

                $so->forceFill([
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'tax_total' => round($taxTotal, 2),
                    'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                ])->save();

                ActivityLog::create([
                    'user_id' => $createdByUserId ?: null,
                    'module' => 'sales_order',
                    'module_ref_id' => $so->id,
                    'message' => 'Status changed to ' . $status->label() . ' (' . implode(', ', array_unique($fulfilmentUsed)) . ' fulfilment)',
                    'created_at' => $now->copy()->subHours(rand(1, 200)),
                ]);
            }

            echo 'Seeded 25 demo sales orders across ' . count($statuses) . " SO statuses with mixed fulfilment.\n";
        }

        private function seedAdditionalPurchaseOrders(int $createdByUserId): void
        {
            // Valid supply_type values: purchase | outsourcing | job_work | service (DB enum).
            $now = Carbon::now();
            $suppliers = Customer::where('is_active', true)->limit(8)->get();
            $valveModelIds = ValveModel::pluck('id')->toArray();
            $materialIds = Material::pluck('id')->toArray();
            $poStatuses = ['draft', 'approved'];
            $supplyTypes = ['purchase', 'outsourcing', 'job_work', 'service'];
            $itemTypes = ['valve', 'material', 'custom'];
            $taxRates = [0.00, 5.00, 12.00, 18.00, 28.00];

            if ($suppliers->isEmpty()) {
                echo "Skipping demo purchase orders: no active customers.\n";

                return;
            }

            for ($pi = 1; $pi <= 20; $pi++) {
                $supplier = $suppliers->random();
                $poStatus = $poStatuses[($pi - 1) % count($poStatuses)];
                $orderDate = $now->copy()->subDays(rand(0, 200));
                $expected = $now->copy()->addDays(rand(10, 60));
                $orderNumber = 'DEMO-PO-' . str_pad((string) $pi, 3, '0', STR_PAD_LEFT);
                $po = PurchaseOrder::updateOrCreate(
                    ['order_number' => $orderNumber],
                    [
                        'supplier_id' => $supplier->id,
                        'supplier_name' => $supplier->name,
                        'supplier_code' => $supplier->code,
                        'supplier_snapshot' => $supplier->only(['name', 'code', 'contact_name', 'email', 'phone', 'gstin', 'billing_address', 'shipping_address']),
                        'order_date' => $orderDate->format('Y-m-d'),
                        'expected_delivery_date' => $expected->format('Y-m-d'),
                        'status' => $poStatus,
                        'notes' => 'Demo purchase order for order-report validation.',
                        'created_by_user_id' => $createdByUserId ?: null,
                        'updated_by_user_id' => $createdByUserId ?: null,
                    ]
                );

                $subtotal = 0.0;
                $discountTotal = 0.0;
                $taxTotal = 0.0;
                $lineCount = rand(2, 3);
                for ($li = 1; $li <= $lineCount; $li++) {
                    $supply = $supplyTypes[array_rand($supplyTypes)];
                    $vmId = $valveModelIds === [] ? null : $valveModelIds[array_rand($valveModelIds)];
                    $vdId = $vmId !== null ? ValveDimension::where('valve_model_id', $vmId)->value('id') : null;
                    $itemType = $itemTypes[array_rand($itemTypes)];
                    $materialId = ($itemType === 'material' && $materialIds !== []) ? $materialIds[array_rand($materialIds)] : null;
                    $unitPrice = round(rand(3000, 60000) / 100, 2);
                    $quantity = rand(1, 15);
                    $taxPct = $taxRates[array_rand($taxRates)];
                    $discountPct = round(rand(0, 1500) / 100, 2);
                    $money = $this->demoLineMoney($unitPrice, (float) $quantity, $discountPct, $taxPct);
                    $subtotal += $money['gross'];
                    $discountTotal += $money['discount_amount'];
                    $taxTotal += $money['tax_amount'];
                    PurchaseOrderItem::updateOrCreate(
                        ['purchase_order_id' => $po->id, 'line_number' => $li],
                        [
                            'item_type' => $itemType,
                            'item_id' => $itemType === 'valve' ? $vmId : null,
                            'valve_model_id' => $itemType === 'valve' ? $vmId : null,
                            'valve_dimension_id' => $itemType === 'valve' ? $vdId : null,
                            'material_id' => $itemType === 'material' ? $materialId : null,
                            'description' => 'Demo ' . $supply . '/' . $itemType . ' line ' . $li . ' for ' . $orderNumber,
                            'quantity' => $quantity,
                            'unit' => 'ea',
                            'unit_price' => $unitPrice,
                            'discount_percentage' => $discountPct,
                            'discount_amount' => $money['discount_amount'],
                            'tax_percentage' => $taxPct,
                            'tax_amount' => $money['tax_amount'],
                            'line_total' => $money['line_total'],
                            'delivery_date' => ($pi % 4 === 0) ? $orderDate->copy()->addDays(5)->format('Y-m-d') : null,
                            'supply_type' => $supply,
                        ]
                    );
                }
                $po->forceFill([
                    'subtotal' => round($subtotal, 2),
                    'discount_total' => round($discountTotal, 2),
                    'tax_total' => round($taxTotal, 2),
                    'grand_total' => round($subtotal - $discountTotal + $taxTotal, 2),
                ])->save();
                ActivityLog::create([
                    'user_id' => $createdByUserId ?: null,
                    'module' => 'purchase_order',
                    'module_ref_id' => $po->id,
                    'message' => 'Status: ' . $poStatus . ' supply ' . $supply,
                    'created_at' => $now->copy()->subHours(rand(1, 200)),
                ]);
            }
            echo "Seeded 20 demo purchase orders (draft/approved, all supply types).\n";
        }

        private function seedAdditionalOrderLinks(int $createdByUserId): void
        {
            // Link first 10 DEMO SOs to DEMO POs (both directions, idempotent).
            $soIds = SalesOrder::where('order_number', 'like', 'DEMO-SO-%')->orderBy('order_number')->pluck('id')->toArray();
            $poIds = PurchaseOrder::where('order_number', 'like', 'DEMO-PO-%')->orderBy('order_number')->pluck('id')->toArray();
            $linkCount = min(10, count($soIds), count($poIds));

            $link = static function (string $model, int $soId, int $poId) use ($createdByUserId): void {
                $row = $model::firstOrCreate(
                    ['sales_order_id' => $soId, 'purchase_order_id' => $poId],
                    ['created_by_user_id' => $createdByUserId ?: null]
                );
                $row->forceFill(['created_by_user_id' => $createdByUserId ?: null])->save();
            };

            for ($idx = 0; $idx < $linkCount; $idx++) {
                $link(SalesOrderPurchaseOrderReference::class, (int) $soIds[$idx], (int) $poIds[$idx]);
                $link(PurchaseOrderSalesOrderReference::class, (int) $soIds[$idx], (int) $poIds[$idx]);
            }

            echo "Seeded {$linkCount} SO<->PO links.\n";
        }

        private function seedAdditionalDeliveries(int $createdByUserId): void
        {
            // Idempotent demo challans/GRNs for a few approved demo orders.
            $sos = SalesOrder::whereIn('status', ['ready_for_dispatch', 'production_completed', 'partially_dispatched', 'dispatched'])
                ->with('items')->orderBy('order_number')->limit(6)->get();
            $n = 1;
            foreach ($sos as $so) {
                $item = $so->items->first();
                if (! $item) { continue; }
                $qty = min(2.0, (float) $item->quantity);
                $num = 'DC-DEMO-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT); $n++;
                $d = SalesDelivery::updateOrCreate(['delivery_number' => $num], [
                    'sales_order_id' => $so->id,
                    'delivery_date' => Carbon::now()->subDays(rand(0, 10))->toDateString(),
                    'challan_number' => 'CH-DEMO-'.$n,
                    'created_by_user_id' => $createdByUserId ?: null,
                ]);
                $d->items()->updateOrCreate(['sales_order_item_id' => $item->id], ['quantity' => $qty]);
                $item->forceFill([
                    'delivered_quantity' => $qty,
                    'fulfilment_status' => $qty >= (float) $item->quantity ? 'delivered' : 'partially_delivered',
                ])->save();
            }
            $pos = PurchaseOrder::where('status', 'approved')->with('items')->orderBy('order_number')->limit(6)->get();
            $m = 1;
            foreach ($pos as $po) {
                $item = $po->items->first();
                if (! $item) { continue; }
                $acc = min(3.0, (float) $item->quantity);
                $rej = $m % 3 === 0 ? 1.0 : 0.0;
                $num = 'GRN-DEMO-'.str_pad((string) $m, 3, '0', STR_PAD_LEFT); $m++;
                $r = PurchaseReceipt::updateOrCreate(['receipt_number' => $num], [
                    'purchase_order_id' => $po->id,
                    'received_date' => Carbon::now()->subDays(rand(0, 10))->toDateString(),
                    'supplier_challan_number' => 'SCH-DEMO-'.$m,
                    'created_by_user_id' => $createdByUserId ?: null,
                ]);
                $r->items()->updateOrCreate(['purchase_order_item_id' => $item->id], ['accepted_quantity' => $acc, 'rejected_quantity' => $rej]);
                $item->forceFill([
                    'received_quantity' => $acc,
                    'rejected_quantity' => $rej,
                    'receiving_status' => $acc >= (float) $item->quantity ? 'received' : 'partially_received',
                ])->save();
                $po->forceFill(['receiving_status' => $acc >= (float) $item->quantity ? 'received' : 'partially_received'])->save();
            }
            echo "Seeded demo challans and goods receipts.\n";
        }
}
