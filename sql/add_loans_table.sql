CREATE TABLE loans (
    id INT unsigned NOT NULL PRIMARY KEY AUTO_INCREMENT,
    date_taken DATE NOT NULL,
    reason TEXT NOT NULL,
    money_lent DECIMAL(10, 3) NOT NULL,
    note TEXT,
    staff_id INT unsigned NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staffs(staff_id)
) ENGINE = InnoDB;
