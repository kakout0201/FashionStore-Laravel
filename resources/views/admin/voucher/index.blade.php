@extends('layouts.admin')

@section('title', 'Quản lý Mã giảm giá')

@section('content')
    <div class="breadcrumb">
        <a href="{{ route('admin.dashboard.index') }}">Dashboard</a>
        <span class="breadcrumb-separator">/</span>
        <span>Mã giảm giá</span>
    </div>

    <div class="content-area">
        <div class="mb-4">
            <h1>Quản lý Mã giảm giá (Voucher)</h1>
            <p class="text-muted mt-1">Tạo và quản lý các mã khuyến mãi áp dụng tại trang thanh toán</p>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Tạo mã giảm giá mới</h3>
            </div>
            <div class="card-content">
                <form method="post" action="{{ route('admin.voucher.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-3">
                        <label class="form-label">Mã Voucher *</label>
                        <input type="text" name="Code" class="form-control text-uppercase" value="{{ old('Code') }}" placeholder="VD: SALE10" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Loại giảm *</label>
                        <select name="DiscountType" class="form-control">
                            <option value="Percent" @selected(old('DiscountType') === 'Percent')>Phần trăm (%)</option>
                            <option value="Fixed" @selected(old('DiscountType') === 'Fixed')>Tiền cố định (đ)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Giá trị *</label>
                        <input type="number" name="DiscountValue" class="form-control" min="1" step="any" value="{{ old('DiscountValue', 10) }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Giảm tối đa (đ)</label>
                        <input type="number" name="MaxDiscount" class="form-control" min="0" step="1000" value="{{ old('MaxDiscount') }}" placeholder="Nếu giảm %">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Đơn tối thiểu (đ)</label>
                        <input type="number" name="MinOrderAmount" class="form-control" min="0" step="1000" value="{{ old('MinOrderAmount', 0) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Giới hạn lượt</label>
                        <input type="number" name="UsageLimit" class="form-control" min="1" value="{{ old('UsageLimit') }}" placeholder="Không giới hạn">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Bắt đầu</label>
                        <input type="datetime-local" name="StartDate" class="form-control" value="{{ old('StartDate') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kết thúc</label>
                        <input type="datetime-local" name="EndDate" class="form-control" value="{{ old('EndDate') }}">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Tạo mã giảm giá</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-content" style="padding: 0;">
                <div class="table-container">
                    <table class="table m-0">
                        <thead>
                        <tr>
                            <th>Mã</th>
                            <th>Mức giảm</th>
                            <th>Đơn tối thiểu</th>
                            <th>Lượt dùng</th>
                            <th>Thời hạn</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($vouchers as $v)
                            <tr>
                                <td><code>{{ $v->Code }}</code></td>
                                <td>
                                    @if ($v->DiscountType === 'Percent')
                                        {{ rtrim(rtrim((string) $v->DiscountValue, '0'), '.') }}%
                                        @if ($v->MaxDiscount)
                                            <span class="text-muted small">(tối đa {{ vnd($v->MaxDiscount) }})</span>
                                        @endif
                                    @else
                                        {{ vnd($v->DiscountValue) }}
                                    @endif
                                </td>
                                <td>{{ vnd($v->MinOrderAmount) }}</td>
                                <td>{{ $v->UsedCount }} / {{ $v->UsageLimit ?? '∞' }}</td>
                                <td class="small">
                                    {{ $v->StartDate?->format('d/m/Y H:i') ?? 'Ngay lập tức' }}
                                    —
                                    {{ $v->EndDate?->format('d/m/Y H:i') ?? 'Không giới hạn' }}
                                </td>
                                <td>
                                    <span class="badge {{ $v->IsActive ? 'badge-success' : 'badge-danger' }}">
                                        {{ $v->IsActive ? 'Đang bật' : 'Đang tắt' }}
                                    </span>
                                </td>
                                <td class="d-flex gap-2">
                                    <form method="post" action="{{ route('admin.voucher.toggle', $v->VoucherID) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline">
                                            {{ $v->IsActive ? 'Tắt' : 'Bật' }}
                                        </button>
                                    </form>
                                    <form method="post" action="{{ route('admin.voucher.delete', $v->VoucherID) }}"
                                          onsubmit="return confirm('Xóa mã {{ $v->Code }}?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Chưa có mã giảm giá nào.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
