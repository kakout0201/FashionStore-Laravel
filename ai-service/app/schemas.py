from typing import Annotated, Literal

from pydantic import BaseModel, ConfigDict, Field, StringConstraints

Text = Annotated[str, StringConstraints(strip_whitespace=True, min_length=1)]


class Turn(BaseModel):
    role: Literal["user", "assistant"]
    text: Annotated[Text, Field(max_length=1000)]


class Facets(BaseModel):
    """Giá trị lọc hợp lệ, do Laravel đọc từ DB."""

    groups: list[str]
    categories: list[str]
    colors: list[str]
    sizes: list[str]


class ChatRequest(BaseModel):
    message: Annotated[Text, Field(max_length=500)]
    history: list[Turn] = Field(default=[], max_length=6)
    facets: Facets
    promo_percent: int = Field(default=0, ge=0, le=100)


class ToolArgs(BaseModel):
    # LLM thêm tham số lạ (ví dụ customer_id) thì từ chối cả lời gọi.
    model_config = ConfigDict(extra="forbid")


class ReviewArgs(ToolArgs):
    product_id: int = Field(ge=1, description="Mã sản phẩm lấy từ kết quả search_products")


class VoucherArgs(ToolArgs):
    code: str = Field(min_length=1, max_length=50, description="Mã giảm giá khách đưa")


class NoArgs(ToolArgs):
    pass


class OrderArgs(ToolArgs):
    order_id: int = Field(ge=1, description="Mã đơn hàng, chỉ gồm số")


def search_args(facets: Facets) -> type[ToolArgs]:
    """Danh mục, màu, size là enum từ DB để giá trị LLM tự nghĩ ra không đi tiếp tới SQL."""

    def enum(values: list[str]):
        return Literal[tuple(values)] if values else str

    class SearchArgs(ToolArgs):
        query: str = Field(max_length=200, description="Điều khách cần, viết bằng tiếng Việt có dấu, đã sửa lỗi chính tả")
        group: enum(facets.groups) | None = Field(default=None, description="Chỉ điền khi khách nói rõ nam hay nữ")
        categories: list[enum(facets.categories)] = Field(default=[], description="Mọi danh mục khớp loại đồ khách hỏi")
        colors: list[enum(facets.colors)] = Field(default=[], description="Màu khách yêu cầu")
        size: enum(facets.sizes) | None = None
        min_price: int | None = Field(default=None, ge=0, description="Giá thấp nhất, VND")
        max_price: int | None = Field(default=None, ge=0, description="Giá cao nhất, VND")

    return SearchArgs
