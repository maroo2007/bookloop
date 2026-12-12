CREATE DATABASE IF NOT EXISTS bookloop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookloop;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  is_blocked BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(150) NOT NULL,
  edition VARCHAR(30) NULL,
  course_code VARCHAR(20) NOT NULL,
  book_condition ENUM('New','Good','Fair','Poor') NOT NULL,
  price DECIMAL(7,2) NOT NULL CHECK (price BETWEEN 0 AND 2000),
  status ENUM('Listed','On hold','Sold','Removed') NOT NULL DEFAULT 'Listed',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id) REFERENCES users(id),
  INDEX idx_books_status_course (status, course_code),
  FULLTEXT INDEX ft_books (title, author)
) ENGINE=InnoDB;

CREATE TABLE book_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pickup_points (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  is_active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

CREATE TABLE holds (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  buyer_id INT NOT NULL,
  seller_id INT NOT NULL,
  pickup_point_id INT NOT NULL,
  pickup_time DATETIME NOT NULL,
  reschedule_count TINYINT NOT NULL DEFAULT 0 CHECK (reschedule_count BETWEEN 0 AND 2),
  status ENUM('Active','Cancelled','Expired','Completed') NOT NULL DEFAULT 'Active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (book_id) REFERENCES books(id),
  FOREIGN KEY (buyer_id) REFERENCES users(id),
  FOREIGN KEY (seller_id) REFERENCES users(id),
  FOREIGN KEY (pickup_point_id) REFERENCES pickup_points(id),
  INDEX idx_holds_status (status, expires_at),
  INDEX idx_holds_pickup (status, pickup_time)
) ENGINE=InnoDB;

CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hold_id INT NOT NULL UNIQUE,
  price DECIMAL(7,2) NOT NULL,
  passport_note VARCHAR(300) NULL,
  sold_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (hold_id) REFERENCES holds(id)
) ENGINE=InnoDB;

CREATE TABLE ratings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  rater_role ENUM('buyer','seller') NOT NULL,
  stars TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rating (sale_id, rater_role),
  FOREIGN KEY (sale_id) REFERENCES sales(id)
) ENGINE=InnoDB;

CREATE TABLE wishes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  title VARCHAR(200) NULL,
  course_code VARCHAR(20) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notif_user (user_id, is_read)
) ENGINE=InnoDB;
