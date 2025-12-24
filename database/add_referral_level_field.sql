-- Add referral_level field to commissions table to track direct vs indirect referrals
-- Run this SQL to add support for two-level referral system

ALTER TABLE commissions 
ADD COLUMN referral_level ENUM('direct', 'indirect') NULL AFTER commission_type,
ADD INDEX idx_referral_level (referral_level);

-- Update existing referral commissions to 'direct' (first level)
UPDATE commissions 
SET referral_level = 'direct' 
WHERE commission_type = 'referral' AND referral_level IS NULL;

