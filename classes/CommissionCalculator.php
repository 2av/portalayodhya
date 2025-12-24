<?php
require_once __DIR__ . '/../config/config.php';

class CommissionCalculator {
    private $db;

    public function __construct() {
        $this->db = getDB();
    }

    /**
     * Calculate and distribute commissions for a trip
     */
    public function calculateCommissions($tripId) {
        $trip = $this->getTrip($tripId);
        
        if (!$trip || $trip['status'] !== 'approved' || $trip['fare_amount'] <= 0) {
            return false;
        }

        // Check if commissions already calculated
        $existing = $this->db->prepare("SELECT COUNT(*) FROM commissions WHERE trip_id = ?");
        $existing->execute([$tripId]);
        if ($existing->fetchColumn() > 0) {
            return false; // Already calculated
        }

        $fare = floatval($trip['fare_amount']);
        $adminCommission = ($fare * ADMIN_COMMISSION_PERCENT) / 100;
        $directReferralCommission = ($fare * REFERRAL_COMMISSION_PERCENT) / 100;
        $secondLevelReferralCommission = ($fare * SECOND_LEVEL_REFERRAL_COMMISSION_PERCENT) / 100;
        
        // Get admin user
        $admin = $this->db->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
        $admin->execute();
        $adminId = $admin->fetchColumn();

        /**
         * TWO-LEVEL REFERRAL SYSTEM (Maximum 2 levels only)
         * 
         * Level 1 (Direct Referral): 2% commission
         * Level 2 (Indirect Referral): 1% commission
         * Level 3+: 0% commission (NOT SUPPORTED)
         * 
         * Examples:
         * 
         * Case 1: I refer driver directly
         *   - I refer Driver B → I get 2% on Driver B's trips
         * 
         * Case 2: My referred driver refers another driver
         *   - I refer Driver B → I get 2% on Driver B's trips
         *   - Driver B refers Driver C → I get 1% on Driver C's trips
         * 
         * Case 3: I refer a referrer, and that referrer refers a driver
         *   - I refer Referrer X → I get 2% on Referrer X's earnings (if applicable)
         *   - Referrer X refers Driver Y → I get 1% on Driver Y's trips
         * 
         * Case 4: I refer referrer, referrer refers referrer, second referrer refers driver
         *   - I refer Referrer X → I get 2%
         *   - Referrer X refers Referrer Z → I get 1% on Referrer Z's earnings (if applicable)
         *   - Referrer Z refers Driver W → I get 0% (Level 3 - NOT SUPPORTED)
         */
        
        // Get Level 1 (Direct Referrer) - the person who directly referred the driver completing the trip
        // This person gets 2% commission
        $directReferrerId = $this->getReferrerId($trip['driver_id']);
        
        // Get Level 2 (Indirect Referrer) - the person who referred the Level 1 referrer
        // This person gets 1% commission
        // NOTE: We ONLY check 2 levels. If Level 2 referrer also has a referrer, we ignore it (Level 3 = 0%)
        $secondLevelReferrerId = null;
        if ($directReferrerId) {
            $secondLevelReferrerId = $this->getReferrerId($directReferrerId);
            // We stop here - we don't check for Level 3 or beyond
        }
        
        // Calculate total referral commission
        $totalReferralCommission = $directReferralCommission;
        if ($secondLevelReferrerId) {
            $totalReferralCommission += $secondLevelReferralCommission;
        }
        
        // Calculate driver payout (fare - admin - all referral commissions)
        $driverPayout = $fare - $adminCommission - $totalReferralCommission;

        try {
            $this->db->beginTransaction();

            // Record admin commission
            $stmt = $this->db->prepare("
                INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage, referral_level)
                VALUES (?, ?, 'admin', ?, ?, NULL)
            ");
            $stmt->execute([$tripId, $adminId, $adminCommission, ADMIN_COMMISSION_PERCENT]);

            // Record direct referral commission (first level - 2%)
            if ($directReferrerId) {
                $stmt = $this->db->prepare("
                    INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage, referral_level)
                    VALUES (?, ?, 'referral', ?, ?, 'direct')
                ");
                $stmt->execute([$tripId, $directReferrerId, $directReferralCommission, REFERRAL_COMMISSION_PERCENT]);

                // Update referral stats for direct referrer
                $this->updateReferralStats($directReferrerId, $trip['driver_id'], $directReferralCommission);
            } else {
                // If no direct referrer, admin gets the direct referral commission too
                $stmt = $this->db->prepare("
                    INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage, referral_level)
                    VALUES (?, ?, 'referral', ?, ?, 'direct')
                ");
                $stmt->execute([$tripId, $adminId, $directReferralCommission, REFERRAL_COMMISSION_PERCENT]);
            }
            
            // Record second level referral commission (indirect - 1%)
            if ($secondLevelReferrerId) {
                $stmt = $this->db->prepare("
                    INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage, referral_level)
                    VALUES (?, ?, 'referral', ?, ?, 'indirect')
                ");
                $stmt->execute([$tripId, $secondLevelReferrerId, $secondLevelReferralCommission, SECOND_LEVEL_REFERRAL_COMMISSION_PERCENT]);
                
                // Update referral stats for second level referrer (track indirect referrals)
                $this->updateReferralStats($secondLevelReferrerId, $trip['driver_id'], $secondLevelReferralCommission, true);
            }

            // Update trip with commission amounts
            $update = $this->db->prepare("
                UPDATE trips 
                SET admin_commission = ?, 
                    referral_commission = ?, 
                    driver_payout = ?
                WHERE id = ?
            ");
            $update->execute([$adminCommission, $totalReferralCommission, $driverPayout, $tripId]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Commission calculation error: " . $e->getMessage());
            return false;
        }
    }

    private function getTrip($tripId) {
        $stmt = $this->db->prepare("SELECT * FROM trips WHERE id = ?");
        $stmt->execute([$tripId]);
        return $stmt->fetch();
    }

    private function getReferrerId($driverId) {
        $stmt = $this->db->prepare("SELECT referrer_id FROM users WHERE id = ? AND referrer_id IS NOT NULL");
        $stmt->execute([$driverId]);
        $result = $stmt->fetch();
        return $result ? $result['referrer_id'] : null;
    }

    private function updateReferralStats($referrerId, $driverId, $commission, $isIndirect = false) {
        // For indirect referrals, we track the relationship but don't count it as a direct referral
        // The driverId here is the actual driver who completed the trip, not the intermediate referrer
        
        // Check if referral relationship exists
        $check = $this->db->prepare("SELECT id FROM referrals WHERE referrer_id = ? AND referred_driver_id = ?");
        $check->execute([$referrerId, $driverId]);
        
        if ($check->fetch()) {
            // Update existing - always update commission, but only increment trips for direct referrals
            if ($isIndirect) {
                $update = $this->db->prepare("
                    UPDATE referrals 
                    SET total_commission_earned = total_commission_earned + ?
                    WHERE referrer_id = ? AND referred_driver_id = ?
                ");
                $update->execute([$commission, $referrerId, $driverId]);
            } else {
                $update = $this->db->prepare("
                    UPDATE referrals 
                    SET total_commission_earned = total_commission_earned + ?,
                        total_trips_referred = total_trips_referred + 1
                    WHERE referrer_id = ? AND referred_driver_id = ?
                ");
                $update->execute([$commission, $referrerId, $driverId]);
            }
        } else {
            // Create new - only create if it's a direct referral
            if (!$isIndirect) {
                $insert = $this->db->prepare("
                    INSERT INTO referrals (referrer_id, referred_driver_id, total_commission_earned, total_trips_referred)
                    VALUES (?, ?, ?, 1)
                ");
                $insert->execute([$referrerId, $driverId, $commission]);
            }
        }
    }
}
?>

