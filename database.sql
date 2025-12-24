CREATE DATABASE servicemarketplace;

USE servicemarketplace;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('provider', 'seeker', 'admin') NOT NULL,
    bio TEXT,
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

USE servicemarketplace;

ALTER TABLE users
ADD COLUMN phone VARCHAR(20) NULL AFTER email;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL
);

INSERT INTO categories (name) VALUES 
('Labor'), ('Teaching'), ('Electrician'), ('Plumber'), ('Programmer'), ('Graphics Designer'), ('Editor');

CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(255),
    type ENUM('offer', 'need') NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Sample admin user (password: admin123 hashed)
INSERT INTO users (username, email, password, role) VALUES 
('admin', 'admin@example.com', '$2y$10$YDh8eu6BhrSGhsXWedbKq.A0et9h77vfzXnJNXdGtEoEYdS1vg2MO', 'admin');
-- Use password_hash('admin123', PASSWORD_DEFAULT) in PHP to generate real hash, replace above.

CREATE TABLE bids (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    provider_id INT NOT NULL,
    proposal TEXT,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bid (post_id, provider_id)  -- Ensures one bid per provider per post
);

ALTER TABLE bids
ADD COLUMN accepted TINYINT(1) DEFAULT 0;

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

USE servicemarketplace;

CREATE TABLE calls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    seeker_id INT NOT NULL,
    proposal TEXT,
    price DECIMAL(10,2) NOT NULL,
    accepted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_call (post_id, seeker_id)  -- One call per seeker per post
);

USE servicemarketplace;

-- Table to store ratings (works for both bid & call)
CREATE TABLE ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_user_id INT NOT NULL,        -- who gives the rating
    to_user_id INT NOT NULL,          -- who receives the rating
    post_id INT NOT NULL,             -- the post that led to the deal
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_rating (from_user_id, to_user_id, post_id),
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

CREATE TABLE job_news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);