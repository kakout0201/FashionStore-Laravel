@extends('layouts.admin')

@section('title', 'Danh mục')

@section('content')
    <div class="breadcrumb">
        <a href="{{ route('admin.dashboard.index') }}">Dashboard</a>
        <span class="breadcrumb-separator">/</span>
        <span>Danh mục</span>
    </div>

    <div class="content-area">
        <div class="d-flex justify-content-between align-items-center mb-6">
            <div>
                <h1>Quản lý Danh mục</h1>
                <p class="text-muted mt-1">Danh sách tất cả danh mục sản phẩm</p>
            </div>
            <a href="#" onclick="openModal('','addCategoryModal'); return false;" class="btn btn-primary">
                <svg style="width: 16px; height: 16px; margin-right: 0.5rem;" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                Thêm danh mục
            </a>
        </div>

        <div class="card mb-6">
            <div class="card-content">
                <form method="get" action="{{ route('admin.category.index') }}" class="d-flex gap-2" id="searchCategoryForm">
                    <input name="search" type="search" id="searchInput" class="form-control"
                           placeholder="Tìm kiếm danh mục..." value="{{ $search }}">
                    <a href="{{ route('admin.category.index') }}" class="btn btn-outline" id="clearSearchBtn"
                       @if ($search === '') style="display: none;" @endif>Xóa</a>
                </form>
            </div>
        </div>

        {{-- Danh sách được dựng bằng JavaScript từ GET /api/admin/categories (category-admin.js) --}}
        <div class="grid grid-cols-3" id="categoryGrid">
            <p class="text-muted">Đang tải danh mục...</p>
        </div>
    </div>

    <div id="addCategoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Thêm danh mục mới</h3>
                <button type="button" class="btn btn-icon" onclick="closeModal('addCategoryModal')"
                        style="background: none; border: none; font-size: 24px;">×
                </button>
            </div>
            <div class="modal-body">
                <form method="post" id="createCategoryForm">
                    <div class="form-group">
                        <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                        <input name="CategoryName" type="text" class="form-control" required maxlength="100"
                               placeholder="Nhập tên danh mục">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Danh mục cha <span class="text-danger">*</span></label>
                        <select class="form-control category-group-select" name="GroupID" required
                                data-placeholder="Chọn danh mục cha">
                            <option value="">Chọn danh mục cha</option>
                        </select>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" onclick="closeModal('addCategoryModal')">Hủy</button>
                        <button class="btn btn-primary" type="submit">
                            Thêm danh mục
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Chỉnh sửa danh mục</h3>
                <button type="button" class="btn btn-icon" onclick="closeModal('editCategoryModal')"
                        style="background: none; border: none; font-size: 24px;">×
                </button>
            </div>
            <div class="modal-body">
                <form method="post" id="editCategoryForm">
                    <input type="hidden" name="CategoryID" value="">
                    <div class="form-group">
                        <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                        <input name="CategoryName" type="text" class="form-control" required maxlength="100"
                               placeholder="Nhập tên danh mục">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Danh mục cha <span class="text-danger">*</span></label>
                        <select class="form-control category-group-select" name="GroupID" required>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editCategoryModal')">Hủy</button>
                <button type="button" class="btn btn-primary"
                        onclick="if(validateForm('editCategoryForm')) { submitUpdateForm() }">
                    Cập nhật
                </button>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        window.CategoryApi = {
            categories: @json(url('/api/admin/categories')),
            groups: @json(url('/api/admin/category-groups')),
        };
    </script>
    <script src="{{ asset('Content/js/Admin/category-admin.js') }}?v={{ filemtime(public_path('Content/js/Admin/category-admin.js')) }}"></script>
@endsection
