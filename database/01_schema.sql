CREATE TABLE IF NOT EXISTS packages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(160) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    booking_purpose VARCHAR(160) NOT NULL,
    details_json TEXT NOT NULL DEFAULT '{}',
    is_active INTEGER NOT NULL DEFAULT 0 CHECK (is_active IN (0, 1)),
    is_bookable INTEGER NOT NULL DEFAULT 0 CHECK (is_bookable IN (0, 1))
);
CREATE TABLE IF NOT EXISTS bookings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    package_id INTEGER NOT NULL REFERENCES packages(id),
    full_name VARCHAR(160) NOT NULL,
    contact_number VARCHAR(20) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT '',
    booking_purpose VARCHAR(160) NOT NULL,
    preferred_date VARCHAR(10) NOT NULL,
    preferred_time VARCHAR(5) NOT NULL,
    guest_count INTEGER NOT NULL CHECK (guest_count > 0),
    special_requests TEXT NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    submission_key VARCHAR(64) NOT NULL UNIQUE,
    request_hash VARCHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT bookings_status_check CHECK (status IN ('Pending', 'Confirmed', 'Rejected', 'Cancelled', 'Completed'))
);
CREATE TABLE IF NOT EXISTS administrators (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    failed_attempts INTEGER NOT NULL DEFAULT 0,
    failure_window_until BIGINT NOT NULL DEFAULT 0
);
