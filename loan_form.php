<form method="POST" class="border p-4 rounded bg-light">
    <div class="mb-3">
        <label>تاريخ السلفه</label>
        <input type="date" name="date_taken" class="form-control" value="<?= htmlspecialchars($data['date_taken']) ?>">
        <?= isset($errors['date_taken']) ? "<div class='text-danger'>{$errors['date_taken']}</div>" : '' ?>
    </div>

    <div class="mb-3">
        <label>بيان السلف</label>
        <textarea name="reason" class="form-control"><?= htmlspecialchars($data['reason']) ?></textarea>
        <?= isset($errors['reason']) ? "<div class='text-danger'>{$errors['reason']}</div>" : '' ?>
    </div>

    <div class="mb-3">
        <label>المبلغ</label>
        <input type="number" name="money_lent" step="0.001" class="form-control" value="<?= htmlspecialchars($data['money_lent']) ?>">
        <?= isset($errors['money_lent']) ? "<div class='text-danger'>{$errors['money_lent']}</div>" : '' ?>
    </div>


    <div class="mb-3">
        <label>ملاحظات</label>
        <textarea name="note" class="form-control"><?= htmlspecialchars($data['note']) ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary"><?= $do === 'Edit' ? 'تحديث' : 'حفظ' ?></button>
    <a href="loans.php" class="btn btn-secondary">رجوع</a>
</form>
