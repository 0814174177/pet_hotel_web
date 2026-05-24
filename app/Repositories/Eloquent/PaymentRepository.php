<?php

namespace App\Repositories\Eloquent;

use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\BookingServicePet;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentRepository implements PaymentRepositoryInterface
{
    public function paymentPageDataForUser(?User $user, string $bookingId): ?array
    {
        $booking = $this->customerBooking($user, $bookingId);

        if (! $booking) {
            return null;
        }

        $order = $this->ensureOrderForBooking($booking, $user);

        return [
            'order' => $order,
            'payment' => $this->paymentViewData($order),
        ];
    }

    public function confirmBookingPaymentForUser(?User $user, string $bookingId, string $paymentMethod): ?Booking
    {
        $booking = $this->customerBooking($user, $bookingId);

        if (! $booking) {
            return null;
        }

        $order = $this->ensureOrderForBooking($booking, $user);
        $databasePaymentMethod = $this->databasePaymentMethod($paymentMethod);

        $order->update([
            'payment_method' => $databasePaymentMethod,
            'status' => $databasePaymentMethod === 'CASH' ? 'PENDING' : 'PROCESSING',
        ]);

        if ($databasePaymentMethod === 'CASH') {
            $booking->update(['status' => 'CONFIRMED']);
        }

        return $booking->fresh();
    }

    private function customerBooking(?User $user, string $bookingId): ?Booking
    {
        $customer = $user?->customer;

        if (! $customer) {
            return null;
        }

        return Booking::with($this->bookingRelations())
            ->where('booking_id', $bookingId)
            ->where('customer_id', $customer->customer_id)
            ->first();
    }

    private function ensureOrderForBooking(Booking $booking, ?User $user): Order
    {
        return DB::transaction(function () use ($booking, $user): Order {
            $existingOrder = Order::where('booking_id', $booking->booking_id)
                ->lockForUpdate()
                ->first();

            if ($existingOrder) {
                if (! $existingOrder->details()->exists()) {
                    $booking = Booking::with($this->bookingRelations())
                        ->where('booking_id', $booking->booking_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $subtotal = $this->createOrderDetails($existingOrder, $booking);

                    $existingOrder->update([
                        'subtotal' => $subtotal,
                        'grand_total' => $subtotal - (float) $existingOrder->discount_amount,
                    ]);

                    $booking->update(['total_amount' => $subtotal]);
                }

                return $existingOrder->load($this->orderRelations());
            }

            $booking = Booking::with($this->bookingRelations())
                ->where('booking_id', $booking->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::create([
                'customer_id' => $booking->customer_id,
                'branch_id' => $booking->branch_id,
                'booking_id' => $booking->booking_id,
                'created_by_user_id' => $user?->id,
                'payment_method' => 'CASH',
                'status' => 'PENDING',
                'subtotal' => 0,
                'discount_amount' => 0,
                'grand_total' => 0,
            ]);

            $subtotal = $this->createOrderDetails($order, $booking);

            $order->update([
                'subtotal' => $subtotal,
                'grand_total' => $subtotal - (float) $order->discount_amount,
            ]);

            $booking->update(['total_amount' => $subtotal]);

            return $order->load($this->orderRelations());
        });
    }

    private function createOrderDetails(Order $order, Booking $booking): float
    {
        $subtotal = 0.0;
        $nights = $this->bookingNights($booking);

        foreach ($booking->bookingRooms as $bookingRoom) {
            $subtotal += $this->createRoomDetail($order, $bookingRoom, $nights);
        }

        foreach ($booking->bookingServicePets as $bookingServicePet) {
            $subtotal += $this->createServiceDetail($order, $bookingServicePet);
        }

        return $subtotal;
    }

    private function createRoomDetail(Order $order, BookingRoom $bookingRoom, int $nights): float
    {
        $room = $bookingRoom->room;
        $typeRoom = $room?->typeRoom;
        $unitPrice = (float) ($typeRoom?->base_price_per_day ?? 0);
        $lineTotal = round($unitPrice * $nights, 2);

        OrderDetail::create([
            'order_id' => $order->order_id,
            'booking_room_id' => $bookingRoom->booking_room_id,
            'booking_service_pet_id' => null,
            'title' => sprintf(
                'Phòng %s (%d đêm)',
                $typeRoom?->type_name ?: $room?->room_number ?: 'đã đặt',
                $nights
            ),
            'quantity' => $nights,
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
        ]);

        return $lineTotal;
    }

    private function createServiceDetail(Order $order, BookingServicePet $bookingServicePet): float
    {
        $service = $bookingServicePet->service;
        $petName = $bookingServicePet->pet?->pet_name;
        $unitPrice = (float) ($service?->base_price ?? 0);

        OrderDetail::create([
            'order_id' => $order->order_id,
            'booking_room_id' => null,
            'booking_service_pet_id' => $bookingServicePet->booking_service_pet_id,
            'title' => trim(($service?->service_name ?: 'Dịch vụ') . ($petName ? ' - '.$petName : '')),
            'quantity' => 1,
            'unit_price' => $unitPrice,
            'line_total' => $unitPrice,
        ]);

        return $unitPrice;
    }

    private function paymentViewData(Order $order): array
    {
        $booking = $order->booking;
        $details = $order->details->map(fn (OrderDetail $detail): array => [
            'title' => $detail->title,
            'quantity' => (int) $detail->quantity,
            'unit_price' => (float) $detail->unit_price,
            'line_total' => (float) $detail->line_total,
            'is_room' => filled($detail->booking_room_id),
        ]);

        return [
            'booking_id' => $booking?->booking_id,
            'order_id' => $order->order_id,
            'customer_name' => $order->customer?->full_name ?: $order->customer?->user?->name ?: 'Khách hàng',
            'customer_phone' => $order->customer?->phone ?: 'Đang cập nhật',
            'customer_email' => $order->customer?->user?->email ?: 'Đang cập nhật',
            'branch_name' => $order->branch?->branch_name ?: 'Chi nhánh đang cập nhật',
            'room_names' => $this->roomNames($booking),
            'checkin' => $this->formatDate($booking?->checkin_expected_at),
            'checkout' => $this->formatDate($booking?->checkout_expected_at),
            'details' => $details->values()->all(),
            'room_total' => $details->where('is_room', true)->sum('line_total'),
            'service_total' => $details->where('is_room', false)->sum('line_total'),
            'discount_amount' => (float) $order->discount_amount,
            'grand_total' => (float) $order->grand_total,
            'process_url' => route('payment.process', $booking?->booking_id),
        ];
    }

    private function roomNames(?Booking $booking): string
    {
        if (! $booking) {
            return 'Phòng đang cập nhật';
        }

        $names = $booking->bookingRooms
            ->map(fn (BookingRoom $bookingRoom) => $bookingRoom->room?->typeRoom?->type_name)
            ->filter()
            ->unique()
            ->values();

        return $names->isNotEmpty() ? $names->implode(', ') : 'Phòng đang cập nhật';
    }

    private function bookingNights(Booking $booking): int
    {
        return max(1, (int) Carbon::parse($booking->checkin_expected_at)
            ->startOfDay()
            ->diffInDays(Carbon::parse($booking->checkout_expected_at)->startOfDay()));
    }

    private function formatDate(mixed $date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y') : 'Đang cập nhật';
    }

    private function databasePaymentMethod(string $paymentMethod): string
    {
        return match ($paymentMethod) {
            'bank' => 'BANK_TRANSFER',
            'wallet' => 'MOMO',
            default => 'CASH',
        };
    }

    private function bookingRelations(): array
    {
        return [
            'customer.user',
            'branch',
            'bookingRooms.room.typeRoom',
            'bookingServicePets.service',
            'bookingServicePets.pet',
            'orders.details',
        ];
    }

    private function orderRelations(): array
    {
        return [
            'customer.user',
            'branch',
            'booking.bookingRooms.room.typeRoom',
            'details.bookingRoom.room.typeRoom',
            'details.bookingServicePet.service',
            'details.bookingServicePet.pet',
        ];
    }
}
