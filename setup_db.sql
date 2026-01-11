-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create points table
-- Note: `long` is a reserved keyword, so we use backticks or `lng`. 
-- The requirement specified "lat, long", so we use `long` with backticks.
CREATE TABLE IF NOT EXISTS points (
    id INT AUTO_INCREMENT PRIMARY KEY,
    `lat` DECIMAL(10, 8) NOT NULL,
    `long` DECIMAL(11, 8) NOT NULL,
    description VARCHAR(255) NOT NULL
);

-- Insert dummy data for points (cities visited)
INSERT INTO points (`lat`, `long`, description) VALUES
(44.4268, 26.1025, 'Bucharest - Home'),
(48.8566, 2.3522, 'Paris - Visited in 2023'),
(51.5074, -0.1278, 'London - Visited in 2022'),
(40.7128, -74.0060, 'New York - Dream destination');
