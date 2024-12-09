CREATE TABLE roles(
  role_id tinyint unsigned primary key not null auto_increment,
  role_name VARCHAR(100) NOT NULL
 ) ENGINE = InnoDB;

INSERT INTO roles VALUES(1 , 'رئيس القسم');
INSERT INTO roles VALUES(2 , 'موظف');

CREATE TABLE staffs (
  staff_id INT unsigned NOT NULL PRIMARY KEY,
  fname varchar(255) DEFAULT NULL,
  sname varchar(255) DEFAULT NULL,
  lname varchar(255) DEFAULT NULL,
  tname varchar(255) DEFAULT NULL,
  pass varchar(255) DEFAULT NULL,
  role_id tinyint unsigned,
  last_login timestamp DEFAULT CURRENT_TIMESTAMP,
  failed_login timestamp DEFAULT CURRENT_TIMESTAMP,
  foreign key (role_id) references roles (role_id)
);

CREATE TABLE items(
id INT PRIMARY KEY ,
item_name VARCHAR(225),
note text,
INDEX indx_item_name (item_name)
);


CREATE TABLE beneficiaries_types(
 beneficiary_id tinyint PRIMARY KEY AUTO_INCREMENT,
 beneficiary VARCHAR(100)
);

INSERT INTO beneficiaries_types VALUES(null,'المديرية');
INSERT INTO beneficiaries_types VALUES(null,'الشركات');
INSERT INTO beneficiaries_types VALUES(null,'الأفراد');


CREATE table beneficiaries(
id INT PRIMARY KEY AUTO_INCREMENT,
beneficiary_number VARCHAR(100) NOT NULL UNIQUE,
btype_id tinyint NOT NULL,
full_name VARCHAR(255),
rnumber VARCHAR(10) NULL UNIQUE,
note text NULL,
phone VARCHAR(10) NULL ,
created_at timestamp DEFAULT CURRENT_TIMESTAMP,
updated_at timestamp DEFAULT CURRENT_TIMESTAMP NULL,
updated_by INT,
foreign key(btype_id) references beneficiaries_types(beneficiary_id),
INDEX indx_bnumber (beneficiary_number),
INDEX indx_fullname (full_name),
INDEX indx_typeid (btype_id)
);


CREATE TABLE items_beneficiaries(
itemid INT ,
beneficiary_id INT,
btype tinyint,
PRIMARY KEY(itemid , beneficiary_id),
foreign key (itemid) references items(id),
foreign key (beneficiary_id) references beneficiaries(id),
foreign key (btype) references beneficiaries_types(beneficiary_id)
);



CREATE TABLE expenses(
id INT NOT NULL,
fyear year NOT NULL,
fmonth tinyint NULL,
beneficiary_type tinyint NULL,
itemid INT,
beneficiary_id INT ,
money_expensed DECIMAL(10, 3) NULL,
computer_id VARCHAR(25) DEFAULT NULL,
sday tinyint,
smonth tinyint ,
syear  smallint,

eday tinyint,
emonth tinyint ,
eyear  smallint,

reason VARCHAR(255) NULL,
note VARCHAR(255) ,


created_at timestamp DEFAULT CURRENT_TIMESTAMP NULL,
created_by  INT NULL ,

updated_at timestamp DEFAULT CURRENT_TIMESTAMP NULL,
updated_by INT NULL,
last_expensed date ,
is_completed tinyint(1) default 0,
is_booked tinyint(1) default 0,
is_printed tinyint(1) default 0,
booked_by INT NULL,
INDEX indx_computer_id(computer_id),
INDEX indx_created_at(created_at),
INDEX indx_created_by(created_by),

INDEX indx_updated_at(updated_at),
INDEX indx_updated_by(updated_by),

INDEX indx_beneficiary_id(id),
INDEX indx_expense_type(itemid),
INDEX indx_note(note),
INDEX indx_money_expensed(money_expensed),
PRIMARY KEY(id , fyear),
foreign key (beneficiary_id) references beneficiaries(id),
foreign key (itemid) references items(id)
);


CREATE TABLE requests(
id bigint(10) auto_increment,
expenses_id INT not null,
fyear year NOT NULL,
sender_id INT not null,
date_sent date ,
primary key(id , expenses_id),
foreign key(expenses_id) references expenses(id) 
);