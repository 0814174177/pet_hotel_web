@extends('layouts.client')

@section('title', 'Thanh toán')

@php
$money = fn ($amount) => number_format((float) $amount, 0, ',', '.').'đ';
$payment = $payment ?? [];
@endphp

@section('content')

<section class="payment-page">
  <div class="payment-container">

    <h1 class="payment-title">Thanh toán</h1>

    @if (session('status'))
    <div class="alert alert-success">
      {{ session('status') }}
    </div>
    @endif

    @if ($errors->any())
    <div class="alert alert-danger">
      {{ $errors->first() }}
    </div>
    @endif

    <form action="{{ $payment['process_url'] }}" method="POST" class="payment-layout">
      @csrf

      <div class="payment-left">
        <div class="payment-card">
          <h2>Thông tin liên hệ</h2>

          <div class="payment-form-group">
            <label>Họ và tên</label>
            <input type="text" value="{{ $payment['customer_name'] ?? 'Khách hàng' }}" readonly>
          </div>

          <div class="payment-form-group">
            <label>Số điện thoại</label>
            <input type="text" value="{{ $payment['customer_phone'] ?? 'Đang cập nhật' }}" readonly>
          </div>

          <div class="payment-form-group">
            <label>Email</label>
            <input type="email" value="{{ $payment['customer_email'] ?? 'Đang cập nhật' }}" readonly>
          </div>
        </div>

        <div class="payment-card">
          <h2>Phương thức thanh toán</h2>

          <label class="payment-method active">
            <input type="radio" name="payment_method" value="cod" checked>

            <span class="method-dot"></span>

            <span class="method-icon green">
              <i class="fa-solid fa-money-bill-wave"></i>
            </span>

            <span class="method-content">
              <strong>Tiền mặt khi nhận phòng (COD)</strong>
              <small>Thanh toán trực tiếp tại chi nhánh</small>
            </span>
          </label>

          <label class="payment-method">
            <input type="radio" name="payment_method" value="wallet">

            <span class="method-dot"></span>

            <span class="method-icon blue">
              <i class="fa-regular fa-wallet"></i>
            </span>

            <span class="method-content">
              <strong>Ví điện tử (MoMo, ZaloPay)</strong>
              <small>Ghi nhận phương thức, tích hợp cổng thanh toán sau</small>
            </span>
          </label>

          <label class="payment-method">
            <input type="radio" name="payment_method" value="bank">

            <span class="method-dot"></span>

            <span class="method-icon purple">
              <i class="fa-regular fa-credit-card"></i>
            </span>

            <span class="method-content">
              <strong>Chuyển khoản ngân hàng</strong>
              <small>Ghi nhận phương thức, nhân viên sẽ xác nhận sau</small>
            </span>
          </label>
        </div>
      </div>

      <aside class="payment-right">
        <div class="order-card">
          <h2>Chi tiết đơn hàng</h2>

          <div class="order-info">
            <span>Mã booking</span>
            <strong>#{{ $payment['booking_id'] ?? '' }}</strong>
          </div>

          <div class="order-info">
            <span>Chi nhánh</span>
            <strong>{{ $payment['branch_name'] ?? 'Chi nhánh đang cập nhật' }}</strong>
          </div>

          <div class="order-info">
            <span>Loại phòng</span>
            <strong>{{ $payment['room_names'] ?? 'Phòng đang cập nhật' }}</strong>
          </div>

          <div class="order-date-row">
            <div class="order-info">
              <span>Check-in</span>
              <strong>{{ $payment['checkin'] ?? 'Đang cập nhật' }}</strong>
            </div>

            <div class="order-info">
              <span>Check-out</span>
              <strong>{{ $payment['checkout'] ?? 'Đang cập nhật' }}</strong>
            </div>
          </div>

          <div class="order-divider"></div>

          @forelse (($payment['details'] ?? []) as $detail)
          <div class="order-price-row">
            <span>{{ $detail['title'] }} x{{ $detail['quantity'] }}</span>
            <strong>{{ $money($detail['line_total']) }}</strong>
          </div>
          @empty
          <div class="order-info">
            <span>Chi tiết</span>
            <strong>Đang cập nhật</strong>
          </div>
          @endforelse

          <div class="order-divider"></div>

          <div class="order-price-row">
            <span>Tiền phòng</span>
            <strong>{{ $money($payment['room_total'] ?? 0) }}</strong>
          </div>

          <div class="order-price-row">
            <span>Dịch vụ</span>
            <strong>{{ $money($payment['service_total'] ?? 0) }}</strong>
          </div>

          <div class="discount-box">
            <label>
              <i class="fa-solid fa-gift"></i>
              Mã giảm giá
            </label>

            <div class="discount-form">
              <input type="text" placeholder="Nhập mã (VD: PET100)" disabled>
              <button type="button" disabled>Áp dụng</button>
            </div>
          </div>

          <div class="order-divider"></div>

          <div class="order-total">
            <span>Tổng cộng</span>
            <strong>{{ $money($payment['grand_total'] ?? 0) }}</strong>
          </div>

          <button type="submit" class="confirm-order-btn">
            Xác nhận đặt hàng
          </button>

          <p class="payment-note">
            Bằng việc đặt hàng, bạn đồng ý với các điều khoản và chính sách của Pet Hotel
          </p>
        </div>
      </aside>
    </form>

  </div>
</section>

@endsection

@push('scripts')
<script>
const paymentMethods = document.querySelectorAll('.payment-method');

paymentMethods.forEach(function(method) {
  method.addEventListener('click', function() {
    paymentMethods.forEach(function(item) {
      item.classList.remove('active');
    });

    this.classList.add('active');

    const radio = this.querySelector('input[type="radio"]');
    radio.checked = true;
  });
});
</script>
@endpush