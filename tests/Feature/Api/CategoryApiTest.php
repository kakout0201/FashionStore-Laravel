<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\CategoryGroup;
use App\Models\Customer;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function asAdmin(): static
    {
        $admin = Customer::where('UserName', 'admin')->firstOrFail();

        return $this->withSession(['CustomerID' => $admin->CustomerID]);
    }

    public function test_requires_admin_session(): void
    {
        $this->getJson('/api/admin/categories')->assertUnauthorized()->assertJson(['success' => false]);
        // Không gửi Accept: application/json vẫn nhận JSON vì là /api
        $this->get('/api/admin/categories')->assertUnauthorized();

        $customer = Customer::where('RoleID', Role::CUSTOMER)->firstOrFail();
        $this->withSession(['CustomerID' => $customer->CustomerID])
            ->getJson('/api/admin/categories')->assertForbidden();
    }

    public function test_list_search_show_and_groups(): void
    {
        $this->asAdmin()->getJson('/api/admin/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(Category::count(), 'data')
            ->assertJsonStructure(['success', 'message', 'data' => [['CategoryID', 'CategoryName', 'GroupID', 'GroupName', 'products_count']]]);

        $search = $this->asAdmin()->getJson('/api/admin/categories?search=jean')->assertOk()->json('data');
        $this->assertNotEmpty($search);
        foreach ($search as $row) {
            $this->assertStringContainsStringIgnoringCase('jean', $row['CategoryName']);
        }

        $category = Category::withCount('products')->firstOrFail();
        $this->asAdmin()->getJson('/api/admin/categories/' . $category->CategoryID)
            ->assertOk()
            ->assertJsonPath('data.CategoryName', $category->CategoryName)
            ->assertJsonPath('data.products_count', $category->products_count);
        $this->asAdmin()->getJson('/api/admin/categories/999999')->assertNotFound()->assertJsonPath('success', false);

        $this->asAdmin()->getJson('/api/admin/category-groups')
            ->assertOk()
            ->assertJsonCount(CategoryGroup::count(), 'data');
    }

    public function test_create_update_delete(): void
    {
        $id = $this->asAdmin()->postJson('/api/admin/categories', ['CategoryName' => '  Áo len  ', 'GroupID' => 1])
            ->assertCreated()
            ->assertJson(['success' => true, 'message' => 'Thêm danh mục thành công.', 'data' => ['CategoryName' => 'Áo len', 'GroupID' => 1, 'products_count' => 0]])
            ->json('data.CategoryID');

        $this->asAdmin()->postJson('/api/admin/categories', ['CategoryName' => 'Áo len', 'GroupID' => 1])
            ->assertUnprocessable()->assertJson(['success' => false, 'message' => 'Danh mục này đã tồn tại trong nhóm đã chọn.']);
        $this->asAdmin()->postJson('/api/admin/categories', ['CategoryName' => '', 'GroupID' => 1])
            ->assertUnprocessable()->assertJsonPath('message', 'Tên danh mục không được để trống.');
        $this->asAdmin()->postJson('/api/admin/categories', ['CategoryName' => str_repeat('a', 101), 'GroupID' => 1])
            ->assertUnprocessable()->assertJsonPath('message', 'Tên danh mục không được vượt quá 100 ký tự.');
        $this->asAdmin()->postJson('/api/admin/categories', ['CategoryName' => 'Mới', 'GroupID' => 999])
            ->assertUnprocessable()->assertJsonPath('message', 'Nhóm danh mục không hợp lệ.');

        $this->asAdmin()->putJson("/api/admin/categories/{$id}", ['CategoryName' => 'Áo len', 'GroupID' => 1])->assertOk();
        $this->asAdmin()->putJson("/api/admin/categories/{$id}", ['CategoryName' => 'Áo len cao cấp', 'GroupID' => 2])
            ->assertOk()->assertJson(['success' => true, 'message' => 'Cập nhật danh mục thành công.']);
        $this->assertSame('Áo len cao cấp', Category::find($id)->CategoryName);
        $this->assertSame(2, (int) Category::find($id)->GroupID);

        $this->asAdmin()->putJson('/api/admin/categories/999999', ['CategoryName' => 'X', 'GroupID' => 1])
            ->assertNotFound()->assertJsonPath('message', 'Cập nhật danh mục thất bại. Danh mục không tồn tại.');

        $withProducts = Category::has('products')->firstOrFail();
        $this->asAdmin()->deleteJson('/api/admin/categories/' . $withProducts->CategoryID)
            ->assertStatus(409)->assertJsonPath('message', 'Không thể xóa danh mục vì có sản phẩm liên kết.');
        $this->assertNotNull($withProducts->fresh());

        $this->asAdmin()->deleteJson("/api/admin/categories/{$id}")
            ->assertOk()->assertJson(['success' => true, 'message' => 'Xóa danh mục thành công.']);
        $this->assertNull(Category::find($id));
        $this->asAdmin()->deleteJson("/api/admin/categories/{$id}")->assertNotFound();
    }

    public function test_csrf_token_is_required(): void
    {
        // Test bỏ qua CSRF mặc định; bật lại để chắc chắn route API đi qua nhóm "web"
        $this->withMiddleware()->asAdmin();
        $this->app->instance('env', 'local');

        $this->postJson('/api/admin/categories', ['CategoryName' => 'Không token', 'GroupID' => 1])->assertStatus(419);
        $this->assertFalse(Category::where('CategoryName', 'Không token')->exists());
    }
}
