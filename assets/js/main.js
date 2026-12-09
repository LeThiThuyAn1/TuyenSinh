/**
 * =============================================================================
 * MAIN JAVASCRIPT - XỬ LÝ SỰ KIỆN GIAO DIỆN & REAL-TIME REGEX VALIDATION
 * Hệ thống Tuyển sinh vào lớp 10
 * =============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    //TỰ ĐỘNG GẮN BỘ KIỂM TRA REGEX CHO MỌI INPUT CÓ DATA-VALIDATE
    initRegexValidation();
});
/**
 * Khởi tạo kiểm tra Regex trực tiếp khi người dùng nhập liệu
 */
function initRegexValidation() {
    const inputs = document.querySelectorAll('[data-validate]');

    inputs.forEach(function (input) {
        const ruleName = input.getAttribute('data-validate');

        // Tạo container thông báo lỗi nếu chưa có
        let errorSpan = input.parentNode.querySelector('.regex-feedback');
        if (!errorSpan) {
            errorSpan = document.createElement('div');
            errorSpan.className = 'regex-feedback';
            input.parentNode.appendChild(errorSpan);
        }

        function validateInput() {
            const val = input.value;
            // Nếu input là tùy chọn và rỗng thì không báo lỗi
            if (!input.required && (!val || val.trim() === '')) {
                input.classList.remove('is-invalid', 'is-valid');
                errorSpan.textContent = '';
                return true;
            }

            const result = window.testRegex(ruleName, val);
            if (!result.isValid) {
                input.classList.add('is-invalid');
                input.classList.remove('is-valid');
                errorSpan.textContent = result.message;
                errorSpan.style.color = '#ef4444';
                errorSpan.style.fontSize = '12px';
                errorSpan.style.marginTop = '4px';
                return false;
            } else {
                input.classList.remove('is-invalid');
                input.classList.add('is-valid');
                errorSpan.textContent = '✓ Hợp lệ';
                errorSpan.style.color = '#10b981';
                errorSpan.style.fontSize = '12px';
                errorSpan.style.marginTop = '4px';
                return true;
            }
        }

        input.addEventListener('input', validateInput);
        input.addEventListener('blur', validateInput);

        // Chặn submit form nếu regex không thỏa mãn
        const form = input.closest('form');
        if (form && !form._hasRegexHandler) {
            form._hasRegexHandler = true;
            form.addEventListener('submit', function (e) {
                let formValid = true;
                const formInputs = form.querySelectorAll('[data-validate]');
                formInputs.forEach(function (fi) {
                    if (!fi.required && fi.value.trim() === '') return; // bỏ qua ô không bắt buộc đang trống
                    const r = fi.getAttribute('data-validate');
                    const res = window.testRegex(r, fi.value);
                    if (!res.isValid) {
                        formValid = false;
                        fi.classList.add('is-invalid');
                        let sp = fi.parentNode.querySelector('.regex-feedback');
                        if (sp) {
                            sp.textContent = res.message;
                            sp.style.color = '#ef4444';
                        }
                    }
                });

                if (!formValid) {
                    e.preventDefault();
                    alert('Vui lòng kiểm tra và sửa lại các trường thông tin không đúng định dạng!');
                }
            });
        }
    });
}

/**
 * Mở modal popup
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

/**
 * Đóng modal popup
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

// Điền thông tin chỉ tiêu đã chọn vào biểu mẫu chỉnh sửa.
document.addEventListener('click', function (event) {
    const button = event.target.closest('.btn-edit-quota');
    if (!button) return;
    document.getElementById('edit-quota-id').value = button.dataset.id;
    document.getElementById('edit-quota-quantity').value = button.dataset.quantity;
    document.getElementById('edit-quota-description').textContent = button.dataset.school + ' — ' + button.dataset.year + ' — ' + button.dataset.type;
    openModal('modalEditQuota');
});

// Gửi POST cho các liên kết thao tác cũ, giữ nguyên hộp xác nhận của giao diện.
document.addEventListener('click', function(event) {
    const link=event.target.closest('a[href]');
    if (!link || event.defaultPrevented) return;
    const url=new URL(link.href,window.location.href);
    if (url.origin!==window.location.origin || !url.pathname.endsWith('/index.php')) return;
    const read=['index','home','error','login','users','schools','quotas','logs','councils','phach','printPhach','admission','statistics','exportScoreReport','results','supplementary','scores','profile','profileRequests','preferences','appeal','downloadUserTemplate','downloadSchoolTemplate','downloadCandidateTemplate','downloadTemplate','changePassword'];
    if (read.includes(url.searchParams.get('action')||'index')) return;
    event.preventDefault();
    const form=document.createElement('form');form.method='post';form.action=url.href;
    const token=document.createElement('input');token.type='hidden';token.name='csrf_token';token.value=document.querySelector('meta[name="csrf-token"]')?.content||'';
    form.appendChild(token);document.body.appendChild(form);form.submit();
});