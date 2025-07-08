<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" class="needs-validation" novalidate>
            <div class="row g-3">
                <!-- Date Field -->
                <div class="col-md-6">
                    <div class="form-floating">
                        <input type="date" name="date_taken" class="form-control <?= isset($errors['date_taken']) ? 'is-invalid' : '' ?>" 
                            id="dateTaken" value="<?= htmlspecialchars($data['date_taken']) ?>" max="<?= date('Y-m-d') ?>" required>
                        <label for="dateTaken">تاريخ السلفه</label>
                        <?= isset($errors['date_taken']) ? "<div class='invalid-feedback'>{$errors['date_taken']}</div>" : '' ?>
                        <div class="invalid-feedback" id="date-feedback">لا يمكن إدخال تاريخ في المستقبل.</div>
                    </div>
                </div>

                <!-- Amount Field -->
                <div class="col-md-6">
                    <div class="form-floating">
                        <div class="input-group">
                            <input type="number" name="money_lent" step="0.001" 
                                class="form-control form-control-lg <?= isset($errors['money_lent']) ? 'is-invalid' : '' ?>" 
                                id="moneyLent" value="<?= htmlspecialchars($data['money_lent']) ?>" required>
                            <span class="input-group-text">ر.ع</span>
                            <label for="moneyLent">المبلغ</label>
                            <?= isset($errors['money_lent']) ? "<div class='invalid-feedback'>{$errors['money_lent']}</div>" : '' ?>
                        </div>
                    </div>
                </div>

                <!-- Reason Field -->
                <div class="col-12">
                    <div class="form-floating">
                        <textarea name="reason" class="form-control <?= isset($errors['reason']) ? 'is-invalid' : '' ?>" 
                            id="reason" style="height: 100px" required><?= htmlspecialchars($data['reason']) ?></textarea>
                        <label for="reason">بيان السلف</label>
                        <?= isset($errors['reason']) ? "<div class='invalid-feedback'>{$errors['reason']}</div>" : '' ?>
                    </div>
                </div>

                <!-- Notes Field -->
                <div class="col-12">
                    <div class="form-floating">
                        <textarea name="note" class="form-control" id="note" 
                            style="height: 100px"><?= htmlspecialchars($data['note']) ?></textarea>
                        <label for="note">ملاحظات</label>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="col-12 d-flex gap-2 justify-content-end mt-4">
                    <a href="loans.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-right me-1"></i>رجوع
                    </a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save me-1"></i><?= $do === 'Edit' ? 'تحديث' : 'حفظ' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Form validation script
(function () {
    'use strict'
    
    // Get the date input element
    const dateInput = document.getElementById('dateTaken');
    const today = new Date().toISOString().split('T')[0]; // Get today's date in YYYY-MM-DD format
    
    // Add change event listener to validate date
    dateInput.addEventListener('change', function() {
        if (this.value > today) {
            this.setCustomValidity('لا يمكن إدخال تاريخ في المستقبل.');
            document.getElementById('date-feedback').textContent = 'لا يمكن إدخال تاريخ في المستقبل.';
        } else {
            this.setCustomValidity('');
        }
    });
    
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // Check date validation
            if (dateInput.value > today) {
                dateInput.setCustomValidity('لا يمكن إدخال تاريخ في المستقبل.');
                document.getElementById('date-feedback').textContent = 'لا يمكن إدخال تاريخ في المستقبل.';
            }
            
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>
