-- Add location fields to drivers table
-- Run this SQL to add location support for drivers

ALTER TABLE drivers 
ADD COLUMN latitude DECIMAL(10, 8) NULL AFTER license_expiry,
ADD COLUMN longitude DECIMAL(11, 8) NULL AFTER latitude,
ADD COLUMN address TEXT NULL AFTER longitude,
ADD COLUMN location_updated_at TIMESTAMP NULL AFTER address,
ADD COLUMN preferred_radius_km DECIMAL(5, 2) DEFAULT 0.00 NULL AFTER location_updated_at,
ADD INDEX idx_location (latitude, longitude);

-- Add location fields to trips table for pickup and destination coordinates
ALTER TABLE trips
ADD COLUMN pickup_latitude DECIMAL(10, 8) NULL AFTER pickup_location,
ADD COLUMN pickup_longitude DECIMAL(11, 8) NULL AFTER pickup_latitude,
ADD COLUMN destination_latitude DECIMAL(10, 8) NULL AFTER destination,
ADD COLUMN destination_longitude DECIMAL(11, 8) NULL AFTER destination_latitude;

