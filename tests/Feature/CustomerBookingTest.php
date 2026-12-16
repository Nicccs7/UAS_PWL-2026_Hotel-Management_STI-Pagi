<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Service;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(string $email = 'tamu@example.com'): User
    {
        return User::create([
            'name' => 'Budi Santoso',
            'email' => $email,
            'phone' => '081234567890',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'password123',
        ]);
    }

    private function createRoomTypeWithRoom(): RoomType
    {
        $roomType = RoomType::create([
            'name' => 'Deluxe Room',
            'slug' => 'deluxe-room',
            'description' => 'Kamar nyaman.',
            'base_price' => 500000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        Room::create([
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'floor' => '1',
            'status' => Room::STATUS_AVAILABLE,
        ]);

        return $roomType;
    }

    public function test_customer_can_create_booking_with_addon_and_voucher(): void
    {
        $customer = $this->createCustomer();
        $roomType = $this->createRoomTypeWithRoom();

        $addon = Service::create([
            'name' => 'Sarapan Tambahan',
            'category' => Service::CATEGORY_FOOD_BEVERAGE,
            'price' => 75000,
            'unit' => 'porsi',
            'available_at_booking' => true,
            'available_as_room_service' => false,
            'is_active' => true,
        ]);

        $voucher = Voucher::create([
            'code' => 'HEMAT10',
            'name' => 'Diskon 10%',
            'discount_type' => Voucher::TYPE_PERCENTAGE,
            'discount_value' => 10,
            'min_transaction' => 500000,
            'quota' => 5,
            'used_count' => 0,
            'valid_from' => now()->subDay()->toDateString(),
            'valid_until' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($customer)->post(route('customer.bookings.store'), [
            'room_type_id' => $roomType->id,
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'tamu@example.com',
            'customer_phone' => '081234567890',
            'customer_id_number' => '3171234567890001',
            'check_in_date' => now()->addDays(2)->toDateString(),
            'check_out_date' => now()->addDays(4)->toDateString(),
            'total_guests' => 2,
            'voucher_code' => 'hemat10',
            'addon_quantities' => [
                $addon->id => 2,
            ],
        ]);

        $reservation = Reservation::query()->firstOrFail();
        $response->assertRedirect(route('customer.bookings.show', $reservation));

        $this->assertEquals($customer->id, $reservation->user_id);
        $this->assertEquals(2, $reservation->total_nights);
        $this->assertEquals(1000000.0, (float) $reservation->room_subtotal);
        $this->assertEquals(150000.0, (float) $reservation->service_subtotal);
        $this->assertEquals(115000.0, (float) $reservation->discount_amount);
        $this->assertEquals(1035000.0, (float) $reservation->grand_total);
        $this->assertEquals(Reservation::STATUS_PENDING, $reservation->status);
        $this->assertEquals(1, $voucher->fresh()->used_count);

        $this->actingAs($customer)
            ->get(route('customer.bookings.index'))
            ->assertOk()
            ->assertSee($reservation->booking_code);

        $this->actingAs($customer)
            ->get(route('customer.bookings.show', $reservation))
            ->assertOk()
            ->assertSee($reservation->booking_code);
    }

    public function test_customer_can_upload_payment_proof_and_cancel_booking(): void
    {
        Storage::fake('public');

        $customer = $this->createCustomer();
        $otherCustomer = $this->createCustomer('lain@example.com');
        $roomType = $this->createRoomTypeWithRoom();

        $this->actingAs($customer)->post(route('customer.bookings.store'), [
            'room_type_id' => $roomType->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => $customer->phone,
            'check_in_date' => now()->addDay()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'total_guests' => 1,
        ])->assertRedirect();

        $reservation = Reservation::query()->firstOrFail();

        // Other customer cannot view
        $this->actingAs($otherCustomer)
            ->get(route('customer.bookings.show', $reservation))
            ->assertForbidden();

        // Upload payment proof
        $proof = UploadedFile::fake()->image('bukti.jpg');
        $this->actingAs($customer)
            ->post(route('customer.bookings.payments.store', $reservation), [
                'amount' => 500000,
                'payment_type' => Payment::TYPE_FULL,
                'payment_method' => Payment::METHOD_BANK_TRANSFER,
                'proof_image' => $proof,
                'notes' => 'Transfer BCA',
            ])
            ->assertRedirect(route('customer.bookings.show', $reservation));

        $reservation->refresh();
        $payment = $reservation->payments()->firstOrFail();

        $this->assertEquals(Reservation::STATUS_WAITING_VERIFICATION, $reservation->status);
        $this->assertEquals(Payment::STATUS_PENDING, $payment->status);
        Storage::disk('public')->assertExists($payment->proof_image);

        // Cancel reservation
        $this->actingAs($customer)
            ->post(route('customer.bookings.cancel', $reservation))
            ->assertRedirect(route('customer.bookings.show', $reservation));

        $this->assertEquals(Reservation::STATUS_CANCELLED, $reservation->fresh()->status);
        $this->assertEquals(Payment::STATUS_REJECTED, $payment->fresh()->status);
    }
}
