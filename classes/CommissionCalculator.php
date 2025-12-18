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
        $referralCommission = ($fare * REFERRAL_COMMISSION_PERCENT) / 100;
        $driverPayout = $fare - $adminCommission - $referralCommission;

        // Get admin user
        $admin = $this->db->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
        $admin->execute();
        $adminId = $admin->fetchColumn();

        // Get referrer
        $referrerId = $this->getReferrerId($trip['driver_id']);

        try {
            $this->db->beginTransaction();

            // Record admin commission
            $stmt = $this->db->prepare("
                INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage)
                VALUES (?, ?, 'admin', ?, ?)
            ");
            $stmt->execute([$tripId, $adminId, $adminCommission, ADMIN_COMMISSION_PERCENT]);

            // Record referral commission if referrer exists
            if ($referrerId) {
                $stmt = $this->db->prepare("
                    INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage)
                    VALUES (?, ?, 'referral', ?, ?)
                ");
                $stmt->execute([$tripId, $referrerId, $referralCommission, REFERRAL_COMMISSION_PERCENT]);

                // Update referral stats
                $this->updateReferralStats($referrerId, $trip['driver_id'], $referralCommission);
            } else {
                // If no referrer, admin gets the referral commission too
                $stmt = $this->db->prepare("
                    INSERT INTO commissions (trip_id, recipient_id, commission_type, amount, percentage)
                    VALUES (?, ?, 'referral', ?, ?)
                ");
                $stmt->execute([$tripId, $adminId, $referralCommission, REFERRAL_COMMISSION_PERCENT]);
            }

            // Update trip with commission amounts
            $update = $this->db->prepare("
                UPDATE trips 
                SET admin_commission = ?, 
                    referral_commission = ?, 
                    driver_payout = ?
                WHERE id = ?
            ");
            $update->execute([$adminCommission, $referralCommission, $driverPayout, $tripId]);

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

    private function updateReferralStats($referrerId, $driverId, $commission) {
        // Check if referral relationship exists
        $check = $this->db->prepare("SELECT id FROM referrals WHERE referrer_id = ? AND referred_driver_id = ?");
        $check->execute([$referrerId, $driverId]);
        
        if ($check->fetch()) {
            // Update existing
            $update = $this->db->prepare("
                UPDATE referrals 
                SET total_commission_earned = total_commission_earned + ?,
                    total_trips_referred = total_trips_referred + 1
                WHERE referrer_id = ? AND referred_driver_id = ?
            ");
            $update->execute([$commission, $referrerId, $driverId]);
        } else {
            // Create new
            $insert = $this->db->prepare("
                INSERT INTO referrals (referrer_id, referred_driver_id, total_commission_earned, total_trips_referred)
                VALUES (?, ?, ?, 1)
            ");
            $insert->execute([$referrerId, $driverId, $commission]);
        }
    }
}
?>

