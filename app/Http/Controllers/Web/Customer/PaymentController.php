<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Web\WebController;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends WebController
{
    public function __construct(private PaymentRepositoryInterface $payments)
    {
        // Dependency Injection của PaymentRepositoryInterface để sử dụng trong controller này
    }

    public function create(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfGuest('Vui lòng đăng nhập trước khi thanh toán.')) { // Kiểm tra nếu người dùng chưa đăng nhập, chuyển hướng đến trang login với thông báo
            return $redirect;
        }

        $bookingId = $request->query('booking_id'); // Lấy booking_id từ query parameter để xác định đơn booking cần thanh toán

        if (! $bookingId) {
            return $this->missingPaymentRedirect('Không tìm thấy thông tin booking cần thanh toán.'); 
        }

        return $this->paymentViewForBooking((string) $bookingId); // Hiển thị trang thanh toán cho đơn booking cụ thể, 
    }

    public function show(string $bookingId): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfGuest('Vui lòng đăng nhập trước khi thanh toán.')) {
            return $redirect;
        }

        return $this->paymentViewForBooking($bookingId);
    }

    public function process(Request $request, string $bookingId): RedirectResponse
    {
        if ($redirect = $this->redirectIfGuest('Vui lòng đăng nhập trước khi thanh toán.')) {
            return $redirect;
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:cod,wallet,bank'],
        ], [
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

        $booking = $this->payments->confirmBookingPaymentForUser( // Hàm này được tạo trong PaymentRepositoryInterface để xử lý logic thanh toán cho đơn booking của người dùng hiện tại
            Auth::user(),
            $bookingId,
            $validated['payment_method']
        );

        if (! $booking) {
            return $this->missingPaymentRedirect('Đơn booking không tồn tại hoặc không thuộc tài khoản của bạn.');
        }

        $message = $validated['payment_method'] === 'cod'
            ? 'Đặt phòng thành công. Bạn sẽ thanh toán tại quầy khi nhận phòng.'
            : 'Đã ghi nhận phương thức thanh toán. Cổng thanh toán trực tuyến sẽ được tích hợp ở bước sau.';

        return redirect()
            ->route('booking.show', $booking->booking_id)
            ->with('status', $message);
    }

    public function success(Request $request): RedirectResponse
    {
        $bookingId = $request->query('booking_id');

        if ($bookingId) {
            return redirect()
                ->route('booking.show', $bookingId)
                ->with('status', 'Thanh toán đã được ghi nhận.');
        }

        return redirect()->route('profile.history-booking.index');
    }

    public function failed(Request $request): RedirectResponse
    {
        $bookingId = $request->query('booking_id');

        if ($bookingId) {
            return redirect()
                ->route('payment.show', $bookingId)
                ->withErrors(['payment' => 'Thanh toán chưa thành công. Vui lòng thử lại.']);
        }

        return $this->missingPaymentRedirect('Thanh toán chưa thành công.');
    }

    private function paymentViewForBooking(string $bookingId): View|RedirectResponse
    {
    // Lấy dữ liệu cần thiết để hiển thị trang thanh toán cho đơn booking cụ thể của người dùng hiện tại
        $data = $this->payments->paymentPageDataForUser(Auth::user(), $bookingId);

        if (! $data) {
            return $this->missingPaymentRedirect('Đơn booking không tồn tại hoặc không thuộc tài khoản của bạn.');
        }

        return view('client.payments.create', $data);
    }

    private function missingPaymentRedirect(string $message): RedirectResponse
    {
    // Nếu không tìm thấy booking hoặc có lỗi liên quan đến thanh toán, chuyển hướng về lịch sử đặt phòng với thông báo lỗi
        return redirect()
            ->route('profile.history-booking.index')
            ->withErrors(['payment' => $message]);
    }
}