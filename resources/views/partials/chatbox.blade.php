<button type="button" id="chatToggle" class="chat-toggle" aria-expanded="false" aria-controls="chatPanel" aria-label="Mở trợ lý mua sắm">
    <i class="bi bi-chat-dots" aria-hidden="true"></i>
</button>

<section id="chatPanel" class="chat-panel" role="dialog" aria-labelledby="chatTitle" hidden
         data-stream-url="{{ route('chat.stream') }}"
         data-products-url="{{ route('chat.products') }}"
         data-cart-url="{{ route('cart.add') }}"
         data-login-url="{{ route('account.login') }}"
         data-shop-url="{{ route('product.index') }}"
         data-owner="{{ $currentCustomer?->CustomerID ?? 'guest' }}">
    <header class="chat-head">
        <h2 id="chatTitle">Trợ lý mua sắm</h2>
        <button type="button" id="chatClear" class="chat-link">Xóa hội thoại</button>
        <button type="button" id="chatClose" class="chat-close" aria-label="Đóng trợ lý"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </header>

    <div id="chatLog" class="chat-log" role="log" aria-live="polite" tabindex="0" aria-label="Nội dung hội thoại"></div>
    <p id="chatStatus" class="chat-status" role="status"></p>

    <form id="chatForm" class="chat-form">
        <label for="chatInput" class="visually-hidden">Câu hỏi của bạn</label>
        <input id="chatInput" type="text" maxlength="500" autocomplete="off" placeholder="Ví dụ: áo khoác nam dưới 600k" required>
        <button type="submit" id="chatSend" aria-label="Gửi"><i class="bi bi-send" aria-hidden="true"></i></button>
    </form>
    <p class="chat-note">Trả lời do AI tạo, có thể sai. Đừng nhập số điện thoại, địa chỉ hay thông tin thẻ.</p>
</section>
