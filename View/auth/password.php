<div class="card"><h3>Đổi mật khẩu</h3><form method="post" action="index.php?controller=auth&action=updatePassword">
<label class="form-label">Mật khẩu hiện tại</label><input class="form-control" type="password" name="current_password" autocomplete="current-password" required>
<label class="form-label">Mật khẩu mới (8–72 byte)</label><input class="form-control" type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required>
<label class="form-label">Nhập lại mật khẩu mới</label><input class="form-control" type="password" name="confirm_password" autocomplete="new-password" required>
<button class="btn btn-primary" type="submit">Lưu mật khẩu</button></form></div>
