<div class="auth-card">
    <div class="auth-header">
        <div class="logo"><span class="ui-icon icon-graduation" aria-hidden="true"></span></div>
        <h3>HỆ THỐNG TUYỂN SINH LỚP 10</h3>
    </div>

    <form action="index.php?controller=auth&action=processLogin" method="POST">
        <div class="form-group">
            <label class="form-label">Tên đăng nhập / Số báo danh</label>
            <input type="text" name="username" class="form-control" placeholder="Nhập tên đăng nhập hoặc số báo danh" required>
        </div>

        <div class="form-group">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu" required>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 8px;">
            Đăng Nhập
        </button>
    </form>
</div>
