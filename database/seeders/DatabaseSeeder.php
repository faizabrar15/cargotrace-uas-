<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\ShipmentException;
use App\Models\Notification;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with complete realistic demo data (Slide 04, 05, 11, 23).
     */
    public function run(): void
    {
        // 1. Users with distinct RBAC roles (Slide 05)
        $admin = User::create([
            'name' => 'System Administrator',
            'email' => 'admin@cargotrace.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '+62-811-0001-0001',
            'company' => 'CargoTrace Global HQ',
        ]);

        $operator = User::create([
            'name' => 'Budi Pratama (Logistics Operator)',
            'email' => 'operator@cargotrace.com',
            'password' => Hash::make('password'),
            'role' => 'operator',
            'phone' => '+62-812-2222-3333',
            'company' => 'CargoTrace Southeast Asia Operations',
        ]);

        $customer1 = User::create([
            'name' => 'PT Nusantara Global Export',
            'email' => 'customer@globaltrade.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'phone' => '+62-813-4444-5555',
            'company' => 'PT Nusantara Global Export',
        ]);

        $customer2 = User::create([
            'name' => 'EuroAsia Retail Gmbh',
            'email' => 'buyer@euroasia.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'phone' => '+49-30-123456',
            'company' => 'EuroAsia Retail Gmbh',
        ]);

        // 2. Logistics Carriers (Slide 05 & 11)
        $maersk = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MSK',
            'contact_email' => 'support@maersk.com',
            'phone' => '+45-3363-3363',
            'tracking_url_template' => 'https://www.maersk.com/tracking/{code}',
            'is_active' => true,
        ]);

        $dhl = Carrier::create([
            'name' => 'DHL Global Forwarding',
            'code' => 'DHL',
            'contact_email' => 'freight@dhl.com',
            'phone' => '+49-228-1820',
            'tracking_url_template' => 'https://www.dhl.com/track/{code}',
            'is_active' => true,
        ]);

        $one = Carrier::create([
            'name' => 'Ocean Network Express (ONE)',
            'code' => 'ONE',
            'contact_email' => 'cargo@one-line.com',
            'phone' => '+65-6890-3000',
            'tracking_url_template' => 'https://ecomm.one-line.com/track/{code}',
            'is_active' => true,
        ]);

        $hapag = Carrier::create([
            'name' => 'Hapag-Lloyd',
            'code' => 'HAPAG',
            'contact_email' => 'service@hlag.com',
            'phone' => '+49-40-30010',
            'tracking_url_template' => 'https://www.hapag-lloyd.com/tracking/{code}',
            'is_active' => true,
        ]);

        // 3. Strategic Global Logistics Locations (Ports, Hubs, Airports - Slide 09 & 11)
        $tanjungPriok = Location::create([
            'name' => 'Port of Tanjung Priok (JKT)',
            'code' => 'IDJKT',
            'type' => 'PORT',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'address' => 'Tanjung Priok International Terminal, North Jakarta',
        ]);

        $singaporePort = Location::create([
            'name' => 'Port of Singapore Authority (PSA)',
            'code' => 'SGSIN',
            'type' => 'PORT',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
            'address' => 'PSA Keppel Terminal, Singapore',
        ]);

        $portKlang = Location::create([
            'name' => 'Port Klang Transshipment Hub',
            'code' => 'MYPKG',
            'type' => 'PORT',
            'city' => 'Klang',
            'country' => 'Malaysia',
            'latitude' => 3.0000,
            'longitude' => 101.4000,
            'address' => 'Westports Malaysia, Pulau Indah',
        ]);

        $rotterdam = Location::create([
            'name' => 'Port of Rotterdam Maasvlakte',
            'code' => 'NLRTM',
            'type' => 'PORT',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9540,
            'longitude' => 4.0531,
            'address' => 'Europaweg 902, 3199 LC Rotterdam',
        ]);

        $hamburg = Location::create([
            'name' => 'Port of Hamburg CTA',
            'code' => 'DEHAM',
            'type' => 'PORT',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'latitude' => 53.5350,
            'longitude' => 9.9700,
            'address' => 'Container Terminal Altenwerder, Hamburg',
        ]);

        $suezCanal = Location::create([
            'name' => 'Suez Canal Transit Zone (Port Said)',
            'code' => 'EGPSD',
            'type' => 'HUB',
            'city' => 'Port Said',
            'country' => 'Egypt',
            'latitude' => 31.2653,
            'longitude' => 32.3019,
            'address' => 'Port Said Maritime Control, Egypt',
        ]);

        // 4. Realistic Shipment 1: In-Transit with Customs Exception & Delay (Southeast Asia -> Europe Scenario - Slide 23 Group A)
        $shipment1 = Shipment::create([
            'shipment_number' => 'CT-2024-SEA-EUR-01',
            'customer_id' => $customer1->id,
            'carrier_id' => $maersk->id,
            'origin_id' => $tanjungPriok->id,
            'destination_id' => $rotterdam->id,
            'cargo_type' => 'Textiles & Sustainable Apparel',
            'weight_kg' => 18450.00,
            'volume_cbm' => 56.40,
            'status' => 'IN_TRANSIT',
            'expected_departure' => Carbon::now()->subDays(6)->setTime(8, 0),
            'actual_departure' => Carbon::now()->subDays(6)->setTime(9, 30),
            'expected_arrival' => Carbon::now()->addDays(5)->setTime(18, 0),
            'estimated_arrival' => Carbon::now()->addDays(6)->setTime(6, 0), // 12 hours delayed! (Threshold 12h scenario)
            'is_delayed' => true,
            'delay_minutes' => 720, // 12 hours
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Vessel transit hold due to documentation verification and customs physical inspection at Singapore port.',
            'current_location_id' => $singaporePort->id,
            'current_latitude' => 1.2644,
            'current_longitude' => 103.8220,
            'notes' => 'Priority European consignment. Require green certificate compliance.',
        ]);

        ShipmentItem::create([
            'shipment_id' => $shipment1->id,
            'item_name' => 'Organic Cotton Polo Shirts (Box 1-200)',
            'sku' => 'TEX-ORG-001',
            'quantity' => 12000,
            'weight_kg' => 12000,
            'declared_value' => 84000.00,
            'hs_code' => '6105.10.00',
        ]);

        // Tracking events for Shipment 1
        TrackingEvent::create([
            'shipment_id' => $shipment1->id,
            'event_type' => 'CREATED',
            'status_code' => 'CREATED',
            'event_time' => Carbon::now()->subDays(7),
            'location_id' => $tanjungPriok->id,
            'location_name' => 'Port of Tanjung Priok',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'description' => 'Electronic export booking accepted and manifest generated.',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment1->id,
            'event_type' => 'PICKED_UP',
            'status_code' => 'PICKED_UP',
            'event_time' => Carbon::now()->subDays(6)->setTime(9, 30),
            'location_id' => $tanjungPriok->id,
            'location_name' => 'Tanjung Priok Container Berth 3',
            'latitude' => -6.1018,
            'longitude' => 106.8833,
            'description' => 'Container loaded onto vessel Maersk Mc-Kinney Moller.',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment1->id,
            'event_type' => 'IN_TRANSIT',
            'status_code' => 'ARRIVED_AT_HUB',
            'event_time' => Carbon::now()->subDays(4)->setTime(14, 0),
            'location_id' => $singaporePort->id,
            'location_name' => 'Port of Singapore Authority (PSA)',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
            'description' => 'Vessel berthed at Singapore hub for transshipment consolidation.',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        // Exception on Shipment 1 (Slide 08)
        $exc1 = ShipmentException::create([
            'shipment_id' => $shipment1->id,
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'MEDIUM',
            'status' => 'OPEN',
            'description' => 'Secondary customs audit requested for Certificate of Origin authenticity verification.',
            'detected_at' => Carbon::now()->subDays(2),
            'reported_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment1->id,
            'event_type' => 'EXCEPTION',
            'status_code' => 'CUSTOMS_HOLD',
            'event_time' => Carbon::now()->subDays(2),
            'location_id' => $singaporePort->id,
            'location_name' => 'PSA Customs Inspection Bay',
            'latitude' => 1.2644,
            'longitude' => 103.8220,
            'description' => 'EXCEPTION [CUSTOMS_HOLD]: Secondary customs audit requested. Transshipment connecting vessel rescheduled.',
            'is_exception' => true,
            'created_by' => $operator->id,
        ]);

        // Notification for Customer 1
        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $shipment1->id,
            'title' => 'Shipment Alert: CUSTOMS_HOLD on CT-2024-SEA-EUR-01',
            'message' => 'Your shipment has incurred a 12h schedule delay due to customs verification at Singapore PSA.',
            'type' => 'danger',
            'is_read' => false,
        ]);

        // 5. Realistic Shipment 2: On Schedule, Delivered (Slide 06)
        $shipment2 = Shipment::create([
            'shipment_number' => 'CT-2024-ID-DE-02',
            'customer_id' => $customer2->id,
            'carrier_id' => $dhl->id,
            'origin_id' => $tanjungPriok->id,
            'destination_id' => $hamburg->id,
            'cargo_type' => 'Precision Medical Instruments',
            'weight_kg' => 4200.00,
            'volume_cbm' => 14.50,
            'status' => 'DELIVERED',
            'expected_departure' => Carbon::now()->subDays(12),
            'actual_departure' => Carbon::now()->subDays(12)->addHours(1),
            'expected_arrival' => Carbon::now()->subDays(1),
            'estimated_arrival' => Carbon::now()->subDays(1),
            'actual_arrival' => Carbon::now()->subDays(1)->setTime(16, 20),
            'is_delayed' => false,
            'delay_minutes' => 0,
            'delay_severity' => 'NONE',
            'current_location_id' => $hamburg->id,
            'current_latitude' => 53.5350,
            'current_longitude' => 9.9700,
            'notes' => 'Temperature controlled container maintained at +4C throughout transit.',
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment2->id,
            'event_type' => 'DELIVERED',
            'status_code' => 'DELIVERED',
            'event_time' => Carbon::now()->subDays(1)->setTime(16, 20),
            'location_id' => $hamburg->id,
            'location_name' => 'Hamburg Logistics Warehouse 4',
            'latitude' => 53.5350,
            'longitude' => 9.9700,
            'description' => 'Consignment successfully delivered and signed by consignee warehouse manager.',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        // 6. Realistic Shipment 3: Weather Delay in Mediterranean / Suez (Slide 08 & 23)
        $shipment3 = Shipment::create([
            'shipment_number' => 'CT-2024-ONE-MED-03',
            'customer_id' => $customer1->id,
            'carrier_id' => $one->id,
            'origin_id' => $singaporePort->id,
            'destination_id' => $rotterdam->id,
            'cargo_type' => 'Automotive Lithium Battery Packs',
            'weight_kg' => 31200.00,
            'volume_cbm' => 72.00,
            'status' => 'IN_TRANSIT',
            'expected_departure' => Carbon::now()->subDays(5),
            'actual_departure' => Carbon::now()->subDays(5),
            'expected_arrival' => Carbon::now()->addDays(8),
            'estimated_arrival' => Carbon::now()->addDays(9)->addHours(4),
            'is_delayed' => true,
            'delay_minutes' => 1680, // 28 hours (HIGH severity)
            'delay_severity' => 'HIGH',
            'delay_reason' => 'Severe gale winds and sandstorms near Suez Canal delayed transit convoy formation.',
            'current_location_id' => $suezCanal->id,
            'current_latitude' => 31.2653,
            'current_longitude' => 32.3019,
            'notes' => 'Class 9 Dangerous Goods. Escort required during Suez passage.',
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment3->id,
            'event_type' => 'IN_TRANSIT',
            'status_code' => 'IN_TRANSIT',
            'event_time' => Carbon::now()->subDays(1),
            'location_id' => $suezCanal->id,
            'location_name' => 'Suez Canal Anchorage Area',
            'latitude' => 31.2653,
            'longitude' => 32.3019,
            'description' => 'Vessel holding in anchorage waiting for Southbound convoy slot.',
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        ShipmentException::create([
            'shipment_id' => $shipment3->id,
            'type' => 'WEATHER_DELAY',
            'severity' => 'HIGH',
            'status' => 'INVESTIGATING',
            'description' => 'Wind gusts exceeding 45 knots halted convoy entry for 24 hours.',
            'detected_at' => Carbon::now()->subHours(18),
            'reported_by' => $operator->id,
        ]);

        // Audit Log entry (Slide 10)
        AuditLog::create([
            'user_id' => $operator->id,
            'action' => 'CREATE',
            'entity_type' => 'Shipment',
            'entity_id' => $shipment1->id,
            'new_values' => ['shipment_number' => $shipment1->shipment_number, 'status' => 'IN_TRANSIT'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
        ]);
    }
}
